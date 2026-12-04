<?php

namespace App\Http\Controllers\Sob;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SobReconciliation;
use App\Models\SobOpnameSession;
use App\Models\SobTagResult;
use App\Models\SobStockSnapshot;
use App\Models\SobStockAdjustment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class ReconciliationController extends Controller
{
    public function index(Request $request)
    {
        $activeSessionId = $request->get('session_id');
        $filterVariance = $request->get('variance'); // MATCH, OVER, SHORT
        $search = trim((string)$request->get('search', ''));
        $sessions = SobOpnameSession::orderBy('id', 'desc')->get();

        if (!$activeSessionId && $sessions->isNotEmpty()) {
            $activeSessionId = $sessions->first()->id;
        }

        $session = $activeSessionId ? SobOpnameSession::find($activeSessionId) : null;

        $reconciliations = SobReconciliation::with(['product', 'approver'])
            ->when($activeSessionId, function ($q) use ($activeSessionId) {
                $q->where('session_id', $activeSessionId);
            })
            ->when($filterVariance, function ($q) use ($filterVariance) {
                $q->where('variance_status', $filterVariance);
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('product_id', 'like', "%{$search}%")
                        ->orWhereHas('product', function ($pq) use ($search) {
                            $pq->where('sku_name', 'like', "%{$search}%");
                        });
                });
            })
            ->orderBy('no_urut', 'asc')
            ->orderBy('id', 'asc')
            ->paginate(30)
            ->withQueryString();

        $summary = (object)[
            'total_sku' => 0,
            'total_match' => 0,
            'total_over' => 0,
            'total_short' => 0,
            'total_diff_value' => 0,
        ];
        $snapshotNames = [];
        $adjustmentsByProduct = collect();

        if ($activeSessionId) {
            $summary = SobReconciliation::where('session_id', $activeSessionId)
                ->selectRaw("
                    COUNT(*) as total_sku,
                    SUM(CASE WHEN variance_status = 'MATCH' THEN 1 ELSE 0 END) as total_match,
                    SUM(CASE WHEN variance_status = 'OVER' THEN 1 ELSE 0 END) as total_over,
                    SUM(CASE WHEN variance_status = 'SHORT' THEN 1 ELSE 0 END) as total_short,
                    COALESCE(SUM(total_diff_value), 0) as total_diff_value
                ")
                ->first();

            $pageProductIds = $reconciliations->pluck('product_id')->toArray();

            if (!empty($pageProductIds)) {
                $snapshotNames = SobStockSnapshot::where('session_id', $activeSessionId)
                    ->whereIn('product_id', $pageProductIds)
                    ->pluck('product_name', 'product_id')
                    ->toArray();

                $adjustmentsByProduct = SobStockAdjustment::where('session_id', $activeSessionId)
                    ->whereIn('product_id', $pageProductIds)
                    ->get()
                    ->groupBy('product_id');
            }
        }

        return view('sob.reconciliations.index', compact(
            'reconciliations',
            'sessions',
            'activeSessionId',
            'session',
            'filterVariance',
            'search',
            'summary',
            'snapshotNames',
            'adjustmentsByProduct'
        ));
    }

    public function generate(Request $request, $sessionId)
    {
        $session = SobOpnameSession::findOrFail($sessionId);

        // 1. Ambil target on-hand & harga dari sob_stock_snapshots (urut no_urut)
        $snapshots = SobStockSnapshot::where('session_id', $session->id)
            ->orderBy('no_urut', 'asc')
            ->get()
            ->keyBy(fn($item) => strtoupper(trim($item->product_id)));

        // 2. Ambil akumulasi fisik hasil sisir dari sob_tag_results
        $physicalData = SobTagResult::where('session_id', $session->id)
            ->select('product_id', DB::raw('SUM(final_approved_qty) as total_physical'))
            ->groupBy('product_id')
            ->get()
            ->keyBy(fn($item) => strtoupper(trim($item->product_id)));

        // 3. Ambil akumulasi faktor pengurang & penambah fisik dari sob_stock_adjustments
        $adjustmentData = SobStockAdjustment::where('session_id', $session->id)
            ->selectRaw("
                product_id,
                COALESCE(SUM(CASE WHEN effect = 'MINUS' THEN qty ELSE 0 END), 0) as minus_qty,
                COALESCE(SUM(CASE WHEN effect = 'PLUS' THEN qty ELSE 0 END), 0) as plus_qty
            ")
            ->groupBy('product_id')
            ->get()
            ->keyBy(fn($item) => strtoupper(trim($item->product_id)));

        // Gabungkan seluruh SKU dari snapshot, hasil sisir, maupun adjustment
        $allSkuKeys = collect()
            ->merge($snapshots->keys())
            ->merge($physicalData->keys())
            ->merge($adjustmentData->keys())
            ->unique()
            ->values();

        if ($allSkuKeys->isEmpty()) {
            return redirect()->back()->with('error', 'Belum ada data snapshot on-hand maupun hasil hitung fisik untuk dikompilasi.');
        }

        DB::transaction(function () use ($session, $allSkuKeys, $snapshots, $physicalData, $adjustmentData) {
            $activeProductIds = [];

            foreach ($allSkuKeys as $skuKey) {
                $snap = $snapshots[$skuKey] ?? null;
                $phys = $physicalData[$skuKey] ?? null;
                $adj = $adjustmentData[$skuKey] ?? null;

                $productId = $snap->product_id ?? ($phys->product_id ?? ($adj->product_id ?? $skuKey));
                $activeProductIds[] = $productId;

                $noUrut = $snap ? (int)$snap->no_urut : 999999;
                $systemQty = $snap ? (int)$snap->system_qty : 0;
                $cogs = $snap ? (float)$snap->cogs_unit_price : 0.0;

                $rawPhysicalQty = $phys ? (int)$phys->total_physical : 0;
                $minusQty = $adj ? (int)$adj->minus_qty : 0;
                $plusQty = $adj ? (int)$adj->plus_qty : 0;

                // Rumus Rekonsiliasi Cut-Off:
                // Fisik Bersih = Fisik Tercounting (Sisir) - Faktor Pengurang + Faktor Penambah
                $netPhysicalQty = $rawPhysicalQty - $minusQty + $plusQty;
                $diffQty = $netPhysicalQty - $systemQty;

                $variance = 'MATCH';
                if ($diffQty > 0) {
                    $variance = 'OVER';
                } elseif ($diffQty < 0) {
                    $variance = 'SHORT';
                }

                $diffVal = $diffQty * $cogs;

                SobReconciliation::updateOrCreate(
                    [
                        'session_id' => $session->id,
                        'product_id' => $productId,
                    ],
                    [
                        'no_urut' => $noUrut,
                        'system_qty' => $systemQty,
                        'raw_physical_qty' => $rawPhysicalQty,
                        'minus_adjustment_qty' => $minusQty,
                        'plus_adjustment_qty' => $plusQty,
                        'physical_qty' => $netPhysicalQty,
                        'diff_qty' => $diffQty,
                        'variance_status' => $variance,
                        'cogs_unit_price' => $cogs,
                        'total_diff_value' => $diffVal,
                        'status' => 'DRAFT',
                    ]
                );
            }

            // Bersihkan baris rekonsiliasi usang jika snapshot/data sebelumnya berubah
            SobReconciliation::where('session_id', $session->id)
                ->whereNotIn('product_id', $activeProductIds)
                ->delete();
        });

        return redirect()->back()->with('success', 'Rekonsiliasi stok cabang (termasuk pengurang & penambah fisik) berhasil dikompilasi untuk ' . $allSkuKeys->count() . ' SKU.');
    }

    public function approve(Request $request, $id)
    {
        $rec = SobReconciliation::findOrFail($id);
        $rec->update([
            'status' => 'APPROVED',
            'approved_by' => Auth::id() ?? 1,
            'approved_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Hasil rekonsiliasi telah disetujui.');
    }
}

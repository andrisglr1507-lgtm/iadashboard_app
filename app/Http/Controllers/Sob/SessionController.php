<?php

namespace App\Http\Controllers\Sob;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SobOpnameSession;
use App\Models\SobStockSnapshot;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SessionController extends Controller
{
    public function index()
    {
        $sessions = SobOpnameSession::with(['creator'])
            ->withCount(['assignments', 'sweepHeaders', 'tagResults', 'stockSnapshots'])
            ->orderBy('id', 'desc')
            ->paginate(15);

        return view('sob.sessions.index', compact('sessions'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'session_name' => 'required|string|max:150',
            'session_date' => 'required|date',
            'branch_code' => 'required|string|max:50',
            'count_mode' => 'required|in:SINGLE,DOUBLE',
            'notes' => 'nullable|string',
        ]);

        $prefix = 'SOB-' . date('Ym', strtotime($request->session_date)) . '-';
        $lastSession = SobOpnameSession::where('session_code', 'like', $prefix . '%')
            ->orderBy('id', 'desc')
            ->first();
        
        $nextNum = 1;
        if ($lastSession) {
            $lastNum = (int) str_replace($prefix, '', $lastSession->session_code);
            $nextNum = $lastNum + 1;
        }
        $sessionCode = $prefix . str_pad($nextNum, 3, '0', STR_PAD_LEFT);

        SobOpnameSession::create([
            'branch_code' => strtoupper($request->branch_code),
            'session_code' => $sessionCode,
            'session_name' => $request->session_name,
            'session_date' => $request->session_date,
            'count_mode' => $request->count_mode,
            'status' => 'DRAFT',
            'notes' => $request->notes,
            'created_by' => Auth::id() ?? 1,
        ]);

        return redirect()->route('sob.sessions.index')->with('success', "Sesi $sessionCode berhasil dibuat. Silakan upload data produk on-hand sebelum memulai sesi.");
    }

    public function uploadPage($id)
    {
        $session = SobOpnameSession::findOrFail($id);

        $snapshots = SobStockSnapshot::with('product')
            ->where('session_id', $session->id)
            ->orderBy('no_urut', 'asc')
            ->orderBy('id', 'asc')
            ->paginate(50);

        $snapshotSummary = SobStockSnapshot::where('session_id', $session->id)
            ->selectRaw('COUNT(*) as total_sku, COALESCE(SUM(system_qty), 0) as total_qty, COALESCE(SUM(system_qty * cogs_unit_price), 0) as total_value')
            ->first();

        return view('sob.sessions.upload', compact('session', 'snapshots', 'snapshotSummary'));
    }

    public function handleUpload(Request $request, $id)
    {
        $session = SobOpnameSession::findOrFail($id);

        if ($session->status !== 'DRAFT') {
            return response()->json([
                'success' => false,
                'message' => 'Gagal! Upload data produk on-hand hanya diperbolehkan saat sesi berstatus DRAFT.',
            ], 400);
        }

        $request->validate([
            'records' => 'required|array|min:1',
            'records.*.product_id' => 'required|string|max:50',
            'records.*.no_urut' => 'nullable|integer',
            'records.*.product_name' => 'nullable|string|max:255',
            'records.*.system_qty' => 'required|numeric',
            'records.*.cogs_unit_price' => 'nullable|numeric',
            'records.*.uom' => 'nullable|integer',
        ]);

        $records = $request->input('records');
        $uploadedSkus = collect($records)
            ->pluck('product_id')
            ->map(fn($sku) => strtoupper(trim((string)$sku)))
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        $masterProducts = Product::whereIn('sku_code', $uploadedSkus)
            ->get()
            ->keyBy(fn($p) => strtoupper(trim($p->sku_code)));

        // Gabungkan jika ada SKU duplikat dalam file Excel agar 1 SKU unik per sesi
        $aggregated = [];
        $urutSequence = 1;
        $now = now();

        foreach ($records as $record) {
            $sku = trim((string)($record['product_id'] ?? ''));
            if ($sku === '') {
                continue;
            }

            $skuKey = strtoupper($sku);
            $master = $masterProducts[$skuKey] ?? null;

            $noUrut = !empty($record['no_urut']) && (int)$record['no_urut'] > 0
                ? (int)$record['no_urut']
                : $urutSequence;
            $qty = (int) round((float)($record['system_qty'] ?? 0));
            $price = isset($record['cogs_unit_price']) ? (float)$record['cogs_unit_price'] : 0.0;
            $name = !empty($record['product_name'])
                ? trim((string)$record['product_name'])
                : ($master->sku_name ?? null);
            $uom = !empty($record['uom']) && (int)$record['uom'] > 0
                ? (int)$record['uom']
                : ((int)($master->uom ?? 1) ?: 1);

            if (isset($aggregated[$skuKey])) {
                $aggregated[$skuKey]['system_qty'] += $qty;
                if ($price > 0) {
                    $aggregated[$skuKey]['cogs_unit_price'] = $price;
                }
                if (empty($aggregated[$skuKey]['product_name']) && $name) {
                    $aggregated[$skuKey]['product_name'] = $name;
                }
            } else {
                $aggregated[$skuKey] = [
                    'session_id' => $session->id,
                    'branch_code' => $session->branch_code,
                    'no_urut' => $noUrut,
                    'product_id' => $sku,
                    'product_name' => $name,
                    'uom' => $uom,
                    'system_qty' => $qty,
                    'cogs_unit_price' => $price,
                    'snapshot_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            $urutSequence++;
        }

        $insertData = array_values($aggregated);

        if (empty($insertData)) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada baris produk valid yang dapat disimpan.',
            ], 400);
        }

        DB::transaction(function () use ($session, $insertData) {
            SobStockSnapshot::where('session_id', $session->id)->delete();

            foreach (array_chunk($insertData, 500) as $chunk) {
                SobStockSnapshot::insert($chunk);
            }
        });

        return response()->json([
            'success' => true,
            'message' => count($insertData) . ' SKU on-hand berhasil diunggah ke sob_stock_snapshots. Silakan cek kembali lalu klik "Mulai" jika sudah siap counting.',
        ]);
    }

    public function downloadTemplate()
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename=template_sob_onhand_snapshot.csv',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, ['no_urut', 'kode_produk', 'nama_produk', 'stock_system', 'harga', 'uom']);
            fputcsv($file, [1, '01-001B', 'DJ PUDING YOGURT PACK 10X15', 120, 54545.45, 10]);
            fputcsv($file, [2, '01-002A', 'CONTOH PRODUK CABANG', 48, 12500, 24]);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function start($id)
    {
        $session = SobOpnameSession::findOrFail($id);
        $session->update(['status' => 'ACTIVE']);
        return redirect()->back()->with('success', "Sesi {$session->session_code} telah diaktifkan.");
    }

    public function close($id)
    {
        $session = SobOpnameSession::findOrFail($id);
        $session->update(['status' => 'CLOSED']);
        return redirect()->back()->with('success', "Sesi {$session->session_code} telah ditutup.");
    }

    public function destroy($id)
    {
        $session = SobOpnameSession::findOrFail($id);
        $session->delete();
        return redirect()->back()->with('success', "Sesi {$session->session_code} berhasil dihapus.");
    }
}

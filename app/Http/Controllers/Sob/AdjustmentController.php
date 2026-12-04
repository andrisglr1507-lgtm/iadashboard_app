<?php

namespace App\Http\Controllers\Sob;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SobStockAdjustment;
use App\Models\SobStockSnapshot;
use App\Models\SobOpnameSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdjustmentController extends Controller
{
    public function index(Request $request)
    {
        $activeSessionId = $request->get('session_id');
        $filterCategory = $request->get('category');
        $filterEffect = $request->get('effect');
        $search = trim((string)$request->get('search', ''));

        $sessions = SobOpnameSession::orderBy('id', 'desc')->get();
        if (!$activeSessionId && $sessions->isNotEmpty()) {
            $activeSessionId = $sessions->first()->id;
        }

        $session = $activeSessionId ? SobOpnameSession::find($activeSessionId) : null;

        $adjustments = SobStockAdjustment::with(['product', 'creator'])
            ->when($activeSessionId, fn($q) => $q->where('session_id', $activeSessionId))
            ->when($filterCategory, fn($q) => $q->where('category', $filterCategory))
            ->when($filterEffect, fn($q) => $q->where('effect', $filterEffect))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('product_id', 'like', "%{$search}%")
                        ->orWhere('doc_number', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%");
                });
            })
            ->orderBy('id', 'desc')
            ->paginate(30)
            ->withQueryString();

        $summary = (object)[
            'total_docs' => 0,
            'total_minus' => 0,
            'total_plus' => 0,
        ];
        $snapshotProducts = collect();

        if ($activeSessionId) {
            $summary = SobStockAdjustment::where('session_id', $activeSessionId)
                ->selectRaw("COUNT(*) as total_docs, COALESCE(SUM(CASE WHEN effect = 'MINUS' THEN qty ELSE 0 END), 0) as total_minus, COALESCE(SUM(CASE WHEN effect = 'PLUS' THEN qty ELSE 0 END), 0) as total_plus")
                ->first();

            $snapshotProducts = SobStockSnapshot::where('session_id', $activeSessionId)
                ->orderBy('no_urut', 'asc')
                ->get(['product_id', 'product_name', 'no_urut']);
        }

        $categories = SobStockAdjustment::CATEGORIES;

        return view('sob.adjustments.index', compact(
            'adjustments',
            'sessions',
            'activeSessionId',
            'session',
            'filterCategory',
            'filterEffect',
            'search',
            'summary',
            'snapshotProducts',
            'categories'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'session_id' => 'required|exists:sob_opname_sessions,id',
            'product_id' => 'required|string|max:50',
            'category' => 'required|in:SO_BEFORE,SO_AFTER,DO_BEFORE,DO_AFTER,PENDING_KIRIM,OTHER',
            'doc_number' => 'nullable|string|max:100',
            'effect' => 'required|in:MINUS,PLUS',
            'qty' => 'required|integer|min:1',
            'notes' => 'nullable|string|max:255',
        ]);

        SobStockAdjustment::create([
            'session_id' => $request->session_id,
            'product_id' => trim($request->product_id),
            'category' => strtoupper($request->category),
            'doc_number' => $request->doc_number ? trim($request->doc_number) : null,
            'effect' => strtoupper($request->effect),
            'qty' => (int)$request->qty,
            'notes' => $request->notes,
            'created_by' => Auth::id() ?? 1,
        ]);

        return redirect()->back()->with('success', 'Faktor penyesuai fisik berhasil ditambahkan. Jangan lupa klik "Kompilasi Ulang Rekonsiliasi".');
    }

    public function import(Request $request)
    {
        $request->validate([
            'session_id' => 'required|exists:sob_opname_sessions,id',
            'records' => 'required|array|min:1',
            'records.*.product_id' => 'required|string|max:50',
            'records.*.category' => 'required|string|max:30',
            'records.*.doc_number' => 'nullable|string|max:100',
            'records.*.effect' => 'nullable|string|max:10',
            'records.*.qty' => 'required|numeric|min:1',
            'records.*.notes' => 'nullable|string|max:255',
        ]);

        $validCategories = array_keys(SobStockAdjustment::CATEGORIES);
        $now = now();
        $userId = Auth::id() ?? 1;
        $insertData = [];

        foreach ($request->records as $rec) {
            $sku = trim((string)($rec['product_id'] ?? ''));
            $qty = (int) round((float)($rec['qty'] ?? 0));
            if ($sku === '' || $qty <= 0) {
                continue;
            }

            $category = strtoupper(str_replace([' ', '-'], '_', trim((string)$rec['category'])));
            if (!in_array($category, $validCategories)) {
                $category = 'OTHER';
            }

            $rawEffect = strtoupper(trim((string)($rec['effect'] ?? '')));
            if (in_array($rawEffect, ['MINUS', 'PENGURANG', '-'])) {
                $effect = 'MINUS';
            } elseif (in_array($rawEffect, ['PLUS', 'PENAMBAH', '+'])) {
                $effect = 'PLUS';
            } else {
                $effect = SobStockAdjustment::defaultEffectFor($category);
            }

            $insertData[] = [
                'session_id' => $request->session_id,
                'product_id' => $sku,
                'category' => $category,
                'doc_number' => !empty($rec['doc_number']) ? trim((string)$rec['doc_number']) : null,
                'effect' => $effect,
                'qty' => $qty,
                'notes' => !empty($rec['notes']) ? trim((string)$rec['notes']) : null,
                'created_by' => $userId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (empty($insertData)) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada baris valid untuk diimpor.',
            ], 400);
        }

        DB::transaction(function () use ($insertData) {
            foreach (array_chunk($insertData, 500) as $chunk) {
                SobStockAdjustment::insert($chunk);
            }
        });

        return response()->json([
            'success' => true,
            'message' => count($insertData) . ' dokumen penyesuaian fisik berhasil diimpor.',
        ]);
    }

    public function downloadTemplate()
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename=template_sob_penyesuaian_fisik.csv',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, ['kode_produk', 'kategori', 'no_dokumen', 'efek', 'qty', 'catatan']);
            fputcsv($file, ['01-001B', 'SO_BEFORE', 'SO-2026-001', 'MINUS', 10, 'SO release potong on-hand, belum dipicking']);
            fputcsv($file, ['01-001B', 'DO_BEFORE', 'DO-2026-045', 'MINUS', 5, 'DO terbit belum ada armada']);
            fputcsv($file, ['01-002A', 'PENDING_KIRIM', 'FKT-2026-889', 'MINUS', 12, 'Faktur pending kirim masih di gudang']);
            fputcsv($file, ['01-002A', 'SO_AFTER', 'SO-2026-019', 'PLUS', 4, 'Sudah dipicking di staging, belum create DO']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function destroy($id)
    {
        $adj = SobStockAdjustment::findOrFail($id);
        $adj->delete();

        return redirect()->back()->with('success', 'Data penyesuaian fisik berhasil dihapus.');
    }
}

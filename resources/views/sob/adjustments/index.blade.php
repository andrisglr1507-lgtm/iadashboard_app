@extends('layouts.app')
@section('title', 'Penyesuaian Fisik / Cut-Off (SOB)')

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h4 class="mb-1 text-dark fw-bold">
                <i class="ri-scales-line text-primary me-2"></i>Faktor Pengurang & Penambah Fisik (Cut-Off SOB)
            </h4>
            <p class="text-muted mb-0 small">
                Catat dokumen pengurang/penambah fisik (SO Before/After, DO Before/After, Pending Kirim) sebelum dibandingkan dengan On-Hand Sistem.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('sob.adjustments.template') }}" class="btn btn-outline-success btn-sm">
                <i class="ri-file-excel-2-line me-1"></i>Download Template CSV
            </a>
            @if($activeSessionId)
                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#importAdjustmentModal">
                    <i class="ri-upload-2-line me-1"></i>Upload Excel
                </button>
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addAdjustmentModal">
                    <i class="ri-add-line me-1"></i>Tambah Manual
                </button>
                <a href="{{ route('sob.reconciliations.index', ['session_id' => $activeSessionId]) }}" class="btn btn-dark btn-sm">
                    <i class="ri-file-chart-line me-1"></i>Lihat Rekonsiliasi
                </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="ri-checkbox-circle-line me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- KPI Ringkasan -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <div class="text-muted small fw-semibold text-uppercase">Total Dokumen Cut-Off</div>
                    <div class="fs-4 fw-bold text-dark mt-1">{{ number_format($summary->total_docs ?? 0) }} Dokumen</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <div class="text-muted small fw-semibold text-uppercase">Total Pengurang Fisik (-)</div>
                    <div class="fs-4 fw-bold text-danger mt-1">- {{ number_format($summary->total_minus ?? 0) }} Pcs</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <div class="text-muted small fw-semibold text-uppercase">Total Penambah Fisik (+)</div>
                    <div class="fs-4 fw-bold text-success mt-1">+ {{ number_format($summary->total_plus ?? 0) }} Pcs</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body p-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Sesi Opname</label>
                    <select name="session_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach($sessions as $s)
                            <option value="{{ $s->id }}" {{ $activeSessionId == $s->id ? 'selected' : '' }}>
                                {{ $s->session_code }} - {{ $s->session_name }} ({{ $s->branch_code }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Kategori Cut-Off</label>
                    <select name="category" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $key => $meta)
                            <option value="{{ $key }}" {{ $filterCategory === $key ? 'selected' : '' }}>{{ $meta['short'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Efek ke Fisik</label>
                    <select name="effect" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua</option>
                        <option value="MINUS" {{ $filterEffect === 'MINUS' ? 'selected' : '' }}>Pengurang (-)</option>
                        <option value="PLUS" {{ $filterEffect === 'PLUS' ? 'selected' : '' }}>Penambah (+)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Cari SKU / No. Dokumen</label>
                    <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="SKU, No SO/DO/Faktur...">
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary btn-sm w-100"><i class="ri-search-line"></i></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Data -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="bg-light text-secondary text-uppercase fw-semibold">
                        <tr>
                            <th class="ps-4 py-3">Kode SKU</th>
                            <th>Nama Produk</th>
                            <th>Kategori</th>
                            <th>No. Dokumen (SO/DO/Faktur)</th>
                            <th class="text-center">Efek Fisik</th>
                            <th class="text-end">Qty (Pcs)</th>
                            <th>Catatan</th>
                            <th>Diinput Oleh</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($adjustments as $adj)
                            <tr>
                                <td class="ps-4 font-monospace fw-bold text-dark">{{ $adj->product_id }}</td>
                                <td>{{ $adj->product->sku_name ?? '-' }}</td>
                                <td>
                                    <span class="badge bg-light text-dark border">
                                        {{ $categories[$adj->category]['short'] ?? $adj->category }}
                                    </span>
                                </td>
                                <td class="font-monospace">{{ $adj->doc_number ?? '-' }}</td>
                                <td class="text-center">
                                    @if($adj->effect === 'MINUS')
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">PENGURANG (-)</span>
                                    @else
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">PENAMBAH (+)</span>
                                    @endif
                                </td>
                                <td class="text-end font-monospace fw-bold {{ $adj->effect === 'MINUS' ? 'text-danger' : 'text-success' }}">
                                    {{ $adj->effect === 'MINUS' ? '-' : '+' }}{{ number_format($adj->qty) }}
                                </td>
                                <td class="text-muted">{{ $adj->notes ?? '-' }}</td>
                                <td>{{ $adj->creator->name ?? 'System' }}</td>
                                <td class="text-end pe-4">
                                    <form action="{{ route('sob.adjustments.destroy', $adj->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus penyesuaian ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm">
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted">
                                    <i class="ri-file-list-3-line fs-2 d-block mb-2 text-secondary"></i>
                                    Belum ada dokumen pengurang / penambah fisik untuk sesi ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($adjustments->hasPages())
                <div class="p-3 border-top d-flex justify-content-end">
                    {{ $adjustments->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

@if($activeSessionId)
<!-- Modal Tambah Manual -->
<div class="modal fade" id="addAdjustmentModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('sob.adjustments.store') }}" method="POST">
            @csrf
            <input type="hidden" name="session_id" value="{{ $activeSessionId }}">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold"><i class="ri-add-circle-line me-1 text-primary"></i>Tambah Faktor Pengurang / Penambah Fisik</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Kode Produk (SKU) <span class="text-danger">*</span></label>
                        <input type="text" name="product_id" list="snapshotSkuList" class="form-control font-monospace" placeholder="Ketik atau pilih SKU dari snapshot..." required>
                        <datalist id="snapshotSkuList">
                            @foreach($snapshotProducts as $sp)
                                <option value="{{ $sp->product_id }}">#{{ $sp->no_urut }} - {{ $sp->product->sku_name ?? $sp->product_id }}</option>
                            @endforeach
                        </datalist>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Kategori Cut-Off <span class="text-danger">*</span></label>
                        <select name="category" id="adjCategorySelect" class="form-select" required>
                            @foreach($categories as $key => $meta)
                                <option value="{{ $key }}" data-default-effect="{{ $meta['default_effect'] }}">{{ $meta['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Efek terhadap Fisik <span class="text-danger">*</span></label>
                            <select name="effect" id="adjEffectSelect" class="form-select" required>
                                <option value="MINUS">PENGURANG (-) Fisik</option>
                                <option value="PLUS">PENAMBAH (+) Fisik</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Qty (Pcs) <span class="text-danger">*</span></label>
                            <input type="number" name="qty" class="form-control" min="1" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">No. Dokumen (SO / DO / Faktur)</label>
                        <input type="text" name="doc_number" class="form-control font-monospace" placeholder="Contoh: DO-2026-001 / FKT-0091">
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold small">Catatan</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Keterangan tambahan..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="ri-save-line me-1"></i>Simpan</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Import Excel -->
<div class="modal fade" id="importAdjustmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold"><i class="ri-upload-2-line me-1 text-primary"></i>Import Excel Faktor Pengurang / Penambah</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-2">
                    Kolom yang dikenali: <code>kode_produk</code>, <code>kategori</code> (<code>SO_BEFORE</code>, <code>SO_AFTER</code>, <code>DO_BEFORE</code>, <code>DO_AFTER</code>, <code>PENDING_KIRIM</code>, <code>OTHER</code>), <code>no_dokumen</code>, <code>efek</code> (<code>MINUS</code> / <code>PLUS</code> - opsional), <code>qty</code>, <code>catatan</code>.
                </p>
                <input type="file" id="adjFileInput" accept=".xlsx,.xls,.csv" class="form-control mb-3">
                <div id="adjImportAlert" class="alert d-none small"></div>
                <div id="adjPreviewWrap" class="d-none">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-semibold">Preview Import</span>
                        <span id="adjRowCount" class="badge bg-primary-subtle text-primary">0 baris</span>
                    </div>
                    <div class="table-responsive border rounded" style="max-height: 240px;">
                        <table class="table table-sm table-striped mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>Kode SKU</th>
                                    <th>Kategori</th>
                                    <th>No. Dokumen</th>
                                    <th>Efek</th>
                                    <th class="text-end">Qty</th>
                                </tr>
                            </thead>
                            <tbody id="adjPreviewBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                <button type="button" id="btnSubmitAdjImport" class="btn btn-success" disabled>
                    <i class="ri-save-line me-1"></i>Import ke Sesi Ini
                </button>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@if($activeSessionId)
@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Auto-select default effect saat kategori berubah
    const catSelect = document.getElementById('adjCategorySelect');
    const effSelect = document.getElementById('adjEffectSelect');
    if (catSelect && effSelect) {
        catSelect.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            const def = opt.getAttribute('data-default-effect');
            if (def) effSelect.value = def;
        });
    }

    // Excel Import Handler
    const fileInput = document.getElementById('adjFileInput');
    const importAlert = document.getElementById('adjImportAlert');
    const previewWrap = document.getElementById('adjPreviewWrap');
    const previewBody = document.getElementById('adjPreviewBody');
    const rowCount = document.getElementById('adjRowCount');
    const btnSubmit = document.getElementById('btnSubmitAdjImport');
    let parsedAdj = [];

    const headerMap = {
        product_id: ['kode_produk', 'kode produk', 'product_id', 'sku', 'sku_code', 'id_product'],
        category: ['kategori', 'category', 'jenis', 'tipe_cutoff'],
        doc_number: ['no_dokumen', 'no dokumen', 'doc_number', 'no_faktur', 'no faktur', 'no_do', 'no_so'],
        effect: ['efek', 'effect', 'tipe', 'posisi'],
        qty: ['qty', 'jumlah', 'pcs'],
        notes: ['catatan', 'notes', 'keterangan']
    };

    function showImportAlert(msg, type) {
        if (!msg) {
            importAlert.className = 'alert d-none small';
            importAlert.innerHTML = '';
            return;
        }
        importAlert.className = `alert ${type === 'success' ? 'alert-success' : 'alert-danger'} small`;
        importAlert.innerHTML = msg;
    }

    function mapHeaders(headers) {
        const idx = {};
        headers.forEach((h, i) => {
            if (!h) return;
            const norm = h.toString().toLowerCase().trim();
            for (const [k, aliases] of Object.entries(headerMap)) {
                if (aliases.includes(norm)) {
                    idx[k] = i;
                    break;
                }
            }
        });
        return idx;
    }

    function escapeHtml(text) {
        const map = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'};
        return String(text ?? '').replace(/[&<>"']/g, m => map[m]);
    }

    if (fileInput) {
        fileInput.addEventListener('change', function () {
            const file = this.files[0];
            if (!file) return;
            showImportAlert('', '');
            parsedAdj = [];
            previewBody.innerHTML = '';
            previewWrap.classList.add('d-none');
            btnSubmit.disabled = true;

            const reader = new FileReader();
            reader.onload = function (e) {
                try {
                    const wb = XLSX.read(new Uint8Array(e.target.result), { type: 'array' });
                    const rows = XLSX.utils.sheet_to_json(wb.Sheets[wb.SheetNames[0]], { header: 1 });
                    if (rows.length < 2) throw new Error('File Excel kosong.');

                    const idx = mapHeaders(rows[0]);
                    if (idx.product_id === undefined || idx.qty === undefined) {
                        throw new Error("Header wajib minimal memiliki 'kode_produk' dan 'qty'.");
                    }

                    rows.slice(1).forEach(r => {
                        if (!r || r.length === 0) return;
                        const pid = r[idx.product_id];
                        const qty = parseInt(r[idx.qty]) || 0;
                        if (!pid || qty <= 0) return;

                        const rec = {
                            product_id: pid.toString().trim(),
                            category: idx.category !== undefined && r[idx.category] ? r[idx.category].toString().trim() : 'PENDING_KIRIM',
                            doc_number: idx.doc_number !== undefined && r[idx.doc_number] ? r[idx.doc_number].toString().trim() : null,
                            effect: idx.effect !== undefined && r[idx.effect] ? r[idx.effect].toString().trim() : null,
                            qty: qty,
                            notes: idx.notes !== undefined && r[idx.notes] ? r[idx.notes].toString().trim() : null
                        };
                        parsedAdj.push(rec);

                        if (parsedAdj.length <= 15) {
                            const tr = document.createElement('tr');
                            tr.innerHTML = `
                                <td class="font-monospace">${escapeHtml(rec.product_id)}</td>
                                <td>${escapeHtml(rec.category)}</td>
                                <td class="font-monospace">${escapeHtml(rec.doc_number || '-')}</td>
                                <td>${escapeHtml(rec.effect || 'Auto')}</td>
                                <td class="text-end fw-bold">${rec.qty}</td>
                            `;
                            previewBody.appendChild(tr);
                        }
                    });

                    if (parsedAdj.length === 0) throw new Error('Tidak ada data valid ditemukan.');
                    rowCount.textContent = `${parsedAdj.length} baris`;
                    previewWrap.classList.remove('d-none');
                    btnSubmit.disabled = false;
                } catch (err) {
                    showImportAlert(err.message || 'Gagal membaca file.', 'error');
                }
            };
            reader.readAsArrayBuffer(file);
        });
    }

    if (btnSubmit) {
        btnSubmit.addEventListener('click', function () {
            if (parsedAdj.length === 0) return;
            btnSubmit.disabled = true;
            const orig = btnSubmit.innerHTML;
            btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Mengimpor...';

            fetch("{{ route('sob.adjustments.import') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    session_id: {{ (int)$activeSessionId }},
                    records: parsedAdj
                })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showImportAlert(data.message, 'success');
                    setTimeout(() => window.location.reload(), 1000);
                } else {
                    throw new Error(data.message || 'Gagal import.');
                }
            })
            .catch(err => {
                showImportAlert(err.message, 'error');
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = orig;
            });
        });
    }
});
</script>
@endpush
@endif

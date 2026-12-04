@extends('layouts.app')
@section('title', 'Upload Produk On-Hand - ' . $session->session_code)

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h4 class="mb-1 text-dark fw-bold">
                <i class="ri-database-2-line text-primary me-2"></i>Data Produk On-Hand (Snapshot) — {{ $session->session_code }}
            </h4>
            <p class="text-muted mb-0 small">
                Cabang: <b>{{ $session->branch_code }}</b> • {{ $session->session_name }} •
                Status:
                @if($session->status === 'DRAFT')
                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle">DRAFT (Bisa Upload / Re-Upload)</span>
                @elseif($session->status === 'ACTIVE')
                    <span class="badge bg-success-subtle text-success border border-success-subtle">AKTIF (Read-Only)</span>
                @else
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">{{ $session->status }}</span>
                @endif
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('sob.sessions.template') }}" class="btn btn-outline-success btn-sm">
                <i class="ri-file-excel-2-line me-1"></i>Download Template CSV
            </a>
            <a href="{{ route('sob.sessions.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="ri-arrow-left-line me-1"></i>Kembali ke Daftar Sesi
            </a>
        </div>
    </div>

    <!-- Summary KPI -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <div class="text-muted small fw-semibold text-uppercase">Total SKU Terdaftar</div>
                    <div class="fs-4 fw-bold text-dark mt-1">{{ number_format($snapshotSummary->total_sku ?? 0) }} SKU</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <div class="text-muted small fw-semibold text-uppercase">Total Qty On-Hand Sistem</div>
                    <div class="fs-4 fw-bold text-primary mt-1">{{ number_format($snapshotSummary->total_qty ?? 0) }} Pcs</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <div class="text-muted small fw-semibold text-uppercase">Total Nilai Persediaan</div>
                    <div class="fs-4 fw-bold text-success mt-1">Rp {{ number_format($snapshotSummary->total_value ?? 0, 2, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>

    @if($session->status === 'DRAFT')
    <div class="row g-4 mb-4">
        <!-- Panduan Kolom Excel -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-bold text-dark"><i class="ri-information-line text-primary me-2"></i>Panduan Format Upload On-Hand (ERP / EDRS)</h6>
                </div>
                <div class="card-body">
                    <p class="small text-muted mb-3">
                        Upload file Excel (<code>.xlsx</code>, <code>.xls</code>) atau <code>.csv</code> dengan baris pertama sebagai header kolom.
                        Nama produk, packname, dan UOM otomatis diambil dari tabel master <code>products</code> berdasarkan <code>kode_produk</code>.
                    </p>
                    <table class="table table-sm table-bordered small mb-3">
                        <thead class="table-light">
                            <tr>
                                <th>Field Sistem</th>
                                <th>Header Excel yang Dikenali</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><code>no_urut</code></td>
                                <td>No Urut, Urut, No <span class="text-muted">(otomatis jika kosong)</span></td>
                            </tr>
                            <tr>
                                <td><code>kode_produk</code> <span class="text-danger">*</span></td>
                                <td>Kode Produk, Product ID, SKU, SKU Code, ID Produk</td>
                            </tr>
                            <tr>
                                <td><code>stock_system</code> <span class="text-danger">*</span></td>
                                <td>Stock System, Stok Sistem, On Hand, Qty System, Stock</td>
                            </tr>
                            <tr>
                                <td><code>harga</code></td>
                                <td>Harga, Price, Harga Satuan, COGS <span class="text-muted">(opsional, default 0)</span></td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="alert alert-info small mb-0 py-2">
                        <i class="ri-lightbulb-line me-1"></i>
                        <b>Catatan:</b> Urutan <code>no_urut</code> dipakai untuk menyamakan daftar task di aplikasi dengan count sheet hardcopy manual.
                    </div>
                </div>
            </div>
        </div>

        <!-- Area Upload & Paste Excel -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white border-bottom pt-3 pb-0">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="mb-0 fw-bold text-dark"><i class="ri-upload-cloud-2-line text-primary me-2"></i>Input Data On-Hand</h6>
                    </div>
                    <ul class="nav nav-tabs card-header-tabs" id="uploadModeTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active small fw-semibold" id="tab-file-btn" data-bs-toggle="tab" data-bs-target="#tab-file" type="button" role="tab">
                                <i class="ri-file-excel-2-line me-1 text-success"></i>Upload File (.xlsx / .csv)
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link small fw-semibold" id="tab-paste-btn" data-bs-toggle="tab" data-bs-target="#tab-paste" type="button" role="tab">
                                <i class="ri-clipboard-line me-1 text-primary"></i>Paste dari Excel (Ctrl+V)
                            </button>
                        </li>
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content">
                        <!-- Tab 1: Upload File -->
                        <div class="tab-pane fade show active" id="tab-file" role="tabpanel">
                            <div id="dropZone" class="border border-2 border-dashed rounded-3 p-4 text-center bg-light" style="cursor: pointer;">
                                <i class="ri-file-excel-2-line fs-1 text-success d-block mb-2"></i>
                                <p class="fw-semibold text-dark mb-1">Klik atau seret file Excel / CSV ke area ini</p>
                                <p class="small text-muted mb-3">Mendukung format .xlsx, .xls, .csv</p>
                                <input type="file" id="fileInput" accept=".xlsx,.xls,.csv" class="d-none">
                                <button type="button" id="btnSelectFile" class="btn btn-primary btn-sm">
                                    <i class="ri-folder-open-line me-1"></i>Pilih File
                                </button>
                            </div>

                            <div id="fileInfo" class="d-none align-items-center justify-content-between p-3 mt-3 bg-light border rounded-3">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="ri-file-excel-line fs-4 text-success"></i>
                                    <div>
                                        <div id="fileName" class="fw-semibold small text-dark">-</div>
                                        <div id="fileSize" class="text-muted" style="font-size: 0.75rem;">0 KB</div>
                                    </div>
                                </div>
                                <button type="button" id="btnRemoveFile" class="btn btn-outline-danger btn-sm">
                                    <i class="ri-close-line"></i> Ganti File
                                </button>
                            </div>
                        </div>

                        <!-- Tab 2: Paste Langsung dari Excel -->
                        <div class="tab-pane fade" id="tab-paste" role="tabpanel">
                            <div class="mb-2 d-flex justify-content-between align-items-center flex-wrap gap-1">
                                <label for="pasteInput" class="form-label small fw-semibold text-dark mb-0">
                                    Copy tabel di Excel (<code>Ctrl+C</code>), lalu Paste (<code>Ctrl+V</code>) di kotak bawah:
                                </label>
                                <button type="button" id="btnClearPaste" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.75rem;">
                                    <i class="ri-eraser-line me-1"></i>Bersihkan
                                </button>
                            </div>
                            <textarea id="pasteInput" rows="5" class="form-control font-monospace small" placeholder="Contoh copy-paste dari Excel (bisa dengan header atau langsung datanya):&#10;no_urut&#9;kode_produk&#9;stock_system&#9;harga&#10;1&#9;01-001B&#9;120&#9;54545&#10;2&#9;01-001BB&#9;48&#9;12500"></textarea>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <span class="text-muted" style="font-size: 0.75rem;">
                                    Mendukung copy-paste <b>dengan header</b> maupun <b>tanpa header</b> (urutan: <code>No Urut | Kode Produk | On-Hand | Harga</code> atau <code>Kode Produk | On-Hand | Harga</code>).
                                </span>
                                <button type="button" id="btnParsePaste" class="btn btn-outline-primary btn-sm flex-shrink-0 ms-2">
                                    <i class="ri-magic-line me-1"></i>Deteksi Data
                                </button>
                            </div>
                        </div>
                    </div>

                    <div id="uploadAlert" class="alert d-none mt-3 small mb-0"></div>

                    <div id="previewContainer" class="d-none mt-3">
                        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                            <div>
                                <span class="fw-semibold small text-dark">Preview Data (15 Baris Pertama)</span>
                                <span id="detectModeBadge" class="badge bg-info-subtle text-info border border-info-subtle ms-1"></span>
                            </div>
                            <span id="rowCountSummary" class="badge bg-primary-subtle text-primary border border-primary-subtle">0 baris</span>
                        </div>
                        <div class="table-responsive border rounded-2" style="max-height: 260px;">
                            <table class="table table-sm table-striped mb-0 small">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th>No Urut</th>
                                        <th>Kode Produk (SKU)</th>
                                        <th class="text-end">On-Hand</th>
                                        <th class="text-end">Harga</th>
                                    </tr>
                                </thead>
                                <tbody id="previewBody"></tbody>
                            </table>
                        </div>
                        <div class="mt-3 d-flex justify-content-end">
                            <button type="button" id="btnSubmitUpload" class="btn btn-success">
                                <i class="ri-save-line me-1"></i>Simpan ke sob_stock_snapshots
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Tabel Data Tersimpan -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-bold text-dark"><i class="ri-list-ordered text-primary me-2"></i>Daftar Produk On-Hand Tersimpan (Sesuai No. Urut)</h6>
            <span class="small text-muted">Menampilkan {{ $snapshots->firstItem() ?? 0 }} - {{ $snapshots->lastItem() ?? 0 }} dari {{ number_format($snapshots->total()) }} SKU</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="bg-light text-secondary text-uppercase fw-semibold">
                        <tr>
                            <th class="ps-4 py-3" style="width: 90px;">No Urut</th>
                            <th>Kode Produk (SKU)</th>
                            <th>Nama Produk (Master)</th>
                            <th class="text-center">Pack / UOM</th>
                            <th class="text-end">On-Hand Sistem</th>
                            <th class="text-end">Harga Satuan</th>
                            <th class="text-end pe-4">Total Nilai</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($snapshots as $snap)
                            <tr>
                                <td class="ps-4 fw-bold text-primary font-monospace">{{ $snap->no_urut }}</td>
                                <td class="fw-bold text-dark font-monospace">{{ $snap->product_id }}</td>
                                <td>{{ $snap->product->sku_name ?? '-' }}</td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border">
                                        {{ $snap->product->packname ?? '-' }} / {{ $snap->product->uom ?? 1 }}
                                    </span>
                                </td>
                                <td class="text-end fw-bold">{{ number_format($snap->system_qty) }}</td>
                                <td class="text-end font-monospace">Rp {{ number_format($snap->cogs_unit_price, 2, ',', '.') }}</td>
                                <td class="text-end pe-4 font-monospace fw-semibold">Rp {{ number_format($snap->system_qty * $snap->cogs_unit_price, 2, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="ri-inbox-line fs-2 d-block mb-2 text-secondary"></i>
                                    Belum ada data produk on-hand yang di-upload untuk sesi ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($snapshots->hasPages())
                <div class="p-3 border-top d-flex justify-content-end">
                    {{ $snapshots->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@if($session->status === 'DRAFT')
@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const dropZone = document.getElementById('dropZone');
    const fileInput = document.getElementById('fileInput');
    const btnSelectFile = document.getElementById('btnSelectFile');
    const fileInfo = document.getElementById('fileInfo');
    const fileName = document.getElementById('fileName');
    const fileSize = document.getElementById('fileSize');
    const btnRemoveFile = document.getElementById('btnRemoveFile');
    const uploadAlert = document.getElementById('uploadAlert');
    const previewContainer = document.getElementById('previewContainer');
    const previewBody = document.getElementById('previewBody');
    const rowCountSummary = document.getElementById('rowCountSummary');
    const detectModeBadge = document.getElementById('detectModeBadge');
    const btnSubmitUpload = document.getElementById('btnSubmitUpload');
    const pasteInput = document.getElementById('pasteInput');
    const btnParsePaste = document.getElementById('btnParsePaste');
    const btnClearPaste = document.getElementById('btnClearPaste');

    let parsedRecords = [];

    const headerMap = {
        no_urut: ['no_urut', 'no urut', 'urut', 'no', 'nomor', 'seq'],
        product_id: ['product_id', 'kode_produk', 'kode produk', 'id_product', 'id produk', 'id product', 'sku', 'sku_code', 'kode barang', 'kode_barang'],
        system_qty: ['stock_system', 'stok sistem', 'stok_sistem', 'system_qty', 'on_hand', 'on hand', 'onhand', 'stock', 'stok', 'qty_system', 'qty'],
        cogs_unit_price: ['harga', 'price', 'harga satuan', 'harga_satuan', 'cogs', 'cogs_unit_price', 'hpp']
    };

    btnSelectFile.addEventListener('click', (e) => {
        e.stopPropagation();
        fileInput.click();
    });
    dropZone.addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', handleFileSelect);

    dropZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropZone.classList.add('border-primary');
    });
    dropZone.addEventListener('dragleave', () => dropZone.classList.remove('border-primary'));
    dropZone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropZone.classList.remove('border-primary');
        if (e.dataTransfer.files.length > 0) {
            fileInput.files = e.dataTransfer.files;
            handleFileSelect();
        }
    });

    btnRemoveFile.addEventListener('click', () => resetState(true));

    // Reset preview saat berpindah tab agar tidak tertukar
    document.querySelectorAll('#uploadModeTabs button[data-bs-toggle="tab"]').forEach(tabBtn => {
        tabBtn.addEventListener('shown.bs.tab', () => {
            showAlert('', '');
            previewContainer.classList.add('d-none');
            previewBody.innerHTML = '';
            parsedRecords = [];
            if (tabBtn.id === 'tab-paste-btn' && pasteInput.value.trim() !== '') {
                parsePastedText(pasteInput.value);
            }
        });
    });

    pasteInput.addEventListener('paste', () => {
        setTimeout(() => parsePastedText(pasteInput.value), 20);
    });
    btnParsePaste.addEventListener('click', () => parsePastedText(pasteInput.value));
    btnClearPaste.addEventListener('click', () => {
        pasteInput.value = '';
        showAlert('', '');
        previewContainer.classList.add('d-none');
        previewBody.innerHTML = '';
        parsedRecords = [];
    });

    function showAlert(msg, type) {
        if (!msg) {
            uploadAlert.className = 'alert d-none mt-3 small mb-0';
            uploadAlert.innerHTML = '';
            return;
        }
        const cls = type === 'success' ? 'alert-success' : 'alert-danger';
        uploadAlert.className = `alert ${cls} mt-3 small mb-0`;
        uploadAlert.innerHTML = msg;
    }

    function resetState(clearInput) {
        if (clearInput) fileInput.value = '';
        dropZone.classList.remove('d-none');
        fileInfo.classList.add('d-none');
        fileInfo.classList.remove('d-flex');
        previewContainer.classList.add('d-none');
        previewBody.innerHTML = '';
        parsedRecords = [];
    }

    function parseNumberSafe(val) {
        if (typeof val === 'number') return val;
        if (val === null || val === undefined || val === '') return 0;
        let str = val.toString().trim();
        if (str.includes('.') && str.includes(',')) {
            str = str.lastIndexOf(',') > str.lastIndexOf('.')
                ? str.replace(/\./g, '').replace(',', '.')
                : str.replace(/,/g, '');
        } else if (str.includes(',')) {
            const parts = str.split(',');
            str = (parts.length > 2 || (parts.length === 2 && parts[1].length === 3))
                ? str.replace(/,/g, '')
                : str.replace(',', '.');
        } else if (str.includes('.')) {
            const parts = str.split('.');
            if (parts.length > 2 || (parts.length === 2 && parts[1].length === 3)) {
                str = str.replace(/\./g, '');
            }
        }
        str = str.replace(/[^0-9.-]/g, '');
        const num = parseFloat(str);
        return isNaN(num) ? 0 : num;
    }

    function isNumericLike(val) {
        if (typeof val === 'number') return true;
        if (val === null || val === undefined) return false;
        const s = val.toString().trim();
        if (s === '') return false;
        return /^[Rp\s.,0-9-]+$/i.test(s) && /\d/.test(s);
    }

    function mapHeaders(headers) {
        const indices = {};
        headers.forEach((h, idx) => {
            if (h === null || h === undefined) return;
            const norm = h.toString().toLowerCase().trim();
            for (const [key, aliases] of Object.entries(headerMap)) {
                if (aliases.includes(norm)) {
                    indices[key] = idx;
                    break;
                }
            }
        });
        return indices;
    }

    function escapeHtml(text) {
        const map = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'};
        return String(text ?? '').replace(/[&<>"']/g, m => map[m]);
    }

    function processRows(rows, allowHeaderless) {
        const cleanRows = rows.filter(r => Array.isArray(r) && r.some(c => c !== null && c !== undefined && String(c).trim() !== ''));
        if (cleanRows.length === 0) {
            throw new Error('Tidak ada data yang ditemukan.');
        }

        let indices = mapHeaders(cleanRows[0]);
        let startIdx = 1;
        let detectLabel = 'Header terdeteksi otomatis';

        if (indices.product_id === undefined || indices.system_qty === undefined) {
            if (!allowHeaderless) {
                if (indices.product_id === undefined) {
                    throw new Error("Kolom 'kode_produk' / 'product_id' / 'SKU' tidak ditemukan di header file.");
                }
                throw new Error("Kolom 'stock_system' / 'on_hand' tidak ditemukan di header file.");
            }

            // Fallback untuk Paste langsung tanpa baris header
            const firstRow = cleanRows[0];
            if (firstRow.length >= 4 && /^\d+$/.test(String(firstRow[0] ?? '').trim()) && isNumericLike(firstRow[2])) {
                indices = { no_urut: 0, product_id: 1, system_qty: 2, cogs_unit_price: 3 };
                startIdx = 0;
                detectLabel = 'Tanpa Header (Urut | SKU | On-Hand | Harga)';
            } else if (firstRow.length >= 2 && isNumericLike(firstRow[1])) {
                indices = { product_id: 0, system_qty: 1 };
                if (firstRow.length >= 3 && isNumericLike(firstRow[2])) {
                    indices.cogs_unit_price = 2;
                }
                startIdx = 0;
                detectLabel = 'Tanpa Header (SKU | On-Hand' + (indices.cogs_unit_price !== undefined ? ' | Harga' : '') + ')';
            } else {
                throw new Error("Format paste tidak dikenali. Sertakan baris header (kode_produk, stock_system) atau paste kolom berurutan: No Urut | Kode Produk | On-Hand | Harga.");
            }
        }

        const dataRows = cleanRows.slice(startIdx);
        if (dataRows.length === 0) {
            throw new Error('Header ditemukan, namun belum ada baris datanya.');
        }

        parsedRecords = [];
        previewBody.innerHTML = '';
        let seq = 1;

        dataRows.forEach((row) => {
            const pid = row[indices.product_id];
            const rawQty = row[indices.system_qty];
            if (pid === undefined || pid === null || String(pid).trim() === '' || rawQty === undefined || rawQty === null || String(rawQty).trim() === '') {
                return;
            }

            const rec = {
                no_urut: indices.no_urut !== undefined ? (parseInt(row[indices.no_urut]) || seq) : seq,
                product_id: pid.toString().trim(),
                system_qty: parseNumberSafe(rawQty),
                cogs_unit_price: indices.cogs_unit_price !== undefined ? parseNumberSafe(row[indices.cogs_unit_price]) : 0
            };

            parsedRecords.push(rec);
            if (parsedRecords.length <= 15) {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td class="font-monospace fw-bold">${rec.no_urut}</td>
                    <td class="font-monospace">${escapeHtml(rec.product_id)}</td>
                    <td class="text-end fw-bold">${rec.system_qty.toLocaleString('id-ID')}</td>
                    <td class="text-end">${rec.cogs_unit_price.toLocaleString('id-ID')}</td>
                `;
                previewBody.appendChild(tr);
            }
            seq++;
        });

        if (parsedRecords.length === 0) {
            throw new Error('Tidak ada baris valid yang ditemukan.');
        }

        detectModeBadge.textContent = detectLabel;
        rowCountSummary.textContent = `${parsedRecords.length} baris terdeteksi`;
        previewContainer.classList.remove('d-none');
    }

    function parsePastedText(rawText) {
        showAlert('', '');
        previewContainer.classList.add('d-none');
        previewBody.innerHTML = '';
        parsedRecords = [];

        const trimmed = (rawText || '').trim();
        if (!trimmed) {
            return;
        }

        try {
            const lines = trimmed.split(/\r?\n/).filter(l => l.trim() !== '');
            const delimiter = trimmed.includes('\t') ? '\t' : (trimmed.includes(';') ? ';' : ',');
            const rows = lines.map(line => line.split(delimiter).map(cell => cell.replace(/^"|"$/g, '').trim()));
            processRows(rows, true);
        } catch (err) {
            showAlert(err.message || 'Gagal membaca data yang di-paste.', 'error');
        }
    }

    function handleFileSelect() {
        const file = fileInput.files[0];
        if (!file) return;

        fileName.textContent = file.name;
        fileSize.textContent = `${(file.size / 1024).toFixed(1)} KB`;
        dropZone.classList.add('d-none');
        fileInfo.classList.remove('d-none');
        fileInfo.classList.add('d-flex');
        showAlert('', '');

        const reader = new FileReader();
        reader.onload = function (e) {
            try {
                const data = new Uint8Array(e.target.result);
                const workbook = XLSX.read(data, { type: 'array' });
                const worksheet = workbook.Sheets[workbook.SheetNames[0]];
                const rows = XLSX.utils.sheet_to_json(worksheet, { header: 1 });

                if (rows.length < 2) {
                    throw new Error('File kosong atau hanya berisi baris header.');
                }

                processRows(rows, false);
            } catch (err) {
                showAlert(err.message || 'Gagal membaca file Excel.', 'error');
                resetState(false);
            }
        };
        reader.readAsArrayBuffer(file);
    }

    btnSubmitUpload.addEventListener('click', function () {
        if (parsedRecords.length === 0) return;

        btnSubmitUpload.disabled = true;
        const origHtml = btnSubmitUpload.innerHTML;
        btnSubmitUpload.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...';
        showAlert('', '');

        fetch("{{ route('sob.sessions.upload.submit', $session->id) }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json'
            },
            body: JSON.stringify({ records: parsedRecords })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showAlert(data.message, 'success');
                setTimeout(() => window.location.reload(), 1200);
            } else if (data.missing_products && data.missing_products.length > 0) {
                let msg = `<strong>${escapeHtml(data.message)}</strong><ul class="mt-2 mb-0 ps-3" style="max-height:150px;overflow:auto;">`;
                data.missing_products.forEach(sku => {
                    msg += `<li class="font-monospace">${escapeHtml(sku)}</li>`;
                });
                msg += '</ul>';
                showAlert(msg, 'error');
                btnSubmitUpload.disabled = false;
                btnSubmitUpload.innerHTML = origHtml;
            } else {
                throw new Error(data.message || 'Gagal menyimpan data on-hand.');
            }
        })
        .catch(err => {
            showAlert(err.message || 'Terjadi kesalahan saat mengirim data.', 'error');
            btnSubmitUpload.disabled = false;
            btnSubmitUpload.innerHTML = origHtml;
        });
    });
});
</script>
@endpush
@endif

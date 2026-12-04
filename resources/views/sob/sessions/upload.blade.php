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
                        Mengunggah ulang saat status masih <b>DRAFT</b> akan mengganti data snapshot sesi ini.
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
                                <td><code>nama_produk</code></td>
                                <td>Nama Produk, SKU Name, Nama Barang <span class="text-muted">(opsional)</span></td>
                            </tr>
                            <tr>
                                <td><code>stock_system</code> <span class="text-danger">*</span></td>
                                <td>Stock System, Stok Sistem, On Hand, Qty System, Stock</td>
                            </tr>
                            <tr>
                                <td><code>harga</code></td>
                                <td>Harga, Price, Harga Satuan, COGS <span class="text-muted">(opsional)</span></td>
                            </tr>
                            <tr>
                                <td><code>uom</code></td>
                                <td>UOM, Isi, Konversi <span class="text-muted">(opsional, default 1)</span></td>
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

        <!-- Area Upload & Preview -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-bold text-dark"><i class="ri-upload-cloud-2-line text-primary me-2"></i>Upload Berkas Excel / CSV</h6>
                </div>
                <div class="card-body">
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

                    <div id="uploadAlert" class="alert d-none mt-3 small mb-0"></div>

                    <div id="previewContainer" class="d-none mt-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold small text-dark">Preview Data (10 Baris Pertama)</span>
                            <span id="rowCountSummary" class="badge bg-primary-subtle text-primary border border-primary-subtle">0 baris</span>
                        </div>
                        <div class="table-responsive border rounded-2" style="max-height: 260px;">
                            <table class="table table-sm table-striped mb-0 small">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th>No Urut</th>
                                        <th>Kode Produk</th>
                                        <th>Nama Produk</th>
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
                            <th>Nama Produk</th>
                            <th class="text-center">UOM</th>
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
                                <td>{{ $snap->product_name ?? ($snap->product->sku_name ?? '-') }}</td>
                                <td class="text-center">{{ $snap->uom ?: ($snap->product->uom ?? 1) }}</td>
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
    const btnSubmitUpload = document.getElementById('btnSubmitUpload');

    let parsedRecords = [];

    const headerMap = {
        no_urut: ['no_urut', 'no urut', 'urut', 'no', 'nomor', 'seq'],
        product_id: ['product_id', 'kode_produk', 'kode produk', 'id_product', 'id produk', 'id product', 'sku', 'sku_code', 'kode barang', 'kode_barang'],
        product_name: ['product_name', 'nama_produk', 'nama produk', 'sku_name', 'nama barang', 'nama_barang', 'deskripsi', 'description'],
        system_qty: ['stock_system', 'stok sistem', 'stok_sistem', 'system_qty', 'on_hand', 'on hand', 'onhand', 'stock', 'stok', 'qty_system', 'qty'],
        cogs_unit_price: ['harga', 'price', 'harga satuan', 'harga_satuan', 'cogs', 'cogs_unit_price', 'hpp'],
        uom: ['uom', 'isi', 'konversi']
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

                const indices = mapHeaders(rows[0]);
                if (indices.product_id === undefined) {
                    throw new Error("Kolom 'kode_produk' / 'product_id' / 'SKU' tidak ditemukan di header file.");
                }
                if (indices.system_qty === undefined) {
                    throw new Error("Kolom 'stock_system' / 'on_hand' tidak ditemukan di header file.");
                }

                parsedRecords = [];
                previewBody.innerHTML = '';
                let seq = 1;

                rows.slice(1).forEach((row) => {
                    if (!row || row.length === 0 || row.every(c => c === null || c === undefined || c === '')) return;
                    const pid = row[indices.product_id];
                    const rawQty = row[indices.system_qty];
                    if (!pid || rawQty === undefined || rawQty === null || rawQty === '') return;

                    const rec = {
                        no_urut: indices.no_urut !== undefined ? (parseInt(row[indices.no_urut]) || seq) : seq,
                        product_id: pid.toString().trim(),
                        product_name: indices.product_name !== undefined && row[indices.product_name] ? row[indices.product_name].toString().trim() : null,
                        system_qty: parseNumberSafe(rawQty),
                        cogs_unit_price: indices.cogs_unit_price !== undefined ? parseNumberSafe(row[indices.cogs_unit_price]) : 0,
                        uom: indices.uom !== undefined ? (parseInt(row[indices.uom]) || 1) : 1,
                    };

                    parsedRecords.push(rec);
                    if (parsedRecords.length <= 10) {
                        const tr = document.createElement('tr');
                        tr.innerHTML = `
                            <td class="font-monospace fw-bold">${rec.no_urut}</td>
                            <td class="font-monospace">${escapeHtml(rec.product_id)}</td>
                            <td>${escapeHtml(rec.product_name || '-')}</td>
                            <td class="text-end fw-bold">${rec.system_qty}</td>
                            <td class="text-end">${rec.cogs_unit_price.toLocaleString('id-ID')}</td>
                        `;
                        previewBody.appendChild(tr);
                    }
                    seq++;
                });

                if (parsedRecords.length === 0) {
                    throw new Error('Tidak ada baris valid yang ditemukan pada file.');
                }

                rowCountSummary.textContent = `${parsedRecords.length} baris terdeteksi`;
                previewContainer.classList.remove('d-none');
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

@extends('layouts.app')
@section('title', 'Rekonsiliasi Stok Cabang (SOB)')

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h4 class="mb-1 text-dark fw-bold"><i class="ri-file-chart-line text-primary me-2"></i>Rekonsiliasi Stok Cabang (SOB)</h4>
            <p class="text-muted mb-0 small">
                Perhitungan: <code>Fisik Bersih = Fisik Sisir - Faktor Pengurang + Faktor Penambah</code>, lalu dibandingkan dengan <code>On-Hand Sistem (ERP/EDRS)</code>.
            </p>
        </div>
        @if($activeSessionId)
            <div class="d-flex gap-2">
                <a href="{{ route('sob.adjustments.index', ['session_id' => $activeSessionId]) }}" class="btn btn-outline-warning text-dark btn-sm shadow-sm fw-semibold">
                    <i class="ri-scales-line me-1"></i>Kelola Pengurang / Penambah Fisik
                </a>
                <form action="{{ route('sob.reconciliations.generate', $activeSessionId) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm shadow-sm">
                        <i class="ri-calculator-line me-1"></i>Kompilasi Ulang Rekonsiliasi
                    </button>
                </form>
            </div>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="ri-checkbox-circle-line me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="ri-error-warning-line me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Ringkasan KPI -->
    <div class="row g-3 mb-4">
        <div class="col-md-2 col-6">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body py-3">
                    <div class="text-muted small fw-semibold">Total SKU</div>
                    <div class="fs-5 fw-bold text-dark">{{ number_format($summary->total_sku ?? 0) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body py-3">
                    <div class="text-muted small fw-semibold">Match</div>
                    <div class="fs-5 fw-bold text-success">{{ number_format($summary->total_match ?? 0) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body py-3">
                    <div class="text-muted small fw-semibold">Over (Lebih)</div>
                    <div class="fs-5 fw-bold text-primary">{{ number_format($summary->total_over ?? 0) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body py-3">
                    <div class="text-muted small fw-semibold">Short (Kurang)</div>
                    <div class="fs-5 fw-bold text-danger">{{ number_format($summary->total_short ?? 0) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body py-3">
                    <div class="text-muted small fw-semibold">Total Nilai Selisih Netto</div>
                    <div class="fs-5 fw-bold {{ ($summary->total_diff_value ?? 0) < 0 ? 'text-danger' : 'text-dark' }}">
                        Rp {{ number_format($summary->total_diff_value ?? 0, 2, ',', '.') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Sesi & Varian -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body p-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="fw-semibold small text-muted mb-1">Sesi Opname:</label>
                    <select name="session_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach($sessions as $s)
                            <option value="{{ $s->id }}" {{ $activeSessionId == $s->id ? 'selected' : '' }}>
                                {{ $s->session_code }} - {{ $s->session_name }} ({{ $s->branch_code }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="fw-semibold small text-muted mb-1">Status Varian:</label>
                    <select name="variance" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="MATCH" {{ $filterVariance === 'MATCH' ? 'selected' : '' }}>MATCH</option>
                        <option value="OVER" {{ $filterVariance === 'OVER' ? 'selected' : '' }}>OVER (Lebih)</option>
                        <option value="SHORT" {{ $filterVariance === 'SHORT' ? 'selected' : '' }}>SHORT (Kurang)</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="fw-semibold small text-muted mb-1">Cari SKU / Nama Barang:</label>
                    <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Ketik kode SKU atau nama barang...">
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary btn-sm w-100"><i class="ri-search-line"></i></button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="bg-light text-secondary text-uppercase fw-semibold">
                        <tr>
                            <th class="ps-4 py-3" style="width: 70px;">Urut</th>
                            <th>Kode SKU</th>
                            <th>Nama Barang</th>
                            <th class="text-center">Fisik Sisir</th>
                            <th class="text-center">Pengurang (-)</th>
                            <th class="text-center">Penambah (+)</th>
                            <th class="text-center">Fisik Bersih</th>
                            <th class="text-center">On-Hand Sistem</th>
                            <th class="text-center">Selisih Qty</th>
                            <th class="text-center">Varian</th>
                            <th class="text-end">Nilai Selisih (Rp)</th>
                            <th class="text-center">Approval</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($reconciliations as $rec)
                            @php
                                $itemAdjs = $adjustmentsByProduct[$rec->product_id] ?? collect();
                                $tooltipText = $itemAdjs->map(fn($a) => "{$a->category}" . ($a->doc_number ? " ({$a->doc_number})" : "") . ": " . ($a->effect === 'MINUS' ? '-' : '+') . $a->qty)->implode(' | ');
                            @endphp
                            <tr>
                                <td class="ps-4 font-monospace text-muted fw-semibold">
                                    {{ $rec->no_urut < 999999 ? $rec->no_urut : '-' }}
                                </td>
                                <td class="font-monospace fw-bold text-dark">{{ $rec->product_id }}</td>
                                <td>{{ $snapshotNames[$rec->product_id] ?? ($rec->product->sku_name ?? '-') }}</td>
                                <td class="text-center fw-semibold text-dark">{{ number_format($rec->raw_physical_qty) }}</td>
                                <td class="text-center font-monospace">
                                    @if($rec->minus_adjustment_qty > 0)
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle" title="{{ $tooltipText }}">
                                            -{{ number_format($rec->minus_adjustment_qty) }}
                                        </span>
                                    @else
                                        <span class="text-muted">0</span>
                                    @endif
                                </td>
                                <td class="text-center font-monospace">
                                    @if($rec->plus_adjustment_qty > 0)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle" title="{{ $tooltipText }}">
                                            +{{ number_format($rec->plus_adjustment_qty) }}
                                        </span>
                                    @else
                                        <span class="text-muted">0</span>
                                    @endif
                                </td>
                                <td class="text-center fw-bold text-primary">{{ number_format($rec->physical_qty) }}</td>
                                <td class="text-center fw-bold text-secondary">{{ number_format($rec->system_qty) }}</td>
                                <td class="text-center font-monospace fw-bold {{ $rec->diff_qty > 0 ? 'text-success' : ($rec->diff_qty < 0 ? 'text-danger' : '') }}">
                                    {{ $rec->diff_qty > 0 ? '+'.number_format($rec->diff_qty) : number_format($rec->diff_qty) }}
                                </td>
                                <td class="text-center">
                                    @if($rec->variance_status == 'MATCH')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">MATCH</span>
                                    @elseif($rec->variance_status == 'OVER')
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">OVER</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">SHORT</span>
                                    @endif
                                </td>
                                <td class="text-end font-monospace">
                                    Rp {{ number_format($rec->total_diff_value, 2, ',', '.') }}
                                </td>
                                <td class="text-center">
                                    @if($rec->status == 'APPROVED')
                                        <span class="badge bg-success text-white">APPROVED</span>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle">DRAFT</span>
                                    @endif
                                </td>
                                <td class="text-end pe-4">
                                    @if($rec->status != 'APPROVED')
                                        <form action="{{ route('sob.reconciliations.approve', $rec->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-success btn-sm" onclick="return confirm('Setujui rekonsiliasi item ini?')">
                                                <i class="ri-check-line"></i> Approve
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-muted" style="font-size: 0.75rem;">Disetujui {{ $rec->approver->name ?? '' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13" class="text-center py-5 text-muted">
                                    <i class="ri-calculator-line fs-2 d-block mb-2 text-secondary"></i>
                                    Belum ada data rekonsiliasi. Pastikan sudah upload data On-Hand (Snapshot) lalu klik tombol <b>Kompilasi Ulang Rekonsiliasi</b>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($reconciliations->hasPages())
                <div class="p-3 border-top d-flex justify-content-end">
                    {{ $reconciliations->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

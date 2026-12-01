@extends('layout.app')

@push('style')
    <style>
        .report-card-stat {
            border-radius: 16px;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .report-card-stat:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.05) !important;
        }

        .table-report th {
            background-color: #F8FAFC;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 12px 14px;
            border-bottom: 2px solid #E2E8F0;
        }

        .table-report td {
            font-size: 13px;
            padding: 12px 14px;
            vertical-align: middle;
        }

        .badge-status-returned {
            background-color: #DCFCE7;
            color: #166534;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .badge-status-borrowed {
            background-color: #FEF3C7;
            color: #92400E;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .badge-status-overdue {
            background-color: #FEE2E2;
            color: #991B1B;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
    </style>
@endpush

@section('content')
<div class="container-fluid p-4">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 pb-3 mb-4 border-bottom">
        <div>
            <h1 class="h4 fw-bold text-dark mb-1">Rekapitulasi Peminjaman Laptop</h1>
            <p class="text-muted small mb-0">Laporan peminjaman reguler, ujian, dan booking laboratorium PPLG</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <!-- Tombol Export Excel -->
            <a href="{{ route('laporan.export.excel', ['bulan' => $month, 'tahun' => $year, 'kategori' => $category]) }}"
               class="btn btn-success d-flex align-items-center gap-2 px-3 py-2 rounded-3 shadow-sm fw-semibold"
               style="background-color: #16A34A; border: none;">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="8" y1="13" x2="16" y2="13"></line>
                    <line x1="8" y1="17" x2="16" y2="17"></line>
                    <polyline points="10 9 9 9 8 9"></polyline>
                </svg>
                <span>Export Excel</span>
            </a>

            <!-- Tombol Cetak / PDF -->
            <a href="{{ route('laporan.export.pdf', ['bulan' => $month, 'tahun' => $year, 'kategori' => $category]) }}"
               target="_blank"
               class="btn btn-danger d-flex align-items-center gap-2 px-3 py-2 rounded-3 shadow-sm fw-semibold"
               style="background-color: #DC2626; border: none;">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="6 9 6 2 18 2 18 9"></polyline>
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                    <rect x="6" y="14" width="12" height="8"></rect>
                </svg>
                <span>Cetak / Simpan PDF</span>
            </a>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
        <form action="{{ route('laporan.index') }}" method="GET" class="row g-3 align-items-end">
            <!-- Filter Bulan -->
            <div class="col-md-3 col-sm-6">
                <label class="form-label text-muted small fw-semibold mb-1">Pilih Bulan</label>
                <select name="bulan" class="form-select form-select-sm rounded-3 py-2">
                    @foreach ($monthNames as $num => $name)
                        <option value="{{ $num }}" {{ $month == $num ? 'selected' : '' }}>
                            {{ $name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Tahun -->
            <div class="col-md-3 col-sm-6">
                <label class="form-label text-muted small fw-semibold mb-1">Pilih Tahun</label>
                <select name="tahun" class="form-select form-select-sm rounded-3 py-2">
                    @for ($y = date('Y') + 1; $y >= 2024; $y--)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>
                            {{ $y }}
                        </option>
                    @endfor
                </select>
            </div>

            <!-- Filter Kategori -->
            <div class="col-md-3 col-sm-6">
                <label class="form-label text-muted small fw-semibold mb-1">Kategori Transaksi</label>
                <select name="kategori" class="form-select form-select-sm rounded-3 py-2">
                    <option value="semua" {{ $category == 'semua' ? 'selected' : '' }}>Semua (Reguler, Ujian & Booking)</option>
                    <option value="reguler" {{ $category == 'reguler' ? 'selected' : '' }}>Hanya Reguler</option>
                    <option value="ujian" {{ $category == 'ujian' ? 'selected' : '' }}>Hanya Mode Ujian</option>
                    <option value="booking" {{ $category == 'booking' ? 'selected' : '' }}>Hanya Booking</option>
                </select>
            </div>

            <!-- Tombol Filter -->
            <div class="col-md-3 col-sm-6 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm rounded-3 py-2 px-3 fw-semibold flex-grow-1" style="background-color: #2563EB;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="me-1">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                    </svg>
                    Tampilkan Rekap
                </button>
                <a href="{{ route('laporan.index') }}" class="btn btn-light btn-sm rounded-3 py-2 px-3 border" title="Reset Filter">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- KPI STATISTIC CARDS -->
    <div class="row g-3 mb-4">
        <!-- Total Transaksi -->
        <div class="col-md-2 col-sm-4">
            <div class="card border-0 shadow-sm p-3 report-card-stat bg-white h-100 border-start border-4 border-primary">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted fw-semibold">Total Peminjaman</small>
                        <h3 class="fw-bold text-dark mt-1 mb-0">{{ number_format($stats['total']) }}</h3>
                        <small class="text-muted" style="font-size: 11px; display: block; min-height: 26px;">Bulan {{ $monthNames[$month] ?? '' }} {{ $year }}</small>
                    </div>
                    <div class="p-3 rounded-circle bg-primary-subtle text-primary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect>
                            <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sudah Dikembalikan -->
        <div class="col-md-2 col-sm-4">
            <div class="card border-0 shadow-sm p-3 report-card-stat bg-white h-100 border-start border-4 border-success">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted fw-semibold">Sudah Dikembalikan</small>
                        <h3 class="fw-bold text-success mt-1 mb-0">{{ number_format($stats['returned']) }}</h3>
                        <small class="text-muted" style="font-size: 11px; display: block; min-height: 26px;">Transaksi selesai</small>
                    </div>
                    <div class="p-3 rounded-circle bg-success-subtle text-success">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                            <polyline points="22 4 12 14.01 9 11.01"></polyline>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sedang Dipinjam -->
        <div class="col-md-2 col-sm-4">
            <div class="card border-0 shadow-sm p-3 report-card-stat bg-white h-100 border-start border-4 border-warning">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted fw-semibold">Sedang Dipinjam</small>
                        <h3 class="fw-bold text-warning mt-1 mb-0">{{ number_format($stats['borrowed']) }}</h3>
                        <small class="text-muted" style="font-size: 11px; display: block; min-height: 26px;">Belum dikembalikan</small>
                    </div>
                    <div class="p-3 rounded-circle bg-warning-subtle text-warning">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- Terlambat / Overdue -->
        <div class="col-md-2 col-sm-4">
            <div class="card border-0 shadow-sm p-3 report-card-stat bg-white h-100 border-start border-4 border-danger">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted fw-semibold">Terlambat (Overdue)</small>
                        <h3 class="fw-bold text-danger mt-1 mb-0">{{ number_format($stats['overdue']) }}</h3>
                        <small class="text-muted" style="font-size: 11px; display: block; min-height: 26px;">Melebihi batas waktu</small>
                    </div>
                    <div class="p-3 rounded-circle bg-danger-subtle text-danger">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-sm-4">
            <div class="card border-0 shadow-sm p-3 report-card-stat bg-white h-100 border-start border-4 border-danger">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted fw-semibold">Kerusakan</small>
                        <h3 class="fw-bold text-danger mt-1 mb-0">{{ number_format($stats['damaged']) }}</h3>
                        <small class="text-muted" style="font-size: 11px; display: block; min-height: 26px;">Transaksi rusak / kurang baik</small>
                    </div>
                    <div class="p-3 rounded-circle bg-danger-subtle text-danger">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
                        </svg>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-sm-4">
            <div class="card border-0 shadow-sm p-3 report-card-stat bg-white h-100 border-start border-4 border-dark">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted fw-semibold">Kehilangan</small>
                        <h3 class="fw-bold text-dark mt-1 mb-0">{{ number_format($stats['lost']) }}</h3>
                        <small class="text-muted" style="font-size: 11px; display: block; min-height: 26px;">Transaksi dengan kehilangan</small>
                    </div>
                    <div class="p-3 rounded-circle bg-secondary-subtle text-secondary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TABEL PREVIEW DATA -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="fw-bold text-dark mb-0">
                Detail Transaksi: {{ $monthNames[$month] ?? '' }} {{ $year }}
                <span class="badge bg-secondary-subtle text-secondary ms-2 fw-normal">Total: {{ $loans->count() }} Data</span>
            </h6>
        </div>

        <div class="table-responsive">
            <table class="table table-hover table-report mb-0 w-100">
                <thead>
                    <tr>
                        <th style="width: 50px;" class="text-center">No</th>
                        <th>Kode & Jenis</th>
                        <th>Peminjam / Identitas</th>
                        <th>Laptop & No Seri</th>
                        <th>Waktu Pinjam</th>
                        <th>Waktu Kembali</th>
                        <th>Ruangan</th>
                        <th>PJ Peminjaman</th>
                        <th>PJ Pengembalian</th>
                        <th>Kondisi Kembali</th>
                        <th>Catatan Kerusakan / Kehilangan</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($loans as $index => $item)
                        <tr>
                            <td class="text-center text-muted">{{ $index + 1 }}</td>
                            <td>
                                <span class="fw-semibold text-dark d-block">{{ $item['code'] }}</span>
                                <span class="badge {{ $item['type'] === 'Reguler' ? 'bg-primary-subtle text-primary' : ($item['type'] === 'Ujian' ? 'bg-warning-subtle text-warning' : 'bg-info-subtle text-info-emphasis') }}" style="font-size: 10px;">
                                    {{ $item['type'] }}
                                </span>
                            </td>
                            <td>
                                <span class="fw-semibold text-dark d-block">{{ $item['borrower'] }}</span>
                                <small class="text-muted">{{ $item['identity'] }}</small>
                            </td>
                            <td>
                                <span class="fw-bold text-primary font-monospace d-block">{{ $item['laptop_sn'] }}</span>
                                <small class="text-muted">{{ $item['laptop_name'] }}</small>
                            </td>
                            <td>
                                <span class="text-dark">{{ $item['borrowed_at'] }}</span>
                            </td>
                            <td>
                                <span class="text-dark">{{ $item['returned_at'] }}</span>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $item['room'] }}</span>
                            </td>
                            <td>
                                <span class="text-dark small">{{ $item['borrow_responsible'] }}</span>
                            </td>
                            <td>
                                <span class="text-dark small">{{ $item['return_responsible'] }}</span>
                            </td>
                            <td>
                                <span class="badge {{ str_contains($item['return_condition'], 'hilang') || str_contains($item['return_condition'], 'rusak') ? 'bg-danger' : (str_contains($item['return_condition'], 'kurang_baik') ? 'bg-warning text-dark' : 'bg-success-subtle text-success') }}">
                                    {{ $item['return_condition'] }}
                                </span>
                            </td>
                            <td class="small">{{ $item['return_notes'] }}</td>
                            <td class="text-center">
                                @if (in_array($item['status'], ['dikembalikan', 'selesai', 'returned']))
                                    <span class="badge-status-returned">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                        Dikembalikan
                                    </span>
                                @elseif (in_array($item['status'], ['dipinjam', 'berlangsung', 'borrowed']))
                                    <span class="badge-status-borrowed">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                                        {{ $item['type'] === 'Ujian' ? 'Berlangsung' : 'Dipinjam' }}
                                    </span>
                                @elseif (in_array($item['status'], ['overdue', 'terlambat']))
                                    <span class="badge-status-overdue">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                                        Terlambat
                                    </span>
                                @else
                                    <span class="badge bg-secondary">{{ ucfirst($item['status']) }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="text-center py-5 text-muted">
                                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="mb-2 text-secondary opacity-50">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <line x1="9" y1="15" x2="15" y2="15"></line>
                                </svg>
                                <p class="mb-0 fw-semibold">Tidak ada transaksi peminjaman pada periode {{ $monthNames[$month] ?? '' }} {{ $year }}.</p>
                                <small class="text-secondary">Silakan ubah filter bulan atau tahun di atas.</small>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

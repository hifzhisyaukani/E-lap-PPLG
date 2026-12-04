@extends('layout.app')

@push('style')
    <style>
        .dashboard-stat-card {
            border: 0;
            border-radius: 16px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        }

        .dashboard-stat-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .dashboard-stat-value {
            font-size: 2rem;
            font-weight: 800;
            line-height: 1.1;
            color: #0f172a;
        }

        .dashboard-quick-card {
            border: 0;
            border-radius: 16px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
            text-decoration: none;
            color: inherit;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .dashboard-quick-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
            color: inherit;
        }

        .dashboard-quick-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .dashboard-table thead th {
            font-size: 12px;
            font-weight: 700;
            color: #64748b;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }

        .dashboard-table tbody td {
            vertical-align: middle;
            font-size: 14px;
        }

        .exam-mode-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            background: #fef3c7;
            color: #d97706;
            border: 1px solid #fde68a;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 700;
        }

        .exam-mode-dot {
            width: 8px;
            height: 8px;
            background: #d97706;
            border-radius: 50%;
        }
    </style>
@endpush

@section('content')
    <main class="container-fluid p-4">
        <!-- Header -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 pb-3 mb-4 border-bottom">
            <div>
                <h1 class="h4 fw-bold text-dark mb-1">Beranda Dashboard</h1>
                <p class="text-muted small mb-0">Overview real-time inventaris, transaksi laptop kejuruan, dan akses cepat ujian</p>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                @if (session('exam_mode'))
                    <span class="exam-mode-badge">
                        <span class="exam-mode-dot"></span>
                        Mode Ujian Aktif
                    </span>
                @endif
                <div class="d-flex align-items-center gap-2 px-3 py-2 bg-white border rounded-pill small text-dark">
                    <svg width="16" height="16" class="text-secondary" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="18" height="18" x="3" y="4" rx="2" ry="2" />
                        <line x1="16" x2="16" y1="2" y2="6" />
                        <line x1="8" x2="8" y1="2" y2="6" />
                        <line x1="3" x2="21" y1="10" y2="10" />
                    </svg>
                    <span id="current-date">Memuat tanggal...</span>
                </div>
            </div>
        </div>

        <!-- Stat Cards -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card dashboard-stat-card h-100">
                    <div class="card-body d-flex justify-content-between align-items-center gap-3">
                        <div>
                            <div class="text-muted small fw-semibold mb-1">Total Laptop</div>
                            <div class="dashboard-stat-value">{{ $stats['total_laptops'] }}</div>
                        </div>
                        <div class="dashboard-stat-icon" style="background:#eff6ff;color:#2563eb;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path
                                    d="M20 16V7a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v9m16 0H4m16 0 1.28 2.55a1 1 0 0 1-.9 1.45H3.62a1 1 0 0 1-.9-1.45L4 16" />
                            </svg>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card dashboard-stat-card h-100">
                    <div class="card-body d-flex justify-content-between align-items-center gap-3">
                        <div>
                            <div class="text-muted small fw-semibold mb-1">Tersedia</div>
                            <div class="dashboard-stat-value">{{ $stats['available_laptops'] }}</div>
                        </div>
                        <div class="dashboard-stat-icon" style="background:#dcfce7;color:#16a34a;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                                <polyline points="22 4 12 14.01 9 11.01" />
                            </svg>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card dashboard-stat-card h-100">
                    <div class="card-body d-flex justify-content-between align-items-center gap-3">
                        <div>
                            <div class="text-muted small fw-semibold mb-1">Dipinjam</div>
                            <div class="dashboard-stat-value">{{ $stats['borrowed_laptops'] + $stats['exam_laptops'] }}</div>
                        </div>
                        <div class="dashboard-stat-icon" style="background:#fef3c7;color:#d97706;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10" />
                                <polyline points="12 6 12 12 16 14" />
                            </svg>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card dashboard-stat-card h-100">
                    <div class="card-body d-flex justify-content-between align-items-center gap-3">
                        <div>
                            <div class="text-muted small fw-semibold mb-1">Total Siswa</div>
                            <div class="dashboard-stat-value">{{ $stats['total_students'] }}</div>
                        </div>
                        <div class="dashboard-stat-icon" style="background:#f5f3ff;color:#7c3aed;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                            </svg>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="row g-4">
            <!-- Quick Actions -->
            <div class="col-12 col-lg-4">
                <h2 class="h6 fw-bold text-dark mb-3">Menu Transaksi Cepat</h2>
                <div class="d-flex flex-column gap-3">
                    <a href="{{ session('exam_mode') ? route('ujian.peminjaman') : route('peminjaman') }}"
                        class="card dashboard-quick-card">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="dashboard-quick-icon" style="background:#2563eb;color:#fff;">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path
                                        d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H19a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1H6.5a2.5 2.5 0 0 1-2.5-2.5Z" />
                                    <path d="M12 11v6" />
                                    <path d="M9 14h6" />
                                </svg>
                            </div>
                            <div>
                                <div class="fw-bold text-dark">Peminjaman Laptop</div>
                                <div class="text-muted small">Pindai QR tag siswa untuk mencatatkan peminjaman baru</div>
                            </div>
                        </div>
                    </a>

                    <a href="{{ session('exam_mode') ? route('ujian.pengembalian') : route('pengembalian') }}"
                        class="card dashboard-quick-card">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="dashboard-quick-icon" style="background:#eff6ff;color:#2563eb;">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M9 14 4 9l5-5" />
                                    <path d="M4 9h10.5a5.5 5.5 0 0 1 5.5 5.5a5.5 5.5 0 0 1-5.5 5.5H11" />
                                </svg>
                            </div>
                            <div>
                                <div class="fw-bold text-dark">Pengembalian Laptop</div>
                                <div class="text-muted small">Catat pemulangan unit laptop dari siswa kembali ke lab</div>
                            </div>
                        </div>
                    </a>

                    <!-- Tombol Cepat ACC Booking -->
                    <a href="{{ route('booking.admin.index') }}"
                        class="card dashboard-quick-card border-warning-subtle">
                        <div class="card-body d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-3">
                                <div class="dashboard-quick-icon" style="background:#fef3c7;color:#d97706;">
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="4" y="5" width="16" height="16" rx="2" />
                                        <line x1="16" y1="3" x2="16" y2="7" />
                                        <line x1="8" y1="3" x2="8" y2="7" />
                                        <line x1="4" y1="11" x2="20" y2="11" />
                                        <path d="M9 16l2 2l4 -4" />
                                    </svg>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark">ACC Booking Siswa</div>
                                    <div class="text-muted small">Verifikasi persetujuan reservasi laptop</div>
                                </div>
                            </div>
                            @if (($stats['pending_reservations'] ?? 0) > 0)
                                <span class="badge bg-warning text-dark rounded-pill px-2 py-1">{{ $stats['pending_reservations'] }}</span>
                            @endif
                        </div>
                    </a>
                </div>
            </div>

            <!-- Recent Loans -->
            <div class="col-12 col-lg-8">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="h6 fw-bold text-dark mb-0">Peminjaman Terbaru</h2>
                            <a href="{{ route('riwayat') }}" class="small fw-semibold text-primary text-decoration-none">Lihat
                                Semua</a>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle dashboard-table mb-0">
                                <thead>
                                    <tr>
                                        <th>Siswa</th>
                                        <th>Kode Laptop</th>
                                        <th>Waktu</th>
                                        <th class="text-end">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($latestLoans as $loan)
                                        <tr>
                                            <td class="fw-semibold text-dark">{{ $loan->student?->name ?? '-' }}</td>
                                            <td class="fw-bold text-primary">{{ $loan->laptop?->serial_number ?? '-' }}</td>
                                            <td class="text-muted small">
                                                {{ $loan->borrowed_at?->translatedFormat('d M Y, H:i') ?? '-' }}
                                            </td>
                                            <td class="text-end">
                                                @if ($loan->status === 'dipinjam')
                                                    <span class="badge bg-warning-subtle text-warning fw-bold">Dipinjam</span>
                                                @else
                                                    <span class="badge bg-success-subtle text-success fw-bold">Dikembalikan</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-4">Belum ada peminjaman laptop.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if ($latestLoans->hasPages())
                            <div class="d-flex justify-content-center mt-3">
                                {{ $latestLoans->links('pagination::bootstrap-5') }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </main>
@endsection

@push('script')
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const today = new Date();
            const options = {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            };
            const formattedDate = today.toLocaleDateString('id-ID', options);

            const dateElement = document.getElementById("current-date");
            if (dateElement) {
                dateElement.textContent = formattedDate;
            }
        });
    </script>
@endpush
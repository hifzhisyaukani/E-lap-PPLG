@extends('layout.app')

@push('style')
    <style>
        html,
        body {
            overflow-x: hidden;
        }
    </style>
@endpush

@section('content')
    {{-- Perbaikan pada tag main: hapus max-width & margin auto, tambahkan width 100% --}}
    <main
        style="width: 100%; padding: 32px; display: flex; flex-direction: column; gap: 24px; font-family: 'Inter', system-ui, -apple-system, sans-serif; color: #0F172A; box-sizing: border-box;">

        <!-- Header Section -->
        <header
            style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 20px; border-bottom: 1px solid #E2E8F0;">
            <div>
                <h1 style="font-size: 24px; font-weight: 800; margin: 0; color: #0F172A; line-height: 1.2;">Beranda
                    Dashboard</h1>
                <p style="font-size: 14px; color: #64748B; margin: 4px 0 0 0;">Overview real-time inventaris, transaksi
                    laptop kejuruan, dan akses cepat ujian</p>
            </div>

            <!-- Widget Tanggal Otomatis -->
            <div
                style="display: flex; align-items: center; gap: 8px; padding: 8px 16px; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 9999px; font-size: 13px; font-weight: 500; color: #0F172A;">
                <svg style="width: 16px; height: 16px; color: #64748B;" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="18" height="18" x="3" y="4" rx="2" ry="2" />
                    <line x1="16" x2="16" y1="2" y2="6" />
                    <line x1="8" x2="8" y1="2" y2="6" />
                    <line x1="3" x2="21" y1="10" y2="10" />
                </svg>
                <span id="current-date">Memuat tanggal...</span>
            </div>
        </header>

        <!-- Banner Mode Ujian -->
        <div
            style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 16px; background-color: #FF8C00; color: #FFFFFF; border-radius: 10px; font-size: 13px; font-weight: 700; width: fit-content;">
            <svg style="width: 16px; height: 16px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round">
                <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" />
                <line x1="12" x2="12" y1="9" y2="13" />
                <line x1="12" x2="12.01" y1="17" y2="17" />
            </svg>
            <span>Mode Ujian Aktif</span>
        </div>

        <!-- Cards Grid Stat -->
        <section style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px;">
            <!-- Total Laptop -->
            <div
                style="padding: 20px; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 16px; box-shadow: 0px 4px 16px rgba(15, 23, 42, 0.02); display: flex; flex-direction: column; gap: 16px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 14px; font-weight: 600; color: #64748B;">Total Laptop</span>
                    <div
                        style="width: 36px; height: 36px; background-color: #EFF6FF; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #2563EB;">
                        <svg style="width: 20px; height: 20px;" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path
                                d="M20 16V7a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v9m16 0H4m16 0 1.28 2.55a1 1 0 0 1-.9 1.45H3.62a1 1 0 0 1-.9-1.45L4 16" />
                        </svg>
                    </div>
                </div>
                <span style="font-size: 32px; font-weight: 800; color: #0F172A;">40</span>
            </div>

            <!-- Tersedia -->
            <div
                style="padding: 20px; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 16px; box-shadow: 0px 4px 16px rgba(15, 23, 42, 0.02); display: flex; flex-direction: column; gap: 16px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 14px; font-weight: 600; color: #64748B;">Tersedia</span>
                    <div
                        style="width: 36px; height: 36px; background-color: #DCFCE7; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #16A34A;">
                        <svg style="width: 20px; height: 20px;" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                            <polyline points="22 4 12 14.01 9 11.01" />
                        </svg>
                    </div>
                </div>
                <span style="font-size: 32px; font-weight: 800; color: #0F172A;">28</span>
            </div>

            <!-- Dipinjam -->
            <div
                style="padding: 20px; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 16px; box-shadow: 0px 4px 16px rgba(15, 23, 42, 0.02); display: flex; flex-direction: column; gap: 16px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 14px; font-weight: 600; color: #64748B;">Dipinjam</span>
                    <div
                        style="width: 36px; height: 36px; background-color: #FEF3C7; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #D97706;">
                        <svg style="width: 20px; height: 20px;" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10" />
                            <polyline points="12 6 12 12 16 14" />
                        </svg>
                    </div>
                </div>
                <span style="font-size: 32px; font-weight: 800; color: #0F172A;">12</span>
            </div>

            <!-- Total Siswa -->
            <div
                style="padding: 20px; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 16px; box-shadow: 0px 4px 16px rgba(15, 23, 42, 0.02); display: flex; flex-direction: column; gap: 16px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 14px; font-weight: 600; color: #64748B;">Total Siswa</span>
                    <div
                        style="width: 36px; height: 36px; background-color: #F5F3FF; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #7C3AED;">
                        <svg style="width: 20px; height: 20px;" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                            <circle cx="9" cy="7" r="4" />
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                        </svg>
                    </div>
                </div>
                <span style="font-size: 32px; font-weight: 800; color: #0F172A;">156</span>
            </div>
        </section>

        <!-- Main Content Layout -->
        <section style="display: flex; gap: 24px;">
            <!-- Transaksi Cepat -->
            <div style="width: 380px; display: flex; flex-direction: column; gap: 16px; flex-shrink: 0;">
                <h2 style="font-size: 16px; font-weight: 700; margin: 0; color: #0F172A;">Menu Transaksi Cepat</h2>
                <a href="#"
                    style="padding: 20px; background-color: #2563EB; border-radius: 16px; box-shadow: 0px 6px 16px rgba(37, 99, 235, 0.15); display: flex; align-items: center; gap: 16px; text-decoration: none; color: #FFFFFF;">
                    <div
                        style="width: 48px; height: 48px; background-color: rgba(255, 255, 255, 0.2); border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg style="width: 24px; height: 24px; color: #FFFFFF;" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path
                                d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H19a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1H6.5a2.5 2.5 0 0 1-2.5-2.5Z" />
                            <path d="M12 11v6" />
                            <path d="M9 14h6" />
                        </svg>
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 16px; font-weight: 700;">Peminjaman Laptop</span>
                        <span style="font-size: 12px; color: rgba(255, 255, 255, 0.8); line-height: 1.4;">Pindai QR tag
                            siswa untuk mencatatkan peminjaman baru</span>
                    </div>
                </a>

                <a href="#"
                    style="padding: 20px; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 16px; box-shadow: 0px 4px 16px rgba(15, 23, 42, 0.02); display: flex; align-items: center; gap: 16px; text-decoration: none; color: #0F172A;">
                    <div
                        style="width: 48px; height: 48px; background-color: #EFF6FF; border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: #2563EB;">
                        <svg style="width: 24px; height: 24px;" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 14 4 9l5-5" />
                            <path d="M4 9h10.5a5.5 5.5 0 0 1 5.5 5.5a5.5 5.5 0 0 1-5.5 5.5H11" />
                        </svg>
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 16px; font-weight: 700;">Pengembalian Laptop</span>
                        <span style="font-size: 12px; color: #64748B; line-height: 1.4;">Catat pemulangan unit laptop dari
                            siswa kembali ke lab</span>
                    </div>
                </a>
            </div>

            <!-- Tabel Peminjaman -->
            <div
                style="flex-grow: 1; padding: 24px; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 16px; box-shadow: 0px 4px 16px rgba(15, 23, 42, 0.02); display: flex; flex-direction: column; gap: 16px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <h2 style="font-size: 16px; font-weight: 700; margin: 0; color: #0F172A;">Peminjaman Terbaru</h2>
                    <a href="#" style="font-size: 13px; font-weight: 600; color: #2563EB; text-decoration: none;">Lihat
                        Semua</a>
                </div>

                <div style="display: flex; flex-direction: column; width: 100%;">
                    <div
                        style="display: flex; padding: 10px 12px; background-color: #F8FAFC; border-radius: 8px; font-size: 12px; font-weight: 700; color: #64748B;">
                        <div style="flex: 2;">Siswa</div>
                        <div style="flex: 1.5;">Kode Laptop</div>
                        <div style="flex: 2;">Waktu</div>
                        <div style="flex: 1.5; text-align: right;">Status</div>
                    </div>

                    <div
                        style="display: flex; align-items: center; padding: 12px; border-bottom: 1px solid #E2E8F0; font-size: 14px;">
                        <div style="flex: 2; font-weight: 600; color: #0F172A;">Ahmad Rizky</div>
                        <div style="flex: 1.5; font-weight: 700; color: #2563EB;">LP-012</div>
                        <div style="flex: 2; color: #64748B; font-size: 13px;">Hari ini, 08:30</div>
                        <div style="flex: 1.5; display: flex; justify-content: flex-end;">
                            <span
                                style="padding: 4px 10px; background-color: #FEF3C7; color: #D97706; font-size: 11px; font-weight: 700; border-radius: 6px;">Dipinjam</span>
                        </div>
                    </div>

                    <div
                        style="display: flex; align-items: center; padding: 12px; border-bottom: 1px solid #E2E8F0; font-size: 14px;">
                        <div style="flex: 2; font-weight: 600; color: #0F172A;">Siti Nurhaliza</div>
                        <div style="flex: 1.5; font-weight: 700; color: #2563EB;">LP-007</div>
                        <div style="flex: 2; color: #64748B; font-size: 13px;">Hari ini, 07:15</div>
                        <div style="flex: 1.5; display: flex; justify-content: flex-end;">
                            <span
                                style="padding: 4px 10px; background-color: #DCFCE7; color: #16A34A; font-size: 11px; font-weight: 700; border-radius: 6px;">Dikembalikan</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
@endsection

{{-- Pindahkan script ke stack script bawaan Blade --}}
@push('script')
    <script>
        document.addEventListener("DOMContentLoaded", function () {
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
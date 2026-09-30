@extends('layout.app')

@push('style')
    <style>
        /* General Style */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Inter', sans-serif;
        }

        body {
            background-color: #f1f5f9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 32px 16px;
        }

        /* Card Container */
        .card-container {
            width: 100%;
            max-width: 1200px;
            background-color: #ffffff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            padding: 24px;
            box-shadow: 0px 4px 16px rgba(15, 23, 42, 0.02);
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 20px;
            border-bottom: 1px solid #e2e8f0;
        }

        .header-title h1 {
            font-size: 24px;
            font-weight: 800;
            color: #0f172a;
        }

        .header-title p {
            font-size: 14px;
            color: #64748b;
            margin-top: 4px;
        }

        .date-badge {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 500;
            color: #0f172a;
        }

        .date-badge .dot {
            width: 10px;
            height: 10px;
            background-color: #64748b;
            border-radius: 50%;
        }

        /* Filter & Search */
        .filter-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
        }

        .filter-buttons {
            display: flex;
            gap: 8px;
        }

        .btn-filter {
            padding: 8px 16px;
            border-radius: 20px;
            border: 1px solid #e2e8f0;
            background-color: #ffffff;
            color: #0f172a;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-filter:hover {
            background-color: #f8fafc;
        }

        .btn-filter.active {
            background-color: #2563eb;
            color: #ffffff;
            border-color: #2563eb;
            font-weight: 700;
        }

        .search-box {
            position: relative;
            width: 240px;
        }

        .search-box input {
            width: 100%;
            padding: 8px 12px 8px 36px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            font-size: 13px;
            color: #0f172a;
            outline: none;
        }

        .search-box input::placeholder {
            color: #64748b;
        }

        .search-icon {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            width: 16px;
            height: 16px;
            stroke: #868686;
        }

        /* Table Style */
        .table-wrapper {
            overflow-x: auto;
        }

        .transaction-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 13px;
        }

        .transaction-table th {
            background-color: #f8fafc;
            color: #64748b;
            font-size: 12px;
            font-weight: 700;
            padding: 12px;
        }

        .transaction-table th:first-child {
            border-top-left-radius: 8px;
            border-bottom-left-radius: 8px;
        }

        .transaction-table th:last-child {
            border-top-right-radius: 8px;
            border-bottom-right-radius: 8px;
        }

        .transaction-table td {
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
            color: #0f172a;
        }

        /* Badges & Colors */
        .badge {
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 10px;
            font-weight: 700;
            display: inline-block;
        }

        .badge-warning {
            background-color: #fef3c7;
            color: #d97706;
        }

        .badge-success {
            background-color: #dcfce7;
            color: #16a34a;
        }

        .badge-info {
            background-color: #dbeafe;
            color: #2563eb;
        }

        /* Helpers */
        .text-muted {
            color: #64748b;
        }

        .text-primary {
            color: #2563eb;
        }

        .text-dark {
            color: #0f172a;
        }

        .font-bold {
            font-weight: 700;
        }

        .font-semibold {
            font-weight: 600;
        }

        .text-lg {
            font-size: 14px;
        }

        .text-right {
            text-align: right;
        }

        /* Footer & Pagination */
        .footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
        }

        .pagination {
            display: flex;
            gap: 8px;
        }

        .btn-page {
            padding: 6px 12px;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
            background-color: #ffffff;
            color: #0f172a;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-page.active {
            background-color: #2563eb;
            color: #ffffff;
            border-color: #2563eb;
        }
    </style>
@endpush
@section('content')

    <body>

        <div class="card-container">

            <!-- Header -->
            <div class="header">
                <div class="header-title">
                    <h1>Riwayat Transaksi Laptop</h1>
                    <p>Catatan transaksi reguler, ujian, dan maintenance laptop</p>
                </div>
                <div class="bg-white border px-3 py-2 rounded-pill shadow-sm d-flex align-items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="#64748B"
                        class="bi bi-calendar-event" viewBox="0 0 16 16">
                        <path d="M11 6.5a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-1a.5.5 0 0 1-.5-.5z" />
                        <path
                            d="M3.5 0a.5.5 0 0 1 .5.5V1h8V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5a.5.5 0 0 1 .5-.5M1 4v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V4z" />
                    </svg><span class="text-dark fs-7 fw-medium" id="current-date">Memuat tanggal...</span>
                </div>
            </div>

            <!-- Filter & Search Bar -->
            <div class="filter-section">
                <div class="filter-buttons">
                    <button class="btn-filter active">Semua Transaksi</button>
                    <button class="btn-filter">Reguler</button>
                    <button class="btn-filter">Ujian</button>
                    <button class="btn-filter">Maintenance</button>
                </div>

                <div class="search-box">
                    <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="text" placeholder="Cari NIS, nama, atau kode laptop">
                </div>
            </div>

            <!-- Table Section -->
            <div class="table-wrapper">
                <table class="transaction-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Jenis Transaksi</th>
                            <th>Siswa / Kelas</th>
                            <th>Laptop</th>
                            <th>Tanggal</th>
                            <th>Penanggung Jawab</th>
                            <th>Ruang</th>
                            <th class="text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Row 1 -->
                        <tr>
                            <td class="text-muted">1</td>
                            <td class="text-primary font-bold">Reguler</td>
                            <td class="font-semibold text-dark text-lg">Ahmad Rizky</td>
                            <td class="text-primary font-bold">LP-012</td>
                            <td>Rab, 6 Ags 2026 • 07:30</td>
                            <td>Pak Ahmad (serah) • Ibu Lestari (terima)</td>
                            <td>Lab 1</td>
                            <td class="text-right">
                                <span class="badge badge-warning">DIPINJAM</span>
                            </td>
                        </tr>

                        <!-- Row 2 -->
                        <tr>
                            <td class="text-muted">2</td>
                            <td class="text-primary font-bold">Ujian</td>
                            <td>12 laptop • Kelas XII MIPA 1</td>
                            <td class="text-primary font-bold">LP-007 - LP-018</td>
                            <td>Rab, 6 Ags 2026 • 07:15</td>
                            <td>Pak Ahmad (serah) • Ibu Lestari (terima)</td>
                            <td>Aula 2</td>
                            <td class="text-right">
                                <span class="badge badge-success">SELESAI</span>
                            </td>
                        </tr>

                        <!-- Row 3 -->
                        <tr>
                            <td class="text-muted">3</td>
                            <td class="text-primary font-bold">Reguler</td>
                            <td class="font-semibold text-dark text-lg">Ihsan mubina</td>
                            <td class="text-primary font-bold">LP-023</td>
                            <td>Sel, 5 Ags 2026 • 10:00</td>
                            <td>Ibu Lestari (serah) • Pak Ahmad (terima)</td>
                            <td>Lab 3</td>
                            <td class="text-right">
                                <span class="badge badge-success">SELESAI</span>
                            </td>
                        </tr>

                        <!-- Row 4 -->
                        <tr>
                            <td class="text-muted">4</td>
                            <td class="text-primary font-bold">Reguler</td>
                            <td class="font-semibold text-dark text-lg">Yazid diansyah</td>
                            <td class="text-primary font-bold">LP-002</td>
                            <td>Sel, 5 Ags 2026 • 09:45</td>
                            <td>Pak Ahmad (serah) • Ibu Lestari (terima)</td>
                            <td>Lab 1</td>
                            <td class="text-right">
                                <span class="badge badge-warning">DIPINJAM</span>
                            </td>
                        </tr>

                        <!-- Row 5 -->
                        <tr>
                            <td class="text-muted">5</td>
                            <td class="text-primary font-bold">Ujian</td>
                            <td>8 laptop • Kelas XI IPS 2</td>
                            <td class="text-primary font-bold">LP-015 - LP-022</td>
                            <td>Sen, 4 Ags 2026 • 07:30</td>
                            <td>Ibu Lestari (serah) • Pak Ahmad (terima)</td>
                            <td>Aula 1</td>
                            <td class="text-right">
                                <span class="badge badge-success">SELESAI</span>
                            </td>
                        </tr>

                        <!-- Row 6 -->
                        <tr>
                            <td class="text-muted">6</td>
                            <td class="text-primary font-bold">Maintenance</td>
                            <td>3 laptop • Perawatan harian</td>
                            <td class="text-primary font-bold">LP-003 - LP-005</td>
                            <td>Sen, 4 Ags 2026 • 08:00</td>
                            <td>Pak Ahmad (serah) • Ibu Lestari (terima)</td>
                            <td>Gudang</td>
                            <td class="text-right">
                                <span class="badge badge-info">MAINTENANCE</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Footer Pagination -->
            <div class="footer">
                <div class="text-muted">Menampilkan 6 transaksi terbaru</div>
                <div class="pagination">
                    <button class="btn-page">Sebelumnya</button>
                    <button class="btn-page active">1</button>
                    <button class="btn-page">2</button>
                    <button class="btn-page">Selanjutnya</button>
                </div>
            </div>

        </div>

    </body>
@endsection

@push('script')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // TANGGAL OTOMATIS BAHASA INDONESIA
            const today = new Date();
            const options = {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            };
            document.getElementById('current-date').innerText = today.toLocaleDateString('id-ID', options);
        });
    </script>
@endpush
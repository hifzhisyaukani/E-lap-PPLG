<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekapitulasi Peminjaman Laptop - {{ $monthName }} {{ $year }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
        }

        body {
            background-color: #F1F5F9;
            margin: 0;
            padding: 20px;
            color: #1E293B;
            font-size: 11pt;
        }

        .document-wrapper {
            background: #FFFFFF;
            max-width: 1050px;
            margin: 0 auto;
            padding: 40px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            border-radius: 8px;
        }

        /* TOOLBAR (TIDAK IKUT TERCETAK) */
        .no-print-toolbar {
            max-width: 1050px;
            margin: 0 auto 20px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #FFFFFF;
            padding: 12px 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            border: none;
            transition: opacity 0.2s;
        }

        .btn-action:hover {
            opacity: 0.9;
        }

        .btn-print {
            background-color: #2563EB;
            color: #FFFFFF;
        }

        .btn-close-tab {
            background-color: #F1F5F9;
            color: #475569;
            border: 1px solid #CBD5E1;
        }

        /* KOP SURAT */
        .kop-surat {
            display: flex;
            align-items: center;
            gap: 20px;
            border-bottom: 3px double #000000;
            padding-bottom: 12px;
            margin-bottom: 24px;
        }

        .kop-logo {
            width: 80px;
            height: 80px;
            object-fit: contain;
        }

        .kop-text {
            flex-grow: 1;
            text-align: center;
        }

        .kop-instansi {
            font-size: 12pt;
            font-weight: 600;
            letter-spacing: 0.5px;
            margin: 0;
            text-transform: uppercase;
        }

        .kop-sekolah {
            font-size: 16pt;
            font-weight: 800;
            color: #1E3A8A;
            margin: 2px 0;
            letter-spacing: 1px;
        }

        .kop-jurusan {
            font-size: 11pt;
            font-weight: 700;
            color: #2563EB;
            margin: 2px 0;
            text-transform: uppercase;
        }

        .kop-alamat {
            font-size: 8.5pt;
            color: #64748B;
            margin: 4px 0 0 0;
            line-height: 1.3;
        }

        /* HEADER LAPORAN */
        .report-header {
            text-align: center;
            margin-bottom: 20px;
        }

        .report-title {
            font-size: 13pt;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0 0 4px 0;
            color: #0F172A;
        }

        .report-subtitle {
            font-size: 10pt;
            color: #475569;
            margin: 0;
        }

        /* RINGKASAN METRIK */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 12px;
            margin-bottom: 24px;
        }

        .summary-box {
            background-color: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 6px;
            padding: 10px 14px;
            text-align: center;
        }

        .summary-label {
            font-size: 8.5pt;
            font-weight: 600;
            color: #64748B;
            text-transform: uppercase;
        }

        .summary-value {
            font-size: 15pt;
            font-weight: 800;
            margin-top: 4px;
            color: #0F172A;
        }

        /* TABEL LAPORAN */
        .table-data {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.5pt;
            margin-bottom: 30px;
            table-layout: fixed;
        }

        .table-data th,
        .table-data td {
            border: 1px solid #CBD5E1;
            padding: 5px 6px;
            vertical-align: middle;
            word-break: break-word;
            overflow-wrap: break-word;
        }

        .table-data thead {
            display: table-header-group;
        }

        .table-data tr {
            page-break-inside: avoid;
        }

        .table-data th {
            background-color: #F1F5F9;
            font-weight: 700;
            color: #334155;
            text-transform: uppercase;
            font-size: 8.5pt;
        }

        .status-badge {
            font-weight: 700;
            font-size: 8pt;
            padding: 2px 6px;
            border-radius: 4px;
            display: inline-block;
        }

        .status-returned {
            color: #166534;
            background-color: #DCFCE7;
        }

        .status-borrowed {
            color: #92400E;
            background-color: #FEF3C7;
        }

        .status-overdue {
            color: #991B1B;
            background-color: #FEE2E2;
        }

        /* TANDA TANGAN */
        .signature-section {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
            page-break-inside: avoid;
        }

        .signature-box {
            width: 260px;
            text-align: center;
            font-size: 9.5pt;
        }

        .signature-space {
            height: 70px;
        }

        .signature-name {
            font-weight: 700;
            text-decoration: underline;
        }

        /* PRINT STYLES */
        @media print {
            body {
                background: #FFFFFF;
                padding: 0;
            }

            .document-wrapper {
                box-shadow: none;
                padding: 0;
                max-width: 100%;
            }

            .no-print-toolbar {
                display: none !important;
            }

            @page {
                size: A4 landscape;
                margin: 15mm 15mm 15mm 15mm;
            }
        }
    </style>
</head>
<body>

    <!-- FLOATING TOOLBAR -->
    <div class="no-print-toolbar">
        <div style="font-size: 13px; color: #475569;">
            Dokumen Siap Cetak &bull; <strong>Format Resmi Rekapitulasi</strong>
        </div>
        <div style="display: flex; gap: 8px;">
            <button class="btn-action btn-close-tab" onclick="window.close()">Tutup Halaman</button>
            <button class="btn-action btn-print" onclick="window.print()">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="6 9 6 2 18 2 18 9"></polyline>
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                    <rect x="6" y="14" width="12" height="8"></rect>
                </svg>
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <!-- WRAPPER CETAK DOKUMEN -->
    <div class="document-wrapper">
        <!-- KOP SURAT RESMI -->
        <div class="kop-surat">
            <div class="kop-text">
                <p class="kop-instansi">Yayasan Prawitama &bull; SMK Wikrama Bogor</p>
                <h1 class="kop-sekolah">SMK WIKRAMA BOGOR</h1>
                <p class="kop-jurusan">Laboratorium Pengembangan Perangkat Lunak dan Gim (PPLG)</p>
                <p class="kop-alamat">
                    Jl. Raya Wangun Kel. Sindangsari Kec. Bogor Timur Kota Bogor<br>
                    Telp/Fax: (0251) 8242411 | Website: www.smkwikrama.sch.id | Email: prohumas@smkwikrama.sch.id
                </p>
            </div>
        </div>

        <!-- JUDUL LAPORAN -->
        <div class="report-header">
            <h2 class="report-title">Laporan Rekapitulasi Peminjaman Laptop</h2>
            <p class="report-subtitle">
                Periode: <strong>Bulan {{ $monthName }} {{ $year }}</strong> &bull; Kategori: <strong>{{ ucfirst($category) }}</strong>
            </p>
        </div>

        <!-- RINGKASAN METRIK -->
        <div class="summary-grid">
            <div class="summary-box">
                <div class="summary-label">Total Transaksi</div>
                <div class="summary-value" style="color: #2563EB;">{{ number_format($stats['total']) }}</div>
            </div>
            <div class="summary-box">
                <div class="summary-label">Sudah Dikembalikan</div>
                <div class="summary-value" style="color: #16A34A;">{{ number_format($stats['returned']) }}</div>
            </div>
            <div class="summary-box">
                <div class="summary-label">Sedang Dipinjam</div>
                <div class="summary-value" style="color: #D97706;">{{ number_format($stats['borrowed']) }}</div>
            </div>
            <div class="summary-box">
                <div class="summary-label">Terlambat (Overdue)</div>
                <div class="summary-value" style="color: #DC2626;">{{ number_format($stats['overdue']) }}</div>
            </div>
            <div class="summary-box">
                <div class="summary-label">Kerusakan</div>
                <div class="summary-value" style="color: #DC2626;">{{ number_format($stats['damaged']) }}</div>
            </div>
            <div class="summary-box">
                <div class="summary-label">Kehilangan</div>
                <div class="summary-value" style="color: #334155;">{{ number_format($stats['lost']) }}</div>
            </div>
        </div>

        <!-- TABEL DATA -->
        <table class="table-data">
            <thead>
                <tr>
                    <th style="width: 3%; text-align: center;">No</th>
                    <th style="width: 7%; text-align: center;">Kode</th>
                    <th style="width: 5%;">Jenis</th>
                    <th style="width: 10%;">Nama Peminjam</th>
                    <th style="width: 8%;">NIS / Rombel</th>
                    <th style="width: 8%;">No. Seri Laptop</th>
                    <th style="width: 8%;">Nama Laptop</th>
                    <th style="width: 7%; text-align: center;">Tgl Pinjam</th>
                    <th style="width: 7%; text-align: center;">Tgl Kembali</th>
                    <th style="width: 5%; text-align: center;">Ruang</th>
                    <th style="width: 8%;">PJ Peminjaman</th>
                    <th style="width: 8%;">PJ Pengembalian</th>
                    <th style="width: 6%;">Kondisi Kembali</th>
                    <th style="width: 9%;">Catatan Kerusakan / Kehilangan</th>
                    <th style="width: 6%; text-align: center;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($loans as $index => $item)
                    <tr>
                        <td style="text-align: center;">{{ $index + 1 }}</td>
                        <td style="text-align: center; font-family: monospace; font-weight: 600;">{{ $item['code'] }}</td>
                        <td>{{ $item['type'] }}</td>
                        <td style="font-weight: 600;">{{ $item['borrower'] }}</td>
                        <td>{{ $item['identity'] }}</td>
                        <td style="font-family: monospace; font-weight: 600;">{{ $item['laptop_sn'] }}</td>
                        <td>{{ $item['laptop_name'] }}</td>
                        <td style="text-align: center;">{{ $item['borrowed_at'] }}</td>
                        <td style="text-align: center;">{{ $item['returned_at'] }}</td>
                        <td style="text-align: center;">{{ $item['room'] }}</td>
                        <td>{{ $item['borrow_responsible'] }}</td>
                        <td>{{ $item['return_responsible'] }}</td>
                        <td>{{ $item['return_condition'] }}</td>
                        <td>{{ $item['return_notes'] }}</td>
                        <td style="text-align: center;">
                            @if (in_array($item['status'], ['dikembalikan', 'selesai', 'returned']))
                                <span class="status-badge status-returned">Dikembalikan</span>
                            @elseif (in_array($item['status'], ['dipinjam', 'berlangsung', 'borrowed']))
                                <span class="status-badge status-borrowed">Dipinjam</span>
                            @elseif ($item['status'] === 'overdue')
                                <span class="status-badge status-overdue">Terlambat</span>
                            @else
                                <span class="status-badge">{{ ucfirst($item['status']) }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="15" style="text-align: center; padding: 24px; color: #64748B; font-style: italic;">
                            Tidak ada catatan transaksi peminjaman pada periode bulan {{ $monthName }} {{ $year }}.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- TANDA TANGAN RESMI -->
        <div class="signature-section">
            <div class="signature-box">
                <p>Mengetahui,<br><strong>Kepala Program Keahlian PPLG</strong></p>
                <div class="signature-space"></div>
                <p class="signature-name">( _________________________ )</p>
                <p style="margin: 0; font-size: 8pt; color: #64748B;">NIP. -</p>
            </div>

            <div class="signature-box">
                <p>Bogor, {{ date('d') }} {{ $monthName }} {{ $year }}<br><strong>Laboran Lab PPLG</strong></p>
                <div class="signature-space"></div>
                <p class="signature-name">( {{ Auth::user()->name ?? 'Laboran PPLG' }} )</p>
                <p style="margin: 0; font-size: 8pt; color: #64748B;">NIP / ID: {{ Auth::user()->id_user ?? '-' }}</p>
            </div>
        </div>
    </div>

</body>
</html>

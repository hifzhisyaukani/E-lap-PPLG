<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengajuan Berhasil - E-lap PPLG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', system-ui, sans-serif;
            background-color: #F8FAFC;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>
<body class="p-3">
    <div class="card border-0 shadow-sm rounded-4 p-5 text-center" style="max-width: 540px; width: 100%;">
        <div class="mb-3">
            <span class="badge bg-success-subtle text-success p-3 rounded-circle">
                <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M12.736 3.97a.733.733 0 0 1 1.047 0c.286.289.29.756.01 1.05L7.88 12.01a.733.733 0 0 1-1.065.02L3.217 8.384a.757.757 0 0 1 0-1.06.733.733 0 0 1 1.047 0l3.052 3.093 5.4-6.425a.247.247 0 0 1 .02-.022"/>
                </svg>
            </span>
        </div>
        <h2 class="fw-bold mb-2 text-dark">Pengajuan Booking Berhasil!</h2>
        <p class="text-muted small mb-4">
            Permintaan reservasi laptop kamu telah tersimpan ke dalam sistem E-lap PPLG. Saat ini status peminjaman adalah 
            <span class="badge bg-warning text-dark px-2 py-1">Menunggu Persetujuan</span> dari Guru / Petugas Laboratorium.
        </p>

        <div class="alert alert-info border-0 rounded-3 text-start small mb-4">
            <strong>Langkah Selanjutnya:</strong>
            <ul class="mb-0 ps-3 mt-1">
                <li>Guru pengampu atau laboran akan memeriksa ketersediaan unit dan menyetujui (ACC) pengajuanmu.</li>
                <li>Kamu bisa memantau status persetujuan kapan saja melalui menu Cek Status.</li>
                <li>Setelah di-ACC, unit laptop dapat diambil di ruang lab pada tanggal dan jam peminjaman.</li>
            </ul>
        </div>

        <div class="d-flex flex-column gap-2">
            <a href="{{ route('booking.status') }}" class="btn btn-primary fw-bold py-2 rounded-pill">
                Cek Status Booking Saya
            </a>
            <a href="{{ route('booking.create') }}" class="btn btn-outline-secondary py-2 rounded-pill">
                Kembali ke Formulir Booking
            </a>
        </div>
    </div>
</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Status Booking Laptop - E-lap PPLG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', system-ui, sans-serif;
            background-color: #F8FAFC;
            color: #0F172A;
        }
    </style>
</head>
<body class="py-5">
    <div class="container" style="max-width: 800px;">
        <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
            <div>
                <a href="{{ route('booking.create') }}" class="text-decoration-none">
                    <span class="badge bg-primary-subtle text-primary fw-bold mb-1">← Formulir Booking</span>
                </a>
                <h1 class="h3 fw-bold mb-1">Cek Status Pengajuan Booking</h1>
                <p class="text-muted small mb-0">Pantau apakah reservasi laptop kamu sudah di-ACC oleh Guru / Laboran</p>
            </div>
            <a href="{{ route('login') }}" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                Login Petugas
            </a>
        </div>

        <!-- Box Pencarian -->
        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
            <form action="{{ route('booking.status') }}" method="GET">
                <label for="keyword" class="form-label small fw-semibold">Masukkan NIS atau Nama Siswa:</label>
                <div class="input-group">
                    <input type="text" name="keyword" id="keyword" class="form-control" placeholder="Contoh: 12309876 atau Budi Santoso" value="{{ $keyword ?? '' }}" required>
                    <button class="btn btn-primary fw-bold px-4" type="submit">Cari Status</button>
                </div>
            </form>
        </div>

        <!-- Hasil Pencarian -->
        @if ($keyword)
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Hasil Pencarian: "{{ $keyword }}"</h6>
                <span class="text-muted small">Ditemukan {{ $reservations->count() }} pengajuan</span>
            </div>

            @forelse ($reservations as $r)
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-3">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h5 class="fw-bold text-dark mb-1">
                                {{ $r->name }}
                                @if ($r->borrower_type === 'guru')
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-6 fw-normal ms-1">Guru</span>
                                @endif
                            </h5>
                            <span class="text-muted small">
                                @if ($r->borrower_type === 'guru')
                                    Tenaga Pendidik / Guru
                                @else
                                    NIS: {{ $r->nis ?: '-' }} | Kelas: {{ $r->rombel ?: '-' }} | Rayon: {{ $r->rayon ?: '-' }}
                                @endif
                            </span>
                        </div>
                        <div>
                            @if ($r->status === 'menunggu')
                                <span class="badge bg-warning text-dark px-3 py-2 rounded-pill">Menunggu ACC</span>
                            @elseif ($r->status === 'disetujui')
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-3 py-2 rounded-pill">Disetujui (Siap Diambil)</span>
                            @elseif ($r->status === 'dipinjam')
                                <span class="badge bg-primary text-white px-3 py-2 rounded-pill">Sedang Digunakan</span>
                            @elseif (in_array($r->status, ['dikembalikan', 'selesai']))
                                <span class="badge bg-success text-white px-3 py-2 rounded-pill">Sudah Dikembalikan</span>
                            @elseif ($r->status === 'ditolak')
                                <span class="badge bg-danger text-white px-3 py-2 rounded-pill">Ditolak</span>
                            @else
                                <span class="badge bg-secondary px-3 py-2 rounded-pill">{{ ucfirst($r->status) }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="bg-light p-3 rounded-3 small mb-3">
                        <div class="row g-2">
                            <div class="col-sm-6">
                                <span class="text-muted">Tanggal Pakai:</span>
                                <strong class="d-block">{{ $r->booking_date->format('d-m-Y') }}</strong>
                            </div>
                            <div class="col-sm-6">
                                <span class="text-muted">Jam Pemakaian:</span>
                                <strong class="d-block">{{ substr($r->start_time, 0, 5) }} - {{ substr($r->end_time, 0, 5) }} WIB</strong>
                            </div>
                            <div class="col-sm-6">
                                <span class="text-muted">Ruangan / Lab:</span>
                                <strong class="d-block">{{ $r->room }}</strong>
                            </div>
                            <div class="col-sm-6">
                                <span class="text-muted">Tujuan:</span>
                                <strong class="d-block">{{ $r->purpose }}</strong>
                            </div>
                        </div>
                    </div>

                    <div class="small">
                        <span class="fw-semibold text-dark">Laptop yang diajukan ({{ $r->reservationLaptops->count() }} unit):</span>
                        <div class="d-flex flex-wrap gap-1 mt-1">
                            @foreach ($r->reservationLaptops as $rl)
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                                    {{ $rl->laptop?->serial_number }} - {{ $rl->laptop?->name }}
                                </span>
                            @endforeach
                        </div>
                    </div>

                    @if ($r->pickup_note && $r->status !== 'menunggu' && $r->status !== 'ditolak')
                        <div class="alert alert-info border-0 small mt-3 mb-0">
                            <span class="fw-bold">Jadwal / Catatan Pengambilan:</span> {{ $r->pickup_note }}
                        </div>
                    @endif

                    @if ($r->status === 'disetujui')
                        <div class="alert alert-success border-0 small mt-3 mb-0">
                            <div class="fw-bold mb-1">Pengajuan Telah Disetujui (ACC)</div>
                            <div>Disetujui oleh: <strong>{{ $r->approver?->name ?? 'Guru / Laboran' }}</strong> pada {{ $r->approved_at?->format('d M Y H:i') }}.</div>
                        </div>
                    @elseif ($r->status === 'dipinjam')
                        <div class="alert alert-primary border-0 small mt-3 mb-0">
                            <div class="fw-bold mb-1">Unit Sedang Digunakan</div>
                            <div>Diserahkan oleh Guru: <strong>{{ $r->handoverTeacher?->name ?? '-' }}</strong> pada {{ $r->handed_over_at?->format('d M Y H:i') }}.</div>
                            @if ($r->handover_notes)
                                <div class="text-muted mt-1">Catatan: {{ $r->handover_notes }}</div>
                            @endif
                            <div class="small mt-1 text-primary-emphasis">Harap kembalikan unit ke laboratorium tepat waktu setelah pemakaian.</div>
                        </div>
                    @elseif (in_array($r->status, ['dikembalikan', 'selesai']))
                        <div class="alert alert-secondary border-0 small mt-3 mb-0">
                            <div class="fw-bold text-success mb-1">Peminjaman Selesai (Unit Telah Dikembalikan)</div>
                            <div>Diterima kembali oleh Guru: <strong>{{ $r->returnTeacher?->name ?? ($r->handoverTeacher?->name ?? '-') }}</strong> pada {{ $r->returned_at?->format('d M Y H:i') ?? '-' }}.</div>
                            <div class="mt-1">
                                Kondisi saat dikembalikan:
                                <span class="badge {{ in_array($r->return_condition, ['rusak', 'hilang']) ? 'bg-danger' : ($r->return_condition === 'kurang_baik' ? 'bg-warning text-dark' : 'bg-success') }}">
                                    {{ ucfirst($r->return_condition ?? 'Baik') }}
                                </span>
                                @if ($r->return_notes)
                                    <span class="text-muted ms-2">Catatan: {{ $r->return_notes }}</span>
                                @endif
                            </div>
                        </div>
                    @elseif ($r->status === 'ditolak')
                        <div class="alert alert-danger border-0 small mt-3 mb-0">
                            <strong>Alasan Penolakan:</strong> {{ $r->rejection_reason ?: 'Tidak ada keterangan tambahan.' }}
                        </div>
                    @endif
                </div>
            @empty
                <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
                    Tidak ditemukan data booking dengan kata kunci tersebut. Pastikan NIS atau ejaan nama sudah benar.
                </div>
            @endforelse
        @endif
    </div>
</body>
</html>

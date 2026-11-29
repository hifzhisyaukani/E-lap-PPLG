@extends('layout.app')

@section('content')
<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
        <div>
            <h1 class="h3 fw-bold text-dark mb-1">Persetujuan (ACC) Booking Laptop</h1>
            <p class="text-muted small mb-0">Verifikasi dan setujui permintaan peminjaman laptop yang diajukan oleh murid maupun guru</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('booking.create') }}" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                Buka Form Booking Publik
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-3" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Tab Filter Status -->
    <div class="d-flex gap-2 mb-4 flex-wrap">
        <a href="{{ route('booking.admin.index', ['status' => 'semua']) }}" class="btn btn-sm rounded-pill {{ $statusFilter === 'semua' ? 'btn-primary' : 'btn-outline-secondary' }}">
            Semua ({{ $counts['semua'] }})
        </a>
        <a href="{{ route('booking.admin.index', ['status' => 'menunggu']) }}" class="btn btn-sm rounded-pill {{ $statusFilter === 'menunggu' ? 'btn-warning text-dark fw-bold' : 'btn-outline-warning text-dark' }}">
            Menunggu ACC ({{ $counts['menunggu'] }})
        </a>
        <a href="{{ route('booking.admin.index', ['status' => 'disetujui']) }}" class="btn btn-sm rounded-pill {{ $statusFilter === 'disetujui' ? 'btn-info text-dark fw-bold' : 'btn-outline-info text-dark' }}">
            Disetujui ({{ $counts['disetujui'] }})
        </a>
        <a href="{{ route('booking.admin.index', ['status' => 'dipinjam']) }}" class="btn btn-sm rounded-pill {{ $statusFilter === 'dipinjam' ? 'btn-primary fw-bold' : 'btn-outline-primary' }}">
            Sedang Dipinjam ({{ $counts['dipinjam'] }})
        </a>
        <a href="{{ route('booking.admin.index', ['status' => 'dikembalikan']) }}" class="btn btn-sm rounded-pill {{ $statusFilter === 'dikembalikan' ? 'btn-success fw-bold' : 'btn-outline-success' }}">
            Sudah Kembali ({{ $counts['dikembalikan'] }})
        </a>
        <a href="{{ route('booking.admin.index', ['status' => 'ditolak']) }}" class="btn btn-sm rounded-pill {{ $statusFilter === 'ditolak' ? 'btn-danger' : 'btn-outline-danger' }}">
            Ditolak ({{ $counts['ditolak'] }})
        </a>
    </div>

    <!-- Tabel Daftar Booking -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Peminjam</th>
                        <th>Jadwal Pemakaian</th>
                        <th>Ruangan & Tujuan</th>
                        <th>Unit Laptop</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Aksi / Verifikasi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reservations as $r)
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold text-dark">{{ $r->name }}</div>
                                <div class="small text-muted">
                                    @if ($r->borrower_type === 'guru')
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Guru</span>
                                        Tenaga Pendidik / Pengajar
                                    @else
                                        <span class="badge bg-light text-dark border">Murid</span>
                                        NIS: {{ $r->nis ?: '-' }} | Kelas: {{ $r->rombel ?: '-' }} | Rayon: {{ $r->rayon ?: '-' }}
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $r->booking_date->format('d M Y') }}</div>
                                <div class="small text-muted">{{ substr($r->start_time, 0, 5) }} - {{ substr($r->end_time, 0, 5) }} WIB</div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $r->room }}</div>
                                <div class="small text-muted text-truncate" style="max-width: 200px;">{{ $r->purpose }}</div>
                            </td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                                    {{ $r->reservationLaptops->count() }} Unit Laptop
                                </span>
                                <div class="small text-muted mt-1">
                                    @foreach ($r->reservationLaptops->take(2) as $rl)
                                        <span class="d-inline-block me-1">{{ $rl->laptop?->serial_number }}</span>
                                    @endforeach
                                    @if ($r->reservationLaptops->count() > 2)
                                        <span>+{{ $r->reservationLaptops->count() - 2 }} lainnya</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if ($r->status === 'menunggu')
                                    <span class="badge bg-warning text-dark px-3 py-2 rounded-pill">Menunggu ACC</span>
                                @elseif ($r->status === 'disetujui')
                                    <span class="badge bg-success px-3 py-2 rounded-pill">Disetujui</span>
                                    <div class="small text-muted mt-1" style="font-size: 11px;">Oleh: {{ $r->approver?->name ?? 'Admin' }}</div>
                                @elseif ($r->status === 'ditolak')
                                    <span class="badge bg-danger px-3 py-2 rounded-pill">Ditolak</span>
                                    @if ($r->rejection_reason)
                                        <div class="small text-danger mt-1" style="font-size: 11px;">"{{ $r->rejection_reason }}"</div>
                                    @endif
                                @else
                                    <span class="badge bg-secondary px-3 py-2 rounded-pill">{{ ucfirst($r->status) }}</span>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                @if ($r->status === 'menunggu')
                                    <div class="d-flex justify-content-end gap-2">
                                        <button type="button" class="btn btn-success btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#approveModal{{ $r->id_reservation }}">
                                            ACC
                                        </button>

                                        <!-- Tombol Tolak Modal -->
                                        <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#rejectModal{{ $r->id_reservation }}">
                                            Tolak
                                        </button>
                                    </div>

                                    <div class="modal fade" id="approveModal{{ $r->id_reservation }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content rounded-4 border-0 shadow">
                                                <form action="{{ route('booking.admin.approve', $r->id_reservation) }}" method="POST">
                                                    @csrf
                                                    <div class="modal-header border-0 pb-0">
                                                        <h5 class="modal-title fw-bold">Setujui Booking</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body text-start">
                                                        <p class="small text-muted">Tentukan informasi waktu pengambilan untuk {{ $r->name }}. Jika dikosongkan, jadwal booking akan digunakan.</p>
                                                        <label class="form-label small fw-semibold">Catatan / Jadwal Pengambilan</label>
                                                        <textarea name="pickup_note" class="form-control" rows="3" maxlength="1000" placeholder="Contoh: Laptop bisa diambil pukul 09.00 di Lab PPLG"></textarea>
                                                        <div class="form-text">Catatan ini akan tampil pada halaman Cek Status Pengajuan Booking.</div>
                                                    </div>
                                                    <div class="modal-footer border-0 pt-0">
                                                        <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                                                        <button type="submit" class="btn btn-success rounded-pill px-4">Setujui Booking</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Modal Tolak -->
                                    <div class="modal fade" id="rejectModal{{ $r->id_reservation }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content rounded-4 border-0 shadow">
                                                <form action="{{ route('booking.admin.reject', $r->id_reservation) }}" method="POST">
                                                    @csrf
                                                    <div class="modal-header border-0 pb-0">
                                                        <h5 class="modal-title fw-bold">Tolak Pengajuan Booking</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body text-start">
                                                        <p class="small text-muted mb-3">Berikan alasan mengapa permohonan booking oleh <strong>{{ $r->name }}</strong> ditolak:</p>
                                                        <div class="mb-3">
                                                            <label class="form-label small fw-semibold">Alasan Penolakan <span class="text-danger">*</span></label>
                                                            <textarea name="rejection_reason" class="form-control" rows="3" placeholder="Contoh: Unit laptop sedang dipersiapkan untuk ujian / Jadwal lab bentrok" required></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer border-0 pt-0">
                                                        <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                                                        <button type="submit" class="btn btn-danger rounded-pill px-4">Kirim Penolakan</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @elseif ($r->status === 'disetujui')
                                    <span class="small text-muted">Pindai QR pada halaman Peminjaman untuk mencatat pengambilan.</span>
                                @elseif ($r->status === 'dipinjam')
                                    <span class="small text-muted">Pindai QR pada halaman Pengembalian untuk mencatat unit.</span>
                                @elseif (in_array($r->status, ['dikembalikan', 'selesai']))
                                    <div class="small text-success fw-bold">Sudah dikembalikan</div>
                                    <div class="small text-muted" style="font-size: 11px;">
                                        Oleh Guru: {{ $r->returnTeacher?->name ?? '-' }}
                                    </div>
                                @else
                                    <span class="text-muted small">Selesai diverifikasi</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                Tidak ada data pengajuan booking pada kategori ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($reservations->hasPages())
            <div class="p-3 border-top">
                {{ $reservations->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

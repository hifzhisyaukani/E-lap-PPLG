@extends('layout.app')

@section('content')
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
            <div>
                <h1 class="h3 fw-bold text-dark mb-1">Persetujuan (ACC) Booking Laptop</h1>
                <p class="text-muted small mb-0">Verifikasi dan setujui permintaan peminjaman laptop yang diajukan oleh murid
                    maupun guru</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('booking.create') }}" target="_blank"
                    class="btn btn-outline-primary btn-sm rounded-pill px-3">
                    Buka Form Booking Publik
                </a>
            </div>
        </div>


        <!-- Tab Filter Status -->
        <div class="d-flex gap-2 mb-4 flex-wrap">
            <a href="{{ route('booking.admin.index', ['status' => 'semua']) }}"
                class="btn btn-sm rounded-pill {{ $statusFilter === 'semua' ? 'btn-primary' : 'btn-outline-secondary' }}">
                Semua ({{ $counts['semua'] }})
            </a>
            <a href="{{ route('booking.admin.index', ['status' => 'menunggu']) }}"
                class="btn btn-sm rounded-pill {{ $statusFilter === 'menunggu' ? 'btn-warning text-dark fw-bold' : 'btn-outline-warning text-dark' }}">
                Menunggu ACC ({{ $counts['menunggu'] }})
            </a>
            <a href="{{ route('booking.admin.index', ['status' => 'disetujui']) }}"
                class="btn btn-sm rounded-pill {{ $statusFilter === 'disetujui' ? 'btn-info text-dark fw-bold' : 'btn-outline-info text-dark' }}">
                Disetujui ({{ $counts['disetujui'] }})
            </a>
            <a href="{{ route('booking.admin.index', ['status' => 'dipinjam']) }}"
                class="btn btn-sm rounded-pill {{ $statusFilter === 'dipinjam' ? 'btn-primary fw-bold' : 'btn-outline-primary' }}">
                Sedang Dipinjam ({{ $counts['dipinjam'] }})
            </a>
            <a href="{{ route('booking.admin.index', ['status' => 'dikembalikan']) }}"
                class="btn btn-sm rounded-pill {{ $statusFilter === 'dikembalikan' ? 'btn-success fw-bold' : 'btn-outline-success' }}">
                Sudah Kembali ({{ $counts['dikembalikan'] }})
            </a>
            <a href="{{ route('booking.admin.index', ['status' => 'ditolak']) }}"
                class="btn btn-sm rounded-pill {{ $statusFilter === 'ditolak' ? 'btn-danger' : 'btn-outline-danger' }}">
                Ditolak ({{ $counts['ditolak'] }})
            </a>
        </div>

        <!-- Tabel Daftar Booking -->
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 w-100" id="table-booking">
                    <thead class="table-light">
                        <tr>
                            <th>Peminjam</th>
                            <th>Jadwal Pemakaian</th>
                            <th>Ruangan & Tujuan</th>
                            <th>Unit Laptop</th>
                            <th>Status</th>
                            <th class="text-end">Aksi / Verifikasi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
    <!-- Modal Setujui -->
    <div class="modal fade" id="approveModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <form id="formApproveBooking" action="" method="POST">
                    @csrf
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold">Setujui Booking</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body text-start">
                        <p class="small text-muted">Tentukan informasi waktu pengambilan untuk <strong
                                id="approveBorrowerName"></strong>. Jika dikosongkan, jadwal booking akan digunakan.</p>
                        <label class="form-label small fw-semibold">Catatan / Jadwal Pengambilan</label>
                        <textarea name="pickup_note" class="form-control" rows="3" maxlength="1000"
                            placeholder="Contoh: Laptop bisa diambil pukul 09.00 di Lab PPLG"></textarea>
                        <div class="form-text">Catatan ini akan tampil pada halaman Cek Status Pengajuan Booking.</div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-3"
                            data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success rounded-pill px-4">Setujui Booking</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Modal Tolak -->
    <div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <form id="formRejectBooking" action="" method="POST">
                    @csrf
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold">Tolak Pengajuan Booking</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body text-start">
                        <p class="small text-muted mb-3">Berikan alasan mengapa permohonan booking oleh <strong
                                id="rejectBorrowerName"></strong> ditolak:</p>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Alasan Penolakan <span
                                    class="text-danger">*</span></label>
                            <textarea name="rejection_reason" class="form-control" rows="3"
                                placeholder="Contoh: Unit laptop sedang dipersiapkan untuk ujian / Jadwal lab bentrok" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-3"
                            data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger rounded-pill px-4">Kirim Penolakan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Modal Serahkan Laptop (Pickup) -->
    <div class="modal fade" id="pickupModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <form id="pickupForm" action="" method="POST">
                    @csrf
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold">Serahkan Laptop</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-3">
                            Serahkan laptop booking atas nama <strong id="pickupBorrowerName"></strong>?
                        </p>

                        <div class="mb-2">
                            <label for="pickupTeacher" class="form-label fw-semibold">Diserahkan oleh (Guru)</label>
                            <select name="given_by" id="pickupTeacher" class="form-select" required>
                                <option value="">-- Pilih Guru --</option>
                                @foreach ($teachers as $teacher)
                                    <option value="{{ $teacher->id_teacher }}">{{ $teacher->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-3"
                            data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4">Serahkan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#table-booking').DataTable({
                processing: true,
                serverSide: true,
                ordering: false,
                ajax: '{{ route('booking.admin.index', ['status' => $statusFilter]) }}',
                columns: [{
                        data: 'borrower',
                        name: 'borrower'
                    },
                    {
                        data: 'schedule',
                        name: 'schedule',
                        searchable: false
                    },
                    {
                        data: 'room_purpose',
                        name: 'room_purpose'
                    },
                    {
                        data: 'laptops',
                        name: 'laptops',
                        searchable: false
                    },
                    {
                        data: 'status_badge',
                        name: 'status_badge',
                        searchable: false
                    },
                    {
                        data: 'action',
                        name: 'action',
                        searchable: false,
                        className: 'text-end'
                    },
                ]
            });
            $('body').on('click', '.btn-approve', function() {
                $('#formApproveBooking').attr('action', '/persetujuan-booking/' + $(this).data('id') +
                    '/approve');
                $('#approveBorrowerName').text($(this).data('name'));
            });
            $('body').on('click', '.btn-reject', function() {
                $('#formRejectBooking').attr('action', '/persetujuan-booking/' + $(this).data('id') +
                    '/reject');
                $('#rejectBorrowerName').text($(this).data('name'));
            });
        });

        $(document).on('click', '.btn-pickup', function() {
            const id = $(this).data('id');
            const name = $(this).data('name');
            $('#pickupBorrowerName').text(name);
            $('#pickupForm').attr('action', `/persetujuan-booking/${id}/pickup`);
        });
    </script>
@endpush

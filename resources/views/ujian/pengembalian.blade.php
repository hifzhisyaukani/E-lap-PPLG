@extends('layout.app')

@section('content')
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
            <div>
                <h1 class="h4 fw-bold text-dark mb-1">Pengembalian Laptop Ujian</h1>
                <p class="text-muted small mb-0">Kembalikan laptop satu per satu atau sekaligus secara massal untuk satu ruangan ujian.</p>
            </div>
            <span class="badge bg-warning text-dark rounded-pill px-3 py-2">Mode Ujian Aktif</span>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show rounded-3" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger rounded-3">
                <ul class="mb-0 small">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row g-4 mb-4">
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 p-4">
                    <div class="d-flex flex-column flex-sm-row justify-content-between gap-2 mb-2">
                        <h2 class="h6 fw-bold mb-0 align-self-center">Scan berdasarkan jenis kode</h2>
                        <div class="d-flex gap-2">
                            <button type="button" id="start-exam-return-nis-qr"
                                class="btn btn-outline-primary btn-sm fw-bold">Scan NIS</button>
                            <button type="button" id="start-exam-return-laptop-qr"
                                class="btn btn-outline-success btn-sm fw-bold">Scan Laptop</button>
                        </div>
                    </div>
                    <div id="exam-return-qr-reader" class="rounded-3 overflow-hidden d-none"></div>
                    <div class="input-group mt-3">
                        <input type="text" id="exam-return-identifier" class="form-control" placeholder="NIS siswa atau kode laptop">
                        <button type="button" id="find-exam-return" class="btn btn-primary fw-bold">Cari</button>
                    </div>
                    <div id="exam-return-message" class="small mt-2">Pilih Scan NIS atau Scan Laptop.</div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card border border-success shadow-sm rounded-4 p-4 d-none" id="exam-return-card">
                    <form action="{{ route('ujian.pengembalian.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="id_exam_laptop" id="return_exam_laptop_id">
                        <input type="hidden" name="id_reservation" id="return_reservation_id">
                        <h2 class="h6 fw-bold mb-3">Data Laptop Ujian Aktif</h2>
                        <div id="exam-booking-return-info" class="alert alert-success small d-none"></div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">Peminjam / Penanggung Jawab</span>
                            <span class="fw-bold" id="exam-return-borrower">-</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">Laptop / Kode</span>
                            <span class="fw-semibold text-end" id="exam-return-laptop">-</span>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-muted small">Ruang / Batas Kembali</span>
                            <span class="fw-semibold text-end" id="exam-return-room-due">-</span>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-5">
                                <label for="exam-return-condition" class="form-label small fw-semibold">Kondisi Unit</label>
                                <select name="condition" id="exam-return-condition" class="form-select" required>
                                    <option value="">Pilih kondisi</option>
                                    <option value="baik">Baik</option>
                                    <option value="kurang_baik">Kurang Baik</option>
                                    <option value="rusak">Rusak</option>
                                    <option value="hilang">Hilang</option>
                                </select>
                            </div>
                            <div class="col-md-7">
                                <label for="exam-return-teacher" class="form-label small fw-semibold">Guru Penerima</label>
                                <select name="returned_by_teacher_id" id="exam-return-teacher" class="form-select" required>
                                    <option value="">Pilih guru</option>
                                    @foreach ($teachers as $teacher)
                                        <option value="{{ $teacher->id_teacher }}">{{ $teacher->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="exam-return-notes" class="form-label small fw-semibold">Catatan Kerusakan / Kehilangan</label>
                                <textarea name="return_notes" id="exam-return-notes" class="form-control" rows="2" maxlength="1000"></textarea>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-success fw-bold w-100 mt-3">Konfirmasi Pengembalian</button>
                    </form>
                </div>
            </div>
        </div>

        @forelse ($examLoans as $examLoan)
            @php
                $unreturnedLaptops = $examLoan->examLaptops->where('returned', false);
                $bulkReturnLaptops = $unreturnedLaptops->whereNull('reservation_id');
                $unreturnedCount = $bulkReturnLaptops->count();
                $totalLaptops = $examLoan->examLaptops->whereNull('reservation_id')->count();
            @endphp
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-3 pb-3 border-bottom">
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h2 class="h5 fw-bold mb-0 text-dark">{{ $examLoan->room }}</h2>
                            <span class="badge bg-warning-subtle text-warning-emphasis">Sesi Ujian Berlangsung</span>
                        </div>
                        <p class="text-muted small mb-1">{{ $examLoan->description ?: 'Ujian Praktik / Produktif' }}</p>
                        <span class="badge bg-light text-dark border">
                            Tersisa {{ $unreturnedCount }} dari {{ $totalLaptops }} laptop
                        </span>
                    </div>

                    @if ($unreturnedCount > 0)
                        <!-- Tombol Kembalikan Semua Sekaligus (Massal) -->
                        <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#bulkReturnModal{{ $examLoan->id_exam_loan }}">
                            Kembalikan Semua Sekaligus ({{ $unreturnedCount }} Unit)
                        </button>

                        <!-- Modal Kembalikan Semua -->
                        <div class="modal fade" id="bulkReturnModal{{ $examLoan->id_exam_loan }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content rounded-4 border-0 shadow">
                                    <form action="{{ route('ujian.pengembalian.bulk') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="id_exam_loan" value="{{ $examLoan->id_exam_loan }}">
                                        <div class="modal-header border-0 pb-0">
                                            <h5 class="modal-title fw-bold">Pengembalian Massal - {{ $examLoan->room }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body text-start">
                                            <p class="small text-muted mb-3">
                                                Tindakan ini mengembalikan seluruh <strong>{{ $unreturnedCount }} unit non-booking</strong> yang tersisa. Unit booking tetap harus dikembalikan melalui pemindaian QR satu per satu.
                                            </p>
                                            <div class="mb-3">
                                                <label class="form-label small fw-semibold">Kondisi Fisik Keseluruhan Unit <span class="text-danger">*</span></label>
                                                <select name="condition" class="form-select" required>
                                                    <option value="baik" selected>Baik (Semua unit normal)</option>
                                                    <option value="kurang_baik">Kurang Baik</option>
                                                    <option value="rusak">Ada Kerusakan (Unit otomatis masuk Maintenance)</option>
                                                    <option value="hilang">Hilang (Unit otomatis masuk Maintenance)</option>
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-semibold">Guru Penanggung Jawab Pengembalian <span class="text-danger">*</span></label>
                                                <select name="returned_by_teacher_id" class="form-select" required>
                                                    <option value="">-- Pilih Guru Penerima --</option>
                                                    @foreach ($teachers as $teacher)
                                                        <option value="{{ $teacher->id_teacher }}">{{ $teacher->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-semibold">Catatan Kerusakan / Kehilangan</label>
                                                <textarea name="return_notes" class="form-control" rows="2" maxlength="1000"></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-0 pt-0">
                                            <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Kembalikan Semua Sekarang</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="table-responsive">
                    <table class="table align-middle table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Unit Laptop</th>
                                <th>Status Pengembalian</th>
                                <th class="text-end">Aksi Pengembalian Satuan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($examLoan->examLaptops as $examLaptop)
                                @if (! $examLaptop->returned)
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark">{{ $examLaptop->laptop?->serial_number }}</div>
                                            <div class="text-muted small">{{ $examLaptop->laptop?->name }}</div>
                                            @if ($examLaptop->reservation_id)
                                                <span class="badge bg-primary-subtle text-primary">Dari Booking</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge bg-warning-subtle text-warning-emphasis">Belum Kembali</span>
                                        </td>
                                        <td class="text-end">
                                            <form
                                                action="{{ route('ujian.pengembalian.store') }}"
                                                method="POST"
                                                class="d-flex justify-content-end align-items-center gap-2"
                                            >
                                                @csrf
                                                <input type="hidden" name="id_exam_laptop" value="{{ $examLaptop->id_exam_laptop }}">
                                                <select name="condition" class="form-select form-select-sm" style="width: 150px;" required>
                                                    <option value="baik">Kondisi: Baik</option>
                                                    <option value="kurang_baik">Kurang Baik</option>
                                                    <option value="rusak">Rusak</option>
                                                    <option value="hilang">Hilang</option>
                                                </select>
                                                <select name="returned_by_teacher_id" class="form-select form-select-sm" style="width: 180px;" required>
                                                    <option value="">Guru penerima</option>
                                                    @foreach ($teachers as $teacher)
                                                        <option value="{{ $teacher->id_teacher }}">{{ $teacher->name }}</option>
                                                    @endforeach
                                                </select>
                                                <input type="text" name="return_notes" class="form-control form-control-sm" style="width: 180px;" maxlength="1000" placeholder="Catatan kerusakan">
                                                <button type="submit" class="btn btn-outline-success btn-sm fw-bold rounded-pill px-3">
                                                    Kembalikan Satuan
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="alert alert-info rounded-3">Tidak ada sesi ujian yang sedang berlangsung saat ini.</div>
        @endforelse
    </div>
@endsection

@push('script')
    <script src="https://unpkg.com/html5-qrcode"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const identifierInput = document.getElementById('exam-return-identifier');
            const lookupMessage = document.getElementById('exam-return-message');
            const returnCard = document.getElementById('exam-return-card');
            const qrReader = document.getElementById('exam-return-qr-reader');
            const bookingInfo = document.getElementById('exam-booking-return-info');
            const scanButtons = {
                SISWA: document.getElementById('start-exam-return-nis-qr'),
                LAPTOP: document.getElementById('start-exam-return-laptop-qr'),
            };
            let scanner = null;
            let activeScanType = null;
            let qrAlreadyFound = false;

            async function stopScanner() {
                if (!scanner) {
                    return;
                }

                const activeScanner = scanner;
                const scanType = activeScanType;
                scanner = null;
                activeScanType = null;
                qrReader.classList.add('d-none');
                scanButtons[scanType].textContent = scanType === 'SISWA' ? 'Scan NIS' : 'Scan Laptop';

                try {
                    await activeScanner.stop();
                    activeScanner.clear();
                } catch (error) {
                    lookupMessage.className = 'small mt-2 text-danger';
                    lookupMessage.textContent = 'Kamera QR gagal dihentikan dengan benar.';
                }
            }

            function decodeIdentifier(decodedText, expectedType) {
                let identifier = decodedText.trim();
                let hasExplicitType = false;
                let isJsonPayload = false;

                if (identifier.includes('|')) {
                    hasExplicitType = true;
                    const separatorIndex = identifier.indexOf('|');
                    const type = identifier.slice(0, separatorIndex).trim().toUpperCase();

                    if (type !== expectedType) {
                        return { error: `QR ini bukan QR ${expectedType === 'SISWA' ? 'NIS siswa' : 'laptop'}.` };
                    }

                    identifier = identifier.slice(separatorIndex + 1).trim();
                }

                if (identifier.startsWith('{')) {
                    isJsonPayload = true;
                    try {
                        const qrData = JSON.parse(identifier);
                        const qrType = String(qrData.type || '').trim().toUpperCase();
                        const qrValue = expectedType === 'SISWA'
                            ? qrData.nis
                            : qrData.asset_code || qrData.laptop || qrData.serial_number;

                        if (qrType && qrType !== expectedType) {
                            return { error: `QR ini bukan QR ${expectedType === 'SISWA' ? 'NIS siswa' : 'laptop'}.` };
                        }

                        if (!qrType && !qrValue) {
                            return { error: `QR ini bukan QR ${expectedType === 'SISWA' ? 'NIS siswa' : 'laptop'}.` };
                        }

                        identifier = expectedType === 'SISWA'
                            ? String(qrValue || '').trim()
                            : String(qrValue || '').trim();
                    } catch (error) {
                        return { error: 'Format QR tidak valid.' };
                    }
                }

                if (!hasExplicitType && !isJsonPayload) {
                    const isLaptopCode = identifier.toUpperCase().startsWith('LPT-');

                    if ((expectedType === 'LAPTOP' && !isLaptopCode) || (expectedType === 'SISWA' && isLaptopCode)) {
                        return { error: `QR ini bukan QR ${expectedType === 'SISWA' ? 'NIS siswa' : 'laptop'}.` };
                    }
                }

                return identifier
                    ? { value: identifier }
                    : { error: `QR tidak berisi ${expectedType === 'SISWA' ? 'NIS siswa' : 'kode laptop'}.` };
            }

            async function findExamLaptop() {
                const identifier = identifierInput.value.trim();
                returnCard.classList.add('d-none');
                bookingInfo.classList.add('d-none');
                document.getElementById('return_exam_laptop_id').value = '';
                document.getElementById('return_reservation_id').value = '';

                if (!identifier) {
                    lookupMessage.className = 'small mt-2 text-danger';
                    lookupMessage.textContent = 'Masukkan NIS atau kode laptop.';
                    return;
                }

                lookupMessage.className = 'small mt-2 text-muted';
                lookupMessage.textContent = 'Mencari peminjaman ujian aktif...';

                try {
                    const response = await fetch(
                        `{{ url('/ujian/pengembalian/cari') }}/${encodeURIComponent(identifier)}`,
                        { headers: { 'Accept': 'application/json' } }
                    );
                    const data = await response.json();

                    if (!response.ok || !data.success) {
                        lookupMessage.className = 'small mt-2 text-danger';
                        lookupMessage.textContent = data.message || 'Peminjaman ujian aktif tidak ditemukan.';
                        return;
                    }

                    document.getElementById('return_exam_laptop_id').value = data.loan.id_exam_laptop || '';
                    document.getElementById('return_reservation_id').value = data.loan.id_reservation || '';
                    document.getElementById('exam-return-borrower').textContent =
                        `${data.loan.student_name}${data.loan.nis && data.loan.nis !== '-' ? ` (${data.loan.nis})` : ''}`;
                    document.getElementById('exam-return-laptop').textContent =
                        `${data.loan.laptop_name} / ${data.loan.laptop_code}`;
                    document.getElementById('exam-return-room-due').textContent =
                        `${data.loan.room} / ${data.loan.due_at || '-'}`;

                    if (data.loan.booking) {
                        bookingInfo.textContent = 'Unit ini berasal dari booking. Pengembalian dicatat di halaman Pengembalian mode ujian; status booking akan diperbarui setelah seluruh unit kembali.';
                        bookingInfo.classList.remove('d-none');
                    }

                    returnCard.classList.remove('d-none');
                    lookupMessage.className = 'small mt-2 text-success';
                    lookupMessage.textContent = 'Laptop ujian aktif berhasil ditemukan.';
                } catch (error) {
                    lookupMessage.className = 'small mt-2 text-danger';
                    lookupMessage.textContent = 'Terjadi kesalahan saat mencari peminjaman ujian.';
                }
            }

            document.getElementById('find-exam-return')?.addEventListener('click', findExamLaptop);
            identifierInput?.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    findExamLaptop();
                }
            });

            async function startScanner(expectedType) {
                if (typeof Html5Qrcode === 'undefined') {
                    lookupMessage.className = 'small mt-2 text-danger';
                    lookupMessage.textContent = 'Library QR Scanner belum dimuat.';
                    return;
                }

                if (scanner && activeScanType === expectedType) {
                    await stopScanner();
                    return;
                }

                if (scanner) {
                    await stopScanner();
                }

                scanner = new Html5Qrcode('exam-return-qr-reader');
                activeScanType = expectedType;
                qrAlreadyFound = false;
                qrReader.classList.remove('d-none');
                scanButtons[expectedType].textContent = 'Matikan Kamera';

                try {
                    await scanner.start(
                        { facingMode: 'environment' },
                        { fps: 10, qrbox: { width: 250, height: 250 } },
                        async function (decodedText) {
                            if (qrAlreadyFound) {
                                return;
                            }

                            qrAlreadyFound = true;
                            const decoded = decodeIdentifier(decodedText, expectedType);

                            if (decoded.error) {
                                lookupMessage.className = 'small mt-2 text-danger';
                                lookupMessage.textContent = decoded.error;
                                qrAlreadyFound = false;
                                return;
                            }

                            identifierInput.value = decoded.value;
                            await stopScanner();
                            await findExamLaptop();
                        },
                        function () {}
                    );
                } catch (error) {
                    await stopScanner();
                    lookupMessage.className = 'small mt-2 text-danger';
                    lookupMessage.textContent = 'Kamera gagal dibuka. Izinkan akses kamera browser.';
                }
            }

            scanButtons.SISWA?.addEventListener('click', function () {
                startScanner('SISWA');
            });
            scanButtons.LAPTOP?.addEventListener('click', function () {
                startScanner('LAPTOP');
            });
        });
    </script>
@endpush

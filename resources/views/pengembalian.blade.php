@extends('layout.app')

@section('content')
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
            <div>
                <h1 class="h4 fw-bold text-dark mb-1">Registrasi Pengembalian Laptop</h1>
                <p class="text-muted small mb-0">
                    Cari peminjaman aktif menggunakan NIS atau kode unit laptop.
                </p>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 p-4">
                    <div class="card border-0 bg-light rounded-3 p-3 mb-3">
                        <div class="d-flex flex-column flex-sm-row justify-content-between gap-2 mb-2">
                            <span class="fw-bold text-dark small align-self-center">Pilih jenis QR untuk mencari peminjaman</span>
                            <div class="d-flex gap-2">
                                <button type="button" id="start-nis-qr" class="btn btn-outline-primary btn-sm fw-bold">
                                    Scan NIS
                                </button>
                                <button type="button" id="start-laptop-qr" class="btn btn-outline-success btn-sm fw-bold">
                                    Scan Laptop
                                </button>
                            </div>
                        </div>
                        <div id="qr-reader" class="rounded-3 overflow-hidden d-none"></div>
                        <div id="qr-message" class="small text-muted mt-2">
                            Pilih Scan NIS atau Scan Laptop.
                        </div>
                    </div>

                    <h2 class="h6 fw-bold mb-3">Cari Peminjaman Aktif</h2>

                    <label for="identifier" class="form-label text-muted small fw-semibold">
                        NIS atau Kode Laptop
                    </label>

                    <div class="input-group">
                        <input type="text" id="identifier" class="form-control"
                            placeholder="Masukkan NIS atau L-PPLG-012">
                        <button type="button" id="find-loan" class="btn btn-primary fw-bold">
                            Cari
                        </button>
                    </div>

                    <div id="lookup-message" class="small mt-2"></div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card border border-success shadow-sm rounded-4 p-4 d-none" id="loan-card">
                    <form action="{{ route('pengembalian.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="id_loan" id="id_loan">
                        <input type="hidden" name="id_reservation" id="id_reservation">

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="h6 fw-bold mb-0">Data Peminjaman Aktif</h2>
                            <span class="badge bg-success-subtle text-success fw-bold">AKTIF</span>
                        </div>

                        <hr>
                        <div id="booking-return-info" class="alert alert-success small d-none">
                            Peminjaman ini berasal dari booking yang sudah disetujui.
                        </div>

                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">Nama Siswa</span>
                            <span class="fw-bold" id="return-student-name">-</span>
                        </div>

                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">NIS / Rombel</span>
                            <span class="fw-semibold" id="return-student-info">-</span>
                        </div>

                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">Laptop</span>
                            <span class="fw-semibold" id="return-laptop-name">-</span>
                        </div>

                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">Kode Laptop</span>
                            <span class="fw-bold text-primary" id="return-laptop-code">-</span>
                        </div>

                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">Waktu Peminjaman</span>
                            <span id="return-borrowed-at">-</span>
                        </div>

                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-muted small">Batas Kembali</span>
                            <span id="return-due-at">-</span>
                        </div>

                        <hr>

                        <div class="mb-3">
                            <label for="condition" class="form-label fw-semibold">
                                Kondisi Laptop Saat Dikembalikan
                            </label>
                            <select name="condition" id="condition" class="form-select" required>
                                <option value="">Pilih kondisi</option>
                                <option value="baik">Baik</option>
                                <option value="kurang_baik">Kurang Baik</option>
                                <option value="rusak">Rusak</option>
                                <option value="hilang">Hilang</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="return_notes" class="form-label fw-semibold">
                                Catatan Kerusakan / Kehilangan (Opsional)
                            </label>
                            <textarea name="return_notes" id="return_notes" class="form-control" rows="2" maxlength="1000"></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="returned_by_teacher_id" class="form-label fw-semibold">
                                Guru yang Menerima Pengembalian
                            </label>
                            <select name="returned_by_teacher_id" id="returned_by_teacher_id" class="form-select" required>
                                <option value="">Pilih guru</option>
                                @foreach ($teachers as $teacher)
                                    <option value="{{ $teacher->id_teacher }}"
                                        {{ (string) old('returned_by_teacher_id') === (string) $teacher->id_teacher ? 'selected' : '' }}>
                                        {{ $teacher->name }}
                                        @if ($teacher->subject)
                                            - {{ $teacher->subject }}
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                            @error('returned_by_teacher_id')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-success btn-lg w-100 fw-bold">
                            Konfirmasi Pengembalian
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script src="https://unpkg.com/html5-qrcode"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const identifierInput = document.getElementById('identifier');
            const findButton = document.getElementById('find-loan');
            const lookupMessage = document.getElementById('lookup-message');
            const loanCard = document.getElementById('loan-card');
            const bookingReturnInfo = document.getElementById('booking-return-info');
            const qrReader = document.getElementById('qr-reader');
            const qrMessage = document.getElementById('qr-message');
            const scanButtons = {
                SISWA: document.getElementById('start-nis-qr'),
                LAPTOP: document.getElementById('start-laptop-qr'),
            };

            let scanner = null;
            let activeScanType = null;
            let qrAlreadyFound = false;

            async function stopQrScanner() {
                if (!scanner) {
                    return;
                }

                const activeScanner = scanner;
                const scanType = activeScanType;
                scanner = null;
                activeScanType = null;
                qrReader.classList.add('d-none');
                if (scanType) {
                    scanButtons[scanType].textContent = scanType === 'SISWA' ? 'Scan NIS' : 'Scan Laptop';
                }

                try {
                    await activeScanner.stop();
                    activeScanner.clear();
                } catch (error) {
                    qrMessage.className = 'small text-danger mt-2';
                    qrMessage.textContent = 'Kamera QR gagal dihentikan dengan benar.';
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

            async function startQrScanner(expectedType) {
                if (typeof Html5Qrcode === 'undefined') {
                    qrMessage.className = 'small text-danger mt-2';
                    qrMessage.textContent = 'Library HTML5 QR Scanner belum dimuat.';
                    return;
                }

                if (scanner && activeScanType === expectedType) {
                    await stopQrScanner();
                    return;
                }

                if (scanner) {
                    await stopQrScanner();
                }

                scanner = new Html5Qrcode('qr-reader');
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
                                qrMessage.className = 'small text-danger mt-2';
                                qrMessage.textContent = decoded.error;
                                qrAlreadyFound = false;
                                return;
                            }

                            identifierInput.value = decoded.value;
                            qrMessage.className = 'small text-success mt-2';
                            qrMessage.textContent = `QR ${expectedType === 'SISWA' ? 'NIS' : 'laptop'} berhasil dipindai. Mencari peminjaman...`;

                            await stopQrScanner();
                            await findActiveLoan();
                        },
                        function () {}
                    );

                    qrMessage.className = 'small text-success mt-2';
                    qrMessage.textContent = `Arahkan QR ${expectedType === 'SISWA' ? 'NIS siswa' : 'laptop'} ke kamera.`;
                } catch (error) {
                    await stopQrScanner();
                    qrMessage.className = 'small text-danger mt-2';
                    qrMessage.textContent = 'Kamera gagal dibuka. Izinkan akses kamera browser.';
                }
            }

            async function findActiveLoan() {
                const identifier = identifierInput.value.trim();

                loanCard.classList.add('d-none');
                document.getElementById('id_loan').value = '';
                document.getElementById('id_reservation').value = '';
                bookingReturnInfo.classList.add('d-none');

                if (!identifier) {
                    lookupMessage.className = 'small mt-2 text-danger';
                    lookupMessage.textContent = 'Masukkan NIS atau kode laptop.';
                    return;
                }

                lookupMessage.className = 'small mt-2 text-muted';
                lookupMessage.textContent = 'Mencari peminjaman aktif...';

                try {
                    const baseUrl = '{{ url('/pengembalian/cari') }}';

                    const response = await fetch(
                        baseUrl + '/' + encodeURIComponent(identifier),
                        {
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            }
                        }
                    );

                    const data = await response.json();

                    if (!response.ok || !data.success) {
                        lookupMessage.className = 'small mt-2 text-danger';
                        lookupMessage.textContent =
                            data.message || 'Peminjaman aktif tidak ditemukan.';
                        return;
                    }

                    document.getElementById('id_loan').value = data.loan.id_loan || '';
                    document.getElementById('id_reservation').value = data.loan.id_reservation || '';

                    document.getElementById('return-student-name').textContent =
                        data.loan.student_name;

                    document.getElementById('return-student-info').textContent =
                        data.loan.nis + ' / ' + data.loan.rombel;

                    document.getElementById('return-laptop-name').textContent =
                        data.loan.laptop_name;

                    document.getElementById('return-laptop-code').textContent =
                        data.loan.laptop_code;

                    document.getElementById('return-borrowed-at').textContent =
                        data.loan.borrowed_at;

                    document.getElementById('return-due-at').textContent =
                        data.loan.due_at;

                    bookingReturnInfo.classList.toggle('d-none', !data.loan.booking);
                    loanCard.classList.remove('d-none');

                    lookupMessage.className = 'small mt-2 text-success';
                    lookupMessage.textContent =
                        'Peminjaman aktif berhasil ditemukan.';
                } catch (error) {
                    lookupMessage.className = 'small mt-2 text-danger';
                    lookupMessage.textContent =
                        'Terjadi kesalahan saat mencari peminjaman.';
                }
            }

            findButton?.addEventListener('click', findActiveLoan);
            scanButtons.SISWA?.addEventListener('click', function () {
                startQrScanner('SISWA');
            });
            scanButtons.LAPTOP?.addEventListener('click', function () {
                startQrScanner('LAPTOP');
            });

            identifierInput?.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    findActiveLoan();
                }
            });
        });
    </script>
@endpush

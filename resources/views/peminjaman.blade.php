@extends('layout.app')

@push('style')
    <style>
        html,
        body {
            overflow-x: hidden;
        }

        #laptop-list {
            max-height: 220px;
            overflow-y: auto;
            padding-right: 6px;
            scrollbar-gutter: stable;
        }

        #laptop-list::-webkit-scrollbar {
            width: 8px;
        }

        #laptop-list::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 999px;
        }

        #laptop-list::-webkit-scrollbar-track {
            background: transparent;
        }
    </style>
@endpush

@section('content')
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
            <div>
                <h1 class="h4 fw-bold text-dark mb-1">Registrasi Peminjaman Baru</h1>
                <p class="text-muted small mb-0">Identifikasi siswa, pilih laptop, dan catat penanggung jawab peminjaman</p>
            </div>
            <div class="d-flex align-items-center gap-2 px-3 py-2 bg-white border rounded-pill small">
                <span id="current-date">Memuat tanggal...</span>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger rounded-3 mb-4">
                <strong>Gagal mencatat peminjaman:</strong>
                <ul class="mb-0 mt-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('peminjaman.store') }}" method="POST" id="loan-form">
            @csrf
            <input type="hidden" name="id_student" id="id_student" value="{{ old('id_student') }}">
            <input type="hidden" name="reservation_id" id="reservation_id" value="{{ old('reservation_id') }}">

            <div class="row g-4">
                <div class="col-lg-5">
                    <div class="d-flex flex-column gap-4">
                        <div class="card border-0 shadow-sm rounded-4 p-4">
                            <h2 class="h6 fw-bold text-dark mb-3">Identifikasi Siswa</h2>

                            <div class="card border-0 bg-light rounded-3 p-3 mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-bold text-dark small">Scan QR NIS Siswa</span>
                                    <button type="button" id="start-qr" class="btn btn-outline-primary btn-sm fw-bold">
                                        Scan NIS
                                    </button>
                                </div>
                                <div id="qr-reader" class="rounded-3 overflow-hidden d-none"></div>
                                <div id="qr-message" class="small text-muted mt-2">
                                    Kamera belum dimulai.
                                </div>
                            </div>

                            <label for="nis" class="form-label text-muted small fw-semibold">NIS</label>
                            <div class="input-group">
                                <input
                                    type="text"
                                    class="form-control"
                                    id="nis"
                                    name="nis"
                                    maxlength="20"
                                    value="{{ old('nis') }}"
                                    placeholder="Masukkan NIS siswa"
                                >
                                <button type="button" class="btn btn-primary fw-bold" id="find-student">
                                    Cari
                                </button>
                            </div>
                            <div id="student-message" class="small mt-2"></div>
                            <div id="booking-message" class="alert alert-success small mt-3 mb-0 d-none"></div>
                        </div>

                        <div class="card border shadow-sm rounded-4 p-4 bg-white d-none" id="student-card">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h2 class="h6 fw-bold text-dark mb-0">Data Siswa Terdeteksi</h2>
                                <span class="badge bg-success-subtle text-success fw-bold">VALID</span>
                            </div>

                            <hr class="text-muted opacity-25 my-2">

                            <div class="d-flex flex-column gap-3 mt-2">
                                <div class="d-flex justify-content-between gap-3">
                                    <span class="text-muted small">Nama Lengkap</span>
                                    <span class="fw-bold text-dark text-end" id="student-name">-</span>
                                </div>
                                <div class="d-flex justify-content-between gap-3">
                                    <span class="text-muted small">Nomor Induk Siswa</span>
                                    <span class="fw-semibold text-dark" id="student-nis">-</span>
                                </div>
                                <div class="d-flex justify-content-between gap-3">
                                    <span class="text-muted small">Kelas / Jurusan</span>
                                    <span class="fw-bold text-primary text-end" id="student-rombel">-</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm rounded-4 p-4">
                        <div class="mb-4">
                            <h2 class="h6 fw-bold text-dark mb-1">Pilih Laptop Tersedia</h2>
                            <p class="text-muted small mb-3">Pilih satu laptop yang akan dipinjamkan kepada siswa.</p>

                            <input
                                type="text"
                                class="form-control mb-3"
                                id="laptop-search"
                                placeholder="Cari model, kode barcode, atau nomor laptop..."
                            >

                            <div class="card border-0 bg-light rounded-3 p-3 mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-bold text-dark small">Scan Barcode Laptop</span>
                                    <button type="button" id="start-laptop-qr"
                                        class="btn btn-outline-primary btn-sm fw-bold">
                                        Scan Laptop
                                    </button>
                                </div>
                                <div id="laptop-qr-reader" class="rounded-3 overflow-hidden d-none"></div>
                                <div id="laptop-qr-message" class="small text-muted mt-2">
                                    Scan QR pada label laptop untuk memilih unit.
                                </div>
                            </div>

                            <div class="d-flex flex-column gap-2" id="laptop-list">
                                @forelse ($laptops as $laptop)
                                    <label class="laptop-item p-3 bg-white border rounded-3 d-flex align-items-center gap-3 cursor-pointer">
                                        <input
                                            type="radio"
                                            name="id_laptop"
                                            value="{{ $laptop->id_laptop }}"
                                            data-laptop-id="{{ $laptop->id_laptop }}"
                                            data-asset-code="{{ $laptop->asset_code }}"
                                            class="form-check-input mt-0"
                                            {{ old('id_laptop') == $laptop->id_laptop ? 'checked' : '' }}
                                        >
                                        <div class="w-100 laptop-detail">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="fw-bold text-dark">{{ $laptop->serial_number }}</span>
                                                @if ($laptop->condition === 'baik')
                                                    <span class="badge bg-success-subtle text-success fw-bold">BAIK</span>
                                                @elseif ($laptop->condition === 'kurang_baik')
                                                    <span class="badge bg-warning-subtle text-warning fw-bold">KURANG BAIK</span>
                                                @else
                                                    <span class="badge bg-danger-subtle text-danger fw-bold">RUSAK</span>
                                                @endif
                                            </div>
                                            <span class="text-muted small fw-medium d-block">{{ $laptop->name }}</span>
                                            <span class="text-muted small d-block">Kode QR: {{ $laptop->asset_code }}</span>
                                        </div>
                                    </label>
                                @empty
                                    <div class="alert alert-warning mb-0">Tidak ada laptop tersedia saat ini.</div>
                                @endforelse
                            </div>
                        </div>

                        <div class="mb-4">
                            <h2 class="h6 fw-bold text-dark mb-1">Informasi Peminjaman</h2>
                            <div class="row g-3 mt-1">
                                <div class="col-md-12">
                                    <label for="id_teacher" class="form-label text-muted small fw-semibold mb-1">Guru Penanggung Jawab</label>
                                    <select name="id_teacher" id="id_teacher" class="form-select" required>
                                        <option value="">Pilih guru penanggung jawab</option>
                                        @foreach ($teachers as $teacher)
                                            <option value="{{ $teacher->id_teacher }}" {{ (string) old('id_teacher') === (string) $teacher->id_teacher ? 'selected' : '' }}>
                                                {{ $teacher->name }}
                                                @if ($teacher->subject)
                                                    - {{ $teacher->subject }}
                                                @endif
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('id_teacher')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="room" class="form-label text-muted small fw-semibold mb-1">Ruang Pengambilan/Pinjam</label>
                                    <select name="room" id="room" class="form-select" required>
                                        <option value="">Pilih ruang pengambilan</option>
                                        <option value="Ruang 202" {{ old('room') === 'Ruang 202' ? 'selected' : '' }}>202</option>
                                        <option value="Ruang 321" {{ old('room') === 'Ruang 321' ? 'selected' : '' }}>321</option>
                                    </select>
                                    @error('room')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="student_room" class="form-label text-muted small fw-semibold mb-1">Ruang Siswa Pakai Laptop</label>
                                    <input type="text" name="student_room" id="student_room" class="form-control" value="{{ old('student_room') }}" placeholder="Contoh : 130">
                                    @error('student_room')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label class="form-label text-muted small fw-semibold mb-0">Waktu Peminjaman</label>
                                        <button type="button" class="btn btn-link text-primary p-0 text-decoration-none fw-semibold" style="font-size: 11px;" id="btn-set-now">
                                            Sekarang (Hari Ini)
                                        </button>
                                    </div>
                                    <input type="hidden" name="borrowed_at" id="borrowed_at" value="{{ old('borrowed_at', now()->format('Y-m-d\TH:i')) }}">
                                    <div class="input-group">
                                        <input type="date" id="borrowed_date" class="form-control" value="{{ old('borrowed_at') ? substr(old('borrowed_at'), 0, 10) : now()->format('Y-m-d') }}" required>
                                        <select id="borrowed_time" class="form-select" style="max-width: 115px;" required>
                                            @for ($h = 6; $h <= 17; $h++)
                                                @foreach (['00', '15', '30', '45'] as $m)
                                                    @php $timeVal = sprintf('%02d:%s', $h, $m); @endphp
                                                    <option value="{{ $timeVal }}" {{ now()->format('H:i') >= $timeVal && now()->format('H:i') < sprintf('%02d:%02d', $h, (int)$m + 15) ? 'selected' : '' }}>
                                                        {{ $timeVal }}
                                                    </option>
                                                @endforeach
                                            @endfor
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label class="form-label text-muted small fw-semibold mb-0">Batas Waktu Peminjaman</label>
                                        <span class="text-primary small fw-semibold" style="font-size: 11px;">Pilihan Cepat:</span>
                                    </div>
                                    <input type="hidden" name="due_at" id="due_at" value="{{ old('due_at') }}">
                                    <div class="input-group">
                                        <input type="date" id="due_date" class="form-control" value="{{ old('due_at') ? substr(old('due_at'), 0, 10) : now()->format('Y-m-d') }}" required>
                                        <select id="due_time" class="form-select" style="max-width: 115px;" required>
                                            @for ($h = 7; $h <= 18; $h++)
                                                @foreach (['00', '15', '30', '45'] as $m)
                                                    @php $timeVal = sprintf('%02d:%s', $h, $m); @endphp
                                                    <option value="{{ $timeVal }}" {{ $timeVal === '15:00' ? 'selected' : '' }}>
                                                        {{ $timeVal }}
                                                    </option>
                                                @endforeach
                                            @endfor
                                        </select>
                                    </div>
                                    <!-- Tombol Cepat Menentukan Batas Waktu -->
                                    <div class="d-flex gap-1 mt-2 flex-wrap" id="preset-time-buttons">
                                        <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 rounded-pill" style="font-size: 11px;" data-hours="1">+1 Jam</button>
                                        <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 rounded-pill" style="font-size: 11px;" data-hours="2">+2 Jam</button>
                                        <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 rounded-pill" style="font-size: 11px;" data-hours="3">+3 Jam</button>
                                        <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 rounded-pill" style="font-size: 11px;" data-time="15:00">s/d 15:00 (Pulang)</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold py-3 rounded-3" id="submit-loan">
                            Konfirmasi Peminjaman
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('script')
    <script src="https://unpkg.com/html5-qrcode"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const borrowedDate = document.getElementById('borrowed_date');
            const borrowedTime = document.getElementById('borrowed_time');
            const borrowedAtInput = document.getElementById('borrowed_at');

            const dueDate = document.getElementById('due_date');
            const dueTime = document.getElementById('due_time');
            const dueAtInput = document.getElementById('due_at');

            function syncBorrowedAt() {
                if (borrowedDate.value && borrowedTime.value) {
                    borrowedAtInput.value = `${borrowedDate.value}T${borrowedTime.value}`;
                }
            }

            function syncDueAt() {
                if (dueDate.value && dueTime.value) {
                    dueAtInput.value = `${dueDate.value}T${dueTime.value}`;
                }
            }

            borrowedDate.addEventListener('change', syncBorrowedAt);
            borrowedTime.addEventListener('change', syncBorrowedAt);
            dueDate.addEventListener('change', syncDueAt);
            dueTime.addEventListener('change', syncDueAt);
            syncBorrowedAt();
            syncDueAt();

            // Tombol "Sekarang (Hari Ini)"
            const btnSetNow = document.getElementById('btn-set-now');
            btnSetNow?.addEventListener('click', function () {
                const now = new Date();
                const pad = num => String(num).padStart(2, '0');
                borrowedDate.value = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;

                // Bulatkan ke 15 menit terdekat
                const minutes = Math.floor(now.getMinutes() / 15) * 15;
                const roundedTime = `${pad(now.getHours())}:${pad(minutes)}`;

                // Cari opsi terdekat atau set value
                let found = false;
                for (let opt of borrowedTime.options) {
                    if (opt.value === roundedTime) {
                        borrowedTime.value = roundedTime;
                        found = true;
                        break;
                    }
                }
                if (!found) {
                    borrowedTime.value = `${pad(now.getHours())}:00`;
                }

                syncBorrowedAt();
            });

            // Preset Jam Cepat Batas Waktu
            document.querySelectorAll('#preset-time-buttons button').forEach(button => {
                button.addEventListener('click', function () {
                    const pad = num => String(num).padStart(2, '0');
                    const baseDateStr = borrowedDate.value ? borrowedDate.value : new Date().toISOString().split('T')[0];
                    const [baseHour, baseMin] = (borrowedTime.value || '08:00').split(':').map(Number);

                    dueDate.value = baseDateStr;

                    if (this.dataset.hours) {
                        const hoursToAdd = parseInt(this.dataset.hours, 10);
                        let targetHour = baseHour + hoursToAdd;
                        if (targetHour > 18) targetHour = 18;
                        const targetMinStr = pad(Math.floor(baseMin / 15) * 15);
                        dueTime.value = `${pad(targetHour)}:${targetMinStr}`;
                    } else if (this.dataset.time) {
                        dueTime.value = this.dataset.time;
                    }

                    syncDueAt();

                    document.querySelectorAll('#preset-time-buttons button').forEach(b => b.classList.replace('btn-primary', 'btn-outline-primary'));
                    this.classList.replace('btn-outline-primary', 'btn-primary');
                });
            });
            const dateElement = document.getElementById('current-date');
            if (dateElement) {
                dateElement.textContent = new Date().toLocaleDateString('id-ID', {
                    weekday: 'long',
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric'
                });
            }

            const nisInput = document.getElementById('nis');
            const findButton = document.getElementById('find-student');
            const studentCard = document.getElementById('student-card');
            const studentMessage = document.getElementById('student-message');
            const bookingMessage = document.getElementById('booking-message');
            const reservationInput = document.getElementById('reservation_id');
            const laptopQrMessage = document.getElementById('laptop-qr-message');
            const qrTargets = {
                SISWA: {
                    button: document.getElementById('start-qr'),
                    reader: document.getElementById('qr-reader'),
                    message: document.getElementById('qr-message'),
                },
                LAPTOP: {
                    button: document.getElementById('start-laptop-qr'),
                    reader: document.getElementById('laptop-qr-reader'),
                    message: laptopQrMessage,
                },
            };

            let activeQrScanner = null;
            let activeQrButton = null;
            let activeQrReader = null;
            let activeQrMessage = null;
            let qrAlreadyFound = false;

            function decodeQrValue(decodedText, expectedType) {
                let value = decodedText.trim();
                let hasExplicitType = false;
                let isJsonPayload = false;

                if (value.includes('|')) {
                    hasExplicitType = true;
                    const separatorIndex = value.indexOf('|');
                    const type = value.slice(0, separatorIndex).trim().toUpperCase();

                    if (type !== expectedType) {
                        return { error: `QR ini bukan QR ${expectedType === 'SISWA' ? 'NIS siswa' : 'laptop'}.` };
                    }

                    value = value.slice(separatorIndex + 1).trim();
                }

                if (value.startsWith('{')) {
                    isJsonPayload = true;
                    try {
                        const qrData = JSON.parse(value);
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

                        value = expectedType === 'SISWA'
                            ? String(qrValue || '').trim()
                            : String(qrValue || '').trim();
                    } catch (error) {
                        return { error: 'Format QR tidak valid.' };
                    }
                }

                if (!hasExplicitType && !isJsonPayload) {
                    const isLaptopCode = value.toUpperCase().startsWith('LPT-');

                    if ((expectedType === 'LAPTOP' && !isLaptopCode) || (expectedType === 'SISWA' && isLaptopCode)) {
                        return { error: `QR ini bukan QR ${expectedType === 'SISWA' ? 'NIS siswa' : 'laptop'}.` };
                    }
                }

                return value
                    ? { value }
                    : { error: `QR tidak berisi ${expectedType === 'SISWA' ? 'NIS siswa' : 'kode laptop'}.` };
            }

            async function stopQrScanner() {
                if (!activeQrScanner) {
                    return;
                }

                const scanner = activeQrScanner;
                const button = activeQrButton;
                const message = activeQrMessage;
                activeQrScanner = null;
                activeQrButton = null;
                activeQrReader?.classList.add('d-none');
                activeQrReader = null;
                activeQrMessage = null;

                if (button) {
                    button.textContent = button.id === 'start-qr' ? 'Scan NIS' : 'Scan Laptop';
                }

                try {
                    await scanner.stop();
                    scanner.clear();
                } catch (error) {
                    if (message) {
                        message.className = 'small text-danger mt-2';
                        message.textContent = 'Kamera QR gagal dihentikan dengan benar.';
                    }
                }
            }

            async function startQrScanner(expectedType) {
                const target = qrTargets[expectedType];

                if (typeof Html5Qrcode === 'undefined') {
                    target.message.className = 'small text-danger mt-2';
                    target.message.textContent = 'Library HTML5 QR Scanner belum dimuat.';
                    return;
                }

                if (activeQrScanner && activeQrButton === target.button) {
                    await stopQrScanner();
                    return;
                }

                if (activeQrScanner) {
                    await stopQrScanner();
                }

                const scanner = new Html5Qrcode(target.reader.id);
                activeQrScanner = scanner;
                activeQrButton = target.button;
                activeQrReader = target.reader;
                activeQrMessage = target.message;
                qrAlreadyFound = false;
                target.reader.classList.remove('d-none');
                target.button.textContent = 'Matikan Kamera';

                try {
                    await scanner.start(
                        { facingMode: 'environment' },
                        { fps: 10, qrbox: { width: 250, height: 250 } },
                        async function (decodedText) {
                            if (qrAlreadyFound) {
                                return;
                            }

                            qrAlreadyFound = true;
                            const decoded = decodeQrValue(decodedText, expectedType);

                            if (decoded.error) {
                                target.message.className = 'small text-danger mt-2';
                                target.message.textContent = decoded.error;
                                qrAlreadyFound = false;
                                return;
                            }

                            await stopQrScanner();

                            if (expectedType === 'SISWA') {
                                nisInput.value = decoded.value;
                                target.message.className = 'small text-success mt-2';
                                target.message.textContent = 'QR NIS berhasil dipindai. Mencari siswa...';
                                await findStudent();
                                return;
                            }

                            const laptopInput = Array.from(document.querySelectorAll('input[name="id_laptop"]'))
                                .find(input => input.dataset.assetCode?.toUpperCase() === decoded.value.toUpperCase());

                            if (!laptopInput) {
                                target.message.className = 'small text-danger mt-2';
                                target.message.textContent = 'Kode QR tidak ditemukan pada daftar laptop tersedia.';
                                return;
                            }

                            if (laptopInput.disabled) {
                                target.message.className = 'small text-danger mt-2';
                                target.message.textContent = 'Laptop ini tidak termasuk unit yang dipesan siswa.';
                                return;
                            }

                            laptopInput.checked = true;
                            document.querySelectorAll('.laptop-item').forEach(item => {
                                item.classList.remove('border-2', 'border-primary');
                            });
                            laptopInput.closest('.laptop-item')?.classList.add('border-2', 'border-primary');
                            laptopInput.closest('.laptop-item')?.scrollIntoView({ block: 'nearest' });
                            target.message.className = 'small text-success mt-2';
                            target.message.textContent = `Laptop ${decoded.value} berhasil dipilih.`;
                        },
                        function () {}
                    );

                    target.message.className = 'small text-success mt-2';
                    target.message.textContent = `Arahkan QR ${expectedType === 'SISWA' ? 'NIS siswa' : 'laptop'} ke kamera.`;
                } catch (error) {
                    await stopQrScanner();
                    target.message.className = 'small text-danger mt-2';
                    target.message.textContent = 'Kamera gagal dibuka. Izinkan akses kamera browser.';
                }
            }

            qrTargets.SISWA.button?.addEventListener('click', function () {
                startQrScanner('SISWA');
            });
            qrTargets.LAPTOP.button?.addEventListener('click', function () {
                startQrScanner('LAPTOP');
            });

            async function findStudent() {
                const nis = nisInput.value.trim();
                studentCard.classList.add('d-none');
                document.getElementById('id_student').value = '';
                reservationInput.value = '';
                bookingMessage.classList.add('d-none');
                document.querySelectorAll('input[name="id_laptop"]').forEach(function (input) {
                    input.disabled = false;
                });

                if (!nis) {
                    studentMessage.className = 'small mt-2 text-danger';
                    studentMessage.textContent = 'Masukkan NIS siswa.';
                    return;
                }

                studentMessage.className = 'small mt-2 text-muted';
                studentMessage.textContent = 'Mencari siswa...';

                try {
                    const response = await fetch(`{{ url('/peminjaman/siswa') }}/` + encodeURIComponent(nis), {
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        }
                    });

                    const data = await response.json();

                    if (!response.ok || !data.success) {
                        studentMessage.className = 'small mt-2 text-danger';
                        studentMessage.textContent = data.message || 'Siswa tidak ditemukan.';
                        return;
                    }

                    document.getElementById('id_student').value = data.student.id_student;
                    document.getElementById('student-name').textContent = data.student.name;
                    document.getElementById('student-nis').textContent = data.student.nis;
                    document.getElementById('student-rombel').textContent =
                        data.student.rombel + (data.student.major ? ' (' + data.student.major + ')' : '');

                    studentCard.classList.remove('d-none');
                    studentMessage.className = 'small mt-2 text-success';
                    if (data.booking) {
                        reservationInput.value = data.booking.id_reservation;

                        const bookedLaptopIds = data.booking.laptops.map(laptop => String(laptop.id_laptop));
                        const laptopInputs = document.querySelectorAll('input[name="id_laptop"]');
                        laptopInputs.forEach(function (input) {
                            input.checked = false;
                            input.disabled = !bookedLaptopIds.includes(input.dataset.laptopId);
                            input.closest('.laptop-item')?.classList.remove('border-2', 'border-primary');
                        });

                        const firstBookedLaptop = Array.from(laptopInputs)
                            .find(input => bookedLaptopIds.includes(input.dataset.laptopId));

                        if (firstBookedLaptop) {
                            firstBookedLaptop.checked = true;
                            firstBookedLaptop.closest('.laptop-item')?.classList.add('border-2', 'border-primary');
                        }

                        const pickupDetail = data.booking.pickup_note
                            || `Jadwal booking ${data.booking.booking_date} pukul ${data.booking.start_time}-${data.booking.end_time} di ${data.booking.room}.`;
                        const remainingCount = data.booking.laptops.length;
                        bookingMessage.textContent = `Siswa sudah booking ${data.booking.laptops[0]?.serial_number || 'laptop'}. ${pickupDetail}${remainingCount > 1 ? ` Terdapat ${remainingCount} unit yang belum diambil; catat satu unit ini, lalu pindai NIS lagi untuk unit berikutnya.` : ''}`;
                        bookingMessage.classList.remove('d-none');
                        studentMessage.textContent = 'Booking disetujui ditemukan; laptop booking dipilih otomatis.';

                        const roomSelect = document.getElementById('room');
                        const roomOption = Array.from(roomSelect.options)
                            .find(option => option.value === data.booking.room || option.textContent.trim() === data.booking.room);
                        if (roomOption) {
                            roomSelect.value = roomOption.value;
                        } else {
                            const newRoomOption = new Option(data.booking.room, data.booking.room, true, true);
                            roomSelect.add(newRoomOption);
                        }
                        document.getElementById('student_room').value = data.booking.room;

                        const dueDateValue = data.booking.booking_date;
                        const dueTimeValue = data.booking.end_time;
                        const bookingDueStr = `${dueDateValue}T${dueTimeValue}`;

                        if (!borrowedAtInput.value || bookingDueStr >= borrowedAtInput.value) {
                            const dueTimeOption = Array.from(dueTime.options).find(option => option.value === dueTimeValue);
                            if (!dueTimeOption) {
                                dueTime.add(new Option(dueTimeValue, dueTimeValue, true, true));
                            }
                            dueDate.value = dueDateValue;
                            dueTime.value = dueTimeValue;
                            syncDueAt();
                        }
                    } else {
                        studentMessage.textContent = 'Siswa berhasil ditemukan.';
                    }
                } catch (error) {
                    studentMessage.className = 'small mt-2 text-danger';
                    studentMessage.textContent = 'Terjadi kesalahan saat mencari siswa.';
                }
            }

            findButton.addEventListener('click', findStudent);
            nisInput.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    findStudent();
                }
            });

            document.getElementById('laptop-search').addEventListener('input', function (event) {
                const search = event.target.value.toLowerCase();

                document.querySelectorAll('.laptop-item').forEach(function (item) {
                    item.classList.toggle('d-none', !item.textContent.toLowerCase().includes(search));
                });
            });

            document.querySelectorAll('.laptop-item').forEach(function (item) {
                item.addEventListener('click', function () {
                    document.querySelectorAll('.laptop-item').forEach(function (current) {
                        current.classList.remove('border-2', 'border-primary');
                    });
                    item.classList.add('border-2', 'border-primary');
                });
            });
        });
    </script>
@endpush

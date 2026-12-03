@extends('layout.app')

@section('content')
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
            <div>
                <h1 class="h4 fw-bold text-dark mb-1">Peminjaman Laptop Ujian</h1>
                <p class="text-muted small mb-0">Pinjam beberapa laptop sekaligus untuk satu ruang ujian.</p>
            </div>
            <span class="badge bg-warning text-dark rounded-pill px-3 py-2">Mode Ujian Aktif</span>
        </div>

        <form action="{{ route('ujian.peminjaman.store') }}" method="POST">
            @csrf
            <input type="hidden" name="reservation_id" id="reservation_id" value="{{ old('reservation_id') }}">
            <input type="hidden" name="id_student" id="exam_booking_student_id" value="{{ old('id_student') }}">

            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm rounded-4 p-4">
                        <h2 class="h6 fw-bold mb-3">Informasi Ujian</h2>

                        <div class="card border-0 bg-light rounded-3 p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold small">Pindai QR Siswa untuk Booking</span>
                                <button type="button" id="start-exam-qr"
                                    class="btn btn-outline-primary btn-sm fw-bold">Scan NIS</button>
                            </div>
                            <div id="exam-qr-reader" class="rounded-3 overflow-hidden d-none"></div>
                            <div class="input-group mt-2">
                                <input type="text" id="exam-booking-nis" class="form-control" placeholder="NIS siswa">
                                <button type="button" id="find-exam-booking" class="btn btn-primary">Cari Booking</button>
                            </div>
                            <div id="exam-booking-message" class="small mt-2"></div>
                            <div id="exam-booking-info" class="alert alert-success small mt-2 mb-0 d-none"></div>
                        </div>

                        <div class="mb-3">
                            <label for="id_teacher" class="form-label fw-semibold">Guru Penanggung Jawab</label>
                            <select name="id_teacher" id="id_teacher"
                                class="form-select @error('id_teacher') is-invalid @enderror" required>
                                <option value="" disabled {{ old('id_teacher') ? '' : 'selected' }}>Pilih Guru Penanggung
                                    Jawab...</option>
                                @foreach ($teachers as $teacher)
                                    <option value="{{ $teacher->id_teacher }}" {{ old('id_teacher') == $teacher->id_teacher ? 'selected' : '' }}>
                                        {{ $teacher->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('id_teacher')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="room" class="form-label fw-semibold">Ruangan Ujian</label>
                            <input type="text" name="room" id="room" class="form-control" value="{{ old('room') }}"
                                placeholder="Contoh: Ruang XII PPLG" required>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label fw-semibold">Deskripsi</label>
                            <textarea name="description" id="description" class="form-control" rows="3"
                                placeholder="Contoh: Ujian Produktif PPLG">{{ old('description') }}</textarea>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label fw-semibold mb-0">Batas Waktu Ujian</label>
                                <span class="text-primary small fw-semibold" style="font-size: 11px;">Pilihan Cepat:</span>
                            </div>
                            <input type="hidden" name="due_at" id="due_at" value="{{ old('due_at') }}">
                            <div class="input-group">
                                <input type="date" id="exam_due_date" class="form-control"
                                    value="{{ old('due_at') ? substr(old('due_at'), 0, 10) : now()->format('Y-m-d') }}"
                                    required>
                                <select id="exam_due_time" class="form-select" style="max-width: 115px;" required>
                                    @for ($h = 7; $h <= 18; $h++)
                                        @foreach (['00', '15', '30', '45'] as $m)
                                            @php $timeVal = sprintf('%02d:%s', $h, $m); @endphp
                                            <option value="{{ $timeVal }}" {{ now()->addHours(2)->format('H:00') === $timeVal ? 'selected' : '' }}>
                                                {{ $timeVal }}
                                            </option>
                                        @endforeach
                                    @endfor
                                </select>
                            </div>
                            <!-- Tombol Cepat Durasi Ujian -->
                            <div class="d-flex gap-1 mt-2 flex-wrap" id="exam-preset-time-buttons">
                                <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 rounded-pill"
                                    style="font-size: 11px;" data-hours="1">+1 Jam</button>
                                <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 rounded-pill"
                                    style="font-size: 11px;" data-hours="2">+2 Jam</button>
                                <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 rounded-pill"
                                    style="font-size: 11px;" data-hours="3">+3 Jam</button>
                                <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 rounded-pill"
                                    style="font-size: 11px;" data-hours="4">+4 Jam</button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary fw-bold w-100 py-3">
                            Konfirmasi Peminjaman Ujian
                        </button>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm rounded-4 p-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div>
                                <h2 class="h6 fw-bold mb-0">Pilih Laptop Ujian</h2>
                                <p class="text-muted small mb-0">Pilih satu, banyak, atau pilih otomatis berdasarkan kuota.
                                </p>
                            </div>
                            <span class="badge bg-primary rounded-pill px-3 py-2" id="exam-counter">0 Laptop Terpilih</span>
                        </div>

                        <!-- Panel Quick Action Pemilihan Cepat -->
                        <div
                            class="bg-light p-3 rounded-3 mb-3 border d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill fw-semibold"
                                    id="btn-select-all">
                                    Pilih Semua
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill fw-semibold"
                                    id="btn-deselect-all">
                                    Batalkan Semua
                                </button>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="small text-muted fw-semibold">Pilih Cepat:</span>
                                <input type="number" id="quick-count" class="form-control form-control-sm text-center"
                                    style="width: 70px;" min="1" max="{{ $laptops->count() }}" placeholder="Jumlah">
                                <button type="button" class="btn btn-primary btn-sm rounded-pill fw-bold px-3"
                                    id="btn-quick-select">
                                    Pilihkan
                                </button>
                            </div>
                        </div>

                        <input type="text" id="exam-laptop-search" class="form-control mb-3"
                            placeholder="Cari model, kode barcode, atau nomor laptop...">

                        <div class="card border-0 bg-light rounded-3 p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold small">Scan Barcode Laptop</span>
                                <button type="button" id="start-exam-laptop-qr"
                                    class="btn btn-outline-success btn-sm fw-bold">Scan Laptop</button>
                            </div>
                            <div id="exam-laptop-qr-reader" class="rounded-3 overflow-hidden d-none"></div>
                            <div id="exam-laptop-qr-message" class="small text-muted mt-2">
                                Scan QR pada label laptop untuk memilih unit.
                            </div>
                        </div>

                        <div class="d-flex flex-column gap-2" id="exam-laptop-list"
                            style="max-height: 420px; overflow-y: auto;">
                            @forelse ($laptops as $laptop)
                                <label class="exam-laptop-item p-3 border rounded-3 d-flex align-items-center gap-3">
                                    <input type="checkbox" name="laptop_ids[]" value="{{ $laptop->id_laptop }}"
                                        data-asset-code="{{ $laptop->asset_code }}"
                                        class="form-check-input mt-0" {{ collect(old('laptop_ids', []))->contains((string) $laptop->id_laptop) ? 'checked' : '' }}>
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="fw-bold">{{ $laptop->serial_number }}</span>
                                            <span class="badge bg-success-subtle text-success">Baik</span>
                                        </div>
                                        <span class="text-muted small">{{ $laptop->name }}</span>
                                        <span class="text-muted small d-block">Kode QR: {{ $laptop->asset_code }}</span>
                                    </div>
                                </label>
                            @empty
                                <div class="alert alert-warning mb-0">Tidak ada laptop tersedia.</div>
                            @endforelse
                        </div>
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
            const examDueDate = document.getElementById('exam_due_date');
            const examDueTime = document.getElementById('exam_due_time');
            const examDueAtInput = document.getElementById('due_at');
            const reservationInput = document.getElementById('reservation_id');
            const bookingNisInput = document.getElementById('exam-booking-nis');
            const bookingMessage = document.getElementById('exam-booking-message');
            const bookingInfo = document.getElementById('exam-booking-info');
            const checkboxes = document.querySelectorAll('.exam-laptop-item input[type="checkbox"]');
            const counter = document.getElementById('exam-counter');

            function updateCounter() {
                let selected = 0;
                checkboxes.forEach(cb => {
                    const card = cb.closest('.exam-laptop-item');
                    if (cb.checked) {
                        selected++;
                        card.classList.add('border-primary', 'bg-light');
                    } else {
                        card.classList.remove('border-primary', 'bg-light');
                    }
                });
                counter.textContent = `${selected} Laptop Terpilih`;
            }

            function clearBookingSelection() {
                reservationInput.value = '';
                document.getElementById('exam_booking_student_id').value = '';
                bookingInfo.classList.add('d-none');
                checkboxes.forEach(cb => {
                    cb.checked = false;
                    cb.disabled = false;
                });
                updateCounter();
            }

            async function findExamBooking() {
                const nis = bookingNisInput.value.trim();
                bookingInfo.classList.add('d-none');
                reservationInput.value = '';

                if (!nis) {
                    bookingMessage.className = 'small mt-2 text-danger';
                    bookingMessage.textContent = 'Masukkan NIS siswa.';
                    return;
                }

                bookingMessage.className = 'small mt-2 text-muted';
                bookingMessage.textContent = 'Mencari booking yang disetujui...';

                try {
                    const response = await fetch(
                        `{{ url('/peminjaman/siswa') }}/${encodeURIComponent(nis)}`,
                        { headers: { 'Accept': 'application/json' } }
                    );
                    const data = await response.json();

                    if (!response.ok || !data.success) {
                        clearBookingSelection();
                        bookingMessage.className = 'small mt-2 text-danger';
                        bookingMessage.textContent = data.message || 'Booking atau siswa tidak ditemukan.';
                        return;
                    }

                    if (!data.booking) {
                        clearBookingSelection();
                        bookingMessage.className = 'small mt-2 text-success';
                        bookingMessage.textContent = `${data.student.name} ditemukan, tetapi tidak memiliki booking aktif.`;
                        return;
                    }

                    reservationInput.value = data.booking.id_reservation;
                    document.getElementById('exam_booking_student_id').value = data.student.id_student;
                    const bookedLaptopIds = data.booking.laptops.map(laptop => String(laptop.id_laptop));
                    checkboxes.forEach(cb => {
                        cb.checked = bookedLaptopIds.includes(cb.value);
                        cb.disabled = !bookedLaptopIds.includes(cb.value);
                    });

                    document.getElementById('room').value = data.booking.room;
                    document.getElementById('description').value =
                        `${data.booking.purpose} - Booking ${data.student.name} (${data.student.nis})`.slice(0, 255);

                    const dueTimeOption = Array.from(examDueTime.options)
                        .find(option => option.value === data.booking.end_time);
                    if (!dueTimeOption) {
                        examDueTime.add(new Option(data.booking.end_time, data.booking.end_time, true, true));
                    }
                    examDueDate.value = data.booking.booking_date;
                    examDueTime.value = data.booking.end_time;
                    syncExamDueAt();

                    bookingInfo.textContent = `Booking ujian disetujui untuk ${data.student.name}. ${data.booking.pickup_note || `Jadwal ${data.booking.booking_date} pukul ${data.booking.start_time}-${data.booking.end_time} di ${data.booking.room}.`} Pilih unit booking yang tampil, lalu konfirmasi peminjaman ujian.`;
                    bookingInfo.classList.remove('d-none');
                    bookingMessage.className = 'small mt-2 text-success';
                    bookingMessage.textContent = 'Siswa dan booking ditemukan; unit booking terpilih otomatis.';
                    updateCounter();
                } catch (error) {
                    bookingMessage.className = 'small mt-2 text-danger';
                    bookingMessage.textContent = 'Terjadi kesalahan saat mencari booking.';
                }
            }

            document.getElementById('find-exam-booking')?.addEventListener('click', findExamBooking);
            bookingNisInput?.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    findExamBooking();
                }
            });

            const qrTargets = {
                SISWA: {
                    button: document.getElementById('start-exam-qr'),
                    reader: document.getElementById('exam-qr-reader'),
                    message: bookingMessage,
                },
                LAPTOP: {
                    button: document.getElementById('start-exam-laptop-qr'),
                    reader: document.getElementById('exam-laptop-qr-reader'),
                    message: document.getElementById('exam-laptop-qr-message'),
                },
            };

            let html5QrCode = null;
            let activeQrType = null;
            let qrAlreadyFound = false;

            async function stopExamQrScanner() {
                if (!html5QrCode) {
                    return;
                }

                const scanner = html5QrCode;
                const qrType = activeQrType;
                html5QrCode = null;
                activeQrType = null;
                const target = qrTargets[qrType];
                target.reader.classList.add('d-none');
                target.button.textContent = qrType === 'SISWA' ? 'Scan NIS' : 'Scan Laptop';

                try {
                    await scanner.stop();
                    scanner.clear();
                } catch (error) {
                    target.message.className = 'small mt-2 text-danger';
                    target.message.textContent = 'Kamera QR gagal dihentikan dengan benar.';
                }
            }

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

            async function startExamQrScanner(expectedType) {
                const target = qrTargets[expectedType];

                if (typeof Html5Qrcode === 'undefined') {
                    target.message.className = 'small mt-2 text-danger';
                    target.message.textContent = 'Library QR Scanner belum dimuat.';
                    return;
                }

                if (html5QrCode && activeQrType === expectedType) {
                    await stopExamQrScanner();
                    return;
                }

                if (html5QrCode) {
                    await stopExamQrScanner();
                }

                html5QrCode = new Html5Qrcode(target.reader.id);
                activeQrType = expectedType;
                qrAlreadyFound = false;
                target.reader.classList.remove('d-none');
                target.button.textContent = 'Matikan Kamera';

                try {
                    await html5QrCode.start(
                        { facingMode: 'environment' },
                        { fps: 10, qrbox: { width: 250, height: 250 } },
                        async function (decodedText) {
                            if (qrAlreadyFound) {
                                return;
                            }

                            qrAlreadyFound = true;
                            const decoded = decodeQrValue(decodedText, expectedType);

                            if (decoded.error) {
                                target.message.className = 'small mt-2 text-danger';
                                target.message.textContent = decoded.error;
                                qrAlreadyFound = false;
                                return;
                            }

                            await stopExamQrScanner();

                            if (expectedType === 'SISWA') {
                                bookingNisInput.value = decoded.value;
                                target.message.className = 'small mt-2 text-success';
                                target.message.textContent = 'QR NIS berhasil dipindai. Mencari booking...';
                                await findExamBooking();
                                return;
                            }

                            const laptopCheckbox = Array.from(checkboxes)
                                .find(checkbox => checkbox.dataset.assetCode?.toUpperCase() === decoded.value.toUpperCase());

                            if (!laptopCheckbox) {
                                target.message.className = 'small mt-2 text-danger';
                                target.message.textContent = 'Kode QR tidak ditemukan pada daftar laptop.';
                                return;
                            }

                            if (laptopCheckbox.disabled && !laptopCheckbox.checked) {
                                target.message.className = 'small mt-2 text-danger';
                                target.message.textContent = 'Laptop ini tidak termasuk unit yang dipesan.';
                                return;
                            }

                            laptopCheckbox.checked = true;
                            updateCounter();
                            laptopCheckbox.closest('.exam-laptop-item')?.scrollIntoView({ block: 'nearest' });
                            target.message.className = 'small mt-2 text-success';
                            target.message.textContent = `Laptop ${decoded.value} berhasil dipilih.`;
                        },
                        function () { }
                    );
                    target.message.className = 'small mt-2 text-success';
                    target.message.textContent = `Arahkan QR ${expectedType === 'SISWA' ? 'NIS siswa' : 'laptop'} ke kamera.`;
                } catch (error) {
                    await stopExamQrScanner();
                    target.message.className = 'small mt-2 text-danger';
                    target.message.textContent = 'Kamera gagal dibuka. Izinkan akses kamera browser.';
                }
            }

            qrTargets.SISWA.button?.addEventListener('click', function () {
                startExamQrScanner('SISWA');
            });
            qrTargets.LAPTOP.button?.addEventListener('click', function () {
                startExamQrScanner('LAPTOP');
            });

            function syncExamDueAt() {
                if (examDueDate.value && examDueTime.value) {
                    examDueAtInput.value = `${examDueDate.value}T${examDueTime.value}`;
                }
            }

            examDueDate.addEventListener('change', syncExamDueAt);
            examDueTime.addEventListener('change', syncExamDueAt);
            syncExamDueAt();

            // Preset Jam Ujian Cepat
            document.querySelectorAll('#exam-preset-time-buttons button').forEach(button => {
                button.addEventListener('click', function () {
                    const now = new Date();
                    const pad = num => String(num).padStart(2, '0');
                    examDueDate.value = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;

                    const hoursToAdd = parseInt(this.dataset.hours, 10);
                    let targetHour = now.getHours() + hoursToAdd;
                    if (targetHour > 18) targetHour = 18;
                    const targetMinStr = pad(Math.floor(now.getMinutes() / 15) * 15);
                    examDueTime.value = `${pad(targetHour)}:${targetMinStr}`;

                    syncExamDueAt();

                    document.querySelectorAll('#exam-preset-time-buttons button').forEach(b => b.classList.replace('btn-primary', 'btn-outline-primary'));
                    this.classList.replace('btn-outline-primary', 'btn-primary');
                });
            });
            const btnSelectAll = document.getElementById('btn-select-all');
            const btnDeselectAll = document.getElementById('btn-deselect-all');
            const btnQuickSelect = document.getElementById('btn-quick-select');
            const quickCountInput = document.getElementById('quick-count');
            const searchInput = document.getElementById('exam-laptop-search');

            checkboxes.forEach(cb => cb.addEventListener('change', updateCounter));
            updateCounter();

            // Pilih Semua
            btnSelectAll?.addEventListener('click', function () {
                checkboxes.forEach(cb => {
                    const card = cb.closest('.exam-laptop-item');
                    if (!cb.disabled && !card.classList.contains('d-none')) {
                        cb.checked = true;
                    }
                });
                updateCounter();
            });

            // Batalkan Semua
            btnDeselectAll?.addEventListener('click', function () {
                checkboxes.forEach(cb => {
                    if (!cb.disabled) {
                        cb.checked = false;
                    }
                });
                updateCounter();
            });

            // Pilih Cepat N Unit
            btnQuickSelect?.addEventListener('click', function () {
                const count = parseInt(quickCountInput.value, 10);
                if (isNaN(count) || count < 1) {
                    alert('Masukkan jumlah laptop yang valid.');
                    return;
                }

                checkboxes.forEach(cb => cb.checked = false);

                let selectedSoFar = 0;
                checkboxes.forEach(cb => {
                    const card = cb.closest('.exam-laptop-item');
                    if (!cb.disabled && !card.classList.contains('d-none') && selectedSoFar < count) {
                        cb.checked = true;
                        selectedSoFar++;
                    }
                });
                updateCounter();
            });

            searchInput?.addEventListener('input', function (event) {
                const search = event.target.value.toLowerCase();

                document.querySelectorAll('.exam-laptop-item').forEach(function (item) {
                    item.classList.toggle('d-none', !item.textContent.toLowerCase().includes(search));
                });
            });
        });
    </script>
@endpush
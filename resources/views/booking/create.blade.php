<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Laptop Laboratorium PPLG - E-lap</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', system-ui, sans-serif;
            background-color: #F8FAFC;
            color: #0F172A;
        }

        .laptop-card {
            cursor: pointer;
            transition: all 0.2s ease;
            border: 2px solid #E2E8F0;
        }

        .laptop-card:hover {
            border-color: #93C5FD;
            transform: translateY(-2px);
        }

        .laptop-card.selected {
            border-color: #2563EB;
            background-color: #EFF6FF;
        }

        .laptop-card.disabled-card {
            cursor: not-allowed;
            opacity: 0.6;
            background-color: #F1F5F9;
            border-color: #CBD5E1;
            transform: none !important;
        }

        .rule-badge {
            background-color: #FEF3C7;
            color: #92400E;
            border: 1px solid #FDE68A;
        }
    </style>
</head>

<body class="py-4">
    <div class="container" style="max-width: 960px;">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
            <div>
                <a href="{{ url('/') }}" class="text-decoration-none">
                    <span class="badge bg-primary-subtle text-primary fw-bold mb-1">E-lap PPLG</span>
                </a>
                <h1 class="h3 fw-bold mb-1">Formulir Booking Laptop Laboratorium</h1>
                <p class="text-muted small mb-0">Layanan peminjaman terencana untuk siswa & guru kejuruan PPLG</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('booking.status') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                    Cek Status Booking
                </a>
                <a href="{{ route('login') }}" class="btn btn-primary btn-sm rounded-pill px-3">
                    Portal Guru / Lab
                </a>
            </div>
        </div>

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show rounded-3" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger rounded-3">
                <p class="fw-bold mb-1">Harap periksa kembali isian formulir:</p>
                <ul class="mb-0 small">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Banner Aturan H-1 -->
        <div class="rule-badge p-3 rounded-4 mb-4">
            <h6 class="fw-bold mb-1 text-dark">Ketentuan Penting Reservasi Laptop:</h6>
            <ul class="small mb-0 ps-3">
                <li><strong>Pinjam 1 Unit Laptop:</strong> Boleh di-booking kapan saja (termasuk untuk hari ini jika
                    unit tersedia).</li>
                <li><strong>Pinjam Banyak Laptop (> 1 Unit):</strong> <u>Wajib diajukan minimal H-1</u> sebelum
                    tanggal pemakaian agar laboran dapat mempersiapkan unit dan baterai.</li>
                <li>Semua pengajuan booking berstatus <strong>Menunggu Persetujuan</strong> dan akan
                    diverifikasi/di-ACC oleh Guru Pembimbing atau Laboran.</li>
            </ul>
        </div>

        <form action="{{ route('booking.store') }}" method="POST" id="booking-form">
            @csrf

            <div class="row g-4">
                <!-- Kolom Kiri: Identitas & Waktu -->
                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                        <h5 class="fw-bold mb-3 pb-2 border-bottom">1. Identitas Peminjam</h5>

                        <!-- Pilihan Tipe Peminjam: Siswa / Guru -->
                        <div class="mb-3">
                            <label class="form-label small fw-semibold d-block">Status Peminjam <span class="text-danger">*</span></label>
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="borrower_type" id="type_murid" value="murid" {{ old('borrower_type', 'murid') === 'murid' ? 'checked' : '' }} autocomplete="off">
                                <label class="btn btn-outline-primary fw-semibold" for="type_murid">Siswa</label>

                                <input type="radio" class="btn-check" name="borrower_type" id="type_guru" value="guru" {{ old('borrower_type') === 'guru' ? 'checked' : '' }} autocomplete="off">
                                <label class="btn btn-outline-primary fw-semibold" for="type_guru">Guru / Pengajar</label>
                            </div>
                        </div>

                        <!-- Khusus Guru: Dropdown Pilih Guru Terdaftar -->
                        <div id="guru-wrapper" class="mb-3 {{ old('borrower_type') === 'guru' ? '' : 'd-none' }}">
                            <label for="teacher_picker" class="form-label small fw-semibold">Pilih Guru (Daftar Pengajar)</label>
                            <select id="teacher_picker" class="form-select">
                                <option value="">-- Pilih Nama Guru --</option>
                                @foreach ($teachers as $t)
                                    <option value="{{ $t->name }}" data-subject="{{ $t->subject }}">{{ $t->name }} ({{ $t->subject ?? 'Guru' }})</option>
                                @endforeach
                                <option value="__manual__">Lainnya / Ketik Manual</option>
                            </select>
                        </div>

                        <div id="murid-nis-wrapper" class="mb-3 {{ old('borrower_type', 'murid') === 'murid' ? '' : 'd-none' }}">
                            <label for="nis" class="form-label small fw-semibold">NIS Siswa</label>
                            <div class="input-group">
                                <input type="text" name="nis" id="nis" class="form-control"
                                    placeholder="Contoh: 12511080" value="{{ old('nis') }}"
                                    {{ old('borrower_type', 'murid') === 'murid' ? 'required' : '' }}>
                                <button class="btn btn-primary fw-semibold" type="button" id="btn-lookup-nis">Cari</button>
                            </div>
                            <div id="nis-feedback" class="small mt-2">
                                @if (old('name') && old('borrower_type', 'murid') === 'murid')
                                    <div class="alert alert-success py-2 px-3 mb-0 small">
                                        Data ditemukan: <strong>{{ old('name') }}</strong> ({{ old('rombel', '-') }})
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Input Nama Manual -->
                        <div id="manual-name-wrapper" class="mb-3 {{ old('borrower_type') === 'guru' ? '' : 'd-none' }}">
                            <label for="name" class="form-label small fw-semibold">Nama Lengkap <span
                                    class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" class="form-control" placeholder="Nama Guru / Pengajar"
                                value="{{ old('name') }}" {{ old('borrower_type') === 'guru' ? 'required' : '' }}>
                        </div>

                        <!-- Hidden rombel agar tetap terkirim ke backend saat mode Siswa -->
                        <input type="hidden" name="rombel" id="rombel" value="{{ old('rombel') }}">
                    </div>

                    <div class="card border-0 shadow-sm rounded-4 p-4">
                        <h5 class="fw-bold mb-3 pb-2 border-bottom">2. Waktu & Lokasi Penggunaan</h5>

                        <div class="mb-3">
                            <label for="booking_date" class="form-label small fw-semibold">Tanggal Pemakaian <span
                                    class="text-danger">*</span></label>
                            <input type="date" name="booking_date" id="booking_date" class="form-control"
                                value="{{ old('booking_date', date('Y-m-d')) }}" min="{{ date('Y-m-d') }}" required>
                            <div id="h1-warning" class="small text-danger mt-1 d-none fw-bold">Perhatian: Pinjam
                                lebih dari 1 unit wajib H-1 (besok atau seterusnya).</div>
                        </div>

                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label for="start_time" class="form-label small fw-semibold">Jam Mulai <span
                                        class="text-danger">*</span></label>
                                <input type="time" name="start_time" id="start_time" class="form-control"
                                    value="{{ old('start_time', '08:00') }}" required>
                            </div>
                            <div class="col-6">
                                <label for="end_time" class="form-label small fw-semibold">Jam Selesai <span
                                        class="text-danger">*</span></label>
                                <input type="time" name="end_time" id="end_time" class="form-control"
                                    value="{{ old('end_time', '15:00') }}" required>
                            </div>
                        </div>

                        <!-- Pilihan Cepat Jam Booking -->
                        <div class="d-flex gap-1 mb-3 flex-wrap">
                            <span class="text-muted small me-1 align-self-center" style="font-size: 11px;">Preset Jam:</span>
                            <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 rounded-pill preset-booking-btn" style="font-size: 11px;" data-start="07:30" data-end="12:00">07:30 - 12:00</button>
                            <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 rounded-pill preset-booking-btn" style="font-size: 11px;" data-start="12:30" data-end="15:00">12:30 - 15:00</button>
                            <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 rounded-pill preset-booking-btn" style="font-size: 11px;" data-start="08:00" data-end="15:00">Seharian (15:00)</button>
                        </div>
{{-- 
                        <div class="mb-3">
                            <label for="room" class="form-label small fw-semibold">Ruang Pengambilan / Lab <span
                                    class="text-danger">*</span></label>
                            <select name="room" id="room" class="form-select" required>
                                <option value="">Pilih ruang pengambilan</option>
                                <option value="Ruang 202" {{ old('room') === 'Ruang 202' ? 'selected' : '' }}>202</option>
                                <option value="Ruang 321" {{ old('room') === 'Ruang 321' ? 'selected' : '' }}>321</option>
                            </select>
                        </div> --}}

                        <div class="mb-3">
                            <label for="purpose" class="form-label small fw-semibold">Tujuan Penggunaan <span
                                    class="text-danger">*</span></label>
                            <textarea name="purpose" id="purpose" class="form-control" rows="2"
                                placeholder="Contoh: Praktikum Web Laravel / Ujian Praktik Mandiri"
                                required>{{ old('purpose') }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Kolom Kanan: Pilihan Laptop & SOP -->
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                            <div>
                                <h5 class="fw-bold mb-0">3. Pilih Unit Laptop</h5>
                                <span class="text-muted small">Klik pada kotak laptop atau gunakan tombol cepat</span>
                            </div>
                            <span class="badge bg-primary rounded-pill px-3 py-2" id="selected-counter">0 Laptop
                                Dipilih</span>
                        </div>

                        <!-- Tombol Cepat Pilih Laptop Booking -->
                        <div
                            class="bg-light p-2 px-3 rounded-3 mb-3 border d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="d-flex align-items-center gap-1">
                                <button type="button"
                                    class="btn btn-outline-primary btn-sm rounded-pill py-1 px-3 fw-semibold"
                                    id="btn-select-all-booking">
                                    Pilih Semua
                                </button>
                                <button type="button"
                                    class="btn btn-outline-secondary btn-sm rounded-pill py-1 px-3 fw-semibold"
                                    id="btn-deselect-all-booking">
                                    Batal
                                </button>
                            </div>
                            <div class="d-flex align-items-center gap-1">
                                <span class="small text-muted fw-semibold">Pilih Cepat:</span>
                                <input type="number" id="quick-count-booking"
                                    class="form-control form-control-sm text-center" style="width: 65px;" min="1"
                                    max="{{ $laptops->count() }}" placeholder="Jml">
                                <button type="button" class="btn btn-primary btn-sm rounded-pill py-1 px-3 fw-bold"
                                    id="btn-quick-select-booking">
                                    Pilihkan
                                </button>
                            </div>
                        </div>

                        <div class="mb-3">
                            <input type="text" id="laptop-search" class="form-control form-control-sm"
                                placeholder="Cari tipe atau nomor seri laptop...">
                        </div>

                        <div class="d-flex flex-column gap-2" id="laptop-container"
                            style="max-height: 400px; overflow-y: auto; padding-right: 4px;">
                            @forelse ($laptops as $laptop)
                                @php
                                    $isSelected = collect(old('laptop_ids', []))->contains((string) $laptop->id_laptop);
                                    $approvedDates = $laptop->reservationLaptops
                                        ?->filter(fn($rl) => $rl->reservation && $rl->reservation->status === 'disetujui')
                                        ?->map(fn($rl) => $rl->reservation->booking_date->format('Y-m-d'))
                                        ?->values()
                                        ?->all() ?? [];
                                    $pendingReservations = $laptop->reservationLaptops
                                        ?->filter(fn($rl) => $rl->reservation && $rl->reservation->status === 'menunggu')
                                        ?->map(fn($rl) => [
                                            'date' => $rl->reservation->booking_date->format('Y-m-d'),
                                            'name' => $rl->reservation->name,
                                        ])
                                        ?->values()
                                        ?->all() ?? [];
                                @endphp
                                <label
                                    class="laptop-card p-3 rounded-3 d-flex align-items-center gap-3 {{ $isSelected ? 'selected' : '' }}"
                                    data-approved-dates="{{ json_encode($approvedDates) }}"
                                    data-pending-reservations="{{ json_encode($pendingReservations) }}">
                                    <input type="checkbox" name="laptop_ids[]" value="{{ $laptop->id_laptop }}" data-room="{{ $laptop->room ?? '' }}" 
                                        class="form-check-input mt-0 laptop-checkbox" {{ $isSelected ? 'checked' : '' }}>
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="fw-bold text-primary">{{ $laptop->serial_number }}</span>
                                            <div class="badge-status-container">
                                                <span class="badge bg-success-subtle text-success small">Tersedia</span>
                                            </div>
                                        </div>
                                        <div class="text-dark small fw-semibold">{{ $laptop->name }}</div>
                                        <div class="text-muted small">Ruang Asal: {{ $laptop->room ?? 'Lab PPLG' }}</div>
                                    </div>
                                </label>
                            @empty
                                <div class="alert alert-warning mb-0">Tidak ada unit laptop yang siap dipinjam saat ini.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Kotak Persetujuan SOP Laboratorium -->
                    <div class="card border-0 shadow-sm rounded-4 p-4">
                        <h5 class="fw-bold mb-3 pb-2 border-bottom">4. SOP Peminjaman Alat Laboratorium</h5>

                        <div class="alert alert-light border small text-muted mb-3"
                            style="max-height: 160px; overflow-y: auto;">
                            <strong class="text-dark d-block mb-1">Standar Operasional Prosedur (SOP) Lab PPLG:</strong>
                            <ol class="mb-0 ps-3">
                                <li>Setiap peminjam wajib menjaga kebersihan dan keutuhan fisik laptop beserta charger
                                    bawaannya.</li>
                                <li>Dilarang mengunduh berkas berbahaya, game ilegal, atau mengubah konfigurasi sistem
                                    tanpa izin laboran.</li>
                                <li>Laptop wajib dikembalikan paling lambat pukul 15.00 WIB pada hari peminjaman atau
                                    sesuai jam selesai booking.</li>
                                <li>Segala kerusakan fisik (layar pecah, keyboard patah, lecet berat) atau kehilangan
                                    menjadi tanggung jawab peminjam.</li>
                                <li>Hasil pengajuan booking harus mendapat persetujuan (ACC) dari Guru / Laboran sebelum
                                    unit dapat diambil.</li>
                            </ol>
                        </div>

                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" name="sop_agreed" value="1" id="sop_agreed"
                                required {{ old('sop_agreed') ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold text-dark small" for="sop_agreed">
                                Saya telah membaca, memahami, dan menyetujui seluruh SOP Peminjaman Laboratorium PPLG di
                                atas. <span class="text-danger">*</span>
                            </label>
                        </div>

                        <button type="submit" class="btn btn-primary fw-bold w-100 py-3 rounded-pill shadow-sm"
                            id="btn-submit">
                            Kirim Pengajuan Booking Laptop
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const checkboxes = document.querySelectorAll('.laptop-checkbox');
            const counter = document.getElementById('selected-counter');
            const bookingDateInput = document.getElementById('booking_date');
            const h1Warning = document.getElementById('h1-warning');
            const searchInput = document.getElementById('laptop-search');
            const nisInput = document.getElementById('nis');
            const btnLookup = document.getElementById('btn-lookup-nis');
            const nisFeedback = document.getElementById('nis-feedback');

            // Toggle Tipe Peminjam (Siswa vs Guru)
            const typeMurid = document.getElementById('type_murid');
            const typeGuru = document.getElementById('type_guru');
            const guruWrapper = document.getElementById('guru-wrapper');
            const muridNisWrapper = document.getElementById('murid-nis-wrapper');
            const manualNameWrapper = document.getElementById('manual-name-wrapper');
            const teacherPicker = document.getElementById('teacher_picker');
            const nameInput = document.getElementById('name');
            const rombelInput = document.getElementById('rombel');
            function toggleBorrowerType() {
                const isGuru = typeGuru && typeGuru.checked;
                if (guruWrapper) guruWrapper.classList.toggle('d-none', !isGuru);
                if (muridNisWrapper) muridNisWrapper.classList.toggle('d-none', isGuru);
                if (manualNameWrapper) manualNameWrapper.classList.toggle('d-none', !isGuru);
                nisInput.required = !isGuru;
                nameInput.required = isGuru;
                if (isGuru) {
                    nameInput.placeholder = 'Nama Guru / Pengajar';
                } else {
                    nameInput.value = '';
                    rombelInput.value = '';
                    nisFeedback.innerHTML = '';
                }
            }

            typeMurid?.addEventListener('change', toggleBorrowerType);
            typeGuru?.addEventListener('change', toggleBorrowerType);

            teacherPicker?.addEventListener('change', function () {
                if (this.value && this.value !== '__manual__') {
                    nameInput.value = this.value;
                } else if (this.value === '__manual__') {
                    nameInput.value = '';
                    nameInput.focus();
                }
            });

            function updateLaptopAvailability() {
                const selectedDate = bookingDateInput.value;

                document.querySelectorAll('.laptop-card').forEach(card => {
                    const cb = card.querySelector('.laptop-checkbox');
                    const badgeContainer = card.querySelector('.badge-status-container');
                    let approvedDates = [];
                    let pendingReservations = [];

                    try {
                        approvedDates = JSON.parse(card.dataset.approvedDates || '[]');
                        pendingReservations = JSON.parse(card.dataset.pendingReservations || '[]');
                    } catch (e) {}

                    if (approvedDates.includes(selectedDate)) {
                        // Sudah di-ACC orang lain pada tanggal ini
                        card.classList.add('disabled-card');
                        card.classList.remove('selected');
                        cb.checked = false;
                        cb.disabled = true;
                        if (badgeContainer) {
                            badgeContainer.innerHTML = '<span class="badge bg-secondary text-white small">Sudah di-ACC (Tidak Tersedia)</span>';
                        }
                    } else {
                        card.classList.remove('disabled-card');
                        cb.disabled = false;
                        const pending = pendingReservations.find(p => p.date === selectedDate);
                        if (badgeContainer) {
                            if (pending) {
                                badgeContainer.innerHTML = `<span class="badge bg-warning-subtle text-warning-emphasis border small">Menunggu ACC (${pending.name})</span>`;
                            } else {
                                badgeContainer.innerHTML = '<span class="badge bg-success-subtle text-success small">Tersedia</span>';
                            }
                        }
                    }
                });

                updateCounterAndCheckRule();
            }

            function updateCounterAndCheckRule() {
                let selectedCount = 0;
                checkboxes.forEach(cb => {
                    const card = cb.closest('.laptop-card');
                    if (cb.checked && !cb.disabled) {
                        selectedCount++;
                        card.classList.add('selected');
                    } else {
                        card.classList.remove('selected');
                        if (cb.disabled) {
                            cb.checked = false;
                        }
                    }
                });

                counter.textContent = `${selectedCount} Laptop Dipilih`;

                // Cek Aturan H-1
                const todayStr = new Date().toISOString().split('T')[0];
                const selectedDate = bookingDateInput.value;

                if (selectedCount > 1 && selectedDate === todayStr) {
                    h1Warning.classList.remove('d-none');
                } else {
                    h1Warning.classList.add('d-none');
                }
            }

            checkboxes.forEach(cb => {
                cb.addEventListener('change', updateCounterAndCheckRule);
            });

            bookingDateInput.addEventListener('change', updateLaptopAvailability);
            updateLaptopAvailability();

            // Tombol Quick Select Booking
            document.getElementById('btn-select-all-booking')?.addEventListener('click', function () {
                checkboxes.forEach(cb => {
                    const card = cb.closest('.laptop-card');
                    if (!card.classList.contains('d-none') && !cb.disabled) {
                        cb.checked = true;
                    }
                });
                updateCounterAndCheckRule();
            });

            document.getElementById('btn-deselect-all-booking')?.addEventListener('click', function () {
                checkboxes.forEach(cb => {
                    if (!cb.disabled) {
                        cb.checked = false;
                    }
                });
                updateCounterAndCheckRule();
            });

            document.getElementById('btn-quick-select-booking')?.addEventListener('click', function () {
                const count = parseInt(document.getElementById('quick-count-booking').value, 10);
                if (isNaN(count) || count < 1) {
                    alert('Masukkan jumlah laptop yang valid.');
                    return;
                }
                checkboxes.forEach(cb => {
                    if (!cb.disabled) cb.checked = false;
                });
                let selectedSoFar = 0;
                checkboxes.forEach(cb => {
                    const card = cb.closest('.laptop-card');
                    if (!card.classList.contains('d-none') && !cb.disabled && selectedSoFar < count) {
                        cb.checked = true;
                        selectedSoFar++;
                    }
                });
                updateCounterAndCheckRule();
            });

            // Handler Preset Jam Booking
            const startTimeInput = document.getElementById('start_time');
            const endTimeInput = document.getElementById('end_time');

            document.querySelectorAll('.preset-booking-btn').forEach(btn => {
                btn.addEventListener('click', function () {
                    startTimeInput.value = this.dataset.start;
                    endTimeInput.value = this.dataset.end;

                    document.querySelectorAll('.preset-booking-btn').forEach(b => b.classList.replace('btn-primary', 'btn-outline-primary'));
                    this.classList.replace('btn-outline-primary', 'btn-primary');
                });
            });

            // Filter Pencarian Laptop
            searchInput.addEventListener('input', function (e) {
                const keyword = e.target.value.toLowerCase();
                document.querySelectorAll('.laptop-card').forEach(card => {
                    card.classList.toggle('d-none', !card.textContent.toLowerCase().includes(keyword));
                });
            });

            // Lookup NIS Otomatis
            async function lookupNis() {
                const nis = nisInput.value.trim();
                nameInput.value = '';
                rombelInput.value = '';
                if (!nis) {
                    nisFeedback.innerHTML = '<span class="text-danger">Masukkan NIS terlebih dahulu.</span>';
                    return;
                }
    

                nisFeedback.innerHTML = '<span class="text-muted">Mencari siswa...</span>';

                try {
                    const res = await fetch(`{{ url('/booking/siswa') }}/${encodeURIComponent(nis)}`);
                    const data = await res.json();

                    if (!res.ok || !data.success) {
                        nisFeedback.innerHTML = `<span class="text-danger">${data.message || 'Siswa tidak ditemukan.'}</span>`;
                        return;
                    }

                    document.getElementById('name').value = data.student.name || '';
                    document.getElementById('rombel').value = data.student.rombel || '';
                    nisFeedback.innerHTML = `<span class="text-success">Data ${data.student.name} ditemukan.</span>`;
                } catch (err) {
                    nisFeedback.innerHTML = '<span class="text-danger">Gagal menghubungi server.</span>';
                }
            }

            btnLookup.addEventListener('click', lookupNis);
            nisInput.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    lookupNis();
                }
            });
        });
    </script>
</body>

</html>
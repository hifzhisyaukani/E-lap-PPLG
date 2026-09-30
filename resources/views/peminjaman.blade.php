@extends('layout.app')

@push('style')
    <style>
        html,
        body {
            overflow-x: hidden;
        }
    </style>
@endpush

@section('content')
    <div class="container-fluid p-4">
        <!-- HEADER HALAMAN -->
        <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
            <div>
                <h1 class="h3 fw-bold text-dark mb-1">Registrasi Peminjaman Baru</h1>
                <p class="text-muted small mb-0">Identifikasi siswa, pilih laptop, dan catat penanggung jawab peminjaman</p>
            </div>
            <div
                style="display: flex; align-items: center; gap: 8px; padding: 8px 16px; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 9999px; font-size: 13px; font-weight: 500; color: #0F172A;">
                <svg style="width: 16px; height: 16px; color: #64748B;" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="18" height="18" x="3" y="4" rx="2" ry="2" />
                    <line x1="16" x2="16" y1="2" y2="6" />
                    <line x1="8" x2="8" y1="2" y2="6" />
                    <line x1="3" x2="21" y1="10" y2="10" />
                </svg>
                <span id="current-date">Memuat tanggal...</span>
            </div>
        </div>

        <!-- MAIN CONTENT GRID -->
        <div class="row g-4">
            <!-- KOLOM KIRI: SCANNER & DATA SISWA -->
            <div class="col-lg-5 col-xl-5">
                <div class="d-flex flex-column gap-4">

                    <!-- CARD PINDAI KARTU -->
                    <div class="card border-0 shadow-sm rounded-4 p-4">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <span class="bg-primary rounded p-1 d-inline-flex">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="white"
                                    class="bi bi-qr-code-scan" viewBox="0 0 16 16">
                                    <path
                                        d="M0 .5A.5.5 0 0 1 .5 0h3a.5.5 0 0 1 0 1H1v2.5a.5.5 0 0 1-1 0zm12 0a.5.5 0 0 1 .5-.5h3a.5.5 0 0 1 .5.5v3a.5.5 0 0 1-1 0V1h-2.5a.5.5 0 0 1-.5-.5M.5 12a.5.5 0 0 1 .5.5V15h2.5a.5.5 0 0 1 0 1h-3a.5.5 0 0 1-.5-.5v-3a.5.5 0 0 1 .5-.5m15 0a.5.5 0 0 1 .5.5v3a.5.5 0 0 1-.5.5h-3a.5.5 0 0 1 0-1H15v-2.5a.5.5 0 0 1 .5-.5" />
                                </svg>
                            </span>
                            <h2 class="h6 fw-bold text-dark mb-0">Pindai Kartu Siswa</h2>
                        </div>

                        <!-- AREA KAMERA / SCANNER -->
                        <div class="bg-dark rounded-3 d-flex flex-column justify-content-center align-items-center position-relative overflow-hidden mb-3"
                            style="height: 180px;">
                            <div class="w-100 border-bottom border-light border-2 opacity-50 position-absolute"
                                style="top: 50%;"></div>
                            <small class="text-white-50">Kamera Aktif / Menunggu Kartu...</small>
                        </div>

                        <div class="d-flex justify-content-between align-items-center gap-3">
                            <span class="text-muted small">Arahkan kartu siswa ke kamera atau masukkan NIS secara
                                manual</span>
                            <button class="btn btn-outline-primary btn-sm rounded-3 fw-bold flex-shrink-0 px-3 py-2">
                                Input NIS Manual
                            </button>
                        </div>
                    </div>

                    <!-- CARD DATA SISWA TERDETEKSI -->
                    <div class="card border border-success shadow-sm rounded-4 p-4 bg-white">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="bg-success rounded p-1 d-inline-flex">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="white"
                                        class="bi bi-person-check-fill" viewBox="0 0 16 16">
                                        <path fill-rule="evenodd"
                                            d="M15.854 5.146a.5.5 0 0 1 0 .708l-3 3a.5.5 0 0 1-.708 0l-1.5-1.5a.5.5 0 0 1 .708-.708L12.5 7.793l2.646-2.647a.5.5 0 0 1 .708 0" />
                                        <path d="M1 14s-1 0-1-1 1-4 6-4 6 3 6 4-1 1-1 1zm5-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6" />
                                    </svg>
                                </span>
                                <h2 class="h6 fw-bold text-dark mb-0">Data Siswa Terdeteksi</h2>
                            </div>
                            <span class="badge bg-success-subtle text-success fw-bold px-2 py-1 rounded">VALID</span>
                        </div>

                        <hr class="text-muted opacity-25 my-2">

                        <div class="d-flex flex-column gap-3 mt-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted small fw-medium">Nama Lengkap</span>
                                <span class="fw-bold text-dark fs-7">Muhammad Fathur Rahman</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted small fw-medium">Nomor Induk Siswa</span>
                                <span class="fw-semibold text-dark fs-7">212210459</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted small fw-medium">Kelas Kejuruan</span>
                                <span class="fw-bold text-primary fs-7">XII PPLG 2 (RPL)</span>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- KOLOM KANAN: PILIH LAPTOP & INFORMASI PENANGGUNG JAWAB -->
            <div class="col-lg-7 col-xl-7">
                <div class="card border-0 shadow-sm rounded-4 p-4">

                    <!-- PILIH LAPTOP TERSEDIA -->
                    <div class="mb-4">
                        <h2 class="h6 fw-bold text-dark mb-1">Pilih Laptop Tersedia</h2>
                        <p class="text-muted small mb-3">Pilih satu laptop yang akan dipinjamkan kepada siswa.</p>

                        <!-- SEARCH BAR -->
                        <div class="input-group mb-3">
                            <span class="input-group-text bg-light border-end-0 text-muted">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor"
                                    class="bi bi-search" viewBox="0 0 16 16">
                                    <path
                                        d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001q.044.06.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1 1 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0" />
                                </svg>
                            </span>
                            <input type="text" class="form-control bg-light border-start-0 text-muted small"
                                placeholder="Cari model atau nomor laptop...">
                        </div>

                        <!-- LIST LAPTOP -->
                        <div class="d-flex flex-column gap-2">
                            <!-- ITEM 1 (TERPILIH) -->
                            <label
                                class="p-3 bg-white border border-2 border-primary rounded-3 d-flex align-items-center gap-3 cursor-pointer">
                                <input type="radio" name="laptop_id" value="1" class="form-check-input mt-0" checked>
                                <div class="w-100">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-bold text-dark">L-PPLG-012</span>
                                        <span class="badge bg-success-subtle text-success fw-bold">BAIK</span>
                                    </div>
                                    <span class="text-muted small fw-medium d-block">Lenovo ThinkPad L14 Gen 2</span>
                                </div>
                            </label>

                            <!-- ITEM 2 -->
                            <label class="p-3 bg-white border rounded-3 d-flex align-items-center gap-3 cursor-pointer">
                                <input type="radio" name="laptop_id" value="2" class="form-check-input mt-0">
                                <div class="w-100">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-bold text-dark">L-PPLG-015</span>
                                        <span class="badge bg-success-subtle text-success fw-bold">BAIK</span>
                                    </div>
                                    <span class="text-muted small fw-medium d-block">Asus ExpertBook P14</span>
                                </div>
                            </label>

                            <!-- ITEM 3 -->
                            <label class="p-3 bg-white border rounded-3 d-flex align-items-center gap-3 cursor-pointer">
                                <input type="radio" name="laptop_id" value="3" class="form-check-input mt-0">
                                <div class="w-100">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-bold text-dark">L-PPLG-003</span>
                                        <span class="badge bg-warning-subtle text-warning fw-bold">ADA LECET</span>
                                    </div>
                                    <span class="text-muted small fw-medium d-block">Lenovo ThinkPad L14 Gen 2</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- FORM PENANGGUNG JAWAB -->
                    <div class="mb-4">
                        <h2 class="h6 fw-bold text-dark mb-1">Informasi Penanggung Jawab</h2>
                        <p class="text-muted small mb-3">Catat penanggung jawab peminjaman sebelum konfirmasi.</p>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label text-muted small fw-semibold mb-1">Guru / Laboran Penyerah</label>
                                <input type="text" class="form-control bg-light border-0 fw-semibold text-dark"
                                    value="Pak Ahmad" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-muted small fw-semibold mb-1">Ruang Penggunaan</label>
                                <input type="text" class="form-control bg-light border-0 fw-semibold text-dark"
                                    value="Laboratorium PPLG">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-muted small fw-semibold mb-1">Guru Penanggung Jawab</label>
                                <input type="text" class="form-control bg-light border-0 fw-semibold text-dark"
                                    value="Ibu Rina Widyastuti">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-muted small fw-semibold mb-1">Lokasi Peminjam Saat Ini</label>
                                <input type="text" class="form-control bg-light border-0 fw-semibold text-dark"
                                    value="Ruang 12 PPLG">
                            </div>
                        </div>
                    </div>

                    <!-- ALERT BATAS WAKTU -->
                    <div class="bg-light border rounded-3 p-3 mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-bold text-dark small">Batas Waktu Peminjaman</span>
                            <span class="badge bg-success-subtle text-success fw-bold">08.00-15.00</span>
                        </div>
                        <p class="text-muted small mb-0">Pastikan siswa mengembalikan laptop pada jam yang telah ditentukan.
                        </p>
                    </div>

                    <!-- SUBMIT BUTTON -->
                    <button type="submit"
                        class="btn btn-primary btn-lg w-100 fw-bold py-3 rounded-3 shadow-sm d-flex align-items-center justify-content-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor"
                            class="bi bi-check-circle-fill" viewBox="0 0 16 16">
                            <path
                                d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0m-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z" />
                        </svg>
                        Konfirmasi Peminjaman
                    </button>

                </div>
            </div>
        </div>
    </div>
@endsection

{{-- Pindahkan script ke stack script bawaan Blade --}}
@push('script')
    <script>document.addEventListener("DOMContentLoaded", function () { const today = new Date(); const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }; const formattedDate = today.toLocaleDateString('id-ID', options); const dateElement = document.getElementById("current-date"); if (dateElement) { dateElement.textContent = formattedDate; } }); </script>
@endpush
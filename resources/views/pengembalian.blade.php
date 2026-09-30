@extends('layout.app')

@section('content')
    <div class="container-fluid p-4">
        <!-- HEADER HALAMAN -->
        <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
            <div>
                <h1 class="h3 fw-bold text-dark mb-1">Registrasi Pengembalian Laptop</h1>
                <p class="text-muted small mb-0">Pindai barcode/QR unit, catat ruang terakhir, dan tandai pemeriksaan
                    sebelum diterima</p>
            </div>
            <!-- TANGGAL OTOMATIS -->
            <div class="bg-white border px-3 py-2 rounded-pill shadow-sm">
                <span class="text-dark fs-7 fw-medium" id="current-date">Memuat tanggal...</span>
            </div>
        </div>

        <!-- MAIN CONTENT GRID -->
        <div class="row g-4">
            <!-- KOLOM KIRI: SCANNER QR -->
            <div class="col-lg-6 col-xl-6">
                <div class="card border-0 shadow-sm rounded-4 p-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="bg-primary rounded p-1 d-inline-flex">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="white"
                                class="bi bi-qr-code-scan" viewBox="0 0 16 16">
                                <path
                                    d="M0 .5A.5.5 0 0 1 .5 0h3a.5.5 0 0 1 0 1H1v2.5a.5.5 0 0 1-1 0zm12 0a.5.5 0 0 1 .5-.5h3a.5.5 0 0 1 .5.5v3a.5.5 0 0 1-1 0V1h-2.5a.5.5 0 0 1-.5-.5M.5 12a.5.5 0 0 1 .5.5V15h2.5a.5.5 0 0 1 0 1h-3a.5.5 0 0 1-.5-.5v-3a.5.5 0 0 1 .5-.5m15 0a.5.5 0 0 1 .5.5v3a.5.5 0 0 1-.5.5h-3a.5.5 0 0 1 0-1H15v-2.5a.5.5 0 0 1 .5-.5" />
                            </svg>
                        </span>
                        <h2 class="h6 fw-bold text-dark mb-0">Scan QR Siswa / Unit Laptop</h2>
                    </div>

                    <!-- AREA SCANNER / KAMERA -->
                    <div class="bg-dark rounded-3 d-flex flex-column justify-content-center align-items-center position-relative overflow-hidden mb-3"
                        style="height: 180px;">
                        <!-- GARIS HIJAU SCANNER -->
                        <div class="w-100 border-bottom border-success border-2 opacity-75 position-absolute"
                            style="top: 50%;"></div>
                        <small class="text-white-50">Menunggu Pemindaian QR...</small>
                    </div>

                    <div class="d-flex justify-content-between align-items-center gap-3">
                        <span class="text-muted small">Scan QR Code siswa untuk mencocokkan riwayat transaksi aktif secara
                            instan.</span>
                        <button type="button"
                            class="btn btn-outline-primary btn-sm rounded-3 fw-bold flex-shrink-0 px-3 py-2">
                            Input NIS Manual
                        </button>
                    </div>
                </div>
            </div>

            <!-- KOLOM KANAN: DATA SISWA & LAPTOP TERDETEKSI -->
            <div class="col-lg-6 col-xl-6">
                <div class="card border border-success shadow-sm rounded-4 p-4 bg-white">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="bg-success rounded p-1 d-inline-flex">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="white"
                                    class="bi bi-laptop-fill" viewBox="0 0 16 16">
                                    <path
                                        d="M2.5 2A1.5 1.5 0 0 0 1 3.5V12h14V3.5A1.5 1.5 0 0 0 13.5 2zM0 12.5h16a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 0 12.5" />
                                </svg>
                            </span>
                            <h2 class="h6 fw-bold text-dark mb-0">Siswa & Laptop Ditemukan</h2>
                        </div>
                        <span class="badge bg-success-subtle text-success fw-bold px-2 py-1 rounded">AKTIF</span>
                    </div>

                    <hr class="text-muted opacity-25 my-2">

                    <!-- INFORMASI PEMINJAMAN -->
                    <div class="d-flex flex-column gap-3 my-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted small fw-medium">Nama Siswa</span>
                            <span class="fw-bold text-dark fs-7">Muhammad Fathur Rahman</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted small fw-medium">NIS / Kelas</span>
                            <span class="fw-semibold text-dark fs-7">212210459 • XII PPLG 2</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted small fw-medium">Laptop Dipinjam</span>
                            <span class="fw-semibold text-dark fs-7">Lenovo ThinkPad L14 Gen 2</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted small fw-medium">Kode Laptop</span>
                            <span class="fw-extrabold text-primary fs-7">L-PPLG-012</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted small fw-medium">Waktu Peminjaman</span>
                            <span class="fw-medium text-dark fs-7">Rabu, 6 Agt 2026 • 07:30 WIB</span>
                        </div>
                    </div>

                    <hr class="text-muted opacity-25 my-2">

                    <!-- RUANG & PENANGGUNG JAWAB -->
                    <div class="d-flex flex-column gap-2 mb-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted small fw-medium">Dikembalikan kepada</span>
                            <span class="fw-bold text-dark fs-7">Pak Ahmad</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted small fw-medium">Ruang terakhir</span>
                            <span class="fw-bold text-dark fs-7">Laboratorium PPLG</span>
                        </div>
                    </div>

                    <!-- TOMBOL KONFIRMASI -->
                    <button type="submit"
                        class="btn btn-success btn-lg w-100 fw-bold py-3 rounded-3 shadow-sm d-flex align-items-center justify-content-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor"
                            class="bi bi-check-circle-fill" viewBox="0 0 16 16">
                            <path
                                d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0m-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z" />
                        </svg>
                        Konfirmasi Pengembalian
                    </button>

                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const today = new Date();
            const options = {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            };
            document.getElementById('current-date').innerText = today.toLocaleDateString('id-ID', options);
        });
    </script>
@endpush
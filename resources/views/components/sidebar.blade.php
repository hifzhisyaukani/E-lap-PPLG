<aside class="navbar navbar-vertical navbar-expand-lg border-end bg-white"
    style="width: 260px; height: 100vh; position: fixed; top: 0; left: 0; z-index: 1000;">
    <div class="container-fluid d-flex flex-column justify-content-between h-100 py-3 px-3">

        <!-- BAGIAN ATAS: LOGO & MENU NAVIGASI -->
        <div class="w-100">
            <!-- BRAND LOGO -->
            <div class="brand-header mb-4">
                <a href="" class="text-decoration-none">
                    <h1 class="text-primary fw-bold fs-3 mb-0" style="color: #2563EB !important;">E-lap PPLG</h1>
                    <small class="text-muted fs-6">Sistem Peminjaman Laptop</small>
                </a>
            </div>

            <!-- MENU NAVIGASI -->
            <ul class="nav nav-pills flex-column gap-1 w-100">

                <!-- DASHBOARD -->
                <li class="nav-item">
                    <a href="{{ route('dashboard') }}"
                        class="nav-link d-flex align-items-center gap-3 py-2 px-3 rounded-2
                        {{ request()->routeIs('admin.dashboard') ? 'active bg-primary-subtle text-primary fw-bold' : 'text-dark' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="20" height="20" viewBox="0 0 24 24"
                            stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round"
                            stroke-linejoin="round">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                            <path d="M5 12l-2 0l9 -9l9 9l-2 0" />
                            <path d="M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2 -2v-7" />
                            <path d="M9 21v-6a2 2 0 0 1 2 -2h2a2 2 0 0 1 2 2v6" />
                        </svg>
                        <span>Dashboard</span>
                    </a>
                </li>

                <!-- PEMINJAMAN -->
                <li class="nav-item">
                    <a href="{{ route('peminjaman') }}"
                        class="nav-link d-flex align-items-center gap-3 py-2 px-3 rounded-2 {{ request()->routeIs('admin.book-categories.index') ? 'active bg-primary-subtle text-primary fw-bold' : 'text-dark' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="20" height="20" viewBox="0 0 24 24"
                            stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round"
                            stroke-linejoin="round">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                            <path d="M17 7l-10 10" />
                            <path d="M8 7l9 0l0 9" />
                        </svg>
                        <span>Peminjaman</span>
                    </a>
                </li>

                <!-- PENGEMBALIAN -->
                <li class="nav-item">
                    <a href="{{ route('pengembalian') }}"
                        class="nav-link d-flex align-items-center gap-3 py-2 px-3 rounded-2 {{ request()->routeIs('admin.subscription-packages.index') ? 'active bg-primary-subtle text-primary fw-bold' : 'text-dark' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="20" height="20" viewBox="0 0 24 24"
                            stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round"
                            stroke-linejoin="round">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                            <path d="M7 7l10 10" />
                            <path d="M17 8l0 9l-9 0" />
                        </svg>
                        <span>Pengembalian</span>
                    </a>
                </li>

                <!-- DATA SISWA -->
                <li class="nav-item">
                    <a href="{{ route('siswa.index') }}"
                        class="nav-link d-flex align-items-center gap-3 py-2 px-3 rounded-2 {{ request()->routeIs('siswa.*') ? 'active bg-primary-subtle text-primary fw-bold' : 'text-dark' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="20" height="20" viewBox="0 0 24 24"
                            stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round"
                            stroke-linejoin="round">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                            <path d="M8 7a4 4 0 1 0 8 0a4 4 0 0 0 -8 0" />
                            <path d="M6 21v-2a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v2" />
                        </svg>
                        <span>Data Siswa</span>
                    </a>
                </li>

                <!-- DATA LAPTOP -->
                <li class="nav-item">
                    <a href="{{ route('laptop.index') }}"
                        class="nav-link d-flex align-items-center gap-3 py-2 px-3 rounded-2 text-dark">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="20" height="20" viewBox="0 0 24 24"
                            stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round"
                            stroke-linejoin="round">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                            <rect x="3" y="4" width="18" height="12" rx="1" />
                            <path d="M2 20h20" />
                        </svg>
                        <span>Data Laptop</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('guru.index') }}"
                        class="nav-link d-flex align-items-center gap-3 py-2 px-3 rounded-2 text-dark">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="20" height="20" viewBox="0 0 24 24"
                            stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round"
                            stroke-linejoin="round">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                            <path d="M22 9l-10 -4l-10 4l10 4l10 -4v6" />
                            <path d="M6 10.6v5.4a6 3 0 0 0 12 0v-5.4" />
                        </svg>
                        <span>Data Guru</span>
                    </a>
                </li>

                <!-- RIWAYAT -->
                <li class="nav-item">
                    <a href="{{ route('riwayat') }}"
                        class="nav-link d-flex align-items-center gap-3 py-2 px-3 rounded-2 text-dark">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="20" height="20" viewBox="0 0 24 24"
                            stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round"
                            stroke-linejoin="round">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                            <path d="M12 8l0 4l2 2" />
                            <path d="M3 12a9 9 0 1 0 18 0a9 9 0 0 0 -18 0" />
                        </svg>
                        <span>Riwayat</span>
                    </a>
                </li>



            </ul>
        </div>

        <!-- BAGIAN BAWAH: LOGOUT & PROFIL USER -->
        <div class="w-100 d-flex flex-column gap-2 pt-3 border-top">
            <!-- TOMBOL LOGOUT -->
            <form action="{{ route('logout') }}" method="POST" class="m-0 p-0">
                @csrf
                <button type="submit"
                    class="btn btn-light text-danger border-0 d-flex align-items-center justify-content-start gap-3 py-2 px-3 rounded-3 w-100"
                    style="background-color: #F8FAFC;">
                    <svg xmlns="http://www.w3.org/2000/svg" class="icon text-danger" width="20" height="20"
                        viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round"
                        stroke-linejoin="round">
                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                        <path d="M14 8v-2a2 2 0 0 0 -2 -2h-7a2 2 0 0 0 -2 2v12a2 2 0 0 0 2 2h7a2 2 0 0 0 2 -2v-2" />
                        <path d="M9 12h12l-3 -3" />
                        <path d="M18 15l3 -3" />
                    </svg>
                    <span class="fw-semibold" style="color: #DC2626;">Logout</span>
                </button>
            </form>

            <!-- KARTU PROFIL USER -->
            <div class="p-2 rounded-3 d-flex align-items-center gap-2" style="background-color: #F8FAFC;">
                <div class="avatar text-primary fw-bold rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                    style="width: 36px; height: 36px; background-color: #EFF6FF; color: #2563EB !important;">
                    {{ strtoupper(substr(Auth::user()->name ?? 'Admin', 0, 2)) }}
                </div>
                <div class="lh-sm overflow-hidden flex-grow-1">
                    <div class="fw-bold text-dark text-truncate" style="font-size: 13px;">
                        {{ Auth::user()->name ?? 'Admin' }}
                    </div>
                    <small class="text-muted d-block text-truncate" style="font-size: 11px;">
                        {{ Auth::user()->role ?? 'Laboran PPLG' }}
                    </small>
                </div>
            </div>
        </div>

    </div>
</aside>
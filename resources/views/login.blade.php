@extends('layout.login')

@push('style')
    <style>
        /* Mengimpor Google Fonts Poppins */
        @import url('https://googleapis.com');

        :root {
            --primary-color: #2563eb;
            --primary-hover: #1d4ed8;
            --primary-focus-ring: rgba(37, 99, 235, 0.15);
            --bg-color: #f8fafc;
            --card-bg: #ffffff;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --text-placeholder: #94a3b8;
            --border-color: #e2e8f0;
            --radius-xl: 24px;
            --radius-lg: 12px;
            --radius-md: 8px;
            --shadow-card: 0 10px 32px -4px rgba(15, 23, 42, 0.08);
            --font-family: 'Poppins', sans-serif;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: var(--font-family);
            background-color: var(--bg-color);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .app-container {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        .hero-panel {
            flex: 0 0 45%;
            background-color: var(--primary-color);
            color: #ffffff;
            padding: 4rem 3.5rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        /* Hero Background Decorative Circles */
        .hero-blur-1 {
            position: absolute;
            top: -6rem;
            left: -6rem;
            width: 24rem;
            height: 24rem;
            background: rgba(59, 130, 246, 0.3);
            border-radius: 50%;
            filter: blur(48px);
            pointer-events: none;
        }

        .hero-blur-2 {
            position: absolute;
            bottom: -6rem;
            right: -6rem;
            width: 24rem;
            height: 24rem;
            background: rgba(29, 78, 216, 0.4);
            border-radius: 50%;
            filter: blur(48px);
            pointer-events: none;
        }

        .hero-header {
            position: relative;
            z-index: 10;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .hero-logo-box {
            width: 45px;
            /* Sedikit diperbesar agar logo terlihat jelas */
            height: 45px;
            border-radius: var(--radius-md);
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(8px);
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(255, 255, 255, 0.2);
            overflow: hidden;
        }

        .hero-logo-box .rounded {
            border-radius: var(--radius-md);
        }

        .hero-brand-title {
            font-size: 1.25rem;
            font-weight: 800;
            line-height: 1;
            color: #ffffff;
        }

        .hero-brand-subtitle {
            font-size: 0.75rem;
            font-weight: 600;
            color: #bfdbfe;
            margin-top: 2px;
        }

        .hero-body {
            position: relative;
            z-index: 10;
            margin: 3rem 0;
            max-width: 520px;
        }

        .hero-tag {
            display: inline-block;
            padding: 0.35rem 0.85rem;
            background: rgba(59, 130, 246, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            color: #dbeafe;
            margin-bottom: 1.25rem;
            backdrop-filter: blur(4px);
        }

        .hero-title {
            font-size: 2.25rem;
            font-weight: 800;
            line-height: 1.25;
            color: #ffffff;
            margin-bottom: 1.25rem;
            letter-spacing: -0.02em;
        }

        .hero-description {
            color: #dbeafe;
            font-size: 1rem;
            line-height: 1.6;
            font-weight: 400;
        }

        .hero-footer {
            position: relative;
            z-index: 10;
            border-top: 1px solid rgba(255, 255, 255, 0.15);
            padding-top: 1.5rem;
        }

        .hero-footer-main {
            font-size: 0.875rem;
            font-weight: 700;
            color: #ffffff;
        }

        .hero-footer-sub {
            font-size: 0.75rem;
            color: rgba(219, 234, 254, 0.8);
            margin-top: 2px;
        }

        .form-panel {
            flex: 1;
            background-color: var(--bg-color);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2.5rem 1.5rem;
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            background: var(--card-bg);
            border-radius: var(--radius-xl);
            padding: 2.5rem;
            box-shadow: var(--shadow-card);
            border: 1px solid var(--border-color);
        }

        .card-header {
            margin-bottom: 2rem;
        }

        .card-title {
            font-size: 1.75rem;
            font-weight: 800;
            color: var(--text-main);
            letter-spacing: -0.02em;
        }

        .card-subtitle {
            font-size: 0.875rem;
            color: var(--text-muted);
            margin-top: 0.5rem;
        }

        .form-group {
            margin-bottom: 1.25rem;
        }

        .form-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-main);
            margin-bottom: 0.5rem;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon-left {
            position: absolute;
            left: 1rem;
            color: var(--text-placeholder);
            pointer-events: none;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
        }

        .form-input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 2.75rem;
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            font-size: 0.875rem;
            color: var(--text-main);
            font-family: inherit;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
            outline: none;
        }

        .form-input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px var(--primary-focus-ring);
        }

        .form-input::placeholder {
            color: var(--text-placeholder);
        }

        .toggle-password-btn {
            position: absolute;
            right: 0.75rem;
            background: none;
            border: none;
            color: var(--text-placeholder);
            cursor: pointer;
            padding: 0.35rem;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            transition: color 0.2s ease;
        }

        .toggle-password-btn:hover {
            color: var(--text-muted);
        }

        .forgot-link-wrapper {
            display: flex;
            justify-content: flex-end;
            margin-top: 0.5rem;
        }

        .forgot-link {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--primary-color);
            text-decoration: none;
            transition: color 0.2s ease;
        }

        .forgot-link:hover {
            color: var(--primary-hover);
            text-decoration: underline;
        }

        .btn-submit {
            width: 100%;
            padding: 0.875rem 1rem;
            background-color: var(--primary-color);
            color: #ffffff;
            font-size: 0.875rem;
            font-weight: 700;
            border: none;
            border-radius: var(--radius-lg);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            box-shadow: 0 4px 14px 0 rgba(37, 99, 235, 0.3);
            transition: background-color 0.2s ease, transform 0.1s ease;
            margin-top: 0.5rem;
        }

        .btn-submit:hover {
            background-color: var(--primary-hover);
        }

        .btn-submit:active {
            transform: scale(0.98);
        }

        .btn-submit:disabled {
            opacity: 0.75;
            cursor: not-allowed;
        }

        .toast-box {
            position: fixed;
            bottom: 24px;
            right: 24px;
            z-index: 9999;
            display: flex;
            align-items: center;
            gap: 12px;
            background: #ffffff;
            border-radius: var(--radius-md);
            padding: 1rem 1.25rem;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.15);
            border: 1px solid var(--border-color);
            max-width: 360px;
            opacity: 0;
            transform: translateY(20px);
            transition: opacity 0.3s ease, transform 0.3s ease;
            pointer-events: none;
        }

        .toast-box.show {
            opacity: 1;
            transform: translateY(0);
            pointer-events: auto;
        }

        .toast-icon {
            color: var(--primary-color);
            font-size: 1.25rem;
            display: flex;
            align-items: center;
        }

        .toast-title {
            font-size: 0.875rem;
            font-weight: 700;
            color: var(--text-main);
        }

        .toast-message {
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-top: 2px;
        }

        @media (max-width: 1024px) {
            .app-container {
                flex-direction: column;
            }

            .hero-panel {
                flex: 0 0 auto;
                padding: 3rem 2rem;
            }

            .hero-body {
                margin: 2rem 0;
            }

            .hero-title {
                font-size: 1.75rem;
            }

            .form-panel {
                padding: 3rem 1.5rem;
            }
        }

        @media (max-width: 640px) {

            .hero-body,
            .hero-footer {
                display: none;
            }

            .hero-panel {
                padding: 1.5rem;
                border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            }

            .hero-header {
                justify-content: center;
                text-align: center;
            }

            .form-panel {
                padding: 1.5rem 1rem;
                align-items: flex-start;
            }

            .login-card {
                padding: 1.5rem;
                border-radius: var(--radius-lg);
                box-shadow: none;
                border: none;
                background: transparent;
            }

            .card-title {
                font-size: 1.5rem;
            }
        }
    </style>

@endpush

@push('scripts')
    <script>
        // Toggle Password Visibility Logic
        function togglePasswordVisibility() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            }
        }

        // Login Submit Simulation Handler
        function handleLogin(event) {
            event.preventDefault();
            const submitBtn = document.getElementById('submitBtn');
            const email = document.getElementById('email').value;

            // Show loading state on button
            submitBtn.disabled = true;
            submitBtn.innerHTML = `
                                                                                                                                                                                                                            <i class="fa-solid fa-circle-notch fa-spin text-sm"></i>
                                                                                                                                                                                                                            <span>Memproses...</span>
                                                                                                                                                                                                                        `;

            setTimeout(() => {
                // Reset button
                submitBtn.disabled = false;
                submitBtn.innerHTML = `
                                                                                                                                                                                                                                <span>Masuk</span>
                                                                                                                                                                                                                                <i class="fa-solid fa-arrow-right text-xs"></i>
                                                                                                                                                                                                                            `;

                // Show success toast
                showNotification(`Berhasil masuk sebagai ${email}`, 'success');
            }, 1200);
        }

        // Interactive Toast Message Handler
        function showNotification(message, type = 'info') {
            const toast = document.getElementById('toast');
            const toastTitle = document.getElementById('toastTitle');
            const toastMessage = document.getElementById('toastMessage');
            const toastIcon = document.getElementById('toastIcon');

            toastMessage.textContent = message;

            if (type === 'success') {
                toastTitle.textContent = 'Berhasil';
                toastIcon.className = 'w-8 h-8 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center shrink-0';
                toastIcon.innerHTML = '<i class="fa-solid fa-circle-check"></i>';
            } else {
                toastTitle.textContent = 'Informasi';
                toastIcon.className = 'w-8 h-8 rounded-xl bg-blue-500/20 text-blue-400 flex items-center justify-center shrink-0';
                toastIcon.innerHTML = '<i class="fa-solid fa-circle-info"></i>';
            }

            // Show Toast
            toast.classList.remove('translate-y-20', 'opacity-0', 'pointer-events-none');
            toast.classList.add('translate-y-0', 'opacity-100');

            // Hide Toast after 3 seconds
            setTimeout(() => {
                toast.classList.remove('translate-y-0', 'opacity-100');
                toast.classList.add('translate-y-20', 'opacity-0', 'pointer-events-none');
            }, 3000);
        }
    </script>
@endpush

@section('content')

    <body>
        <main class="app-container">

            <!-- Left Panel: Hero Banner -->
            <section class="hero-panel">
                <div class="hero-blur-1"></div>
                <div class="hero-blur-2"></div>

                <!-- Header Branding -->
                <header class="hero-header">
                    <div class="hero-logo-box">
                        <!-- Menampilkan logo dengan border-radius rounded (melengkung) -->
                        <img src="{{ asset('assets/images/logoE-lapPPLG.jpg') }}" class="rounded" alt="Logo Aplikasi"
                            style="width: 100%; height: 100%; object-fit: cover;">
                    </div>
                    <div>
                        <h1 class="hero-brand-title">E-lap PPLG</h1>
                        <p class="hero-brand-subtitle">Sistem Peminjaman Laptop</p>
                    </div>
                </header>

                <!-- Main Banner Content -->
                <div class="hero-body">
                    <span class="hero-tag">
                        Sistem Inventaris Lab PPLG
                    </span>
                    <h2 class="hero-title">
                        Satu Sistem Untuk Seluruh Kebutuhan Inventaris Lab PPLG
                    </h2>
                    <p class="hero-description">
                        Masuk dengan akun laboran atau guru pendamping untuk memantau sirkulasi peminjaman laptop secara
                        instan dan efisien.
                    </p>
                </div>

                <!-- Footer Text -->
                <footer class="hero-footer">
                    <p class="hero-footer-main">SMK Wikrama Bogor — E-Lap PPLG</p>
                    <p class="hero-footer-sub">Sistem Manajemen Inventaris & Peminjaman Laptop</p>
                </footer>
            </section>

            <!-- Right Panel: Login Form Section -->
            <section class="form-panel">
                <div class="login-card">

                    <!-- Form Title Header -->
                    <div class="card-header">
                        <h3 class="card-title">Selamat Datang</h3>
                        <!-- <p class="card-subtitle">Gunakan kredensial resmi laboran atau guru PPLG</p> -->
                    </div>

                    <!-- Form Inputs -->
                    <!--  onsubmit="handleLogin(event)" -->
                    <form id="loginForm" class="login-form" action="{{ route('login.process') }}" method="POST">
                        @csrf
                        <!-- Email Input Group -->
                        <div class="form-group">
                            <label for="email" class="form-label">Email</label>

                            <div class="input-wrapper">
                                <span class="input-icon-left">
                                    <i class="fa-regular fa-envelope"></i>
                                </span>

                                <input type="email" id="email" name="email" value="{{ old('email') }}" required
                                    placeholder="nama@domain.com" class="form-input" />
                            </div>

                            @error('email')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <!-- Password Input Group -->
                        <div class="form-group">
                            <label for="password" class="form-label">Password</label>

                            <div class="input-wrapper">
                                <span class="input-icon-left">
                                    <i class="fa-solid fa-lock"></i>
                                </span>

                                <input type="password" id="password" name="password" required placeholder="••••••••"
                                    class="form-input" style="padding-right: 2.75rem;" />

                                <button type="button" id="togglePasswordBtn" onclick="togglePasswordVisibility()"
                                    aria-label="Tampilkan atau sembunyikan password" class="toggle-password-btn">
                                    <i id="eyeIcon" class="fa-regular fa-eye"></i>
                                </button>
                            </div>

                            @error('password')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror

                            <div class="forgot-link-wrapper">
                                <a href="#"
                                    onclick="showNotification('Silakan hubungi Administrator Lab untuk reset password.', 'info'); return false;"
                                    class="forgot-link">
                                    Lupa Password?
                                </a>
                            </div>
                        </div>

                        <!-- Error Login -->
                        @if(session('error'))
                            <div class="alert alert-danger">
                                {{ session('error') }}
                            </div>
                        @endif

                        <!-- Submit Button -->
                        <button type="submit" id="submitBtn" class="btn-submit">
                            <span>Masuk</span>
                            <i class="fa-solid fa-arrow-right" style="font-size: 0.75rem;"></i>
                        </button>

                        <!-- Link Khusus Murid Booking Laptop Tanpa Login -->
                        <div class="mt-4 pt-3 border-top text-center">
                            <p class="small text-muted mb-2">Peminjaman laptop siswa terencana</p>
                            <a href="{{ route('booking.create') }}" class="btn btn-outline-primary btn-sm rounded-pill w-100 py-2 fw-semibold text-decoration-none">
                                Ajukan Booking Laptop (Siswa)
                            </a>
                            <div class="mt-2">
                                <a href="{{ route('booking.status') }}" class="small text-decoration-none text-muted">
                                    Cek Status Pengajuan
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </section>
        </main>

        <!-- Toast Notification Container -->
        <div id="toast" class="toast-box">
            <div id="toastIcon" class="toast-icon">
                <i class="fa-solid fa-info-circle"></i>
            </div>
            <div class="toast-body">
                <p id="toastTitle" class="toast-title">Notifikasi</p>
                <p id="toastMessage" class="toast-message">Pesan sistem...</p>
            </div>
        </div>
    </body>
@endsection
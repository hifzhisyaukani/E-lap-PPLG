# Objective

Menyediakan sistem autentikasi terpusat (Login dan Logout) bagi staf (guru dan laboran) menggunakan kredensial email dan password terenkripsi, guna membatasi hak akses ke dasbor inventaris, modul sirkulasi laptop, dan data kejuruan PPLG.

**Referensi:** Kebutuhan gerbang keamanan (*security gate*) dan pembatasan hak akses operasional pada aplikasi E-lap PPLG SMK Wikrama Bogor.

# Acceptance Criteria

### A. Fitur Login (Masuk Sistem)
- [x] Staf dengan peran (*role*) `guru` atau `laboran` dapat masuk ke sistem menggunakan email dan password terdaftar.
- [x] Input form email dan password wajib diisi (`required`).
- [x] Sistem melakukan verifikasi kredensial terenkripsi (Hash Bcrypt).
- [x] Jika kredensial salah, sistem menampilkan pesan error: *"Email dan password salah. Coba lagi!"* dan mempertahankan isian email sebelumnya (`old('email')`).
- [x] Pengguna dengan peran di luar `guru` atau `laboran` otomatis ditolak dan di-logout dengan pesan: *"Role akun tidak diizinkan."*.
- [x] Session login di-regenerasi (`$request->session()->regenerate()`) untuk mencegah celah keamanan *Session Fixation*.
- [x] Pengguna yang berhasil login dialihkan ke halaman `/dashboard` dengan flash message sukses.

### B. Fitur Logout (Keluar Sistem)
- [x] Pengguna dapat mengakhiri sesi login melalui tombol logout yang tersedia pada navigasi sidebar.
- [x] Permintaan logout dikirim melalui metode aman `POST /logout` yang dilindungi token CSRF (`@csrf`).
- [x] Sistem mematikan status login (`Auth::logout()`), membersihkan seluruh data sesi (`$request->session()->invalidate()`), dan me-regenerasi token CSRF (`$request->session()->regenerateToken()`).
- [x] Pengguna yang telah logout dialihkan kembali ke halaman awal (`/`) dengan notifikasi: *"Berhasil Logout!"*.

**Out of scope:** Registrasi akun mandiri oleh publik/siswa (akun dibuat terpusat oleh administrator), pemulihan kata sandi mandiri via email/OTP.

# Table

**Table name:** `users`

**Model:** `App\Models\User`

**Migration:** `0001_01_01_000000_create_users_table.php`

**Relasi Eloquent:**
- `User hasMany Laptop` (`responsible_user_id` -> penanggung jawab aset laptop)
- `User hasMany Loan` (`given_by` -> staf yang menyerahkan laptop)
- `User hasMany Loan` (`returned_to` -> staf yang menerima pengembalian laptop)
- `User hasMany ExamLoan` (`user_id` -> staf penanggung jawab sesi ujian)

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id_user` | bigint (PK) | No | auto increment | Primary key unik akun pengguna |
| `name` | varchar(100) | No | - | Nama lengkap staf / laboran |
| `email` | varchar(100) | No | - | Alamat email resmi (Unique) |
| `password` | varchar(255) | No | - | Kata sandi terenkripsi (Bcrypt) |
| `role` | enum('guru','laboran') | No | 'guru' | Peran hak akses di sistem |
| `created_at` | timestamp | Yes | null | Waktu akun didaftarkan |
| `updated_at` | timestamp | Yes | null | Waktu data akun diperbarui |

# Controller & Route

**Controller:** `App\Http\Controllers\LoginController`

- `login()`: Memvalidasi kelengkapan form, memverifikasi email & password via `Auth::attempt()`, memeriksa hak akses role, me-regenerasi sesi, dan mengarahkan ke dashboard.
- `logout()`: Membatalkan sesi pengguna, menghapus session state, me-regenerasi token CSRF, dan mengarahkan kembali ke halaman login.

| Method | URL | Route name | Middleware | Keterangan |
|---|---|---|---|---|
| **GET** | `/` | `login` | `web`, `guest` | Menampilkan antarmuka form login |
| **POST** | `/login` | `login.process` | `web`, `guest` | Eksekusi proses verifikasi login |
| **POST** | `/logout` | `logout` | `web`, `auth` | Eksekusi proses logout dan pembersihan sesi |

**Aturan Validasi Input:**
- `email`: `required` (Pesan: *"Email wajib diisi"*)
- `password`: `required` (Pesan: *"Password wajib diisi"*)

# View (Blade)

1. **`resources/views/login.blade.php` (mewarisi `resources/views/layout/login.blade.php`):**
   - Panel Kiri: Hero banner sekolah SMK Wikrama Bogor dan branding aplikasi E-lap PPLG.
   - Panel Kanan:
     - Form input Email (`name="email"`) dan Password (`name="password"`).
     - Tombol interaktif Show/Hide Password (*eye toggle icon*).
     - Tampilan pesan validasi per field `@error(...)` dan alert banner flash error `@if(session('error'))`.
     - Tautan *"Lupa Password?"* yang memicu notifikasi instruksi hubungi administrator lab.
     - Tombol submit *"Masuk"*.
2. **`resources/views/components/sidebar.blade.php`:**
   - Tombol logout aman berupa form `POST` dengan proteksi `@csrf`.
   - Ringkasan profil staf yang sedang login (Inisial avatar, Nama staf, dan Role akun).

# Flow

### A. Alur Login (Masuk Sistem)
```
[Pengguna Mengisi Email & Password pada /]
                   │
                   ▼
       [Submit Form POST ke /login]
                   │
                   ├── 1. Validasi field tidak boleh kosong
                   ├── 2. Auth::attempt($credentials)
                   │      └── Jika salah ──► Redirect back dengan alert "Email dan password salah. Coba lagi!"
                   ├── 3. Regenerasi session (mencegah session fixation)
                   ├── 4. Pengecekan role pengguna:
                   │      ├── in_array(role, ['guru', 'laboran']) ──► Redirect ke /dashboard ("Berhasil Login")
                   │      └── Role tidak diizinkan ──► Auth::logout() & Redirect back ("Role akun tidak diizinkan.")
                   └── Selesai
```

### B. Alur Logout (Keluar Sistem)
```
[Pengguna Mengklik Tombol "Logout" di Sidebar]
                   │
                   ▼
      [Submit Form POST ke /logout]
                   │
                   ├── 1. Auth::logout()
                   ├── 2. $request->session()->invalidate() (menghapus seluruh variabel sesi)
                   ├── 3. $request->session()->regenerateToken() (mereset token CSRF)
                   └── 4. Redirect ke / dengan notifikasi "Berhasil Logout!"
```

# Example Code

### `app/Http/Controllers/LoginController.php`
```php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function login(Request $request)
    {
        $validateData = $request->validate([
            'email'    => ['required'],
            'password' => ['required'],
        ], [
            'email.required'    => 'Email wajib diisi',
            'password.required' => 'Password wajib diisi',
        ]);

        if (Auth::attempt($validateData)) {
            // Mencegah serangan Session Fixation
            $request->session()->regenerate();

            // Memastikan hak akses hanya untuk guru dan laboran
            if (Auth::user()->role === 'guru' || Auth::user()->role === 'laboran') {
                return redirect()->route('dashboard')
                    ->with('success', 'Berhasil Login');
            }

            Auth::logout();

            return redirect()->route('login')
                ->with('error', 'Role akun tidak diizinkan.')
                ->withInput();
        }

        return redirect()->route('login')
            ->with('error', 'Email dan password salah. Coba lagi!')
            ->withInput();
    }

    public function logout(Request $request)
    {
        Auth::logout();

        // Menghapus data sesi lama
        $request->session()->invalidate();

        // Membuat CSRF token baru demi keamanan
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Berhasil Logout!');
    }
}
```

# Edge Cases

- **Kredensial Tidak Cocok:** Ditahan oleh `Auth::attempt()`, sistem mengembalikan error tanpa membeberkan apakah yang salah adalah email atau kata sandi (praktik keamanan standar).
- **Pengguna Mencoba Membuka Dasbor Langsung:** Dicegat oleh middleware `auth` dan otomatis dialihkan ke formulir login.
- **CSRF Token Kadaluarsa:** Jika formulir dibiarkan terbuka terlalu lama, request ditolak dengan kode status HTTP `419 Page Expired` demi melindungi dari eksploitasi CSRF.
- **Role Pengguna Tidak Sah:** Jika ada akun dengan role di luar `guru` atau `laboran`, sesi login langsung dibatalkan di tempat.

# Testing

- [x] Login berhasil menggunakan akun staf terdaftar (`admin@gmail.com` / `1234`) dan diarahkan ke dasbor.
- [x] Form menolak login jika email atau password dikosongkan.
- [x] Form menampilkan pesan kesalahan jika password yang dimasukkan salah.
- [x] Tampilan sandi dapat diubah (*toggle show/hide password*) pada input form.
- [x] Rute yang dilindungi middleware `auth` tidak dapat dibuka tanpa login.
- [x] Tombol logout pada sidebar berhasil menghapus sesi dan mengembalikan pengguna ke halaman utama.

# Deployment

- [x] Pastikan migrasi tabel `users` telah dijalankan: `php artisan migrate`.
- [x] Jalankan seeder akun bawaan: `php artisan db:seed --class=UserSeeder`.
- [x] Pastikan konfigurasi sesi pada `.env` telah sesuai (`SESSION_DRIVER=database` atau `file`).
- [x] Bersihkan cache konfigurasi: `php artisan config:clear && php artisan route:clear`.

# Changelog & Catatan

- **2026-09-26:** Skema migrasi `users` disesuaikan menggunakan primary key custom `id_user` dan enum role `['guru', 'laboran']`.
- **2026-09-27:** Implementasi `LoginController` lengkap dengan method `login` dan `logout`.
- **2026-09-27:** Penambahan seeder `UserSeeder` untuk inisialisasi akun pengurus laboratorium awal.
- **2026-09-28:** Desain antarmuka Blade halaman login selesai diintegrasikan dengan hero banner sekolah.
- **2026-11-26:** Penyatuan dan pembaruan dokumen teknis lengkap siklus Login dan Logout pada `docs/engineering/authentication.md`.

# Definition of Done

- [x] Siklus Login dan Logout berfungsi stabil dan aman.
- [x] Middleware `auth` melindungi seluruh rute inventaris dan transaksi.
- [x] Validasi form, session regenerate, dan CSRF protection terpasang.
- [x] Dokumen spesifikasi teknis di [docs/engineering/authentication.md](file:///d:/KELAS%2011/CBT%20semester%201/E-lap%20PPLG/docs/engineering/authentication.md) diperbarui secara menyeluruh.

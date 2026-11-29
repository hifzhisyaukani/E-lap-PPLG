# CONTEXT PROYEK: E-lap PPLG (Sistem Peminjaman Laptop Kejuruan)

Dokumen ini disusun sebagai ringkasan arsitektur, database, status pengerjaan fitur, dan panduan konteks bagi AI (seperti Google Gemini) agar dapat langsung memahami kondisi riil proyek saat diajak berdiskusi, melanjutkan pengembangan, atau memperbaiki bug.

---

## 1. Ringkasan Proyek

- **Nama Aplikasi**: **E-lap PPLG** (E-Laptop PPLG)
- **Tujuan Sistem**: Aplikasi berbasis web untuk mengelola inventaris, sirkulasi peminjaman, dan pengembalian laptop laboratorium kejuruan PPLG (Pengembangan Perangkat Lunak dan Gim) di lingkungan sekolah/SMK.
- **Pengguna Utama**:
  - **Guru**: Dapat meminjam laptop untuk kebutuhan KBM, ujian, atau mengawasi siswa.
  - **Laboran**: Petugas laboratorium yang mengelola aset laptop, menerima/menyerahkan unit, verifikasi pengembalian, dan mengelola data master.
- **Alur Utama Aplikasi**:
  1. Siswa/Guru meminjam unit laptop lab (dengan identifikasi scan kartu/NIS atau pilih unit).
  2. Petugas memverifikasi kondisi dan kelayakan laptop sebelum diserahkan.
  3. Saat pengembalian, status laptop dan waktu pengembalian dicatat, serta kondisi fisik diperiksa kembali.
  4. Terdapat mode khusus untuk peminjaman massal keperluan **Ujian (Exam Mode)**.

---

## 2. Tech Stack & Dependensi

- **Backend**: PHP ^8.3 + **Laravel Framework 12 / 13**
- **Frontend**: Blade Templating Engine, Bootstrap 5, Custom CSS (`Inter` typography, Tabler / Bootstrap Icons)
- **Database**: MySQL / MariaDB (via Eloquent ORM & Migrations)
- **Paket Tambahan (Vendor)**:
  - `yajra/laravel-datatables-oracle`: Digunakan untuk render tabel server-side AJAX dengan pagination, search, dan filter cepat.
  - `maatwebsite/excel` (^4.0): Digunakan untuk import file data massal (Excel `.xlsx`, `.csv`) dan generate download template Excel.
- **Autentikasi**: Laravel Session-based Auth (`Auth::attempt`, middleware `auth`, role check).

---

## 3. Struktur Database, Migration & Model

Sistem menggunakan model relasional dengan skema tabel sebagai berikut:

### 3.1. Tabel Master & Autentikasi

#### `users` (Migration: `0001_01_01_000000_create_users_table.php`)
- **Primary Key**: `id_user` (bigint, auto increment)
- **Kolom**: `name` (varchar 100), `email` (varchar 100, unique), `password` (varchar), `role` (enum: `'guru'`, `'laboran'`, default `'guru'`), `timestamps`.
- **Model**: `App\Models\User`

#### `majors` (Migration: `2026_09_24_052214_create_majors_table.php`)
- **Primary Key**: `id_major` (bigint, auto increment)
- **Kolom**: `name_major` (varchar 100).
- **Model**: `App\Models\Major` (Relasi: `hasMany(Student)`)

#### `teachers` (Migration: `2026_09_30_135407_create_teachers_table.php`)
- **Primary Key**: `id_teacher` (bigint, auto increment)
- **Kolom**: `name` (varchar 100), `subject` (varchar 100, nullable), `phone` (varchar 20, nullable), `timestamps`.
- **Model**: `App\Models\Teacher`

#### `students` (Migration: `2026_09_24_052215_create_students_table.php`)
- **Primary Key**: `id_student` (bigint, auto increment)
- **Kolom**:
  - `nis` (varchar 20, unique)
  - `name` (varchar 100)
  - `id_major` (foreign key -> `majors.id_major`)
  - `rombel` (varchar 50, contoh: `'XII PPLG 2'`)
- **Model**: `App\Models\Student` (Relasi: `belongsTo(Major)`)

#### `laptops` (Migration: `2026_09_24_052216_create_laptops_table.php`)
- **Primary Key**: `id_laptop` (bigint, auto increment)
- **Kolom**:
  - `name` (varchar 100, contoh: `'Lenovo ThinkPad L14 Gen 2'`)
  - `serial_number` (varchar 100, unique / kode unit laptop, contoh: `'L-PPLG-012'`)
  - `condition` (enum: `'baik'`, `'kurang_baik'`, `'rusak'`)
  - `status` (enum: `'tersedia'`, `'dipinjam'`, `'ujian'`, `'maintenance'`)
  - `room` (varchar 100, nullable, contoh: `'Lab PPLG 1'`)
  - `responsible_user_id` (foreign key -> `users.id_user`, nullable)
- **Model**: `App\Models\Laptop` (Relasi: `belongsTo(User, responsible_user_id)`, `hasMany(Loan)`, `hasMany(ExamLaptop)`)

---

### 3.2. Tabel Transaksi Peminjaman

#### `loans` (Migration: `2026_09_24_052217_create_loans_table.php`)
Peminjaman harian siswa / perseorangan.
- **Primary Key**: `id_loan` (bigint, auto increment)
- **Kolom**:
  - `id_student` (foreign key -> `students.id_student`)
  - `id_laptop` (foreign key -> `laptops.id_laptop`)
  - `given_by` (foreign key -> `users.id_user`, petugas yang menyerahkan)
  - `returned_to` (foreign key -> `users.id_user`, nullable, petugas yang menerima pengembalian)
  - `borrowed_at` (datetime)
  - `due_at` (datetime)
  - `return_at` (datetime, nullable)
  - `room` (varchar 100, ruang asal/lab laptop)
  - `student_room` (varchar 100, nullable, ruang tempat siswa menggunakan laptop)
  - `status` (enum: `'dipinjam'`, `'dikembalikan'`)
- **Model**: `App\Models\Loan`

#### `exam_loans` (Migration: `2026_09_24_052218_create_exam_loans_table.php`)
Peminjaman batch/rombongan untuk keperluan sesi ujian.
- **Primary Key**: `id_exam_loan` (bigint, auto increment)
- **Kolom**:
  - `user_id` (foreign key -> `users.id_user`, penanggung jawab ujian / guru)
  - `room` (varchar 100)
  - `description` (text, nullable)
  - `borrowed_at` (datetime)
  - `due_at` (datetime)
  - `returned_at` (datetime, nullable)
  - `status` (enum: `'berlangsung'`, `'selesai'`)
- **Model**: `App\Models\ExamLoan` (Relasi: `belongsTo(User)`, `hasMany(ExamLaptop)`)

#### `exam_laptops` (Migration: `2026_09_24_052219_create_exam_laptops_table.php`)
Detail laptop yang disertakan dalam satu sesi peminjaman ujian (pivot/detail).
- **Primary Key**: `id_exam_laptop` (bigint, auto increment)
- **Kolom**:
  - `exam_loan_id` (foreign key -> `exam_loans.id_exam_loan`)
  - `laptop_id` (foreign key -> `laptops.id_laptop`)
  - `returned` (boolean, default false/0)
  - `returned_at` (datetime, nullable)
- **Model**: `App\Models\ExamLaptop`

---

## 4. Status Fitur

### A. Fitur yang Sudah Dibuat & Berfungsi (Completed)

1. **Autentikasi & Akun**:
   - Form Login (`resources/views/login.blade.php`).
   - `LoginController`: Validasi kredensial, role filtering (hanya role `'guru'` atau `'laboran'` yang lolos), session regenerate, dan Logout aman.
   - User Seeder (`admin@gmail.com` / `1234`).
2. **Manajemen Master Data Laptop (`/laptop`)**:
   - Controller: `LaptopController` (`index`, `store`, `update`, `destroy`).
   - Server-side AJAX DataTables (Yajra) dengan filter status (tersedia, dipinjam, ujian, maintenance) serta badge kondisi/status.
   - CRUD Modal (Tambah, Edit, Hapus).
   - Fitur **Download Template Excel** (`laptop.template.download`).
   - Fitur **Import Data Laptop Excel** (`LaptopImport` via Maatwebsite Excel) lengkap dengan counter data berhasil/dilewati/error.
3. **Manajemen Master Data Siswa (`/siswa`)**:
   - Controller: `StudentController` (`index`, `create`, `store`, `update`, `destroy`).
   - Server-side AJAX DataTables dengan filter Rombel dan relasi ke tabel `majors`.
   - CRUD Siswa lengkap.
   - Fitur **Download Template Excel Siswa** (`template.download`).
   - Fitur **Import Data Siswa Excel** (`StudentImport`).
4. **Manajemen Master Data Guru (`/guru`)**:
   - Controller: `TeacherController` (`index`, `store`, `update`, `destroy`).
   - Server-side AJAX DataTables untuk daftar guru/pengajar.
   - CRUD Guru (Nama, Mata Pelajaran, No Telepon).
   - Fitur **Download Template Excel Guru** (`guru.template.download`).
   - Fitur **Import Data Guru Excel** (`TeacherImport`).
5. **Layout & UI Shell**:
   - `resources/views/layout/app.blade.php`: Kerangka utama (Bootstrap, stack scripts & styles).
   - `resources/views/components/sidebar.blade.php`: Navigasi sidebar dinamis (Dashboard, Peminjaman, Pengembalian, Data Siswa, Data Laptop, Data Guru, Riwayat, Profil User Login, Logout).

---

### B. Fitur yang Masih Dalam Progress / Belum Selesai (In-Progress & Backlog)

1. **Halaman Dashboard (`/dashboard`)**:
   - **Kondisi Saat Ini**: Masih menggunakan view statis (`resources/views/dashboard.blade.php`) dengan nilai hardcoded (misal: Total 40, Tersedia 28, Dipinjam 12, Total Siswa 156, serta tabel dummy peminjaman terbaru).
   - **Kebutuhan**: Perlu dihubungkan ke controller (misal: `DashboardController` atau query di `routes/web.php`) untuk menghitung data riil dari tabel `laptops`, `loans`, `students`, dan riwayat transaksi terbaru.
2. **Transaksi Peminjaman Siswa (`/peminjaman`)**:
   - **Kondisi Saat Ini**: View UI sudah dirancang (`resources/views/peminjaman.blade.php`), menampilkan simulasi kamera scan barcode/QR, input manual NIS, daftar radio button laptop, dan info penanggung jawab. Route masih berupa closure view saja.
   - **Kebutuhan**:
     - Controller backend peminjaman (misal `LoanController`).
     - Endpoint API/AJAX untuk pencarian siswa berdasarkan scan QR/Barcode atau NIS manual.
     - Endpoint pengambilan laptop yang statusnya `'tersedia'` secara dinamis.
     - Action submit `store` ke tabel `loans` sekaligus otomatis meng-update kolom `status` di tabel `laptops` menjadi `'dipinjam'`.
3. **Transaksi Pengembalian Laptop (`/pengembalian`)**:
   - **Kondisi Saat Ini**: View UI sudah siap (`resources/views/pengembalian.blade.php`), namun data masih hardcoded statis.
   - **Kebutuhan**:
     - Logika pencarian data peminjaman aktif berdasarkan scan QR laptop / NIS siswa.
     - Form cek kondisi fisik saat kembali (apakah tetap baik, ada lecet, atau rusak).
     - Update record `loans` (`return_at = now()`, `returned_to = auth()->id()`, `status = 'dikembalikan'`).
     - Update record `laptops` (`status = 'tersedia'` atau `'maintenance'` jika rusak).
4. **Fitur Mode Ujian (`exam_loans` & `exam_laptops`)**:
   - **Kondisi Saat Ini**: Migrasi dan Model Eloquent sudah tersedia, terdapat badge statis "Mode Ujian Aktif" di dashboard. Namun belum ada halaman UI, controller, maupun alur peminjaman batch laptop per ruangan ujian.
   - **Kebutuhan**: Sistem peminjaman batch untuk 1 ruangan sekaligus oleh guru pengawas/panitia ujian.
5. **Halaman Riwayat Log Transaksi (`/riwayat`)**:
   - **Kondisi Saat Ini**: Masih berupa mockup tampilan statis HTML (`resources/views/riwayat.blade.php`).
   - **Kebutuhan**: Implementasi Yajra DataTables server-side untuk menampilkan histori transaksi peminjaman selesai maupun yang sedang berjalan, filter tanggal, dan tombol export/cetak bukti jika diperlukan.
6. **Master Data Jurusan (`majors`)**:
   - Model & tabel sudah ada, namun belum ada antarmuka khusus untuk menambah/mengubah data jurusan.

---

## 5. Ringkasan Routing (`routes/web.php`)

```text
GET   /                         -> Login View
POST  /login                    -> LoginController@login
POST  /logout                   -> LoginController@logout (Auth Protected)

[Middleware: auth]
GET   /dashboard                -> Dashboard View (statis saat ini)
GET   /peminjaman               -> Peminjaman View (statis saat ini)
GET   /pengembalian             -> Pengembalian View (statis saat ini)
GET   /riwayat                  -> Riwayat View (statis saat ini)

RESOURCE /laptop                -> LaptopController (CRUD + DataTables AJAX)
POST     /laptop/import         -> LaptopController@import
GET      /laptop/template       -> LaptopController@downloadTemplate

RESOURCE /siswa                 -> StudentController (CRUD + DataTables AJAX)
POST     /siswa/import          -> StudentController@import
GET      /siswa/template        -> StudentController@downloadTemplate

RESOURCE /guru                  -> TeacherController (CRUD + DataTables AJAX)
POST     /guru/import           -> TeacherController@import
GET      /guru/template         -> TeacherController@downloadTemplate
```

---

## 6. Petunjuk untuk AI Gemini Saat Berdiskusi

Ketika pengguna mengajukan pertanyaan atau meminta bantuan coding:
1. **Pahami Gaya Koding Saat Ini**:
   - Primary key pada tabel menggunakan nama eksplisit (contoh: `id_laptop`, `id_student`, `id_teacher`, `id_user`, `id_loan`), bukan sekadar `id`.
   - Relasi data menggunakan Eloquent ORM.
   - Tabel index memanfaatkan **Yajra DataTables** via AJAX (`if ($request->ajax())`).
   - Fitur import file menggunakan **Maatwebsite Excel** via class `App\Imports\*`.
2. **Prioritas Tugas Berikutnya**:
   - Menghubungkan transaksi **Peminjaman** (`LoanController@store`) dan **Pengembalian** (`LoanController@returnProcess`).
   - Membuat integrasi live data untuk **Dashboard** (total laptop, status counter, log peminjaman aktif).
   - Mengaktifkan **Riwayat** menggunakan DataTables server-side dari tabel `loans`.
   - Mengintegrasikan fitur Scan Barcode / QR (misalnya menggunakan library HTML5 QR Code Scanner di Blade).


<!-- FITUR LOGIN -->

Berikut adalah draft **Engineering Documentation (Spesifikasi Fitur)** lengkap untuk **Fitur Login** di proyek **E-lap PPLG**, disusun persis mengikuti struktur template standar yang kamu berikan:

---

# Objective
Guru dan laboran dapat masuk ke dalam sistem menggunakan akun terdaftar (email dan password) dengan aman, sehingga akses ke inventaris laptop, transaksi peminjaman, serta data kejuruan PPLG terlindungi dan hanya dapat dikelola oleh staf yang berwenang.

**Referensi:** Kebutuhan sistem autentikasi dan pembatasan hak akses staf (laboran & guru) pada aplikasi E-lap PPLG SMK Wikrama Bogor.

---

# Acceptance Criteria
- [x] User (Guru & Laboran) dapat melakukan login dengan kredensial email dan password yang valid.
- [x] Form input email dan password wajib diisi (`required`).
- [x] Sistem melakukan pengecekan role: hanya akun dengan role `guru` atau `laboran` yang diizinkan mengakses dashboard.
- [x] Akun dengan role di luar yang diizinkan akan otomatis di-logout dan ditolak dengan pesan: *"Role akun tidak diizinkan."*
- [x] Jika email atau password salah, sistem menampilkan notifikasi error: *"Email dan password salah. Coba lagi!"* dan mempertahankan isian email sebelumnya (`old('email')`).
- [x] Session login di-regenerasi (`session()->regenerate()`) untuk mencegah celah keamanan *Session Fixation*.
- [x] Tersedia fitur Logout yang membersihkan session (`invalidate`) dan mereset token CSRF (`regenerateToken`).

**Out of scope:** Registrasi akun mandiri oleh publik/siswa, lupa password mandiri via email/OTP (diarahkan menghubungi Administrator Lab).

---

# Table

- **Table name:** `users`
- **Model:** `App\Models\User`
- **Migration:** `0001_01_01_000000_create_users_table.php`
- **Relasi:** 
  - `User` hasMany `Laptop` (relasi `responsible_user_id`)
  - `User` hasMany `Loan` (relasi `given_by` dan `returned_to`)
  - `User` hasMany `ExamLoan` (relasi `user_id`)

| Kolom | Tipe | Null | Default | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `id_user` | bigint (PK) | No | auto increment | Primary key unik pengguna |
| `name` | varchar(100) | No | - | Nama lengkap guru / laboran |
| `email` | varchar(100) | No | - | Email login (unique) |
| `password` | varchar(255) | No | - | Password ter-hash (Bcrypt) |
| `role` | enum('guru', 'laboran') | No | 'guru' | Hak akses pengguna di sistem |
| `created_at` | timestamp | Yes | null | Waktu akun dibuat |
| `updated_at` | timestamp | Yes | null | Waktu akun diperbarui |

---

# Controller & Route

- **Controller:** `App\Http\Controllers\LoginController`
  - Method `login`: Memvalidasi input, mencocokkan kredensial, validasi role, dan regenerasi session.
  - Method `logout`: Mengakhiri sesi, membersihkan session, dan regenerasi token CSRF.
- **Form Request:** Validasi inline pada `LoginController`
- **Notification / Feedback:** Flash session message (`session('error')`, `session('success')`)

| Method | URL | Route name | Middleware |
| :--- | :--- | :--- | :--- |
| **GET** | `/` | `login` | `web` (guest) |
| **POST** | `/login` | `login.process` | `web` (guest) |
| **POST** | `/logout` | `logout` | `web`, `auth` |

**Validasi:**
- `email`: `required` (pesan: *"Email wajib diisi"*)
- `password`: `required` (pesan: *"Password wajib diisi"*)

**Hak Akses:**
- Halaman login dapat diakses sebelum autentikasi.
- Halaman `/dashboard` dan seluruh rute transaksi dilindungi middleware `auth`.
- Jika role bukan `guru` atau `laboran`, akses dashboard ditolak.

---

# View (Blade)

- **File:** `resources/views/login.blade.php` (mewarisi `resources/views/layout/login.blade.php`)
- **Komponen:**
  - Hero panel sebelah kiri (branding E-lap PPLG, logo sekolah, deskripsi sistem).
  - Form card sebelah kanan:
    - Input Email (`name="email"`) dengan icon envelope dan `value="{{ old('email') }}"`.
    - Input Password (`name="password"`) dengan toggle tombol *Show/Hide Password* (JavaScript).
    - Menampilkan error validasi per field `@error(...)` dan alert banner `@if(session('error'))`.
    - Link *"Lupa Password?"* yang memicu toast notifikasi informasi.
    - Tombol submit *"Masuk"*.

---

# Flow

1. User membuka URL web root (`/`) dan sistem menampilkan halaman login.
2. User mengisikan email dan password, kemudian menekan tombol **"Masuk"**.
3. Form mengirimkan request `POST` ke `/login` (`route('login.process')`).
4. `LoginController` memvalidasi input tidak boleh kosong:
   - Jika kosong, kembali ke halaman login dengan pesan validasi form.
5. `Auth::attempt` memeriksa kecocokan email dan hash password di tabel `users`:
   - Jika tidak cocok, redirect back dengan pesan *"Email dan password salah. Coba lagi!"*.
6. Jika kredensial cocok:
   - Session di-regenerate via `$request->session()->regenerate()`.
   - Sistem memeriksa nilai `role`:
     - Jika role bernilai `guru` atau `laboran`, redirect ke `/dashboard` dengan flash message *"Berhasil Login"*.
     - Jika selain itu, paksa `Auth::logout()`, lalu redirect kembali ke `/` dengan pesan *"Role akun tidak diizinkan."*.

---

# Example

### `database/migrations/0001_01_01_000000_create_users_table.php`
```php
Schema::create('users', function (Blueprint $table) {
    $table->bigInteger('id_user')->primary()->autoIncrement();
    $table->string('name', 100);
    $table->string('email', 100)->unique();
    $table->string('password');
    $table->enum('role', ['guru', 'laboran'])->default('guru');
    $table->timestamps();
});
```

### `routes/web.php`
```php
Route::get('/', function () {
    return view('login');
})->name('login');

Route::post('/login', [LoginController::class, 'login'])->name('login.process');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
});
```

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
            'email' => ['required'],
            'password' => ['required'],
        ], [
            'email.required' => 'Email wajib diisi',
            'password.required' => 'Password wajib diisi',
        ]);

        if (Auth::attempt($validateData)) {
            $request->session()->regenerate();

            if (Auth::user()->role == 'guru' || Auth::user()->role == 'laboran') {
                return redirect()->route('dashboard')->with('success', 'Berhasil Login');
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
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Berhasil Logout!');
    }
}
```

### `resources/views/login.blade.php`
```blade
<form id="loginForm" class="login-form" action="{{ route('login.process') }}" method="POST">
    @csrf
    
    <!-- Email -->
    <div class="form-group">
        <label for="email" class="form-label">Email</label>
        <div class="input-wrapper">
            <input type="email" id="email" name="email" value="{{ old('email') }}" required placeholder="nama@domain.com" class="form-input" />
        </div>
        @error('email')
            <small class="text-danger">{{ $message }}</small>
        @enderror
    </div>

    <!-- Password -->
    <div class="form-group">
        <label for="password" class="form-label">Password</label>
        <div class="input-wrapper">
            <input type="password" id="password" name="password" required placeholder="••••••••" class="form-input" />
            <button type="button" id="togglePasswordBtn" onclick="togglePasswordVisibility()" class="toggle-password-btn">
                <i id="eyeIcon" class="fa-regular fa-eye"></i>
            </button>
        </div>
        @error('password')
            <small class="text-danger">{{ $message }}</small>
        @enderror
    </div>

    <!-- Error Alert Flash -->
    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    <button type="submit" id="submitBtn" class="btn-submit">
        <span>Masuk</span>
        <i class="fa-solid fa-arrow-right"></i>
    </button>
</form>
```

---

# Edge Cases

- **Email tidak terdaftar atau password salah:** Request ditolak dengan flash message error `Email dan password salah. Coba lagi!`, form mempertahankan input email terdahulu agar user tidak perlu mengetik ulang.
- **Kredensial benar namun role di luar 'guru' / 'laboran':** Sesi langsung dibatalkan lewat `Auth::logout()` dan dilempar kembali ke login dengan notifikasi `Role akun tidak diizinkan.`.
- **Akses paksa rute protected (misal: langsung tembak `/dashboard` tanpa login):** Dicegat oleh middleware `auth` dan otomatis di-redirect ke rute `login`.
- **Session Expired / Token CSRF kadaluarsa:** Laravel mengembalikan respons HTTP `419 Page Expired` demi mencegah serangan CSRF.
- **Serangan Session Fixation:** Ditangani secara otomatis lewat pemanggilan `$request->session()->regenerate()` setelah autentikasi berhasil.

---

# Testing

- [x] Login berhasil menggunakan akun guru terdaftar (`admin@gmail.com` / `1234`) dan diarahkan ke `/dashboard`.
- [x] Login gagal saat password salah dan menampilkan pesan error yang sesuai.
- [x] Validasi HTML5 & Laravel berjalan jika email atau password dikosongkan.
- [x] Toggle tombol mata berfungsi untuk mengubah visibilitas password (`type="text"` <-> `type="password"`).
- [x] User yang belum login tidak dapat mengakses `/dashboard` dan dialihkan ke `/`.
- [x] Tombol Logout berhasil menghapus session dan mengembalikan pengguna ke halaman `/`.

---

# Deployment

- [x] Jalankan migrasi: `php artisan migrate`
- [x] Jalankan seeder akun default: `php artisan db:seed --class=UserSeeder`
- [x] Pastikan konfigurasi session driver di `.env` (misal: `SESSION_DRIVER=database` atau `file`).
- [x] Optimasi cache rute dan config: `php artisan optimize:clear && php artisan config:cache`
- **Rollback:** Jika tabel bermasalah: `php artisan migrate:rollback --step=1`

---

# Changelog & Catatan

- **2026-09-26:** Skema migrasi `users` disesuaikan menggunakan primary key custom `id_user` dan penambahan enum role `['guru', 'laboran']`.
- **2026-09-27:** Implementasi `LoginController` dengan proteksi role dan penambahan `UserSeeder` untuk akun admin pertama.
- **2026-09-28:** Desain UI halaman login selesai diintegrasikan ke Blade (`resources/views/login.blade.php`) lengkap dengan hero banner sekolah dan toggle password.

---

# Definition of Done

- [x] Sesuai Acceptance Criteria.
- [x] Controller, View, Route, dan Migration sudah sinkron dan berfungsi di local environment.
- [x] Seeder akun staf (`UserSeeder`) siap dijalankan.
- [x] Dokumen spesifikasi fitur ini diperbarui.
# Objective

Mencatat registrasi peminjaman unit laptop oleh siswa melalui identifikasi NIS (pemindaian langsung QR code kartu siswa via kamera atau input manual), pemilihan unit laptop yang tersedia, pencatatan guru penanggung jawab, serta pembaruan status laptop secara atomik (*database transaction*).

# Acceptance Criteria

- [x] **Pemindaian QR Kamera Real-time:** Mendukung pemindaian QR Code kartu siswa secara langsung menggunakan kamera browser via library `Html5Qrcode`.
- [x] **Dukungan Format QR:** Mampu mengurai (*parse*) berbagai format muatan QR Code:
  - Format teks mentah NIS (contoh: `212210459`)
  - Format pipe terstruktur (contoh: `SISWA|212210459`)
  - Format objek JSON (contoh: `{"nis": "212210459"}`)
- [x] **Otomatisasi Pasca-Scan:** Kamera otomatis berhenti (*auto-stop*) segera setelah QR terdeteksi dan langsung memicu pencarian data siswa (*auto-lookup AJAX*).
- [x] **Fallback Input Manual:** Pengguna dapat memasukkan NIS manual atau menempelkan (*paste*) nomor jika perangkat tidak memiliki webcam/kamera.
- [x] **Validasi Status Peminjaman Siswa:** Siswa yang masih memiliki pinjaman laptop aktif yang belum dikembalikan otomatis ditolak (tidak bisa meminjam lebih dari 1 unit).
- [x] **Penyaringan Ketersediaan Unit:** Sistem hanya menampilkan laptop yang berstatus `tersedia` dan kondisi fisiknya bukan `rusak` (`condition != 'rusak'`).
- [x] **Pencatatan Penanggung Jawab:** Pengguna dapat memilih satu laptop tersedia dan memilih Guru Penanggung Jawab kegiatan (`id_teacher`).
- [x] **Integritas Data Transaksi:** Mencatat siswa (`id_student`), laptop (`id_laptop`), guru penanggung jawab (`id_teacher`), petugas penyerah (`given_by` dari session login), ruangan (`room` & `student_room`), dan waktu (`borrowed_at` & `due_at`).
- [x] **Sinkronisasi Status Unit:** Status laptop pada tabel `laptops` otomatis diperbarui dari `'tersedia'` menjadi `'dipinjam'`.
- [x] **Pencegahan Race Condition:** Menggunakan `lockForUpdate()` saat proses simpan agar laptop yang sama tidak dapat dipinjamkan ganda oleh dua petugas bersamaan.
- [x] **Atomisitas Database:** Seluruh proses dibungkus dalam `DB::transaction()` (otomatis *rollback* jika salah satu operasi gagal).

**Out of scope:** Integrasi mesin scanner QR fisik eksternal via driver port serial/USB hardware khusus (sistem menggunakan standar Web Camera API).

# Table

### 1. Tabel Utama: `loans` (Transaksi Peminjaman)
- **Table name:** `loans`
- **Model:** `App\Models\Loan`
- **Migrations:**
  - `2026_09_24_052217_create_loans_table.php` (Skema awal)
  - `2026_11_22_032922_add_id_teacher_to_loans_table.php` (Penambahan relasi guru penanggung jawab)

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id_loan` | bigint (PK) | No | auto increment | ID unik transaksi peminjaman |
| `id_student` | bigint (FK) | No | - | Relasi ke `students.id_student` |
| `id_laptop` | bigint (FK) | No | - | Relasi ke `laptops.id_laptop` |
| `id_teacher` | bigint (FK) | Yes | null | Relasi ke `teachers.id_teacher` (Guru penanggung jawab) |
| `given_by` | bigint (FK) | No | - | Relasi ke `users.id_user` (Petugas penyerah laptop) |
| `returned_to` | bigint (FK) | Yes | null | Relasi ke `users.id_user` (Diisi saat pengembalian) |
| `borrowed_at` | datetime | No | - | Waktu laptop diserahkan |
| `due_at` | datetime | No | - | Batas waktu pengembalian |
| `return_at` | datetime | Yes | null | Waktu riil pengembalian (diisi saat kembali) |
| `room` | varchar(100) | No | - | Ruangan asal unit / lab |
| `student_room` | varchar(100) | Yes | null | Lokasi kelas siswa peminjam |
| `status` | enum | No | 'dipinjam' | Status transaksi: `dipinjam` / `dikembalikan` |

### 2. Tabel Terdampak: `laptops`
- Kolom `status`: Berubah dari `'tersedia'` ➔ `'dipinjam'`.

# Controller & Route

**Controller:** `App\Http\Controllers\LoanController`

| Method | URL | Route name | Middleware | Keterangan |
|---|---|---|---|---|
| **GET** | `/peminjaman` | `peminjaman` | `web`, `auth` | Tampilan form pendaftaran peminjaman |
| **GET** | `/peminjaman/siswa/{nis}` | `peminjaman.student.lookup` | `web`, `auth` | API pencarian siswa via NIS (AJAX) |
| **POST** | `/peminjaman` | `peminjaman.store` | `web`, `auth` | Eksekusi submit data peminjaman baru |

**Validasi Request (`LoanController@store`):**
- `id_student`: `required|integer|exists:students,id_student`
- `id_laptop`: `required|integer|exists:laptops,id_laptop`
- `id_teacher`: `required|integer|exists:teachers,id_teacher`
- `borrowed_at`: `required|date`
- `due_at`: `required|date|after_or_equal:borrowed_at`
- `room`: `required|string|max:100`
- `student_room`: `nullable|string|max:100`

---

# Middleware & Request Pipeline

Modul Sirkulasi Peminjaman merupakan area sensitif pencatatan aset inventaris yang membutuhkan proteksi autentikasi staf, validasi CSRF, dan pencegahan peminjaman ganda (*concurrency control*).

### 1. Daftar Middleware Terkait

| Nama Middleware | Alias / Komponen | Peran dalam Sirkulasi |
|---|---|---|
| **Authenticate** | `auth` | Menjamin hanya petugas laboratorium dan guru resmi yang dapat membuka loket peminjaman (`/peminjaman`) dan mengeksekusi `POST /peminjaman`. |
| **ValidateCsrfToken** | Web Group | Memvalidasi integritas request transaksi agar terbebas dari pemalsuan eksternal. |
| **EnsureStudentHasNoActiveLoan (Business Rule)** | Controller / Pipeline Inspection | Memastikan siswa yang teridentifikasi tidak sedang meminjam unit laptop lain yang belum dikembalikan sebelum proses penyerahan diproses. |
| **EnsureLaptopIsAvailable (Business Rule)** | Concurrency Lock | Memverifikasi laptop berstatus `'tersedia'` dengan klausa `lockForUpdate()` dalam `DB::transaction()` untuk mengeliminasi *race condition*. |

---

### 2. Implementasi Kodingan Middleware

Penerapan middleware pada rute peminjaman (`routes/web.php`):
```php
Route::middleware('auth')->group(function () {
    Route::get('/peminjaman', [LoanController::class, 'index'])->name('peminjaman');
    Route::get('/peminjaman/siswa/{nis}', [LoanController::class, 'findStudent'])->name('peminjaman.student.lookup');
    Route::post('/peminjaman', [LoanController::class, 'store'])->name('peminjaman.store');
});
```

Contoh kodingan middleware proteksi peminjaman siswa aktif (`EnsureStudentHasNoActiveLoan`):
```php
namespace App\Http\Middleware;

use Closure;
use App\Models\Loan;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class EnsureStudentHasNoActiveLoan
{
    /**
     * Handle an incoming request.
     * Mencegah siswa meminjam laptop baru jika masih ada unit yang berstatus 'dipinjam'.
     */
    public function handle(Request $request, Closure $next)
    {
        $studentId = $request->input('id_student');

        if ($studentId) {
            $hasActiveLoan = Loan::where('id_student', $studentId)
                ->where('status', 'dipinjam')
                ->exists();

            if ($hasActiveLoan) {
                throw ValidationException::withMessages([
                    'id_student' => 'Siswa yang bersangkutan masih memiliki peminjaman laptop aktif yang belum dikembalikan.',
                ]);
            }
        }

        return $next($request);
    }
}
```

---

# View & Frontend Scanner (Blade)

**File:** `resources/views/peminjaman.blade.php` (mewarisi `resources/views/layout/app.blade.php`)

### Arsitektur Modul Pemindai (QR Scanner):
- **Library:** `html5-qrcode` v2.3.8 (via CDN `https://unpkg.com/html5-qrcode`).
- **Container Kamera:** `<div id="qr-reader">` dengan tombol kontrol interaktif *"Mulai Scan"* / *"Matikan Kamera"*.
- **Konfigurasi Pemindai:** 
  - `facingMode: "environment"` (mengutamakan kamera belakang jika dibuka lewat HP/tablet atau webcam laptop).
  - FPS: 10, scanning box: 250x250 piksel.
- **Logika Parser QR (`decodedText`):**
  1. *Pemeriksaan Prefix:* Jika format memuat karakter pipe (`|`), memvalidasi prefix jenis kartu (`SISWA`) dan mengambil nilai NIS di bagian kedua.
  2. *Pemeriksaan JSON:* Jika format diawali kurung kurawal `{`, mengurai JSON dan mengekstrak properti `nis`.
  3. *Plain String:* Jika teks biasa, langsung digunakan sebagai NIS.
  4. *Trigger:* Mengisi field `#nis`, mematikan stream video kamera, dan otomatis memanggil fungsi `findStudent()`.

### Komponen Form Lainnya:
- Tampilan kartu identitas siswa (Nama Lengkap, NIS, Rombel/Jurusan) terverifikasi.
- Filter pencarian langsung (*client-side live search*) unit laptop.
- Pilihan radio card unit laptop dengan badge kondisi fisik.
- Dropdown guru penanggung jawab dan input batas waktu (default otomatis pukul 15:00 WIB).

# Flow

```
[Awal: Identifikasi Siswa]
   ├── Opsi A: Klik "Mulai Scan" ──► Kamera Aktif ──► Arahkan QR Kartu ──► Auto Parse NIS
   └── Opsi B: Input Manual NIS ──► Ketik NIS ──► Klik "Cari" / Tekan Enter
                     │
                     ▼
       [Trigger AJAX: /peminjaman/siswa/{nis}]
                     │
                     ├── 404: Siswa tidak ditemukan ──► Alert error
                     ├── 422: Siswa masih meminjam unit lain ──► Ditolak (Proteksi pinjaman ganda)
                     └── 200: Siswa valid ──► Tampilkan kartu data siswa & set id_student
                     │
                     ▼
[Pilih Unit Laptop Tersedia & Guru Penanggung Jawab]
                     │
                     ▼
          [Klik "Konfirmasi Peminjaman"]
                     │
                     ▼
          [POST ke /peminjaman]
                     ├── 1. Validasi request
                     ├── 2. Masuk DB::transaction()
                     ├── 3. Lock row laptop & student (lockForUpdate)
                     ├── 4. Insert data ke tabel `loans` (status = 'dipinjam')
                     ├── 5. Update tabel `laptops` (status = 'dipinjam')
                     └── 6. Commit transaksi
                     │
                     ▼
[Redirect kembali ke /peminjaman dengan notifikasi SUKSES]
```

# Example

### 1. Handler Pemindaian QR Kamera (JavaScript / Blade)
```javascript
let html5QrCode = new Html5Qrcode('qr-reader');

html5QrCode.start(
    { facingMode: 'environment' },
    { fps: 10, qrbox: { width: 250, height: 250 } },
    async function (decodedText) {
        let nis = decodedText.trim();

        // 1. Parser format SISWA|NIS
        if (nis.includes('|')) {
            const [type, value] = nis.split('|');
            if (type.trim().toUpperCase() !== 'SISWA') {
                return showQrError('QR ini bukan kartu siswa.');
            }
            nis = value.trim();
        }

        // 2. Parser format JSON {"nis": "..."}
        if (nis.startsWith('{')) {
            try {
                const qrData = JSON.parse(nis);
                nis = String(qrData.nis || '').trim();
            } catch (e) {
                return showQrError('Format QR JSON tidak valid.');
            }
        }

        // 3. Masukkan NIS ke input dan jalankan pencarian
        document.getElementById('nis').value = nis;
        await html5QrCode.stop();
        await findStudent();
    }
);
```

### 2. Transaction Simpan Peminjaman (Laravel)
```php
DB::transaction(function () use ($validated) {
    $student = Student::whereKey($validated['id_student'])->lockForUpdate()->first();
    $laptop  = Laptop::whereKey($validated['id_laptop'])->lockForUpdate()->first();

    // Verifikasi siswa tidak memiliki pinjaman aktif
    $hasActiveLoan = Loan::where('id_student', $student->id_student)
        ->where('status', 'dipinjam')
        ->exists();

    if ($hasActiveLoan) {
        throw ValidationException::withMessages([
            'id_student' => 'Siswa masih memiliki peminjaman laptop aktif yang belum dikembalikan.',
        ]);
    }

    if (! $laptop || $laptop->status !== 'tersedia' || $laptop->condition === 'rusak') {
        throw ValidationException::withMessages([
            'id_laptop' => 'Laptop tidak tersedia untuk dipinjam.',
        ]);
    }

    Loan::create([
        'id_student'   => $student->id_student,
        'id_laptop'    => $laptop->id_laptop,
        'id_teacher'   => $validated['id_teacher'],
        'given_by'     => auth()->id(),
        'borrowed_at'  => $validated['borrowed_at'],
        'due_at'       => $validated['due_at'],
        'room'         => $validated['room'],
        'student_room' => $validated['student_room'] ?? null,
        'status'       => 'dipinjam',
    ]);

    $laptop->update(['status' => 'dipinjam']);
});
```

# Edge Cases

- **Izin Akses Kamera Ditolak Pengguna:** Muncul pesan instruksi *"Kamera gagal dibuka. Izinkan akses kamera browser."* dan staf dapat langsung menggunakan kolom input manual NIS.
- **Format QR Diluar Standar:** Ditangkap oleh filter parser; jika QR bukan bertipe kartu siswa, sistem menampilkan notifikasi kesalahan format dan kamera tetap siap memindai ulang.
- **Siswa Masih Meminjam Laptop:** Dicegat langsung saat QR selesai dibaca; muncul pesan spesifik memuat kode laptop yang belum dikembalikan.
- **Kondisi Jaringan Lambat Saat Scan:** Kamera segera ditutup begitu QR terbaca untuk menghemat resource memori dan CPU browser, lalu menampilkan status teks *"Mencari data siswa..."*.
- **Pilihan Unit Bentrok (Race Condition):** Ditangani oleh `lockForUpdate()`, laptop yang statusnya berubah saat proses submit akan ditolak secara aman.

# Testing

- [x] Tombol *"Mulai Scan"* berhasil meminta izin dan mengaktifkan kamera pengguna.
- [x] Pemindaian QR format biasa (`212210459`) berhasil mengekstrak NIS dan menampilkan data siswa.
- [x] Pemindaian QR format pipe (`SISWA|212210459`) dan format JSON berhasil diurai dengan benar.
- [x] Kamera otomatis berhenti merekam segera setelah QR valid terdeteksi.
- [x] Input NIS manual tetap berfungsi normal saat tombol "Cari" ditekan atau menekan tombol `Enter`.
- [x] Siswa yang memiliki transaksi berstatus `dipinjam` ditolak dengan respon HTTP 422.
- [x] Laptop dengan kondisi `rusak` tidak muncul di opsi radio button.
- [x] Form berhasil menyimpan transaksi ke tabel `loans` dan mengubah status unit laptop menjadi `dipinjam`.

# Deployment

- [x] Pastikan library `html5-qrcode` termuat pada layout atau view Blade.
- [x] Pastikan situs berjalan di atas protokol `HTTPS` atau `localhost` agar browser mengizinkan akses ke MediaDevices / Kamera.
- [x] Migrasi tabel `loans` dan penambahan kolom `id_teacher` sudah aktif.
- [x] Bersihkan cache rute: `php artisan route:clear && php artisan view:clear`.

# Changelog & Catatan

- **2026-09-24:** Migrasi awal tabel `loans` dibuat.
- **2026-11-22:** Penambahan relasi guru penanggung jawab via migrasi `add_id_teacher_to_loans_table.php`.
- **2026-11-22:** Pembuatan `LoanController` lengkap dengan method `index`, `findStudent`, dan `store`.
- **2026-11-22:** Implementasi scanner kamera QR menggunakan library HTML5 QR Code di `resources/views/peminjaman.blade.php`.
- **2026-11-22:** Penambahan logika multi-format QR parser (Plain, Pipe, dan JSON).
- **2026-11-22:** Penerapan `DB::transaction()` dan `lockForUpdate()` untuk proteksi integritas transaksi.

# Definition of Done

- [x] Fitur pemindaian kamera QR kartu siswa berfungsi dengan lancar di browser.
- [x] Fallback pencarian manual via input NIS berfungsi normal.
- [x] Controller `LoanController` dan seluruh rute peminjaman aktif.
- [x] Transaksi database atomik dan sinkronisasi status laptop teruji.
- [x] Dokumen spesifikasi teknis di [docs/engineering/loan.md](file:///d:/KELAS%2011/CBT%20semester%201/E-lap%20PPLG/docs/engineering/loan.md) diperbarui.

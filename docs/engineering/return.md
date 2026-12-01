# Objective

Memproses pengembalian unit laptop yang sedang dipinjam siswa melalui pencarian transaksi aktif (pemindaian QR atau input manual NIS/Kode Laptop), mencatat kondisi fisik unit saat diterima, merekam waktu pengembalian dan petugas penerima, serta memperbarui ketersediaan laptop secara atomik (*database transaction*).

# Acceptance Criteria

- [x] **Pencarian Multi-Identitas Real-time:** Staf dapat mencari peminjaman aktif menggunakan NIS siswa atau Kode Unit Laptop (`serial_number`) via AJAX.
- [x] **Pemindaian QR Kamera:** Mendukung pemindaian QR Code (baik kartu siswa maupun stiker barcode/QR unit laptop) langsung melalui kamera browser via `Html5Qrcode`.
- [x] **Dukungan Format QR:** Mampu mengurai format teks murni, format pipe (`SISWA|212210459` atau `LAPTOP|L-PPLG-012`), dan format objek JSON (`{"nis": "..."}` atau `{"serial_number": "..."}`).
- [x] **Verifikasi Transaksi Aktif:** Sistem hanya memproses record peminjaman yang berstatus `'dipinjam'`. Jika transaksi sudah pernah dikembalikan atau tidak ditemukan, sistem menolak dengan pesan informatif.
- [x] **Pemeriksaan Kondisi Fisik:** Staf wajib memilih kondisi laptop saat dikembalikan (`baik`, `kurang_baik`, atau `rusak`).
- [x] **Pencatatan Guru Penerima:** Sistem mencatat guru/petugas penerima pengembalian (`returned_by_teacher_id`) dan akun staf login (`returned_to`).
- [x] **Pencatatan Waktu Riil:** Kolom `return_at` terisi otomatis dengan timestamp waktu pengembalian (`now()`).
- [x] **Pembaruan Status Unit Cerdas:**
  - Jika kondisi dipilih `baik` atau `kurang_baik`, status laptop berubah menjadi `tersedia` (siap dipinjam kembali).
  - Jika kondisi dipilih `rusak`, status laptop otomatis berubah menjadi `maintenance` (tidak bisa dipinjam siswa lain).
- [x] **Pencegahan Pengembalian Ganda:** Penguncian baris data (`lockForUpdate()`) menjamin peminjaman yang sama tidak diproses dua kali secara bersamaan.
- [x] **Atomisitas Transaksi:** Pembaruan tabel `loans` dan `laptops` dibungkus dalam `DB::transaction()` untuk mencegah data tidak konsisten.

**Out of scope:** Unggah foto bukti kerusakan fisik dan kalkulasi denda biaya perbaikan.

# Table

### 1. Tabel Utama: `loans` (Pembaruan Transaksi Selesai)
- **Table name:** `loans`
- **Model:** `App\Models\Loan`
- **Migrations:**
  - `2026_09_24_052217_create_loans_table.php` (Skema awal)
  - `2026_11_22_040702_add_returned_by_teacher_id_to_loans_table.php` (Penambahan kolom `returned_by_teacher_id`)

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id_loan` | bigint (PK) | No | auto increment | ID unik transaksi peminjaman |
| `id_student` | bigint (FK) | No | - | Relasi ke siswa peminjam |
| `id_laptop` | bigint (FK) | No | - | Relasi ke laptop yang dipinjam |
| `given_by` | bigint (FK) | No | - | Petugas yang menyerahkan unit di awal |
| `returned_to` | bigint (FK) | Yes | null | Diperbarui: ID user login yang memproses pengembalian |
| `returned_by_teacher_id` | bigint (FK) | Yes | null | Diperbarui: ID guru yang menerima unit fisik |
| `borrowed_at` | datetime | No | - | Waktu awal penyerahan laptop |
| `due_at` | datetime | No | - | Batas waktu pengembalian |
| `return_at` | datetime | Yes | null | Diperbarui: Waktu riil laptop dikembalikan (`now()`) |
| `status` | enum | No | 'dipinjam' | Diperbarui: Berubah dari `'dipinjam'` ➔ `'dikembalikan'` |

### 2. Tabel Terdampak: `laptops` (Status & Kondisi Fisik)
- Kolom `condition`: Diperbarui sesuai pilihan (`baik`, `kurang_baik`, `rusak`).
- Kolom `status`:
  - Menjadi `'tersedia'` jika kondisi `baik` atau `kurang_baik`.
  - Menjadi `'maintenance'` jika kondisi `rusak`.

# Controller & Route

**Controller:** `App\Http\Controllers\LoanController`

| Method | URL | Route name | Middleware | Keterangan |
|---|---|---|---|---|
| **GET** | `/pengembalian` | `pengembalian` | `web`, `auth` | Menampilkan antarmuka pengembalian |
| **GET** | `/pengembalian/cari/{id}` | `pengembalian.lookup` | `web`, `auth` | API pencarian peminjaman aktif via NIS atau Kode Laptop |
| **POST** | `/pengembalian` | `pengembalian.store` | `web`, `auth` | Memproses konfirmasi pengembalian unit |

**Validasi Request (`LoanController@processReturn`):**
- `id_loan`: `required|integer|exists:loans,id_loan`
- `returned_by_teacher_id`: `required|integer|exists:teachers,id_teacher`
- `condition`: `required|in:baik,kurang_baik,rusak`

---

# Middleware & Request Pipeline

Loket Pengembalian Laptop mengatur pemulihan status ketersediaan inventaris dan mutasi catatan transaksi. Jalur eksekusi dilindungi oleh beberapa lapisan middleware.

### 1. Daftar Middleware Terkait

| Nama Middleware | Alias / Komponen | Peran dalam Sirkulasi Pengembalian |
|---|---|---|
| **Authenticate** | `auth` | Menjaga agar rute inspeksi pengembalian (`/pengembalian`), API lookup (`/pengembalian/cari/{id}`), dan eksekusi (`POST /pengembalian`) hanya dapat diproses oleh staf berwenang. |
| **ValidateCsrfToken** | Web Group | Menolak request pengembalian tanpa token CSRF valid untuk mencegah submit berbahaya secara otomatis. |
| **EnsureLoanIsActive (Business Rule)** | Controller & Pipeline Validation | Memeriksa bahwa ID peminjaman yang diajukan benar-benar berstatus `'dipinjam'`. Mencegah pengembalian berulang (*double-return*) pada transaksi yang sudah selesai. |

---

### 2. Implementasi Kodingan Middleware

Penerapan middleware pada rute pengembalian (`routes/web.php`):
```php
Route::middleware('auth')->group(function () {
    Route::get('/pengembalian', [LoanController::class, 'returnIndex'])->name('pengembalian');
    Route::get('/pengembalian/cari/{id}', [LoanController::class, 'findActiveLoan'])->name('pengembalian.lookup');
    Route::post('/pengembalian', [LoanController::class, 'processReturn'])->name('pengembalian.store');
});
```

Contoh kodingan verifikasi status transaksi aktif (`EnsureLoanIsActive`):
```php
namespace App\Http\Middleware;

use Closure;
use App\Models\Loan;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class EnsureLoanIsActive
{
    /**
     * Handle an incoming request.
     * Memastikan ID transaksi peminjaman ada dan sedang dalam status 'dipinjam'.
     */
    public function handle(Request $request, Closure $next)
    {
        $loanId = $request->input('id_loan') ?? $request->route('id');

        if ($loanId) {
            $loan = Loan::find($loanId);

            if (!$loan || $loan->status !== 'dipinjam') {
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Transaksi peminjaman tidak ditemukan atau sudah selesai dikembalikan.',
                    ], 404);
                }

                return redirect()->route('pengembalian')->with('error', 'Transaksi tidak valid atau sudah selesai.');
            }
        }

        return $next($request);
    }
}
```

---

# View & Frontend Scanner (Blade)

**File:** `resources/views/pengembalian.blade.php` (mewarisi `resources/views/layout/app.blade.php`)

### Arsitektur Modul Pemindai (QR Scanner):
- **Library:** `html5-qrcode` (via CDN `https://unpkg.com/html5-qrcode`).
- **Container Kamera:** `<div id="qr-reader">` dengan tombol kontrol *"Mulai Scan"* / *"Matikan Kamera"*.
- **Logika Dual-Parser QR (`decodedText`):**
  1. *Deteksi Prefix Pipe:* Memeriksa format `SISWA|...` atau `LAPTOP|...`.
  2. *Deteksi Format JSON:* Mengekstrak kunci `nis`, `laptop`, atau `serial_number`.
  3. *Plain String:* Mengambil string langsung dan memicu `findActiveLoan()`.
  4. *Auto-Stop:* Kamera otomatis berhenti saat target berhasil dideteksi.

### Komponen Form Pengembalian:
- **Card Kiri (Pencarian):** Modul pemindai kamera QR dan input manual `identifier` (NIS atau Kode Laptop).
- **Card Kanan (Detail Peminjaman & Form):**
  - Muncul otomatis (*unhide*) setelah data peminjaman aktif ditemukan.
  - Ringkasan data peminjam: Nama Siswa, NIS / Rombel, Merk Laptop, Kode Laptop, Waktu Pinjam, Batas Kembali.
  - Dropdown pilihan kondisi laptop (`Baik`, `Kurang Baik`, `Rusak`).
  - Dropdown guru penerima pengembalian (`returned_by_teacher_id`).
  - Tombol submit *"Konfirmasi Pengembalian"*.

# Flow

```
[Awal: Identifikasi Pengembalian]
   ├── Opsi A: Scan QR Siswa / Stiker QR Laptop via Kamera
   └── Opsi B: Input Manual NIS Siswa atau Kode Laptop (contoh: L-PPLG-012)
                     │
                     ▼
       [Trigger AJAX: /pengembalian/cari/{identifier}]
                     │
                     ├── 404: Tidak ada peminjaman aktif ──► Pesan error di UI
                     └── 200: Peminjaman aktif ditemukan:
                              └── Card formulir pengembalian terbuka & terisi
                     │
                     ▼
[Pilih Kondisi Fisik Laptop (Baik / Kurang Baik / Rusak)]
[Pilih Guru Penerima Pengembalian]
                     │
                     ▼
          [Klik "Konfirmasi Pengembalian"]
                     │
                     ▼
          [POST ke /pengembalian]
                     ├── 1. Validasi id_loan, condition, returned_by_teacher_id
                     ├── 2. Masuk DB::transaction()
                     ├── 3. Lock row loan & laptop (lockForUpdate)
                     ├── 4. Pastikan status loan masih 'dipinjam'
                     ├── 5. Update loans:
                     │      - status = 'dikembalikan'
                     │      - return_at = now()
                     │      - returned_to = auth()->id()
                     │      - returned_by_teacher_id = request
                     ├── 6. Update laptops:
                     │      - condition = request (baik/kurang_baik/rusak)
                     │      - status = (rusak ? 'maintenance' : 'tersedia')
                     └── 7. Commit transaksi
                     │
                     ▼
[Redirect ke /pengembalian dengan alert: "Pengembalian laptop berhasil diproses."]
```

# Example Code

### 1. Lookup Peminjaman Aktif (`LoanController@findActiveLoan`)
```php
public function findActiveLoan(string $id): JsonResponse
{
    // 1. Coba cari berdasarkan NIS Siswa
    $student = Student::where('nis', $id)->first();

    if ($student) {
        $loan = Loan::with(['student.major', 'laptop', 'givenBy'])
            ->where('id_student', $student->id_student)
            ->where('status', 'dipinjam')
            ->latest('borrowed_at')
            ->first();
    } else {
        // 2. Jika bukan NIS, cari berdasarkan Serial Number Laptop
        $laptop = Laptop::where('serial_number', $id)->first();

        if (! $laptop) {
            return response()->json([
                'success' => false,
                'message' => 'NIS atau kode laptop tidak ditemukan.',
            ], 404);
        }

        $loan = Loan::with(['student.major', 'laptop', 'givenBy'])
            ->where('id_laptop', $laptop->id_laptop)
            ->where('status', 'dipinjam')
            ->latest('borrowed_at')
            ->first();
    }

    if (! $loan) {
        return response()->json([
            'success' => false,
            'message' => 'Tidak ada peminjaman aktif untuk identitas tersebut.',
        ], 404);
    }

    return response()->json([
        'success' => true,
        'loan' => [
            'id_loan'      => $loan->id_loan,
            'student_name' => $loan->student->name,
            'nis'          => $loan->student->nis,
            'rombel'       => $loan->student->rombel,
            'major'        => $loan->student->major?->name_major,
            'laptop_name'  => $loan->laptop->name,
            'laptop_code'  => $loan->laptop->serial_number,
            'borrowed_at'  => $loan->borrowed_at?->format('d-m-Y H:i'),
            'due_at'       => $loan->due_at?->format('d-m-Y H:i'),
            'room'         => $loan->room,
            'student_room' => $loan->student_room,
        ],
    ]);
}
```

### 2. Pemrosesan Pengembalian (`LoanController@processReturn`)
```php
public function processReturn(Request $request): RedirectResponse
{
    $validated = $request->validate([
        'id_loan'                => ['required', 'integer', 'exists:loans,id_loan'],
        'returned_by_teacher_id' => ['required', 'integer', 'exists:teachers,id_teacher'],
        'condition'              => ['required', 'in:baik,kurang_baik,rusak'],
    ]);

    DB::transaction(function () use ($validated) {
        $loan = Loan::whereKey($validated['id_loan'])->lockForUpdate()->first();

        if (! $loan || $loan->status !== 'dipinjam') {
            throw ValidationException::withMessages([
                'id_loan' => 'Peminjaman sudah selesai atau tidak aktif.',
            ]);
        }

        $laptop = Laptop::whereKey($loan->id_laptop)->lockForUpdate()->first();

        if (! $laptop) {
            throw ValidationException::withMessages([
                'id_loan' => 'Laptop pada peminjaman ini tidak ditemukan.',
            ]);
        }

        // 1. Update Transaksi Peminjaman
        $loan->update([
            'returned_to'            => auth()->id(),
            'returned_by_teacher_id' => $validated['returned_by_teacher_id'],
            'return_at'              => now(),
            'status'                 => 'dikembalikan',
        ]);

        // 2. Update Kondisi & Ketersediaan Laptop
        $laptop->update([
            'condition' => $validated['condition'],
            'status'    => $validated['condition'] === 'rusak' ? 'maintenance' : 'tersedia',
        ]);
    });

    return redirect()
        ->route('pengembalian')
        ->with('success', 'Pengembalian laptop berhasil diproses.');
}
```

# Edge Cases

- **Peminjaman Sudah Selesai Dikembalikan:** Jika staf mencoba memproses ulang form lama atau submit ganda, dicegah oleh validasi `$loan->status !== 'dipinjam'` dan menghasilkan pesan error tanpa menduplikasi data.
- **Laptop Rusak Saat Dikembalikan:** Kondisi otomatis tercatat sebagai `rusak` dan status unit dialihkan ke `maintenance` sehingga tidak bisa dipinjam oleh siswa lain.
- **Bentrok Eksekusi (Concurrency / Race Condition):** Penggunaan `lockForUpdate()` pada baris `loans` dan `laptops` menjamin dua petugas yang memproses pengembalian bersamaan tidak merusak integritas state.
- **Identitas Tidak Valid:** Baik saat scan maupun input manual, jika NIS atau nomor seri tidak cocok dengan record peminjaman berstatus `dipinjam`, sistem merespon dengan pesan error 404 tanpa mereset halaman.

# Testing

- [x] Scan atau input manual NIS siswa menampilkan data peminjaman aktif yang bersangkutan.
- [x] Scan atau input manual kode serial laptop menampilkan data peminjaman aktif unit tersebut.
- [x] Jika laptop atau siswa tidak sedang meminjam, sistem menampilkan pesan error *"Tidak ada peminjaman aktif..."*.
- [x] Form menolak submit jika kondisi atau guru penerima tidak dipilih.
- [x] Pengembalian dengan kondisi `baik` mengubah status laptop menjadi `tersedia`.
- [x] Pengembalian dengan kondisi `rusak` mengubah status laptop menjadi `maintenance`.
- [x] Field `return_at`, `returned_to`, dan `returned_by_teacher_id` pada tabel `loans` terisi secara tepat.
- [x] Transaksi yang telah berstatus `dikembalikan` tidak dapat dikembalikan ulang.

# Deployment

- [x] Pastikan migrasi `2026_11_22_040702_add_returned_by_teacher_id_to_loans_table.php` sudah dijalankan.
- [x] Pastikan rute pengembalian (`/pengembalian`, `/pengembalian/cari/{id}`, `POST /pengembalian`) terdaftar di `routes/web.php`.
- [x] Bersihkan cache aplikasi: `php artisan route:clear && php artisan view:clear`.

# Changelog & Catatan

- **2026-09-24:** Perancangan awal skema status pengembalian pada tabel `loans`.
- **2026-11-22:** Penambahan kolom `returned_by_teacher_id` pada tabel `loans`.
- **2026-11-22:** Implementasi method `returnIndex`, `findActiveLoan`, dan `processReturn` pada `LoanController`.
- **2026-11-22:** Integrasi fitur kamera pemindai QR untuk kartu siswa dan stiker barcode laptop.
- **2026-11-22:** Implementasi logika otomatisasi status laptop: `rusak` ➔ `maintenance`, `baik` / `kurang_baik` ➔ `tersedia`.

# Definition of Done

- [x] Modul pencarian peminjaman aktif via NIS dan kode laptop berfungsi lancar.
- [x] Fitur scanner kamera QR responsif dan memuat multi-format parser.
- [x] Logika pembaruan status peminjaman dan ketersediaan laptop bekerja secara atomik.
- [x] Dokumen spesifikasi teknis di [docs/engineering/return.md](file:///d:/KELAS%2011/CBT%20semester%201/E-lap%20PPLG/docs/engineering/return.md) diperbarui.

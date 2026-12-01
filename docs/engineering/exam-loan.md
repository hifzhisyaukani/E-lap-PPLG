# Objective

Mengelola siklus lengkap operasional laptop pada Mode Ujian (*Exam Mode*) yang mencakup:
1. **Peminjaman Massal (*Batch Loan*):** Distribusi puluhan unit laptop sekaligus untuk kebutuhan Asesmen/Ujian Berbasis Komputer (CBT), asesmen sumatif, atau uji kompetensi kejuruan dalam satu ruangan, pencatatan guru penanggung jawab ujian (`id_teacher`), verifikasi unit secara atomik (`lockForUpdate`), dan pengalihan status ketersediaan laptop menjadi `'ujian'`.
2. **Pengembalian Bertahap (*Partial Return*):** Penerimaan kembali unit laptop per-unit maupun serentak, inspeksi kondisi fisik (`baik`, `kurang_baik`, atau `rusak`), pembaruan status unit menjadi `'tersedia'` atau dialihkan ke `'maintenance'`, serta penutupan sesi peminjaman ujian secara otomatis (`status = 'selesai'` dan `returned_at = now()`) ketika seluruh unit telah lengkap dikembalikan.

**Referensi:** Kebutuhan distribusi dan pemantauan perangkat keras laboratorium sekolah di SMK Wikrama Bogor selama masa asesmen dan ujian produktif kejuruan.

---

# Acceptance Criteria

### A. Kontrol Sesi & Peminjaman Massal
- [x] **Kontrol Sesi Mode Ujian:** Staf dapat mengaktifkan dan menonaktifkan status sesi Mode Ujian melalui toggle switch pada Dashboard yang disimpan dalam session (`session('exam_mode')`).
- [x] **Proteksi Akses Fitur:** Rute `/ujian/peminjaman` dan `/ujian/pengembalian` hanya dapat diakses saat session `exam_mode` aktif (`true`). Jika tidak aktif, pengguna otomatis dialihkan kembali ke Dashboard.
- [x] **Seleksi Guru Penanggung Jawab:** Staf wajib memilih Guru Penanggung Jawab ujian (`id_teacher`) dari daftar guru yang terdaftar pada tabel `teachers`.
- [x] **Pencatatan Informasi Sesi:** Sistem mencatat ruangan ujian (`room`), deskripsi/keperluan mata pelajaran (`description`), waktu mulai (`borrowed_at = now()`), batas waktu selesai (`due_at`), guru penanggung jawab (`id_teacher`), dan staf admin pencatat (`user_id`).
- [x] **Validasi Batas Waktu:** Waktu batas selesai ujian (`due_at`) wajib berupa tanggal dan waktu setelah waktu saat ini (`after:now`).
- [x] **Peminjaman Massal Multi-Unit:** Staf dapat memilih satu atau banyak unit laptop sekaligus (`laptop_ids[]`) dalam satu formulir sesi ujian dengan batas minimal 1 unit (`min:1`).
- [x] **Penyaringan Ketersediaan Unit:** Sistem hanya menampilkan dan mengizinkan seleksi unit laptop yang berstatus `'tersedia'` dan kondisi fisik bukan `'rusak'` (`condition != 'rusak'`).
- [x] **Live Search Unit Laptop:** Dilengkapi kolom pencarian instan sisi klien (*client-side live search*) untuk menyaring daftar laptop berdasarkan merk maupun nomor seri secara *real-time*.
- [x] **Penguncian Anti-Race Condition:** Menggunakan `lockForUpdate()` dalam transaksi database untuk mencegah unit yang sama dipinjam oleh sesi atau peminjam reguler lain secara bersamaan.
- [x] **Integritas Header & Detail:**
  - Membuat 1 baris header pada tabel `exam_loans` dengan status awal `'berlangsung'`.
  - Membuat baris rincian pada tabel `exam_laptops` untuk setiap unit yang dipilih dengan status awal `returned = false`.
- [x] **Pembaruan Status Unit Otomatis:** Status seluruh unit laptop yang terpilih pada tabel `laptops` otomatis diperbarui menjadi `'ujian'`.

### B. Pengembalian Bertahap & Penutupan Sesi
- [x] **Agregasi Sesi Ujian Aktif:** Menampilkan seluruh daftar sesi peminjaman ujian yang masih berlangsung (`status = 'berlangsung'`) diurutkan dari waktu peminjaman terbaru (`orderByDesc('borrowed_at')`).
- [x] **Penyaringan Unit Belum Kembali:** Pada setiap kartu sesi ujian, hanya menampilkan baris laptop yang belum dikembalikan (`returned == false`).
- [x] **Inspeksi Kondisi Fisik Saat Kembali:** Staf wajib memilih kondisi fisik setiap laptop yang dikembalikan dengan opsi valid:
  - `baik` (Unit prima dan normal).
  - `kurang_baik` (Unit memiliki kendala minor namun masih dapat beroperasi).
  - `rusak` (Unit mengalami kerusakan perangkat keras yang memerlukan perbaikan).
- [x] **Pembaruan Status Unit Cerdas:**
  - Jika kondisi dipilih `baik` atau `kurang_baik`, status laptop di tabel `laptops` berubah dari `'ujian'` kembali menjadi `'tersedia'`.
  - Jika kondisi dipilih `rusak`, status laptop di tabel `laptops` otomatis berubah menjadi `'maintenance'` agar tidak dapat dipinjam kembali sebelum diperbaiki teknisi.
- [x] **Pencatatan Timestamp Detail Transaksi:** Kolom `returned` pada tabel `exam_laptops` diubah menjadi `true` dan kolom `returned_at` diisi timestamp waktu pengembalian (`now()`).
- [x] **Pendeteksian Sisa Unit & Auto-Close Sesi:**
  - Sistem memeriksa apakah masih terdapat unit lain dalam sesi yang sama dengan status `returned == false`.
  - Jika masih ada unit yang belum kembali, sesi ujian tetap berstatus `'berlangsung'`.
  - Jika seluruh unit laptop pada sesi tersebut telah berstatus `returned == true`, status header pada tabel `exam_loans` otomatis diperbarui menjadi `'selesai'` dan kolom `returned_at` diisi `now()`. Kartu sesi tersebut otomatis hilang dari halaman pengembalian.
- [x] **Pencegahan Pengembalian Ganda:** Menggunakan `lockForUpdate()` pada baris `exam_laptops` dan validasi status `if ($examLaptop->returned)` untuk menggagalkan upaya submit ganda oleh petugas bersamaan.
- [x] **Atomisitas Transaksi Database:** Seluruh proses simpan dan pengembalian dibungkus dalam `DB::transaction()` untuk menjamin konsistensi data.

**Out of scope:** Penguncian software sistem operasi laptop (misal Safe Exam Browser), pembuatan butir soal CBT (fokus sistem pada sirkulasi perangkat keras).

---

# Table

### 1. Tabel Header: `exam_loans` (Sesi Peminjaman Ujian)

- **Table name:** `exam_loans`
- **Model:** `App\Models\ExamLoan`
- **Migrations:**
  - `2026_09_24_052218_create_exam_loans_table.php` (Skema awal)
  - `2026_11_26_210400_add_id_teacher_to_exam_loans_table.php` (Penambahan relasi guru penanggung jawab)
- **Relasi Eloquent:**
  - `ExamLoan belongsTo Teacher` (`id_teacher` -> `teachers.id_teacher`)
  - `ExamLoan belongsTo User` (`user_id` -> `users.id_user`)
  - `ExamLoan hasMany ExamLaptop` (`id_exam_loan` -> `exam_laptops.exam_loan_id`)

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id_exam_loan` | bigint (PK) | No | auto increment | ID unik sesi peminjaman ujian |
| `user_id` | bigint (FK) | No | - | Staf admin pencatat transaksi sesi |
| `id_teacher` | bigint (FK) | Yes | null | Guru penanggung jawab sesi ujian |
| `room` | varchar(100) | No | - | Ruangan pelaksanaan ujian |
| `description` | text | Yes | null | Deskripsi / nama mata pelajaran / keperluan sesi |
| `borrowed_at` | datetime | No | - | Waktu sesi ujian dimulai (`now()`) |
| `due_at` | datetime | No | - | Batas waktu sesi ujian berakhir |
| `returned_at` | datetime | Yes | null | Waktu saat seluruh unit selesai dikembalikan |
| `status` | enum | No | 'berlangsung' | Status sesi: `'berlangsung'` ➔ `'selesai'` (auto-close saat unit tuntas) |

---

### 2. Tabel Detail / Pivot: `exam_laptops` (Unit Laptop Sesi Ujian)

- **Table name:** `exam_laptops`
- **Model:** `App\Models\ExamLaptop`
- **Migration:** `2026_09_24_052219_create_exam_laptops_table.php`
- **Relasi Eloquent:**
  - `ExamLaptop belongsTo ExamLoan` (`exam_loan_id` -> `exam_loans.id_exam_loan`)
  - `ExamLaptop belongsTo Laptop` (`laptop_id` -> `laptops.id_laptop`)

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id_exam_laptop` | bigint (PK) | No | auto increment | ID unik item laptop ujian |
| `exam_loan_id` | bigint (FK) | No | - | Relasi ke header `exam_loans` |
| `laptop_id` | bigint (FK) | No | - | Relasi ke unit laptop di `laptops` |
| `returned` | boolean | No | 0 (false) | Status pengembalian unit (`0` = belum, `1` = sudah) |
| `returned_at` | datetime | Yes | null | Waktu riil unit laptop diterima fisik |

---

### 3. Tabel Master Terdampak: `laptops` (Inventaris Laptop)

| Kolom | Siklus Peminjaman | Siklus Pengembalian | Keterangan |
|---|---|---|---|
| `status` | `'tersedia'` ➔ `'ujian'` | `'ujian'` ➔ `'tersedia'` / `'maintenance'` | Berubah ke `'tersedia'` jika kondisi fisik baik/kurang baik, atau ke `'maintenance'` jika rusak |
| `condition` | *(Tidak berubah)* | Diperbarui sesuai input | Dicatat berdasarkan hasil inspeksi fisik oleh staf laboratorium |

---

# Controller & Route

**Controller:** `App\Http\Controllers\ExamLoanController`

| Method | URL | Route Name | Middleware | Keterangan |
|---|---|---|---|---|
| **POST** | `/mode-ujian/aktifkan` | `ujian.mode.activate` | `web`, `auth` | Mengaktifkan session `exam_mode = true` |
| **POST** | `/mode-ujian/nonaktifkan` | `ujian.mode.deactivate` | `web`, `auth` | Menghapus session `exam_mode` |
| **GET** | `/ujian/peminjaman` | `ujian.peminjaman` | `web`, `auth` | Menampilkan formulir peminjaman batch laptop ujian |
| **POST** | `/ujian/peminjaman` | `ujian.peminjaman.store` | `web`, `auth` | Mengeksekusi simpan sesi peminjaman massal |
| **GET** | `/ujian/pengembalian` | `ujian.pengembalian` | `web`, `auth` | Menampilkan daftar sesi ujian aktif & unit belum kembali |
| **POST** | `/ujian/pengembalian` | `ujian.pengembalian.store` | `web`, `auth` | Memproses konfirmasi pengembalian per unit laptop ujian |

### Aturan Validasi Input:

1. **Peminjaman Massal (`ExamLoanController@store`):**
   ```php
   $validated = $request->validate([
       'id_teacher'   => ['required', 'integer', 'exists:teachers,id_teacher'],
       'room'         => ['required', 'string', 'max:100'],
       'description'  => ['nullable', 'string', 'max:255'],
       'due_at'       => ['required', 'date', 'after:now'],
       'laptop_ids'   => ['required', 'array', 'min:1'],
       'laptop_ids.*' => ['required', 'integer', 'exists:laptops,id_laptop', 'distinct'],
   ], [
       'id_teacher.required' => 'Guru penanggung jawab wajib dipilih.',
       'room.required'       => 'Ruangan ujian wajib diisi.',
       'due_at.required'     => 'Batas waktu ujian wajib diisi.',
       'due_at.after'        => 'Batas waktu ujian harus lebih setelah waktu sekarang.',
       'laptop_ids.required' => 'Pilih minimal satu laptop.',
       'laptop_ids.min'      => 'Pilih minimal satu laptop.',
   ]);
   ```

2. **Pengembalian Per-Unit (`ExamLoanController@processReturn`):**
   ```php
   $validated = $request->validate([
       'id_exam_laptop' => ['required', 'integer', 'exists:exam_laptops,id_exam_laptop'],
       'condition'      => ['required', 'in:baik,kurang_baik,rusak'],
   ], [
       'id_exam_laptop.required' => 'Pilih laptop yang dikembalikan.',
       'id_exam_laptop.exists'   => 'Data laptop ujian tidak ditemukan.',
       'condition.required'      => 'Pilih kondisi laptop.',
       'condition.in'            => 'Kondisi laptop tidak valid.',
   ]);
   ```

---

---

# Middleware & Request Pipeline

Modul Peminjaman & Pengembalian Mode Ujian memiliki mekanisme perlindungan ganda: otentikasi staf, proteksi CSRF, serta guard sesi global (`EnsureExamModeActive`) yang memastikan fitur ujian tidak dapat dibuka sembarangan saat sesi ujian sedang dinonaktifkan.

### 1. Daftar Middleware Terkait

| Nama Middleware | Alias / Komponen | Peran dalam Mode Ujian |
|---|---|---|
| **Authenticate** | `auth` | Memastikan hanya user staf (guru/laboran) yang dapat mengaktifkan mode ujian, meminjam paket unit, dan memproses pengembalian. |
| **ValidateCsrfToken** | Web Group | Memvalidasi integritas request pada aktivasi/deaktivasi mode ujian serta proses checkout multi-laptop. |
| **EnsureExamModeActive (Feature Guard)** | Session Check / Dedicated Middleware | Memeriksa apakah flag `session('exam_mode') == true`. Jika mode ujian nonaktif, upaya membuka `/ujian/peminjaman` atau `/ujian/pengembalian` otomatis dialihkan kembali ke Dashboard dengan pesan peringatan. |
| **ValidateExamLoanConcurrency (Business Rule)** | Concurrency Lock | Memasang `lockForUpdate()` pada record `exam_laptops` dan master `laptops` saat pengembalian satuan atau massal untuk mencegah race condition. |

---

### 2. Implementasi Kodingan Middleware

Penerapan middleware pada rute Mode Ujian (`routes/web.php`):
```php
Route::middleware('auth')->group(function () {
    Route::post('/mode-ujian/aktifkan', [ExamLoanController::class, 'activateMode'])->name('ujian.mode.activate');
    Route::post('/mode-ujian/nonaktifkan', [ExamLoanController::class, 'deactivateMode'])->name('ujian.mode.deactivate');

    Route::middleware('exam.active')->group(function () {
        Route::get('/ujian/peminjaman', [ExamLoanController::class, 'index'])->name('ujian.peminjaman');
        Route::post('/ujian/peminjaman', [ExamLoanController::class, 'store'])->name('ujian.peminjaman.store');
        Route::get('/ujian/pengembalian', [ExamLoanController::class, 'returnIndex'])->name('ujian.pengembalian');
        Route::post('/ujian/pengembalian', [ExamLoanController::class, 'processReturn'])->name('ujian.pengembalian.store');
        Route::get('/ujian/pengembalian/cari/{identifier}', [ExamLoanController::class, 'findActiveLaptop'])->name('ujian.pengembalian.lookup');
        Route::post('/ujian/pengembalian-massal', [ExamLoanController::class, 'processBulkReturn'])->name('ujian.pengembalian.bulk');
    });
});
```

Kodingan Middleware Guard Sesi Mode Ujian (`EnsureExamModeActive`):
```php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureExamModeActive
{
    /**
     * Handle an incoming request.
     * Mengunci akses ke fitur sirkulasi ujian jika mode ujian belum diaktifkan di dashboard.
     */
    public function handle(Request $request, Closure $next)
    {
        if (!session('exam_mode', false)) {
            return redirect()->route('dashboard')->with('error', 'Mode Ujian sedang nonaktif. Aktifkan Mode Ujian terlebih dahulu melalui tombol di Dashboard.');
        }

        return $next($request);
    }
}
```

Pendaftaran alias middleware di `bootstrap/app.php`:
```php
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'exam.active' => \App\Http\Middleware\EnsureExamModeActive::class,
        ]);
    })
```

---

# View (Blade)

### 1. `resources/views/ujian/peminjaman.blade.php`
- **Header:** Judul fitur *"Peminjaman Laptop Ujian"* dan badge status *"Mode Ujian Aktif"* (`bg-warning text-dark rounded-pill`).
- **Panel Kiri (Informasi Ujian):**
  - Dropdown Guru Penanggung Jawab (`select name="id_teacher"`): Diurutkan berdasarkan nama guru.
  - Input Ruangan Ujian (`input name="room"`): Lokasi lab/ruang ujian.
  - Textarea Deskripsi (`textarea name="description"`): Keperluan asesmen/ujian.
  - Input Batas Waktu Ujian (`input type="datetime-local" name="due_at"`).
  - Tombol Submit: *"Konfirmasi Peminjaman Ujian"* (`btn btn-primary fw-bold w-100 py-3`).
- **Panel Kanan (Seleksi Unit Laptop Ujian):**
  - Kolom Pencarian Instan: Input teks `#exam-laptop-search` untuk filter client-side tanpa reload halaman.
  - Kontainer Daftar Laptop Scrollable: Maksimal tinggi 420px (`overflow-y: auto`).
  - Baris Item Laptop: Checkbox `laptop_ids[]`, nomor seri (`serial_number`), merk/nama laptop (`name`), lab asal (`room`), dan badge kondisi fisik.

### 2. `resources/views/ujian/pengembalian.blade.php`
- **Header:** Judul fitur *"Pengembalian Laptop Ujian"* dan badge status *"Mode Ujian Aktif"*.
- **Kartu Sesi Ujian (`@forelse ($examLoans as $examLoan)`):**
  - Menampilkan lokasi ruangan ujian (`$examLoan->room`), deskripsi sesi (`$examLoan->description`), dan badge *"Berlangsung"*.
- **Tabel Rincian Unit Belum Kembali:**
  - Hanya menampilkan baris laptop dengan `returned == false`.
  - Kolom Laptop: Nomor seri (`serial_number`) dan tipe/merk (`name`).
  - Kolom Status: Badge *"Belum Dikembalikan"* (`bg-info-subtle text-info`).
  - Form Inline Aksi Pengembalian:
    - Hidden input `id_exam_laptop`.
    - Dropdown `condition` (`Pilih Kondisi`, `Baik`, `Kurang Baik`, `Rusak`).
    - Tombol aksi: *"Kembalikan"* (`btn btn-success btn-sm fw-bold`).
- **Empty State:** Alert informatif jika tidak ada sesi yang aktif (`alert alert-info`).

---

# Flow

### A. Alur Peminjaman Massal (Batch Store)

```
           [Staf Mengaktifkan Mode Ujian di Dashboard]
                                │
                                ▼
                   (Session 'exam_mode' = true)
                                │
                                ▼
                    [Buka /ujian/peminjaman]
                                │
      ┌─────────────────────────┴─────────────────────────┐
      ▼                                                   ▼
[Panel Kiri: Data Sesi]                       [Panel Kanan: Unit Laptop]
- Pilih Guru Penanggung Jawab                  - Cari unit via search bar
- Masukkan Ruangan Ujian                       - Centang beberapa unit
- Masukkan Deskripsi Ujian                       laptop tersedia (checkbox)
- Masukkan Batas Waktu Selesai (due_at)
      │                                                   │
      └─────────────────────────┬─────────────────────────┘
                                │
                                ▼
               [Klik "Konfirmasi Peminjaman Ujian"]
                                │
                                ▼
                   [POST ke /ujian/peminjaman]
                                │
                                ▼
                    [Masuk DB::transaction()]
                                │
                                ▼
       [1. Validasi Input Request & Array laptop_ids[]]
                                │
                                ▼
       [2. Lock Seluruh Laptop Terpilih: lockForUpdate()]
       - Cek Ketersediaan: status == 'tersedia' & condition != 'rusak'
         ├── Ada Unit Tidak Tersedia ──► Throw ValidationException (Rollback)
         └── Seluruh Unit Valid ──► Lanjutkan
                                │
                                ▼
       [3. Insert Header ke `exam_loans`]
       - user_id = Auth::id()
       - id_teacher = validated['id_teacher']
       - room = validated['room']
       - description = validated['description']
       - borrowed_at = now()
       - due_at = validated['due_at']
       - status = 'berlangsung'
                                │
                                ▼
       [4. Loop Simpan Detail ke `exam_laptops` & Update Laptop]
       - Insert `exam_laptops`: exam_loan_id, laptop_id, returned = false
       - Update `laptops`: status = 'ujian'
                                │
                                ▼
                        [Commit Transaksi]
                                │
                                ▼
        [Redirect ke /ujian/peminjaman dengan notifikasi sukses]
```

### B. Alur Pengembalian Bertahap & Penutupan Sesi (Partial Return & Auto-Close)

```
                     [Buka /ujian/pengembalian]
                                 │
                   (Cek session 'exam_mode')
                   ├── False ──► Redirect ke /dashboard
                   └── True  ──► Tampilkan daftar sesi & laptop belum kembali
                                 │
                                 ▼
         [Petugas Menerima Laptop & Memeriksa Kondisi Fisik]
                                 │
                 ├── Pilih Kondisi: Baik / Kurang Baik / Rusak
                 └── Klik Tombol "Kembalikan"
                                 │
                                 ▼
                  [POST ke /ujian/pengembalian]
                                 │
                                 ▼
                     [Masuk DB::transaction()]
                                 │
                                 ▼
        [1. Lock Baris Data: ExamLaptop::lockForUpdate()]
        - Cek: Apakah $examLaptop->returned == true?
          ├── Ya (Sudah Kembali) ──► Throw ValidationException (Rollback)
          └── Tidak ──► Lanjutkan
                                 │
                                 ▼
        [2. Update Status Item di `exam_laptops`]
        - returned = true
        - returned_at = now()
                                 │
                                 ▼
        [3. Update Kondisi & Status di `laptops`]
        - condition = input('condition')
        - status = (condition == 'rusak' ? 'maintenance' : 'tersedia')
                                 │
                                 ▼
        [4. Evaluasi Sisa Unit Sesi Ujian]
        - Query: ExamLaptop where exam_loan_id == X and returned == false -> exists()
          ├── Masih Ada Sisa Unit ──► Sesi tetap 'berlangsung'
          └── Tidak Ada Sisa Unit (0) ──►
                Update `exam_loans`:
                - status = 'selesai'
                - returned_at = now()
                                 │
                                 ▼
                         [Commit Transaksi]
                                 │
                                 ▼
     [Redirect ke /ujian/pengembalian dengan notifikasi sukses]
```

---

# Example Code

### `app/Http/Controllers/ExamLoanController.php` (Snippet Lengkap)

```php
namespace App\Http\Controllers;

use App\Models\ExamLaptop;
use App\Models\ExamLoan;
use App\Models\Laptop;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ExamLoanController extends Controller
{
    public function activateMode(Request $request): RedirectResponse
    {
        $request->session()->put('exam_mode', true);

        return redirect()->route('dashboard')->with('success', 'Mode Ujian berhasil diaktifkan.');
    }

    public function deactivateMode(Request $request): RedirectResponse
    {
        $request->session()->forget('exam_mode');

        return redirect()->route('dashboard')->with('success', 'Mode Ujian berhasil dinonaktifkan.');
    }

    public function index(Request $request): View|RedirectResponse
    {
        if (! $request->session()->get('exam_mode')) {
            return redirect()->route('dashboard');
        }

        $laptops = Laptop::query()
            ->where('status', 'tersedia')
            ->where('condition', '!=', 'rusak')
            ->orderBy('serial_number')
            ->get();

        $teachers = Teacher::query()
            ->orderBy('name')
            ->get();

        return view('ujian.peminjaman', compact('laptops', 'teachers'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $request->session()->get('exam_mode')) {
            return redirect()->route('dashboard');
        }

        $validated = $request->validate([
            'id_teacher'   => ['required', 'integer', 'exists:teachers,id_teacher'],
            'room'         => ['required', 'string', 'max:100'],
            'description'  => ['nullable', 'string', 'max:255'],
            'due_at'       => ['required', 'date', 'after:now'],
            'laptop_ids'   => ['required', 'array', 'min:1'],
            'laptop_ids.*' => ['required', 'integer', 'exists:laptops,id_laptop', 'distinct'],
        ], [
            'id_teacher.required' => 'Guru penanggung jawab wajib dipilih.',
            'room.required'       => 'Ruangan ujian wajib diisi.',
            'due_at.required'     => 'Batas waktu ujian wajib diisi.',
            'due_at.after'        => 'Batas waktu ujian harus lebih setelah waktu sekarang.',
            'laptop_ids.required' => 'Pilih minimal satu laptop.',
            'laptop_ids.min'      => 'Pilih minimal satu laptop.',
        ]);

        DB::transaction(function () use ($validated) {
            $laptops = Laptop::query()
                ->whereIn('id_laptop', $validated['laptop_ids'])
                ->lockForUpdate()
                ->get()
                ->keyBy('id_laptop');

            foreach ($validated['laptop_ids'] as $laptopId) {
                $laptop = $laptops->get((int) $laptopId);

                if (! $laptop || $laptop->status !== 'tersedia' || $laptop->condition === 'rusak') {
                    throw ValidationException::withMessages([
                        'laptop_ids' => 'Ada laptop yang tidak tersedia untuk dipinjam ujian.',
                    ]);
                }
            }

            $examLoan = ExamLoan::create([
                'user_id'     => Auth::id(),
                'id_teacher'  => $validated['id_teacher'],
                'room'        => $validated['room'],
                'description' => $validated['description'] ?? null,
                'borrowed_at' => now(),
                'due_at'      => $validated['due_at'],
                'status'      => 'berlangsung',
            ]);

            foreach ($validated['laptop_ids'] as $laptopId) {
                ExamLaptop::create([
                    'exam_loan_id' => $examLoan->id_exam_loan,
                    'laptop_id'    => $laptopId,
                    'returned'     => false,
                    'returned_at'  => null,
                ]);

                $laptops->get((int) $laptopId)->update(['status' => 'ujian']);
            }
        });

        return redirect()->route('ujian.peminjaman')->with('success', 'Peminjaman laptop ujian berhasil dicatat.');
    }

    public function returnIndex(Request $request): View|RedirectResponse
    {
        if (! $request->session()->get('exam_mode')) {
            return redirect()->route('dashboard');
        }

        $examLoans = ExamLoan::with(['examLaptops.laptop'])
            ->where('status', 'berlangsung')
            ->orderByDesc('borrowed_at')
            ->get();

        return view('ujian.pengembalian', compact('examLoans'));
    }

    public function processReturn(Request $request): RedirectResponse
    {
        if (! $request->session()->get('exam_mode')) {
            return redirect()->route('dashboard');
        }

        $validated = $request->validate([
            'id_exam_laptop' => ['required', 'integer', 'exists:exam_laptops,id_exam_laptop'],
            'condition'      => ['required', 'in:baik,kurang_baik,rusak'],
        ], [
            'id_exam_laptop.required' => 'Pilih laptop yang dikembalikan.',
            'id_exam_laptop.exists'   => 'Data laptop ujian tidak ditemukan.',
            'condition.required'      => 'Pilih kondisi laptop.',
            'condition.in'            => 'Kondisi laptop tidak valid.',
        ]);

        DB::transaction(function () use ($validated) {
            $examLaptop = ExamLaptop::with('examLoan', 'laptop')
                ->whereKey($validated['id_exam_laptop'])
                ->lockForUpdate()
                ->first();

            if (! $examLaptop || $examLaptop->returned) {
                throw ValidationException::withMessages([
                    'id_exam_laptop' => 'Laptop ini sudah dikembalikan.',
                ]);
            }

            $examLaptop->update([
                'returned'    => true,
                'returned_at' => now(),
            ]);

            $examLaptop->laptop->update([
                'condition' => $validated['condition'],
                'status'    => $validated['condition'] === 'rusak'
                    ? 'maintenance'
                    : 'tersedia',
            ]);

            $remaining = ExamLaptop::query()
                ->where('exam_loan_id', $examLaptop->exam_loan_id)
                ->where('returned', false)
                ->exists();

            if (! $remaining) {
                $examLaptop->examLoan->update([
                    'status'      => 'selesai',
                    'returned_at' => now(),
                ]);
            }
        });

        return redirect()->route('ujian.pengembalian')->with('success', 'Laptop ujian berhasil dikembalikan.');
    }
}
```

---

# Edge Cases & Penanganan

1. **Laptop Duplikat dalam Checkbox:** Validasi `'distinct'` pada array `laptop_ids.*` menggagalkan submit jika ada manipulasi input ganda.
2. **Laptop Dipinjam Sesi/Siswa Lain Bersamaan:** Mekanisme `lockForUpdate()` dalam `DB::transaction()` memeriksa status unit secara live. Jika status berubah sebelum transaksi dikomit, seluruh proses dibatalkan (*rollback*) dengan pesan error yang jelas.
3. **Submit Ganda Pengembalian (Double Click Petugas):** `lockForUpdate()` pada baris `exam_laptops` menahan proses kedua; pengecekan `$examLaptop->returned == true` melempar exception sehingga tidak terjadi inkonsistensi data.
4. **Laptop Rusak Saat Pengembalian Ujian:** Status unit langsung dialihkan ke `'maintenance'`, sehingga unit otomatis tidak dapat dipinjam kembali di sesi reguler maupun ujian sebelum diperbaiki.
5. **Pengembalian Bertahap Lintas Waktu:** Status sesi tetap `'berlangsung'` selama minimal 1 unit belum dikembalikan. Sesi baru ditutup (`'selesai'`) dan hilang dari halaman pengembalian secara otomatis saat laptop terakhir diproses.

---

# Testing Checklist

- [x] Toggle session Mode Ujian mengaktifkan dan menonaktifkan status di dashboard.
- [x] Akses ke `/ujian/peminjaman` dan `/ujian/pengembalian` ditolak (redirect ke dashboard) jika `exam_mode = false`.
- [x] Form peminjaman menolak submit jika Guru Penanggung Jawab (`id_teacher`) belum dipilih.
- [x] Form peminjaman menolak submit jika tidak ada laptop yang dipilih (`laptop_ids` kosong).
- [x] Filter pencarian live search unit laptop menyaring data secara instan tanpa reload halaman.
- [x] Seluruh unit laptop yang dipilih berubah status menjadi `'ujian'` secara bersamaan.
- [x] Record header `exam_loans` dan detail `exam_laptops` tersimpan secara atomik.
- [x] Halaman pengembalian hanya menampilkan laptop dengan `returned = false`.
- [x] Pengembalian unit dengan kondisi `baik` mengubah status unit menjadi `'tersedia'`.
- [x] Pengembalian unit dengan kondisi `rusak` mengubah status unit menjadi `'maintenance'`.
- [x] Sesi `exam_loans` otomatis berubah menjadi `'selesai'` saat laptop terakhir dikembalikan.

---

# Deployment

1. Pastikan seluruh migrasi tabel telah dieksekusi:
   ```bash
   php artisan migrate
   ```
2. Pastikan rute grup ujian terdaftar di `routes/web.php`.
3. Bersihkan cache aplikasi:
   ```bash
   php artisan route:clear && php artisan view:clear
   ```

---

# Changelog & Catatan

- **2026-09-24:** Migrasi skema `exam_loans` dan `exam_laptops` dibuat.
- **2026-11-22:** Implementasi `ExamLoanController` batch store dan partial return teruji.
- **2026-11-22:** Pembuatan antarmuka Blade peminjaman massal dan pengembalian unit ujian.
- **2026-11-22:** Integrasi toggle status session `exam_mode` pada Dashboard.
- **2026-11-26:** Penambahan kolom relasi guru penanggung jawab (`id_teacher`) pada tabel `exam_loans`, form Blade, controller, dan pelaporan rekapitulasi.
- **2026-11-28:** Penyatuan dokumentasi spesifikasi teknis siklus peminjaman dan pengembalian mode ujian secara menyeluruh di `docs/engineering/exam-loan.md`.

---

# Definition of Done

- [x] Peminjaman massal batch multi-unit dan pencatatan guru penanggung jawab berfungsi lancar.
- [x] Pengembalian bertahap per-unit, inspeksi fisik, dan auto-close sesi teruji dengan benar.
- [x] Transaksi database atomik dan proteksi concurrency terpasang dengan `DB::transaction()` & `lockForUpdate()`.
- [x] Dokumen spesifikasi teknis terpadu di [docs/engineering/exam-loan.md](file:///d:/KELAS%2011/CBT%20semester%201/E-lap%20PPLG/docs/engineering/exam-loan.md) lengkap dan mutakhir.

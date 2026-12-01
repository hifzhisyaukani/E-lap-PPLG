# Objective

Menampilkan riwayat komprehensif seluruh aktivitas sirkulasi unit laptop (peminjaman reguler harian, peminjaman sesi ujian massal, dan inventaris laptop yang sedang dalam status *maintenance*) secara terpadu, terstruktur, dan responsif menggunakan Yajra DataTables server-side.

**Referensi:** Kebutuhan audit jejak peminjaman dan rekapitulasi data sirkulasi laptop laboratorium PPLG SMK Wikrama Bogor.

# Acceptance Criteria

- [x] **Yajra DataTables Server-side:** Seluruh data riwayat disajikan secara cepat dengan pagination server-side, sorting dinamis berdasarkan waktu, dan nomor urut otomatis.
- [x] **Filter Kategori Terpadu:** Staf dapat menyaring log transaksi berdasarkan kategori menggunakan tombol tab pill reaktif:
  - **Semua Transaksi:** Menggabungkan seluruh data reguler, ujian, dan maintenance.
  - **Reguler:** Hanya menampilkan peminjaman perorangan siswa harian.
  - **Ujian:** Hanya menampilkan peminjaman batch untuk sesi ujian kelas.
  - **Maintenance:** Menampilkan daftar laptop yang saat ini berstatus perbaikan/maintenance.
- [x] **Pencarian Multi-Kolom Fleksibel:** Mendukung pencarian teks cepat yang mencakup NIS, nama siswa, kode serial laptop, merk laptop, nama petugas/guru, maupun ruangan.
- [x] **Pencatatan Petugas Lengkap:** Kolom petugas menampilkan informasi gabungan yang mendetail (Petugas penyerah, Guru penanggung jawab kegiatan, dan Petugas/Guru penerima saat pengembalian).
- [x] **Badge Status Visual:**
  - Kuning (`bg-warning-subtle`): Transaksi yang masih berjalan (`Dipinjam` / `Berlangsung`).
  - Biru (`bg-primary-subtle`): Status `Maintenance`.
  - Hijau (`bg-success-subtle`): Transaksi yang telah selesai (`Selesai` / `Dikembalikan`).
- [x] **Format Tanggal Lokal:** Waktu transaksi diformat rapi sesuai standar tanggal dan waktu lokal (`d-m-Y H:i`).

**Out of scope:** Ekspor data langsung ke format PDF/Excel dengan custom datepicker range (disiapkan pada modul Rekapitulasi & Laporan).

# Table & Migrations

Fitur Riwayat merupakan modul agregator laporan (*read-only aggregation*), sehingga tidak memiliki tabel fisik tersendiri melainkan mengumpulkan data dari **7 tabel migrasi utama**:

### 1. Berkas Migrasi Sumber Data
1. **`2026_09_24_052217_create_loans_table.php`** — Tabel transaksi peminjaman reguler (`loans`).
2. **`2026_11_22_032922_add_id_teacher_to_loans_table.php`** — Penambahan kolom guru penanggung jawab (`loans.id_teacher`).
3. **`2026_11_22_040702_add_returned_by_teacher_id_to_loans_table.php`** — Penambahan kolom guru penerima (`loans.returned_by_teacher_id`).
4. **`2026_09_24_052218_create_exam_loans_table.php`** — Tabel header sesi peminjaman ujian (`exam_loans`).
5. **`2026_09_24_052219_create_exam_laptops_table.php`** — Tabel rincian laptop dalam ujian (`exam_laptops`).
6. **`2026_09_24_052216_create_laptops_table.php`** — Tabel master laptop (`laptops`).
7. **`2026_09_24_052215_create_students_table.php`** — Tabel master siswa (`students`).
8. **`2026_09_30_135407_create_teachers_table.php`** — Tabel master guru (`teachers`).
9. **`0001_01_01_000000_create_users_table.php`** — Tabel master akun staf/laboran (`users`).

---

### 2. Skema Relasi Database & Eloquent

```
 [students]  ◄── (id_student) ──┐
 [laptops]   ◄── (id_laptop)  ──┼─── [loans] (Transaksi Reguler)
 [users]     ◄── (given_by)   ──┤        ├── (returned_to) ────────► [users]
 [teachers]  ◄── (id_teacher) ──┘        └── (returned_by_teacher) ─► [teachers]

 [users]     ◄── (user_id) ───────── [exam_loans] (Header Sesi Ujian)
                                             │
                                     (id_exam_loan)
                                             ▼
                                     [exam_laptops] (Pivot Item Ujian)
                                             │
                                        (laptop_id)
                                             ▼
                                         [laptops]
```

#### A. Relasi pada Model `App\Models\Loan`:
- `student()`: `belongsTo(Student::class, 'id_student', 'id_student')`
- `laptop()`: `belongsTo(Laptop::class, 'id_laptop', 'id_laptop')`
- `givenBy()`: `belongsTo(User::class, 'given_by', 'id_user')` (Staf penyerah unit)
- `returnedTo()`: `belongsTo(User::class, 'returned_to', 'id_user')` (Staf penerima unit)
- `teacher()`: `belongsTo(Teacher::class, 'id_teacher', 'id_teacher')` (Guru penanggung jawab)
- `returnedByTeacher()`: `belongsTo(Teacher::class, 'returned_by_teacher_id', 'id_teacher')` (Guru penerima unit)

#### B. Relasi pada Model `App\Models\ExamLoan`:
- `user()`: `belongsTo(User::class, 'user_id', 'id_user')` (Staf pembuat sesi ujian)
- `examLaptops()`: `hasMany(ExamLaptop::class, 'exam_loan_id', 'id_exam_loan')`

#### C. Relasi pada Model `App\Models\ExamLaptop`:
- `examLoan()`: `belongsTo(ExamLoan::class, 'exam_loan_id', 'id_exam_loan')`
- `laptop()`: `belongsTo(Laptop::class, 'laptop_id', 'id_laptop')`

#### D. Relasi pada Model `App\Models\Student`:
- `major()`: `belongsTo(Major::class, 'id_major', 'id_major')`

---

# Controller & Route

**Controller:** `App\Http\Controllers\HistoryController`

| Method | URL | Route name | Middleware | Keterangan |
|---|---|---|---|---|
| **GET** | `/riwayat` | `riwayat` | `web`, `auth` | Menampilkan halaman antarmuka riwayat |
| **GET** | `/riwayat/data` | `riwayat.data` | `web`, `auth` | Endpoint AJAX Yajra DataTables dengan filter kategori |

---

# Middleware & Request Pipeline

Modul Riwayat Sirkulasi menyajikan seluruh rekaman mutasi aset laboratorium. Akses terhadap halaman dan endpoint data JSON dilindungi oleh middleware autentikasi.

### 1. Daftar Middleware Terkait

| Nama Middleware | Alias / Komponen | Peran dalam Modul Riwayat |
|---|---|---|
| **Authenticate** | `auth` | Menjaga agar halaman `/riwayat` dan data feed AJAX `/riwayat/data` hanya dapat dibaca oleh staf resmi yang telah login. |
| **Web Middleware Group** | Session & Cookie Encrypt | Menjaga state sesi pengguna saat melakukan filter tab dan pencarian riwayat data. |

---

### 2. Implementasi Kodingan Middleware

Penerapan middleware pada rute Riwayat (`routes/web.php`):
```php
Route::middleware('auth')->group(function () {
    Route::get('/riwayat', [HistoryController::class, 'index'])->name('riwayat');
    Route::get('/riwayat/data', [HistoryController::class, 'data'])->name('riwayat.data');
});
```

Penanganan otorisasi pada Controller:
```php
namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

class HistoryController extends Controller
{
    public function __construct()
    {
        // Alternatif proteksi langsung di konstruktor controller jika diperlukan
        // $this->middleware('auth');
    }
}
```

---

# View (Blade)

**File:** `resources/views/riwayat.blade.php` (mewarisi `resources/views/layout/app.blade.php`)

Komponen Tampilan:
- **Header:** Judul modul, subjudul deskriptif, dan widget tanggal otomatis (`#current-date`).
- **Filter Bar Kategori:** Tombol pill toggle (`Semua Transaksi`, `Reguler`, `Ujian`, `Maintenance`) yang secara instan memicu reload data tanpa me-refresh browser.
- **Tabel Responsif Yajra:** Kolom:
  1. No (Nomor urut dinamis)
  2. Kategori (`Reguler`, `Ujian`, `Maintenance`)
  3. Siswa / Rombel / Keterangan
  4. Laptop / Nomor Seri
  5. Waktu Peminjaman
  6. Petugas (Pemberi / Guru PJ / Penerima)
  7. Ruangan
  8. Status (Badge warna interaktif)

# Flow

1. Staf membuka menu navigasi `/riwayat`.
2. Browser memuat kerangka halaman Blade dan menginisialisasi plugin jQuery DataTables.
3. DataTables mengirimkan request AJAX ke `GET /riwayat/data` dengan membawa parameter kategori dan query search.
4. `HistoryController@data` menyusun koleksi data (*collection*) berdasarkan filter kategori yang dipilih:
   - Jika kategori `reguler` atau `semua`: Query data dari tabel `loans` dengan eager loading relasi `student.major`, `laptop`, `givenBy`, `teacher`, `returnedTo`, dan `returnedByTeacher`.
   - Jika kategori `ujian` atau `semua`: Query data dari tabel `exam_loans` beserta relasi `user` dan detail `examLaptops.laptop`.
   - Jika kategori `maintenance` atau `semua`: Query laptop yang sedang berstatus `maintenance`.
5. Koleksi disaring berdasarkan kata kunci pencarian global jika ada.
6. Seluruh baris diurutkan secara *descending* berdasarkan waktu transaksi (`date_sort`).
7. DataTables mengembalikan payload JSON berformat Yajra lengkap dengan tag HTML badge status dan kategori.

# Example Code

### `app/Http/Controllers/HistoryController.php` (Eager Loading Relasi Komprehensif)
```php
public function data(Request $request)
{
    $category = strtolower($request->string('category')->toString());
    $search = strtolower($request->input('search.value', ''));
    $rows = collect();

    // 1. Data Transaksi Reguler (Eager Loading 6 Relasi)
    if ($category === '' || $category === 'semua' || $category === 'reguler') {
        $loans = Loan::with([
            'student.major',
            'laptop',
            'givenBy',
            'teacher',
            'returnedTo',
            'returnedByTeacher'
        ])
            ->orderByDesc('borrowed_at')
            ->get();

        foreach ($loans as $loan) {
            $givenBy            = $loan->givenBy?->name ?? '-';
            $responsibleTeacher = $loan->teacher?->name;
            $returnedBy         = $loan->returnedByTeacher?->name ?? $loan->returnedTo?->name;

            $rows->push([
                'category'       => 'Reguler',
                'student'        => $loan->student?->name ?? '-',
                'student_detail' => ($loan->student?->nis ?? '-') . ' / ' . ($loan->student?->rombel ?? '-'),
                'laptop'         => $loan->laptop?->serial_number ?? '-',
                'laptop_detail'  => $loan->laptop?->name ?? '-',
                'date'           => $loan->borrowed_at?->format('d-m-Y H:i') ?? '-',
                'date_sort'      => $loan->borrowed_at?->format('Y-m-d H:i:s') ?? '',
                'officer'        => $givenBy . ($responsibleTeacher ? ' / Guru: ' . $responsibleTeacher : '') . ($returnedBy ? ' / Terima: ' . $returnedBy : ''),
                'room'           => $loan->student_room ?: $loan->room,
                'status'         => $loan->status === 'dikembalikan' ? 'Selesai' : 'Dipinjam',
            ]);
        }
    }

    // 2. Data Transaksi Ujian (Eager Loading Relasi Nested)
    if ($category === '' || $category === 'semua' || $category === 'ujian') {
        $examLoans = ExamLoan::with(['user', 'examLaptops.laptop'])->orderByDesc('borrowed_at')->get();

        foreach ($examLoans as $examLoan) {
            $laptopCodes = $examLoan->examLaptops->map(fn($el) => $el->laptop?->serial_number)->filter()->values();
            $laptopCount = $examLoan->examLaptops->count();

            $rows->push([
                'category'       => 'Ujian',
                'student'        => $laptopCount . ' laptop',
                'student_detail' => $examLoan->description ?: '-',
                'laptop'         => $laptopCodes->isEmpty() ? '-' : $laptopCodes->join(', '),
                'laptop_detail'  => $laptopCount . ' unit',
                'date'           => $examLoan->borrowed_at?->format('d-m-Y H:i') ?? '-',
                'date_sort'      => $examLoan->borrowed_at?->format('Y-m-d H:i:s') ?? '',
                'officer'        => $examLoan->user?->name ?? '-',
                'room'           => $examLoan->room,
                'status'         => $examLoan->status === 'selesai' ? 'Selesai' : 'Berlangsung',
            ]);
        }
    }

    // Filter Search & Sorting
    if ($search !== '') {
        $rows = $rows->filter(fn($row) => str_contains(strtolower(implode(' ', $row)), $search))->values();
    }

    $rows = $rows->sortByDesc('date_sort')->values();

    return DataTables::of($rows)
        ->addIndexColumn()
        ->rawColumns(['category', 'status'])
        ->make(true);
}
```

# Edge Cases

- **Entitas Terhapus / Null:** Penggunaan nullsafe operator (`?->`) pada seluruh relasi (`student`, `laptop`, `teacher`, `givenBy`, `returnedBy`) mencegah crash fatal jika salah satu data master terhapus.
- **Transaksi Ujian Tanpa Deskripsi:** Sistem otomatis memberikan nilai fallback `'-'` agar tampilan tabel tetap rapi dan tidak renggang.
- **Kategori Kosong:** Jika tidak ada filter yang dipilih, sistem otomatis menerapkan kategori `'semua'` sebagai nilai default.

# Testing

- [x] Endpoint `/riwayat/data` mengembalikan JSON valid berformat Yajra DataTables.
- [x] Seluruh transaksi peminjaman reguler berhasil muncul dengan status dan relasi yang akurat.
- [x] Transaksi sesi ujian massal berhasil muncul dengan rincian jumlah unit dan kode laptop.
- [x] Laptop berstatus maintenance terdaftar dengan benar saat filter kategori Maintenance dipilih.
- [x] Filter kategori (Semua, Reguler, Ujian, Maintenance) menyaring baris secara tepat.
- [x] Fitur search DataTables berhasil mencari data berdasarkan NIS, nama siswa, dan kode laptop.

# Deployment

- [x] Pastikan rute `/riwayat` dan `/riwayat/data` terdaftar di `routes/web.php`.
- [x] Pastikan seluruh migrasi transaksi (`loans`, `exam_loans`, `teachers`, `users`) aktif.
- [x] Bersihkan cache rute: `php artisan route:clear`.

# Changelog & Catatan

- **2026-09-28:** Desain awal antarmuka riwayat dibuat dengan tabel mockup statis.
- **2026-11-22:** Implementasi `HistoryController` lengkap dengan method `index` dan `data`.
- **2026-11-22:** Penggabungan koleksi data reguler, ujian, dan maintenance ke dalam satu feed DataTables.
- **2026-11-26:** Rincian seluruh berkas migrasi dan skema relasi database/Eloquent ditambahkan secara komprehensif ke `docs/engineering/history.md`.

# Definition of Done

- [x] Seluruh riwayat berasal dari database riil.
- [x] Rincian seluruh migrasi sumber data tercantum lengkap.
- [x] Skema relasi database & Eloquent terdokumentasi jelas.
- [x] Dokumen spesifikasi teknis di [docs/engineering/history.md](file:///d:/KELAS%2011/CBT%20semester%201/E-lap%20PPLG/docs/engineering/history.md) diperbarui.

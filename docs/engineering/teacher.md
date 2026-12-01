# Objective

Mengelola master data guru pengajar dan pembimbing (Nama Lengkap beserta gelar, Mata Pelajaran yang diampu, dan Kontak Nomor HP/WhatsApp) secara terpusat guna mendukung pencatatan Guru Penanggung Jawab pada formulir transaksi peminjaman (`id_teacher`) serta guru yang menerima fisik unit pada transaksi pengembalian (`returned_by_teacher_id`).

**Referensi:** Kebutuhan pencatatan akuntabilitas dan penanggung jawab kegiatan pemakaian laptop kejuruan di SMK Wikrama Bogor.

# Acceptance Criteria

- [x] **Server-side DataTables:** Menampilkan seluruh data guru menggunakan Yajra DataTables server-side dengan nomor urut otomatis, pagination cepat, dan pencarian multi-kolom (Nama, Mapel, No. HP).
- [x] **Manajemen CRUD Modal:** Menambah, mengubah, dan menghapus data guru melalui modal in-page tanpa memuat ulang (*reload*) seluruh halaman.
- [x] **Validasi Fleksibel & Terstandarisasi:**
  - Nama guru wajib diisi (`required|string|max:100`).
  - Mata pelajaran bersifat opsional (`nullable|string|max:100`).
  - Nomor telepon / WhatsApp bersifat opsional (`nullable|string|max:20`).
- [x] **Unduh Template Excel:** Staf dapat mengunduh berkas template resmi (`template_import_guru.xlsx`) dengan format heading yang telah disesuaikan: `nama_guru`, `mata_pelajaran`, `no_hp`.
- [x] **Import Massal Excel:** Staf dapat mengunggah berkas spreadsheet (`.xlsx`, `.xls`, `.csv`) untuk mendaftarkan banyak guru sekaligus:
  - Memeriksa nama guru di database; jika nama yang sama persis sudah ada, baris otomatis dilewati (*skipped*) untuk mencegah duplikasi.
  - Memproses data dengan teknik performa tinggi (*Batch Inserts* dan *Chunk Reading* ukuran 100 baris).
  - Menampilkan rekapitulasi data berhasil, data dilewati, serta daftar rincian pesan error per baris.
- [x] **Integrasi Transaksi Sirkulasi:** Seluruh guru yang aktif secara otomatis tersedia sebagai opsi pilihan pada dropdown Guru Penanggung Jawab di modul Peminjaman dan Pengembalian.

**Out of scope:** Akun login guru ke sistem (guru dicatat sebagai entitas penanggung jawab dan penerima fisik, sedangkan akun login staf dikelola pada tabel `users`).

# Table

### 1. Tabel Utama: `teachers`
- **Table name:** `teachers`
- **Model:** `App\Models\Teacher`
- **Migration:** `2026_09_30_135407_create_teachers_table.php`
- **Relasi Eloquent:**
  - `Teacher hasMany Loan` (relasi `id_teacher` - Guru penanggung jawab peminjaman)
  - `Teacher hasMany Loan` (relasi `returned_by_teacher_id` - Guru penerima fisik saat pengembalian)

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id_teacher` | bigint (PK) | No | auto increment | Primary key unik data guru |
| `name` | varchar(100) | No | - | Nama lengkap guru beserta gelar |
| `subject` | varchar(100) | Yes | null | Mata pelajaran yang diampu (contoh: `'Produktif PPLG'`) |
| `phone` | varchar(20) | Yes | null | Nomor telepon / kontak WhatsApp |
| `created_at` | timestamp | Yes | null | Waktu pencatatan |
| `updated_at` | timestamp | Yes | null | Waktu pembaruan data |

# Controller & Route

**Controller:** `App\Http\Controllers\TeacherController`

| Method | URL | Route name | Middleware | Keterangan |
|---|---|---|---|---|
| **GET** | `/guru` | `guru.index` | `web`, `auth` | Tampilan tabel guru & respon AJAX DataTables |
| **POST** | `/guru` | `guru.store` | `web`, `auth` | Menyimpan data guru baru |
| **PUT/PATCH** | `/guru/{id}` | `guru.update` | `web`, `auth` | Memperbarui data guru |
| **DELETE** | `/guru/{id}` | `guru.destroy` | `web`, `auth` | Menghapus data guru |
| **POST** | `/guru/import` | `guru.import` | `web`, `auth` | Import data massal dari file Excel |
| **GET** | `/guru/template` | `guru.template.download` | `web`, `auth` | Unduh file template resmi Excel |

**Aturan Validasi Input:**
- **Store & Update (`guru.store`, `guru.update`):**
  - `name`: `required|string|max:100`
  - `subject`: `nullable|string|max:100`
  - `phone`: `nullable|string|max:20`
- **Import (`guru.import`):**
  - `file`: `required|mimes:xlsx,xls,csv`

---

# Middleware & Request Pipeline

Modul Data Guru mengelola entitas guru pembimbing/penanggung jawab kegiatan laboratorium. Seluruh rute berada di bawah proteksi autentikasi staf.

### 1. Daftar Middleware Terkait

| Nama Middleware | Alias / Komponen | Peran dalam Manajemen Guru |
|---|---|---|
| **Authenticate** | `auth` | Memastikan hanya staf login yang dapat mengakses `/guru`, melakukan penambahan guru, update nomor kontak, atau import spreadsheet. |
| **ValidateCsrfToken** | Web Group | Memvalidasi integritas request pada form modal tambah/edit dan upload import Excel guru (`@csrf`). |

---

### 2. Implementasi Kodingan Middleware

Penerapan middleware pada rute Guru (`routes/web.php`):
```php
Route::middleware('auth')->group(function () {
    Route::post('/guru/import', [TeacherController::class, 'import'])->name('guru.import');
    Route::get('/guru/template', [TeacherController::class, 'downloadTemplate'])->name('guru.template.download');
    Route::resource('guru', TeacherController::class);
});
```

---

# View & Modal Architecture (Blade)

- **File Utama:** `resources/views/guru/index.blade.php` (mewarisi `resources/views/layout/app.blade.php`)
- **Partials / Modals Terkait:**
  - `resources/views/guru/create.blade.php`: Modal form pendaftaran guru baru.
  - `resources/views/guru/edit.blade.php`: Modal form ubah data guru (diisi otomatis oleh JavaScript saat tombol "Edit" diklik).
  - `resources/views/guru/import.blade.php`: Modal upload file Excel + tombol download template resmi.
- **Komponen Tampilan:**
  - Header dengan judul dan deskripsi modul data guru.
  - Alert banner untuk notifikasi flash sukses (`session('success')`) dan warning error import (`session('import_errors')`).
  - Tombol aksi *"Import Excel"* dan *"Tambah Guru"*.
  - Tabel Yajra DataTables responsif dengan kolom: No, Nama Lengkap, Mata Pelajaran, No. HP / WA, dan Aksi (Edit & Hapus).

# Flow

### A. Alur Manajemen CRUD Guru
1. Staf membuka menu `/guru`.
2. Browser mengirimkan request AJAX ke `TeacherController@index`.
3. Controller mengambil data dari `Teacher::query()` dan merender kolom HTML untuk nomor urut dan tombol aksi.
4. Saat tombol **"Tambah Guru"** diklik:
   - Modal tambah terbuka. Staf mengisi Nama Lengkap, Mata Pelajaran (opsional), dan Nomor HP (opsional).
   - Form disubmit (`POST /guru`). Controller memvalidasi input dan menyimpan record baru.
5. Saat tombol **"Edit"** diklik:
   - Event listener jQuery menangkap atribut `data-*` (`id`, `name`, `subject`, `phone`).
   - Modal edit terisi dan action URL form diarahkan ke `PUT /guru/{id}`.
   - Staf menyimpan perubahan.
6. Saat tombol **"Hapus"** diklik:
   - Muncul dialog konfirmasi browser (`confirm`). Jika disetujui, form dikirim via method `DELETE /guru/{id}`.

### B. Alur Import Data Guru (Excel)
1. Staf mengunduh template resmi melalui tombol di modal import (`GET /guru/template`).
2. Template berisi kolom: `nama_guru`, `mata_pelajaran`, `no_hp`.
3. Staf mengisi data guru dan mengunggahnya pada form modal import (`POST /guru/import`).
4. Class `TeacherImport` membaca file per-chunk (100 baris):
   - Memeriksa apakah `nama_guru` sudah ada di database (`Teacher::where('name', ...)->first()`).
   - Jika nama sudah terdaftar: baris dilewati (*skipped*) dan dicatat ke daftar error.
   - Jika belum ada: data di-insert sebagai record guru baru.
5. Controller mengarahkan kembali ke `/guru` dengan rekapitulasi (contoh: *"Import selesai: 25 data berhasil ditambahkan, 1 data dilewati"*).

# Example Code

### 1. Handler Server-side DataTables (`TeacherController@index`)
```php
public function index(Request $request)
{
    if ($request->ajax()) {
        $data = Teacher::query();

        return DataTables::of($data)
            ->addIndexColumn()
            ->addColumn('action', function ($row) {
                return '<div class="d-flex justify-content-end align-items-center gap-2">
                            <button type="button" class="btn btn-outline-primary btn-sm rounded-3 btn-edit" 
                                data-id="' . $row->id_teacher . '" 
                                data-name="' . $row->name . '" 
                                data-subject="' . $row->subject . '" 
                                data-phone="' . $row->phone . '" 
                                data-bs-toggle="modal" data-bs-target="#editGuruModal">
                                Edit
                            </button>
                            <form action="' . route('guru.destroy', $row->id_teacher) . '" method="POST" onsubmit="return confirm(\'Yakin ingin menghapus data guru ini?\')">
                                ' . csrf_field() . '
                                ' . method_field("DELETE") . '
                                <button type="submit" class="btn btn-outline-danger btn-sm rounded-3">Hapus</button>
                            </form>
                        </div>';
            })
            ->rawColumns(['action'])
            ->make(true);
    }

    return view('guru.index');
}
```

### 2. Logika Import Excel (`App\Imports\TeacherImport`)
```php
namespace App\Imports;

use App\Models\Teacher;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\SkipsFailures;

class TeacherImport implements ToModel, WithHeadingRow, WithValidation, WithBatchInserts, WithChunkReading
{
    use Importable, SkipsFailures;

    protected int $importedCount = 0;
    protected int $skippedCount = 0;
    protected array $errors = [];

    public function model(array $row): ?Model
    {
        // Proteksi duplikasi nama guru
        $existingTeacher = Teacher::where('name', $row['nama_guru'])->first();

        if ($existingTeacher) {
            $this->skippedCount++;
            $this->errors[] = "Baris Nama {$row['nama_guru']}: Sudah terdaftar di sistem";
            return null;
        }

        $this->importedCount++;

        return new Teacher([
            'name'    => $row['nama_guru'],
            'subject' => $row['mata_pelajaran'] ?? null,
            'phone'   => $row['no_hp'] ?? null,
        ]);
    }

    public function rules(): array
    {
        return [
            'nama_guru'      => 'required|string|max:100',
            'mata_pelajaran' => 'nullable|string|max:100',
            'no_hp'          => 'nullable',
        ];
    }

    public function batchSize(): int { return 100; }
    public function chunkSize(): int { return 100; }
}
```

# Edge Cases

- **Nama Guru Kosong:** Validasi form Laravel mengembalikan error `The name field is required.` dan membatalkan penyimpanan.
- **Nama Guru Duplikat Saat Import:** Otomatis dilewati (*skipped*) tanpa menghentikan pemrosesan baris lain, lalu ditampilkan pada banner peringatan.
- **Format Kontak Fleksibel:** Kolom `phone` mendukung penulisan angka, tanda tambah (`+62`), spasi, atau strip tanpa menyebabkan kegagalan casting integer.
- **Penghapusan Guru yang Terhubung ke Transaksi:** Kolom `id_teacher` dan `returned_by_teacher_id` pada tabel `loans` menggunakan aturan foreign key `nullOnDelete()`, sehingga jika data guru dihapus, riwayat transaksi peminjaman masa lalu tetap aman dan tidak hilang.

# Testing

- [x] Data guru berhasil ditampilkan melalui DataTables server-side dengan pagination dan pencarian.
- [x] Penambahan guru baru berhasil menyimpan record ke tabel `teachers`.
- [x] Modal edit berhasil memuat data guru lama dan menyimpan perubahan secara akurat.
- [x] Penghapusan data guru berhasil menghapus baris dari database.
- [x] Berkas template Excel resmi (`template_import_guru.xlsx`) dapat diunduh langsung dari browser.
- [x] Import massal Excel berhasil memasukkan data dan melewati nama guru yang sudah pernah terdaftar.
- [x] Data guru yang baru ditambahkan langsung muncul pada pilihan dropdown di formulir Peminjaman dan Pengembalian.

# Deployment

- [x] Jalankan migrasi tabel guru: `php artisan migrate`.
- [x] Pastikan paket `yajra/laravel-datatables-oracle` dan `maatwebsite/excel` terpasang di `composer.json`.
- [x] Bersihkan cache aplikasi: `php artisan route:clear && php artisan view:clear`.

# Changelog & Catatan

- **2026-09-30:** Pembuatan migrasi tabel `teachers` dengan kolom `name`, `subject`, `phone`.
- **2026-09-30:** Implementasi `TeacherController` dengan DataTables server-side dan modal CRUD in-page.
- **2026-09-30:** Pembuatan generator template Excel resmi (`downloadTemplate`).
- **2026-09-30:** Pembuatan class `TeacherImport` dengan fitur batch insert, chunk reading, dan proteksi duplikasi nama.
- **2026-11-22:** Relasi guru dihubungkan ke transaksi sirkulasi (`loans.id_teacher` dan `loans.returned_by_teacher_id`).
- **2026-11-22:** Sinkronisasi dokumentasi teknis lengkap di `docs/engineering/teacher.md`.

# Definition of Done

- [x] Modul CRUD guru in-page modal berfungsi lancar dan stabil.
- [x] DataTables server-side berjalan optimal.
- [x] Fitur template dan import massal Excel terverifikasi.
- [x] Integrasi dropdown guru pada modul transaksi peminjaman dan pengembalian teruji.
- [x] Dokumen spesifikasi teknis di [docs/engineering/teacher.md](file:///d:/KELAS%2011/CBT%20semester%201/E-lap%20PPLG/docs/engineering/teacher.md) diperbarui secara menyeluruh.

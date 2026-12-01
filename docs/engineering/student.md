# Objective

Mengelola master data siswa (Nomor Induk Siswa/NIS, nama lengkap, jurusan, dan rombel) secara terpusat, cepat, dan terstruktur guna mendukung validasi identitas pada modul transaksi peminjaman dan pengembalian laptop laboratorium PPLG.

# Acceptance Criteria

- [x] **Server-side DataTables:** Menampilkan seluruh data siswa secara cepat menggunakan Yajra DataTables server-side dengan pagination, pencarian multi-kolom, dan nomor urut otomatis.
- [x] **Filter Berdasarkan Rombel:** Pengguna dapat memfilter daftar siswa berdasarkan kelas/rombel (misal: XII PPLG 1, XII PPLG 2, XI PPLG 1, dst.).
- [x] **Manajemen CRUD Modal:** Menambah, memperbarui, dan menghapus data siswa melalui antarmuka modal tanpa berpindah halaman (*in-page modal*).
- [x] **Keunikan NIS:** Kolom NIS bersifat unik (`unique`), tidak boleh ada siswa yang memiliki NIS kembar.
- [x] **Validasi Relasi Jurusan:** Setiap siswa wajib terhubung ke entitas jurusan yang valid pada tabel master `majors` (`exists:majors,id_major`).
- [x] **Unduh Template Excel:** Staf dapat mengunduh berkas template resmi (`template_import_siswa.xlsx`) berisi contoh format data yang benar sebelum melakukan import.
- [x] **Import Massal Excel:** Staf dapat mengunggah berkas Excel (`.xlsx`, `.xls`, `.csv`) untuk memasukkan ratusan data siswa sekaligus:
  - Otomatis mencocokkan string nama jurusan pada Excel ke `id_major` yang sesuai di database.
  - Melewati (*skip*) baris jika NIS sudah terdaftar atau jurusan tidak dikenali, lalu menampilkan rekapitulasi jumlah data yang berhasil dan detail pesan error.
  - Menggunakan teknik performa *Batch Inserts* dan *Chunk Reading* (ukuran chunk 100 baris) agar tidak membebani memori server.

**Out of scope:** Pengunggahan foto profil siswa dan pembuatan akun login siswa (siswa tidak memiliki akses login ke sistem E-lap).

# Table

### 1. Tabel Utama: `students`
- **Table name:** `students`
- **Model:** `App\Models\Student`
- **Migration:** `2026_09_24_052215_create_students_table.php`
- **Relasi Eloquent:**
  - `Student belongsTo Major` (`id_major` -> `majors.id_major`)
  - `Student hasMany Loan` (`id_student` -> `loans.id_student`)

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id_student` | bigint (PK) | No | auto increment | Primary key unik data siswa |
| `nis` | varchar(20) | No | - | Nomor Induk Siswa (Unique) |
| `name` | varchar(100) | No | - | Nama lengkap siswa |
| `id_major` | bigint (FK) | No | - | Relasi ke tabel `majors.id_major` |
| `rombel` | varchar(50) | No | - | Nama kelas/rombel (contoh: `'XII PPLG 2'`) |

### 2. Tabel Referensi: `majors`
- Menyediakan referensi kejuruan (`id_major`, `name_major`).

# Controller & Route

**Controller:** `App\Http\Controllers\StudentController`

| Method | URL | Route name | Middleware | Keterangan |
|---|---|---|---|---|
| **GET** | `/siswa` | `siswa.index` | `web`, `auth` | Tampilan tabel siswa & DataTables AJAX |
| **POST** | `/siswa` | `siswa.store` | `web`, `auth` | Menyimpan siswa baru |
| **PUT/PATCH** | `/siswa/{id}` | `siswa.update` | `web`, `auth` | Memperbarui data siswa |
| **DELETE** | `/siswa/{id}` | `siswa.destroy` | `web`, `auth` | Menghapus data siswa |
| **POST** | `/siswa/import` | `siswa.import` | `web`, `auth` | Import data massal dari file Excel |
| **GET** | `/siswa/template` | `template.download` | `web`, `auth` | Unduh file template Excel import |

**Aturan Validasi Input:**
- **Store (`siswa.store`):**
  - `nis`: `required|unique:students,nis`
  - `name`: `required|string|max:100`
  - `id_major`: `required|exists:majors,id_major`
  - `rombel`: `required|string|max:50`
- **Update (`siswa.update`):**
  - `nis`: `required|unique:students,nis,{id},id_student`
  - `name`: `required|string|max:100`
  - `id_major`: `required|exists:majors,id_major`
  - `rombel`: `required|string|max:50`
- **Import (`siswa.import`):**
  - `file`: `required|mimes:xlsx,xls,csv`

---

# Middleware & Request Pipeline

Modul Data Siswa menyimpan data pribadi peserta didik (NIS, nama, rombel, kejuruan). Seluruh operasi dikawal oleh middleware autentikasi dan validasi CSRF.

### 1. Daftar Middleware Terkait

| Nama Middleware | Alias / Komponen | Peran dalam Manajemen Siswa |
|---|---|---|
| **Authenticate** | `auth` | Menjaga akses terhadap daftar siswa (`/siswa`), form CRUD, serta endpoint import massal spreadsheet dari akses tidak berizin. |
| **ValidateCsrfToken** | Web Group | Memvalidasi integritas request pada form modal tambah/edit dan upload import Excel siswa (`@csrf`). |

---

### 2. Implementasi Kodingan Middleware

Penerapan middleware pada rute Siswa (`routes/web.php`):
```php
Route::middleware('auth')->group(function () {
    Route::post('/siswa/import', [StudentController::class, 'import'])->name('siswa.import');
    Route::get('/siswa/template', [StudentController::class, 'downloadTemplate'])->name('template.download');
    Route::resource('siswa', StudentController::class);
});
```

---

# View & Modal Architecture (Blade)

- **File Utama:** `resources/views/siswa/index.blade.php` (mewarisi `resources/views/layout/app.blade.php`)
- **Partials / Modals Terkait:**
  - `resources/views/siswa/create.blade.php`: Modal form pendaftaran siswa baru.
  - `resources/views/siswa/edit.blade.php`: Modal form edit siswa (diisi dinamis lewat data atribut JavaScript saat tombol "Edit" diklik).
  - `resources/views/siswa/import.blade.php`: Modal upload file Excel + tombol download template resmi.
- **Komponen Tampilan:**
  - Header dengan judul dan deskripsi modul.
  - Alert banner untuk notifikasi sukses (`session('success')`) dan warning error import (`session('import_errors')`).
  - Dropdown filter rombel (`#filter-rombel`) yang memicu reload DataTables secara otomatis saat nilainya berubah.
  - Tombol aksi *"Import Excel"* dan *"Tambah Siswa"*.
  - Tabel DataTables responsif dengan kolom: No, Nomor Induk (NIS), Nama Lengkap, Rombel, dan Aksi (Edit & Hapus).

# Flow

### A. Alur CRUD Siswa
1. Staf membuka menu `/siswa`.
2. Halaman memuat view dasar, kemudian DataTables melakukan request AJAX ke `StudentController@index`.
3. Controller memuat query `Student::with('major')`, menerapkan filter rombel jika ada, dan mengembalikan data JSON berformat Yajra.
4. Saat tombol **"Tambah Siswa"** diklik, modal create terbuka:
   - Staf mengisikan NIS, Nama, Jurusan (dropdown), dan Rombel.
   - Form disubmit ke `POST /siswa`. Data tervalidasi dan disimpan ke tabel `students`.
5. Saat tombol **"Edit"** diklik:
   - JavaScript mengambil nilai dari atribut `data-id`, `data-nis`, `data-name`, `data-id_major`, `data-rombel`.
   - Mengisi field modal edit dan menetapkan action URL form ke `PUT /siswa/{id}`.
   - Staf menyimpan perubahan.
6. Saat tombol **"Hapus"** diklik:
   - Muncul dialog konfirmasi browser (`confirm`).
   - Jika disetujui, form dikirim via method `DELETE /siswa/{id}`.

### B. Alur Import Data Siswa (Excel)
1. Staf mengunduh template resmi via tombol di modal import (`GET /siswa/template`).
2. Staf mengisi data di Excel dengan kolom: `nis`, `nama`, `jurusan`, `rombel`.
3. Staf mengunggah berkas Excel ke modal import (`POST /siswa/import`).
4. `StudentImport` memproses berkas per-chunk (100 baris):
   - Mencari kecocokan nama jurusan di tabel `majors` berdasarkan teks kolom `jurusan`.
   - Jika jurusan tidak ditemukan: baris dilewati (*skipped*), counter error bertambah.
   - Memeriksa apakah NIS sudah terdaftar di database.
   - Jika NIS sudah ada: baris dilewati (*skipped*) untuk mencegah duplikasi.
   - Jika valid: baris di-insert sebagai record siswa baru.
5. Selesai memproses, sistem menampilkan pesan rekapitulasi (misal: *"Import selesai: 85 data berhasil ditambahkan, 3 data dilewati"*).

# Example Code

### 1. Handler Server-side DataTables (`StudentController@index`)
```php
public function index(Request $request)
{
    if ($request->ajax()) {
        $query = Student::with('major');

        // Filter Rombel dinamis
        if ($request->filled('rombel')) {
            $query->where('rombel', $request->rombel);
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('action', function ($row) {
                return '<div class="d-flex justify-content-end align-items-center gap-2">
                            <button type="button" class="btn btn-outline-primary btn-sm rounded-3 btn-edit" 
                                data-id="' . $row->id_student . '" 
                                data-nis="' . $row->nis . '" 
                                data-name="' . $row->name . '" 
                                data-id_major="' . $row->id_major . '" 
                                data-rombel="' . $row->rombel . '" 
                                data-bs-toggle="modal" data-bs-target="#editSiswaModal">
                                Edit
                            </button>
                            <form action="' . route('siswa.destroy', $row->id_student) . '" method="POST" onsubmit="return confirm(\'Yakin ingin menghapus data siswa ini?\')">
                                ' . csrf_field() . '
                                ' . method_field("DELETE") . '
                                <button type="submit" class="btn btn-outline-danger btn-sm rounded-3">Hapus</button>
                            </form>
                        </div>';
            })
            ->rawColumns(['action'])
            ->make(true);
    }

    $majors = Major::all();
    return view('siswa.index', compact('majors'));
}
```

### 2. Logika Import Siswa (`App\Imports\StudentImport`)
```php
namespace App\Imports;

use App\Models\Major;
use App\Models\Student;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\SkipsFailures;

class StudentImport implements ToModel, WithHeadingRow, WithValidation, WithBatchInserts, WithChunkReading
{
    use Importable, SkipsFailures;

    protected int $importedCount = 0;
    protected int $skippedCount = 0;
    protected array $errors = [];

    public function model(array $row): ?Student
    {
        // 1. Validasi keberadaan jurusan
        $major = Major::where('name_major', $row['jurusan'])->first();

        if (! $major) {
            $this->skippedCount++;
            $this->errors[] = "Baris NIS {$row['nis']}: Jurusan '{$row['jurusan']}' tidak ditemukan";
            return null;
        }

        // 2. Proteksi duplikasi NIS
        $existingStudent = Student::where('nis', $row['nis'])->first();

        if ($existingStudent) {
            $this->skippedCount++;
            $this->errors[] = "Baris NIS {$row['nis']}: NIS sudah terdaftar (Nama: {$existingStudent->name})";
            return null;
        }

        $this->importedCount++;

        return new Student([
            'nis'      => $row['nis'],
            'name'     => $row['nama'],
            'id_major' => $major->id_major,
            'rombel'   => $row['rombel'],
        ]);
    }

    public function batchSize(): int { return 100; }
    public function chunkSize(): int { return 100; }
}
```

# Edge Cases

- **NIS Duplikat Saat Input Manual:** Validasi form Laravel mengembalikan error `The nis has already been taken.` dan mempertahankan input sebelumnya.
- **NIS Duplikat Saat Update:** Aturan pengecualian ID (`unique:students,nis,{id},id_student`) mengizinkan siswa mempertahankan NIS miliknya sendiri tanpa memicu bentrok validasi.
- **Kesalahan Ketik Nama Jurusan di Excel:** Baris otomatis dilewati (*skipped*) tanpa membatalkan baris lain yang valid, lalu laporan detail baris error ditampilkan di banner peringatan.
- **Format Berkas Import Tidak Sesuai:** Validasi `mimes:xlsx,xls,csv` mencegah staf mengunggah berkas selain spreadsheet (seperti PDF atau gambar).
- **Penghapusan Siswa yang Memiliki Riwayat Peminjaman:** Database foreign key constraint mencegah inkonsistensi referensial antara tabel `students` dan tabel transaksi `loans`.

# Testing

- [x] Data siswa berhasil ditampilkan melalui DataTables server-side dengan pagination.
- [x] Filter rombel berhasil memfilter data siswa secara tepat di tabel.
- [x] Pendaftaran siswa baru berhasil menyimpan record ke tabel `students`.
- [x] Pendaftaran NIS yang sudah ada berhasil ditolak oleh validasi sistem.
- [x] Modal edit berhasil memuat data siswa lama dan menyimpan perubahan secara akurat.
- [x] Template Excel import dapat diunduh langsung dari browser.
- [x] Upload berkas Excel berhasil menambahkan siswa dalam jumlah besar dan mencocokkan `id_major`.
- [x] Baris data duplikat pada Excel berhasil dilewati (*skipped*) dan memunculkan ringkasan error.

# Deployment

- [x] Jalankan migrasi tabel master: `php artisan migrate`.
- [x] Pastikan data awal kejuruan pada tabel `majors` sudah terisi (misal: PPLG, TJKT, dll).
- [x] Pastikan paket `yajra/laravel-datatables-oracle` dan `maatwebsite/excel` terpasang di `composer.json`.
- [x] Bersihkan cache aplikasi: `php artisan route:clear && php artisan view:clear`.

# Changelog & Catatan

- **2026-09-24:** Migrasi tabel `students` dan relasi ke `majors` dibuat.
- **2026-09-30:** Implementasi `StudentController` dengan DataTables AJAX dan filter rombel.
- **2026-09-30:** Pembuatan class `StudentImport` dengan fitur batch insert, chunk reading, dan pelacakan baris error.
- **2026-09-30:** Pembuatan generator unduh berkas template Excel (`downloadTemplate`).
- **2026-11-22:** Sinkronisasi dokumentasi teknis menyeluruh di `docs/engineering/student.md`.

# Definition of Done

- [x] CRUD siswa lengkap dengan modal in-page berfungsi stabil.
- [x] DataTables AJAX server-side dan filter rombel berjalan optimal.
- [x] Fitur unduh template dan import massal Excel terverifikasi.
- [x] Dokumen spesifikasi teknis di [docs/engineering/student.md](file:///d:/KELAS%2011/CBT%20semester%201/E-lap%20PPLG/docs/engineering/student.md) sudah diperbarui secara lengkap.

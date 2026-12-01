# Objective

Mengelola master data inventaris unit laptop laboratorium kejuruan PPLG (Nama Unit/Merk, ID Barang/Nomor Seri, Kondisi Fisik, Status Ketersediaan, dan Lokasi Ruangan) secara terpusat, cepat, dan aman guna mendukung modul transaksi peminjaman harian, peminjaman ujian massal, serta riwayat pemeliharaan aset (*maintenance*).

**Referensi:** Kebutuhan digitalisasi dan kontrol ketersediaan aset laptop pada laboratorium PPLG SMK Wikrama Bogor.

# Acceptance Criteria

- [x] **Server-side DataTables:** Menampilkan seluruh data inventaris laptop secara cepat dan responsif menggunakan Yajra DataTables server-side dengan pagination, pencarian multi-kolom, dan nomor urut otomatis.
- [x] **Filter Berdasarkan Status:** Pengguna dapat menyaring daftar laptop berdasarkan status operasional (`tersedia`, `dipinjam`, `ujian`, `maintenance`).
- [x] **Badge Visual Kondisi & Status:** Menampilkan indikator badge warna HTML yang jelas:
  - *Kondisi:* Hijau (`Baik`), Kuning (`Kurang Baik`), Merah (`Rusak`).
  - *Status:* Biru (`Tersedia`), Biru Muda (`Dipinjam`), Abu-abu (`Ujian`), Merah (`Maintenance`).
- [x] **Manajemen CRUD Modal:** Menambah, mengubah, dan menghapus unit laptop melalui antarmuka modal tanpa berpindah halaman (*in-page modal*).
- [x] **Keunikan Serial Number:** Kolom `serial_number` (ID Barang) bersifat unik (`unique`), mencegah pencatatan kode unit ganda.
- [x] **Validasi Nilai Terstandarisasi:**
  - Kondisi wajib salah satu dari: `baik`, `kurang_baik`, `rusak`.
  - Status wajib salah satu dari: `tersedia`, `dipinjam`, `ujian`, `maintenance`.
- [x] **Unduh Template Excel:** Staf dapat mengunduh berkas template resmi (`template_import_laptop.xlsx`) berisi heading: `id_barang`, `nama_barang`, `kondisi`, `status`, `ruangan`.
- [x] **Import Massal Excel:** Staf dapat mengunggah berkas Excel (`.xlsx`, `.xls`, `.csv`) untuk mendaftarkan banyak laptop sekaligus:
  - Otomatis mencocokkan `id_barang` ke kolom `serial_number`.
  - Melewati (*skip*) baris jika ID barang sudah terdaftar di sistem.
  - Memproses data dengan teknik performa tinggi (*Batch Inserts* dan *Chunk Reading* ukuran 100 baris).
  - Menampilkan rekapitulasi jumlah data yang berhasil ditambahkan, jumlah data yang dilewati, serta rincian pesan error per baris.

**Out of scope:** Pengunggahan foto fisik unit laptop, pembuatan stiker QR barcode fisik langsung dari web, dan log histori perpindahan ruangan antar gedung.

# Table

### 1. Tabel Utama: `laptops`
- **Table name:** `laptops`
- **Model:** `App\Models\Laptop`
- **Migration:** `2026_09_24_052216_create_laptops_table.php`
- **Relasi Eloquent:**
  - `Laptop hasMany Loan` (`id_laptop` -> `loans.id_laptop`)
  - `Laptop hasMany ExamLaptop` (`id_laptop` -> `exam_laptops.laptop_id`)
  - `Laptop belongsTo User` (`responsible_user_id` -> `users.id_user`)

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id_laptop` | bigint (PK) | No | auto increment | Primary key unit laptop |
| `name` | varchar(100) | No | - | Nama / tipe laptop (contoh: `'Lenovo ThinkPad L14 Gen 2'`) |
| `serial_number` | varchar(100) | No | - | Kode inventaris / serial unik (contoh: `'L-PPLG-012'`) |
| `condition` | enum | No | - | Kondisi fisik: `'baik'`, `'kurang_baik'`, `'rusak'` |
| `status` | enum | No | - | Ketersediaan: `'tersedia'`, `'dipinjam'`, `'ujian'`, `'maintenance'` |
| `room` | varchar(100) | Yes | null | Lokasi penempatan lab (contoh: `'Lab PPLG 1'`) |
| `responsible_user_id` | bigint (FK) | Yes | null | Staf penanggung jawab aset (relasi ke `users.id_user`) |

# Controller & Route

**Controller:** `App\Http\Controllers\LaptopController`

| Method | URL | Route name | Middleware | Keterangan |
|---|---|---|---|---|
| **GET** | `/laptop` | `laptop.index` | `web`, `auth` | Tampilan tabel laptop & response DataTables AJAX |
| **POST** | `/laptop` | `laptop.store` | `web`, `auth` | Menyimpan unit laptop baru |
| **PUT/PATCH** | `/laptop/{id}` | `laptop.update` | `web`, `auth` | Memperbarui data laptop |
| **DELETE** | `/laptop/{id}` | `laptop.destroy` | `web`, `auth` | Menghapus unit laptop |
| **POST** | `/laptop/import` | `laptop.import` | `web`, `auth` | Import data massal dari file Excel |
| **GET** | `/laptop/template` | `laptop.template.download` | `web`, `auth` | Unduh file template resmi Excel |

**Aturan Validasi Input:**
- **Store (`laptop.store`):**
  - `name`: `required|string|max:100`
  - `serial_number`: `required|string|max:100|unique:laptops,serial_number`
  - `condition`: `required|in:baik,kurang_baik,rusak`
  - `status`: `required|in:tersedia,dipinjam,ujian,maintenance`
  - `room`: `nullable|string|max:100`
- **Update (`laptop.update`):**
  - `name`: `required|string|max:100`
  - `serial_number`: `required|string|max:100|unique:laptops,serial_number,{id},id_laptop`
  - `condition`: `required|in:baik,kurang_baik,rusak`
  - `status`: `required|in:tersedia,dipinjam,ujian,maintenance`
  - `room`: `nullable|string|max:100`
- **Import (`laptop.import`):**
  - `file`: `required|mimes:xlsx,xls,csv`

---

# Middleware & Request Pipeline

Modul Manajemen Laptop menangani data inventaris aset berharga sekolah. Akses CRUD, unduhan template, dan import massal Excel diproteksi secara menyeluruh.

### 1. Daftar Middleware Terkait

| Nama Middleware | Alias / Komponen | Peran dalam Manajemen Laptop |
|---|---|---|
| **Authenticate** | `auth` | Memastikan hanya user staf login yang dapat mengakses `/laptop`, menambah data, mengedit, menghapus, atau mengunggah Excel. |
| **ValidateCsrfToken** | Web Group | Memvalidasi integritas request pada form modal tambah/edit dan upload import file Excel (`@csrf`). |
| **Role Guard (Opsional)** | `role:laboran,guru` | Membatasi penghapusan aset laptop hanya untuk staf teknisi laboratorium. |

---

### 2. Implementasi Kodingan Middleware

Penerapan middleware pada rute Laptop (`routes/web.php`):
```php
Route::middleware('auth')->group(function () {
    Route::post('/laptop/import', [LaptopController::class, 'import'])->name('laptop.import');
    Route::get('/laptop/template', [LaptopController::class, 'downloadTemplate'])->name('laptop.template.download');
    Route::resource('laptop', LaptopController::class);
});
```

Contoh proteksi middleware otorisasi hapus aset:
```php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureCanManageInventory
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check() || !in_array(Auth::user()->role, ['laboran', 'guru'])) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola aset inventaris.');
        }

        return $next($request);
    }
}
```

---

# View & Modal Architecture (Blade)

- **File Utama:** `resources/views/laptop/index.blade.php` (mewarisi `resources/views/layout/app.blade.php`)
- **Partials / Modals Terkait:**
  - `resources/views/laptop/create.blade.php`: Modal form tambah unit laptop baru.
  - `resources/views/laptop/edit.blade.php`: Modal form ubah unit laptop (diisi otomatis oleh JavaScript saat tombol "Edit" diklik).
  - `resources/views/laptop/import.blade.php`: Modal upload file Excel + tombol download template resmi.
- **Komponen Tampilan:**
  - Header dengan judul dan deskripsi inventaris.
  - Alert banner untuk flash notifikasi sukses (`session('success')`) dan warning error import (`session('import_errors')`).
  - Dropdown filter status (`#filter-status`) yang memicu `table.ajax.reload()` secara instan.
  - Tombol aksi *"Import Excel"* dan *"Tambah Laptop"*.
  - Tabel Yajra DataTables dengan kolom: No, Nama Barang, ID Barang, Kondisi, Status, Ruangan, dan Aksi (Edit & Hapus).

# Flow

### A. Alur Manajemen CRUD Laptop
1. Staf membuka menu `/laptop`.
2. Browser mengirimkan AJAX request ke `LaptopController@index`.
3. Controller membaca parameter query (termasuk filter status jika dipilih), menyusun query `Laptop::query()`, dan merender kolom HTML untuk badge kondisi, badge status, serta tombol aksi.
4. Saat tombol **"Tambah Laptop"** diklik:
   - Modal tambah terbuka. Staf mengisi Nama Laptop, Serial Number/ID Barang, Kondisi, Status, dan Ruangan.
   - Form disubmit (`POST /laptop`). Controller memvalidasi keunikan serial number dan menyimpan data.
5. Saat tombol **"Edit"** diklik:
   - Event listener jQuery menangkap atribut `data-*` (`id`, `name`, `serial`, `condition`, `status`, `room`).
   - Modal edit terisi dan action URL form diarahkan ke `PUT /laptop/{id}`.
   - Staf menyimpan perubahan.
6. Saat tombol **"Hapus"** diklik:
   - Muncul dialog konfirmasi browser (`confirm`). Jika disetujui, form dikirim via method `DELETE /laptop/{id}`.

### B. Alur Import Data Laptop (Excel)
1. Staf mengunduh template resmi melalui tombol di modal import (`GET /laptop/template`).
2. Template berisi kolom: `id_barang`, `nama_barang`, `kondisi`, `status`, `ruangan`.
3. Staf mengisi data unit laptop dan mengunggahnya pada form modal import (`POST /laptop/import`).
4. Class `LaptopImport` membaca file per-chunk (100 baris):
   - Memeriksa apakah `id_barang` sudah terdaftar pada kolom `serial_number`.
   - Jika sudah ada: baris dilewati (*skipped*), pesan dicatat ke daftar error.
   - Jika valid: data di-insert ke tabel `laptops` dengan konversi string huruf kecil (`strtolower`).
5. Controller mengarahkan kembali ke `/laptop` dengan rekapitulasi (contoh: *"Import selesai: 40 data berhasil ditambahkan, 2 data dilewati"*).

# Example Code

### 1. Handler Server-side DataTables (`LaptopController@index`)
```php
public function index(Request $request)
{
    if ($request->ajax()) {
        $query = Laptop::query();

        // Fitur Filter Status Dinamis
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->editColumn('condition', function ($row) {
                if ($row->condition == 'baik') {
                    return '<span class="badge bg-success-subtle text-success fw-bold">Baik</span>';
                } elseif ($row->condition == 'kurang_baik') {
                    return '<span class="badge bg-warning-subtle text-warning fw-bold">Kurang Baik</span>';
                } else {
                    return '<span class="badge bg-danger-subtle text-danger fw-bold">Rusak</span>';
                }
            })
            ->editColumn('status', function ($row) {
                if ($row->status == 'tersedia') {
                    return '<span class="badge bg-primary-subtle text-primary fw-bold">Tersedia</span>';
                } elseif ($row->status == 'dipinjam') {
                    return '<span class="badge bg-info-subtle text-info fw-bold">Dipinjam</span>';
                } elseif ($row->status == 'ujian') {
                    return '<span class="badge bg-secondary-subtle text-secondary fw-bold">Ujian</span>';
                } else {
                    return '<span class="badge bg-danger-subtle text-danger fw-bold">Maintenance</span>';
                }
            })
            ->addColumn('action', function ($row) {
                return '<div class="d-flex justify-content-end align-items-center gap-2">
                            <button type="button" class="btn btn-outline-primary btn-sm rounded-3 btn-edit" 
                                data-id="' . $row->id_laptop . '" 
                                data-name="' . $row->name . '" 
                                data-serial="' . $row->serial_number . '" 
                                data-condition="' . $row->condition . '" 
                                data-status="' . $row->status . '" 
                                data-room="' . $row->room . '" 
                                data-bs-toggle="modal" data-bs-target="#editLaptopModal">
                                Edit
                            </button>
                            <form action="' . route('laptop.destroy', $row->id_laptop) . '" method="POST" onsubmit="return confirm(\'Yakin ingin menghapus data ini?\')">
                                ' . csrf_field() . '
                                ' . method_field("DELETE") . '
                                <button type="submit" class="btn btn-outline-danger btn-sm rounded-3">Hapus</button>
                            </form>
                        </div>';
            })
            ->rawColumns(['condition', 'status', 'action'])
            ->make(true);
    }

    return view('laptop.index');
}
```

### 2. Logika Import Excel (`App\Imports\LaptopImport`)
```php
namespace App\Imports;

use App\Models\Laptop;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\SkipsFailures;

class LaptopImport implements ToModel, WithHeadingRow, WithValidation, WithBatchInserts, WithChunkReading
{
    use Importable, SkipsFailures;

    protected int $importedCount = 0;
    protected int $skippedCount = 0;
    protected array $errors = [];

    public function model(array $row): ?Model
    {
        // Proteksi duplikasi ID Barang / Serial Number
        $existingLaptop = Laptop::where('serial_number', $row['id_barang'])->first();

        if ($existingLaptop) {
            $this->skippedCount++;
            $this->errors[] = "Baris ID Barang {$row['id_barang']}: Sudah terdaftar di sistem";
            return null;
        }

        $this->importedCount++;

        return new Laptop([
            'name'          => $row['nama_barang'],
            'serial_number' => $row['id_barang'],
            'condition'     => strtolower($row['kondisi']),
            'status'        => strtolower($row['status']),
            'room'          => $row['ruangan'] ?? null,
        ]);
    }

    public function rules(): array
    {
        return [
            'nama_barang' => 'required|string|max:100',
            'id_barang'   => 'required|string|max:100',
            'kondisi'     => 'required|in:baik,kurang_baik,rusak',
            'status'      => 'required|in:tersedia,dipinjam,ujian,maintenance',
            'ruangan'     => 'nullable|string|max:100',
        ];
    }

    public function batchSize(): int { return 100; }
    public function chunkSize(): int { return 100; }
}
```

# Edge Cases

- **Serial Number Duplikat Saat Input Manual:** Validasi `unique:laptops,serial_number` menggagalkan request dan menampilkan pesan error spesifik.
- **Serial Number Saat Update:** Aturan validasi mengecualikan ID unit yang sedang diedit (`unique:laptops,serial_number,{id},id_laptop`), sehingga staf dapat mengedit nama atau ruangan tanpa harus mengubah kode serial.
- **Nilai Enum Tidak Valid pada Berkas Excel:** Validasi `in:...` pada `LaptopImport` mendeteksi ketidaksesuaian penulisan (misal: "oke" atau "hancur"), menandainya sebagai kegagalan baris, dan mencatatnya ke log kegagalan (*failures*).
- **Unit Sedang Dipinjam Dihapus:** Relasi foreign key pada tabel `loans` dan `exam_laptops` melindungi konsistensi data riwayat transaksi jika unit yang bersangkutan memiliki rekaman peminjaman.

# Testing

- [x] Data inventaris laptop berhasil ditampilkan melalui DataTables AJAX server-side.
- [x] Filter status (`tersedia`, `dipinjam`, `ujian`, `maintenance`) berhasil memfilter data secara instan.
- [x] Badge warna kondisi dan status ter-render dengan benar sesuai nilai database.
- [x] Penambahan laptop baru berhasil menyimpan record dan mencegah serial number duplikat.
- [x] Modal edit berhasil memuat data lama dan menyimpan perubahan secara tepat.
- [x] Penghapusan laptop berhasil menghapus baris dari database.
- [x] Berkas template Excel resmi (`template_import_laptop.xlsx`) dapat diunduh langsung dari browser.
- [x] Import massal Excel berhasil memasukkan data dan melewati unit yang sudah pernah terdaftar.

# Deployment

- [x] Jalankan migrasi tabel laptop: `php artisan migrate`.
- [x] Pastikan paket `yajra/laravel-datatables-oracle` dan `maatwebsite/excel` terpasang di `composer.json`.
- [x] Bersihkan cache aplikasi: `php artisan route:clear && php artisan view:clear`.

# Changelog & Catatan

- **2026-09-24:** Migrasi tabel `laptops` dibuat dengan enum `condition` dan `status`.
- **2026-09-30:** Implementasi `LaptopController` dengan DataTables AJAX, badge warna, dan filter status.
- **2026-09-30:** Pembuatan class `LaptopImport` dengan integrasi chunk reading, batch insert, dan heading `id_barang` / `nama_barang`.
- **2026-09-30:** Pembuatan template generator Excel (`downloadTemplate`).
- **2026-11-22:** Sinkronisasi dokumentasi teknis lengkap di `docs/engineering/laptop.md`.

# Definition of Done

- [x] Modul CRUD laptop in-page modal berfungsi lancar dan stabil.
- [x] DataTables server-side dengan filter status aktif.
- [x] Fitur template dan import massal Excel terverifikasi.
- [x] Dokumen spesifikasi teknis di [docs/engineering/laptop.md](file:///d:/KELAS%2011/CBT%20semester%201/E-lap%20PPLG/docs/engineering/laptop.md) diperbarui secara menyeluruh.

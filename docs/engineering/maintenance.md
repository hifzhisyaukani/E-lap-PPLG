# Objective

Menyediakan sistem pencatatan, pelacakan, dan tata kelola perbaikan unit laptop (*Maintenance Lifecycle*) laboratorium secara terstruktur. Modul ini memfasilitasi pelaporan kerusakan fisik maupun sistem pada perangkat, pengelolaan status proses reparasi (*dalam perbaikan* hingga *selesai*), pencatatan staf pelapor (*reported_by*), serta secara otomatis menyinkronkan status ketersediaan unit (`laptops.status` antara `'maintenance'` dan `'tersedia'`) dan kondisi fisik (`laptops.condition` antara `'rusak'` dan `'baik'`) agar laptop yang sedang rusak tidak dapat dipinjam pada sirkulasi reguler maupun sesi ujian.

**Referensi:** Kebutuhan tata kelola pemeliharaan sarana dan prasarana laboratorium komputer PPLG di SMK Wikrama Bogor guna memastikan setiap laptop yang beredar dalam kondisi prima dan siap pakai.

---

# Acceptance Criteria

### A. Pencatatan Kerusakan Baru (Create Maintenance)
- [x] Staf (guru / laboran) yang terautentikasi dapat mencatat tiket/laporan maintenance baru via modal popup tanpa berpindah halaman.
- [x] Pilihan laptop bersumber langsung dari master data laptop (`id_laptop`), menampilkan nama unit dan nomor seri unik.
- [x] Input tanggal kerusakan/pelaporan (`tanggal`) wajib diisi dan divalidasi berformat tanggal yang valid.
- [x] Rincian deskripsi kerusakan (`kerusakan`) wajib diisi (maksimal 1.000 karakter).
- [x] Catatan/komentar penanganan teknis (`komentar`) bersifat opsional (maksimal 1.000 karakter).
- [x] Pemilihan status awal perbaikan: `dalam_perbaikan` atau `selesai`.
- [x] Sistem merekam otomatis ID staf yang sedang login sebagai pelapor (`reported_by = Auth::id()`).
- [x] **Sinkronisasi Otomatis Status Laptop (Store):**
  - Jika tiket dibuat dengan status `'dalam_perbaikan'`, status unit laptop di tabel `laptops` otomatis diperbarui menjadi `status = 'maintenance'` dan `condition = 'rusak'`.
  - Jika tiket langsung dicatat `'selesai'`, sistem memeriksa apakah unit masih memiliki tiket perbaikan aktif lainnya. Jika tidak ada dan laptop berstatus `'maintenance'`, status laptop otomatis dipulihkan menjadi `status = 'tersedia'` dan `condition = 'baik'`.

### B. Pemantauan & Penyaringan Data (Read & Filter)
- [x] Daftar maintenance disajikan menggunakan pustaka Yajra DataTables server-side AJAX untuk performa optimal.
- [x] Filter interaktif:
  - Filter berdasarkan status perbaikan (`Semua Status`, `dalam_perbaikan`, `selesai`).
  - Filter berdasarkan unit laptop tertentu (`Semua Laptop` atau pilih spesifik per unit).
- [x] Format kolom tanggal ditampilkan ramah pengguna (`d M Y`, contoh: `30 Nov 2026`).
- [x] Status perbaikan dirender dengan badge indikator visual:
  - `dalam_perbaikan`: Badge warna peringatan kuning (`bg-warning-subtle text-warning`).
  - `selesai`: Badge warna sukses hijau (`bg-success-subtle text-success`).
- [x] Kolom pelapor menampilkan nama lengkap staf terkait dari relasi `users`.

### C. Pembaruan Data Perbaikan (Update Maintenance)
- [x] Staf dapat memperbarui data maintenance (tanggal, unit laptop, deskripsi kerusakan, catatan tindakan teknis, dan status) via modal edit.
- [x] Modal edit memuat data lama secara instan melalui atribut dataset tombol edit.
- [x] **Sinkronisasi Otomatis Status Laptop (Update):**
  - Jika status diubah menjadi `'dalam_perbaikan'`, laptop terkini otomatis diset ke `status = 'maintenance'` dan `condition = 'rusak'`.
  - Jika status diubah menjadi `'selesai'`, sistem memeriksa apakah masih ada tiket perbaikan aktif lain pada unit tersebut. Jika tidak ada, laptop dipulihkan menjadi `status = 'tersedia'` dan `condition = 'baik'`.
  - **Penanganan Pergantian Laptop (Cross-laptop reassignment):** Jika staf mengganti pilihan laptop dari Unit A ke Unit B saat edit, sistem memverifikasi sisa tiket aktif pada Unit A. Jika Unit A tidak lagi memiliki kerusakan aktif, status Unit A dipulihkan ke `'tersedia'`.

### D. Penghapusan Catatan (Delete Maintenance)
- [x] Staf dapat menghapus catatan maintenance dengan konfirmasi keamanan dialog browser.
- [x] **Sinkronisasi Otomatis Status Laptop (Destroy):**
  - Setelah rekaman dihapus, sistem memeriksa apakah laptop terkait masih memiliki catatan maintenance lain yang berstatus `'dalam_perbaikan'`.
  - Jika tidak ada tiket perbaikan aktif yang tersisa dan laptop masih berstatus `'maintenance'`, sistem secara otomatis mengembalikan laptop ke status `status = 'tersedia'` dan `condition = 'baik'`.

**Out of scope:** Pengadaan suku cadang eksternal dengan vendor pihak ketiga, pencatatan biaya invoice reparasi (modul fokus pada manajemen siklus fisik unit laboratorium).

---

# Table & Skema Database

### 1. Tabel Utama: `maintenances`

- **Table name:** `maintenances`
- **Model:** `App\Models\Maintenance`
- **Migration:** `2026_11_30_074407_create_maintenances_table.php`
- **Relasi Eloquent:**
  - `Maintenance belongsTo Laptop` (`id_laptop` -> `laptops.id_laptop`, dengan aksi `cascadeOnDelete()`)
  - `Maintenance belongsTo User` (`reported_by` -> `users.id_user`, dengan aksi `nullOnDelete()`)

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id_maintenance` | bigint (PK) | No | auto increment | Primary key unik identitas catatan perbaikan |
| `id_laptop` | bigint (FK) | No | - | Foreign key mengarah ke `laptops.id_laptop` |
| `tanggal` | date | No | - | Tanggal pelaporan / kerusakan terjadi |
| `kerusakan` | text | No | - | Rincian gejala dan jenis kerusakan fisik/sistem |
| `komentar` | text | Yes | null | Catatan penanganan perbaikan / solusi teknis |
| `status` | enum('dalam_perbaikan', 'selesai') | No | 'dalam_perbaikan' | Status progres perbaikan unit |
| `reported_by` | bigint (FK) | Yes | null | ID akun user staf/laboran pelapor (`users.id_user`) |
| `created_at` | timestamp | Yes | null | Waktu pencatatan data dibuat |
| `updated_at` | timestamp | Yes | null | Waktu pembaruan data terakhir |

### 2. Tabel Terdampak: `laptops`

Perubahan status pada tabel `maintenances` secara reaktif memutasi kolom berikut pada master laptop:
- `laptops.status`: Berpindah antara `'maintenance'` (saat dalam perbaikan) dan `'tersedia'` (saat perbaikan selesai).
- `laptops.condition`: Berpindah antara `'rusak'` (saat perbaikan aktif) dan `'baik'` (saat perbaikan rampung).

---

# Controller & Route

**Controller:** `App\Http\Controllers\MaintenanceController`

| Method | URL | Route Name | Middleware | Keterangan |
|---|---|---|---|---|
| **GET** | `/maintenance` | `maintenance.index` | `web`, `auth` | Menampilkan tabel DataTables server-side & form modal |
| **POST** | `/maintenance` | `maintenance.store` | `web`, `auth` | Menyimpan laporan kerusakan baru & sinkron status unit |
| **PUT/PATCH** | `/maintenance/{maintenance}` | `maintenance.update` | `web`, `auth` | Memperbarui rincian/status perbaikan & sinkron status unit |
| **DELETE** | `/maintenance/{maintenance}` | `maintenance.destroy` | `web`, `auth` | Menghapus data perbaikan & memulihkan status laptop jika bersih |

### Aturan Validasi Request:

1. **Simpan Laporan Baru (`store`):**
   ```php
   $request->validate([
       'id_laptop' => 'required|exists:laptops,id_laptop',
       'tanggal'   => 'required|date',
       'kerusakan' => 'required|string|max:1000',
       'komentar'  => 'nullable|string|max:1000',
       'status'    => 'required|in:dalam_perbaikan,selesai',
   ]);
   ```

2. **Perbarui Laporan (`update`):**
   ```php
   $request->validate([
       'id_laptop' => 'required|exists:laptops,id_laptop',
       'tanggal'   => 'required|date',
       'kerusakan' => 'required|string|max:1000',
       'komentar'  => 'nullable|string|max:1000',
       'status'    => 'required|in:dalam_perbaikan,selesai',
   ]);
   ```

---

# Middleware & Request Pipeline

Seluruh operasional pemeliharaan laptop tergolong data operasional internal laboratorium yang mewajibkan proteksi autentikasi staf.

### 1. Daftar Middleware Terkait

| Nama Middleware | Alias / Komponen | Peran dalam Modul Maintenance |
|---|---|---|
| **Authenticate** | `auth` (`Illuminate\Auth\Middleware\Authenticate`) | Memastikan hanya user staf (guru/laboran) yang dapat melihat daftar maintenance, menambah laporan, mengupdate penanganan, atau menghapus tiket. Tamu tanpa login otomatis di-redirect ke `/` (halaman login). |
| **ValidateCsrfToken** | Web Middleware Group | Menolak manipulasi request HTTP POST, PUT, dan DELETE tanpa token CSRF valid (`@csrf`). |
| **EnsureStaffRole (Role Guard)** | Custom Guard / Policy | Membatasi wewenang eksekusi pemulihan inventaris khusus bagi staf laboratorium yang memiliki peran sah. |

### 2. Implementasi Kodingan Middleware

Pendaftaran rute maintenance pada `routes/web.php`:
```php
Route::middleware('auth')->group(function () {
    // Rute resource maintenance (mengecualikan create, edit, show karena menggunakan modal in-page)
    Route::resource('maintenance', MaintenanceController::class)->except(['create', 'edit', 'show']);
});
```

Pengecekan otentikasi dan otorisasi terpusat pada pipeline:
```php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureStaffAuthenticated
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check()) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu.');
        }

        if (!in_array(Auth::user()->role, ['guru', 'laboran'])) {
            Auth::logout();
            return redirect()->route('login')->with('error', 'Role akun Anda tidak memiliki akses ke modul ini.');
        }

        return $next($request);
    }
}
```

---

# View & Modal Architecture (Blade)

Modul ini menerapkan konsep Single-Page CRUD dengan modal interaktif Bootstrap 5:

1. **`resources/views/maintenance/index.blade.php`**:
   - Kartu kontainer data dengan header ringkas.
   - Kontrol filter ganda: Dropdown status (`#filter-status`) dan Dropdown unit laptop (`#filter-laptop`).
   - Tombol pemicu modal *"Tambah Maintenance"* (`#tambahMaintenanceModal`).
   - Tabel responsif terintegrasi Yajra DataTables (`#table-maintenance`).
   - Skrip AJAX jQuery yang menangani reloading DataTables saat filter berubah serta binding data otomatis ke modal edit.

2. **`resources/views/maintenance/create.blade.php`**:
   - Modal form `POST /maintenance` dengan field pilihan laptop, tanggal, textarea kerusakan, textarea komentar, dan dropdown status.

3. **`resources/views/maintenance/edit.blade.php`**:
   - Modal form `POST /maintenance/{id}` dengan spoofing `@method('PUT')`.
   - Mengisi otomatis nilai input lama saat tombol `.btn-edit` diklik pada baris tabel DataTables.

---

# Alur Kerja Fitur (Workflow)

```
[ Kerusakan Laptop Terjadi / Terdeteksi ]
                 │
                 ▼
     [ Staf Buka /maintenance ]
                 │
                 ▼
  [ Isi Form Modal Tambah Maintenance ]
  • Pilih Laptop
  • Tanggal & Rincian Kerusakan
  • Status: "dalam_perbaikan"
                 │
                 ▼
     [ POST /maintenance ]
                 │
     ┌───────────┴───────────┐
     ▼                       ▼
Simpan ke `maintenances`    Update Master `laptops`:
(reported_by = Auth::id())  • status = 'maintenance'
                            • condition = 'rusak'
                             (Unit terkunci dari sirkulasi)
                 │
                 ▼
     [ Proses Teknisi Selesai ]
                 │
                 ▼
     [ Edit Tiket Maintenance ]
     • Update Komentar Penanganan
     • Ubah Status: "selesai"
                 │
                 ▼
 ┌───────────────────────────────────────────────┐
 │ Cek Sisa Tiket Aktif pada Laptop Tersebut?    │
 └───────────────────────┬───────────────────────┘
            ┌────────────┴────────────┐
       Ada Tiket Aktif?          Tidak Ada Tiket Lain?
            │                         │
            ▼                         ▼
   Biarkan Laptop Tetap       Pulihkan Master `laptops`:
   status = 'maintenance'     • status = 'tersedia'
                              • condition = 'baik'
                              (Unit siap dipinjam kembali)
```

---

# Example Code

### 1. Sinkronisasi Siklus Status di `MaintenanceController@store`
```php
$maintenance = Maintenance::create([
    ...$request->only(['id_laptop', 'tanggal', 'kerusakan', 'komentar', 'status']),
    'reported_by' => Auth::id(),
]);

$laptop = Laptop::find($request->id_laptop);
if ($laptop) {
    if ($request->status === 'dalam_perbaikan') {
        $laptop->update([
            'status'    => 'maintenance',
            'condition' => 'rusak',
        ]);
    } else {
        // Jika langsung dicatat selesai, periksa apakah masih ada tiket lain yang belum selesai
        $hasActiveMaintenance = Maintenance::where('id_laptop', $laptop->id_laptop)
            ->where('id_maintenance', '!=', $maintenance->id_maintenance)
            ->where('status', 'dalam_perbaikan')
            ->exists();

        if (!$hasActiveMaintenance && $laptop->status === 'maintenance') {
            $laptop->update([
                'status'    => 'tersedia',
                'condition' => 'baik',
            ]);
        }
    }
}
```

### 2. Skrip DataTables & Filter Interaktif di `maintenance/index.blade.php`
```javascript
let table = $('#table-maintenance').DataTable({
    processing: true,
    serverSide: true,
    ajax: {
        url: "{{ route('maintenance.index') }}",
        data: function (d) {
            d.status = $('#filter-status').val();
            d.id_laptop = $('#filter-laptop').val();
        }
    },
    columns: [
        { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
        { data: 'tanggal', name: 'tanggal' },
        { data: 'laptop_name', name: 'laptop.name' },
        { data: 'kerusakan', name: 'kerusakan' },
        { data: 'komentar', name: 'komentar' },
        { data: 'status', name: 'status' },
        { data: 'reporter_name', name: 'reporter.name' },
        { data: 'action', name: 'action', orderable: false, searchable: false },
    ]
});

$('#filter-status, #filter-laptop').on('change', function () {
    table.ajax.reload();
});
```

---

# Edge Cases & Penanganan

1. **Multiple Maintenance Tickets pada Satu Laptop:**
   - *Kasus:* Laptop A memiliki 2 kerusakan berbeda (misal: keyboard macet dan baterai drop) yang dicatat dalam 2 tiket berbeda. Tiket pertama diselesaikan, namun tiket kedua masih dalam perbaikan.
   - *Solusi:* Controller melakukan pengecekan `where('status', 'dalam_perbaikan')->exists()`. Status laptop tidak akan diubah ke `'tersedia'` sampai **seluruh** tiket perbaikan unit tersebut berstatus `'selesai'`.
2. **Pergantian Unit Laptop Saat Edit Data:**
   - *Kasus:* Petugas salah memilih laptop saat input, lalu mengeditnya dari Laptop A ke Laptop B.
   - *Solusi:* Sistem mengecek laptop lama (`$oldLaptopId`). Jika Laptop A sudah tidak memiliki tiket perbaikan aktif lainnya, status Laptop A dikembalikan ke `'tersedia'`, sedangkan Laptop B baru diset ke `'maintenance'`.
3. **Penghapusan Tiket yang Masih Berstatus 'dalam_perbaikan':**
   - *Kasus:* Tiket perbaikan dihapus oleh petugas saat statusnya masih perbaikan.
   - *Solusi:* Method `destroy()` memverifikasi apakah masih ada tiket perbaikan aktif lainnya. Jika tidak ada, laptop otomatis dipulihkan menjadi `'tersedia'` dan `'baik'`.
4. **Laptop Terkait Dihapus dari Master Data:**
   - *Kasus:* Master laptop dihapus dari sistem.
   - *Solusi:* Definisi relasi foreign key `cascadeOnDelete()` memastikan seluruh riwayat maintenance terkait unit tersebut ikut terhapus secara bersih tanpa meninggalkan *orphaned record*.

---

# Testing Checklist

- [x] Rute `/maintenance` terlindungi dan menolak akses jika user belum login.
- [x] Modal tambah dapat dibuka dan menyimpan tiket kerusakan dengan `reported_by` otomatis terisi ID user yang login.
- [x] Penambahan tiket dengan status `'dalam_perbaikan'` otomatis mengubah laptop menjadi `status = 'maintenance'` dan `condition = 'rusak'`.
- [x] Laptop yang berstatus `'maintenance'` tidak muncul pada daftar laptop tersedia di modul Peminjaman Reguler.
- [x] Filter status (`dalam_perbaikan`, `selesai`) menyaring data tabel secara presisi.
- [x] Filter laptop spesifik menampilkan riwayat servis unit terkait.
- [x] Modal edit memuat data lama dan berhasil memperbarui catatan teknis.
- [x] Mengubah status menjadi `'selesai'` mengembalikan status laptop ke `tersedia` dan `baik` (jika tidak ada tiket aktif lain).
- [x] Menghapus data maintenance memulihkan status laptop secara otomatis jika tidak ada tiket lain yang aktif.

---

# Deployment

1. Jalankan migrasi tabel maintenance:
   ```bash
   php artisan migrate
   ```
2. Pastikan rute resource maintenance terdaftar di `routes/web.php`.
3. Bersihkan cache aplikasi:
   ```bash
   php artisan route:clear && php artisan view:clear
   ```

---

# Changelog & Catatan

- **2026-11-30:** Pembuatan migrasi tabel `maintenances` dengan foreign key ke `laptops` dan `users`.
- **2026-11-30:** Implementasi `MaintenanceController` lengkap dengan DataTables server-side, relasi pelapor, dan sinkronisasi status otomatis dua arah.
- **2026-11-30:** Pembuatan antarmuka Blade terpadu (`index.blade.php`, `create.blade.php`, `edit.blade.php`).
- **2026-11-30:** Penulisan dokumentasi spesifikasi rekayasa teknis lengkap pada `docs/engineering/maintenance.md`.

---

# Definition of Done

- [x] CRUD tiket maintenance terpadu dengan modal in-page berfungsi stabil.
- [x] Sinkronisasi otomatis dua arah antara status maintenance dan status ketersediaan laptop (`laptops.status` & `laptops.condition`) teruji.
- [x] Filter status dan laptop interaktif pada DataTables berfungsi optimal.
- [x] Seluruh kodingan middleware dan proteksi otentikasi terdokumentasi lengkap.
- [x] Dokumen spesifikasi teknis di [docs/engineering/maintenance.md](file:///d:/KELAS%2011/CBT%20semester%201/E-lap%20PPLG/docs/engineering/maintenance.md) lengkap dan mutakhir.

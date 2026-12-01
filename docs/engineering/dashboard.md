# Objective

Memberikan ringkasan metrik inventaris laptop, ketersediaan unit, aktivitas peminjaman terbaru, indikator status Mode Ujian, dan menu transaksi cepat secara *real-time* dan terpusat bagi guru dan laboran.

**Referensi:** Kebutuhan monitoring sirkulasi unit laptop kejuruan dan visibilitas ketersediaan aset laboratorium PPLG SMK Wikrama Bogor.

# Acceptance Criteria

- [x] **Statistik Inventaris Real-time:** Menampilkan 4 kartu ringkasan metrik statistik (*KPI Cards*) yang bersumber langsung dari query agregat database:
  - **Total Laptop:** Seluruh unit laptop yang terdata di sistem (`$stats['total_laptops']`).
  - **Tersedia:** Jumlah laptop yang siap dipinjam (`status = 'tersedia'`).
  - **Dipinjam:** Akumulasi laptop yang sedang dipinjam reguler maupun yang sedang dipakai sesi ujian (`$stats['borrowed_laptops'] + $stats['exam_laptops']`).
  - **Total Siswa:** Jumlah seluruh siswa terdaftar pada sistem (`$stats['total_students']`).
- [x] **Indikator & Kontrol Mode Ujian:**
  - Menampilkan badge/tombol status Mode Ujian pada header dashboard berdasarkan status session `exam_mode`.
  - Jika aktif, sistem menampilkan tombol untuk menonaktifkan mode ujian (`POST /ujian/mode/nonaktif`) atau mengaktifkan kembali (`POST /ujian/mode/aktif`).
- [x] **Tabel Peminjaman Terbaru:** Menampilkan maksimal 5 transaksi peminjaman reguler paling baru dari tabel `loans` (diurutkan *descending* berdasarkan `borrowed_at`) dengan relasi `student` dan `laptop` via *Eager Loading*.
- [x] **Menu Transaksi Cepat (Quick Actions):**
  - Tautan langsung ke modul Peminjaman Laptop (`route('peminjaman')`).
  - Tautan langsung ke modul Pengembalian Laptop (`route('pengembalian')`).
  - Tautan "Lihat Semua" pada tabel transaksi terbaru menuju modul Riwayat Transaksi (`route('riwayat')`).
- [x] **Proteksi Autentikasi:** Halaman dashboard hanya dapat diakses oleh user yang telah terautentikasi (middleware `auth`). User yang belum login dialihkan ke halaman login.
- [x] **Widget Tanggal Otomatis:** Menampilkan tanggal hari ini secara otomatis menggunakan format bahasa Indonesia (`id-ID`).

**Out of scope:** Grafik analitik tahunan berbasis chart/canvas, ekspor PDF/Excel langsung dari dashboard (disediakan pada modul Riwayat).

# Table

Fitur dashboard mengagregasi data dari beberapa tabel utama:

- **Model Terkait:**
  - `App\Models\Laptop` (sumber data kuantitas dan status ketersediaan)
  - `App\Models\Loan` (sumber data transaksi peminjaman aktif & log terbaru)
  - `App\Models\Student` (sumber data kuantitas siswa)
  - `App\Models\ExamLoan` (sumber data sesi peminjaman ujian)
- **Relasi yang Digunakan:**
  - `Loan belongsTo Student` (`id_student` -> `students.id_student`)
  - `Loan belongsTo Laptop` (`id_laptop` -> `laptops.id_laptop`)

| Tabel Sumber | Kolom Kunci / Kondisi | Keterangan Agregasi |
|---|---|---|
| `laptops` | `status` | Dihitung per status: `tersedia`, `dipinjam`, `ujian`, `maintenance` |
| `students` | `id_student` | Dihitung total baris siswa |
| `loans` | `borrowed_at`, `status` | Query 5 data terbaru dengan status dan relasi peminjam |

# Controller & Route

**Controller:** `App\Http\Controllers\DashboardController`

| Method | URL | Route name | Middleware | Keterangan |
|---|---|---|---|---|
| **GET** | `/dashboard` | `dashboard` | `web`, `auth` | Menampilkan dashboard utama dengan metrik riil |

# Middleware & Request Pipeline

Akses ke Dashboard dikontrol ketat oleh middleware grup autentikasi web untuk melindungi ringkasan data inventaris sekolah dari akses publik tanpa izin.

### 1. Daftar Middleware Terkait

| Nama Middleware | Alias / Komponen | Fungsi & Perilaku |
|---|---|---|
| **Web Middleware Group** | `\Illuminate\Session\Middleware\StartSession`, `\Illuminate\View\Middleware\ShareErrorsFromSession` | Memulai state sesi untuk membaca kredensial user yang sedang login, me-render nama staf pada navigasi, dan membaca status sesi `exam_mode`. |
| **Authenticate** | `auth` (`Illuminate\Auth\Middleware\Authenticate`) | Memastikan hanya user dengan session login valid yang dapat melihat KPI inventaris. Tamu yang membuka `/dashboard` otomatis diarahkan ke halaman login (`/`). |
| **Role Guard (Opsional)** | `role:guru,laboran` | Memastikan hak akses terbatas bagi civitas staf pengajar dan teknisi laboratorium. |

---

### 2. Implementasi Kodingan Middleware

Penerapan middleware pada rute Dashboard (`routes/web.php`):
```php
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
});
```

Penanganan pipeline otorisasi sesi staf:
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
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu untuk mengakses Dashboard.');
        }

        // Memastikan akun yang login berstatus aktif dan memiliki peran staf
        if (!in_array(Auth::user()->role, ['guru', 'laboran'])) {
            Auth::logout();
            return redirect()->route('login')->with('error', 'Akses dashboard ditolak.');
        }

        return $next($request);
    }
}
```

---

# View (Blade)

**File:** `resources/views/dashboard.blade.php` (mewarisi `resources/views/layout/app.blade.php`)

Komponen Tampilan:
- **Header:** Judul modul, subjudul deskriptif, tombol/indikator Mode Ujian, dan widget tanggal dinamis `#current-date`.
- **Alert Banner:** Flash message notifikasi sukses (`session('success')`).
- **Cards Grid Stat (4 KPI Cards):**
  - Card Total Laptop (Biru)
  - Card Laptop Tersedia (Hijau)
  - Card Laptop Dipinjam (Kuning)
  - Card Total Siswa (Ungu)
- **Section Menu Transaksi Cepat:** Card tombol shortcut berwarna menuju modul Peminjaman dan Pengembalian.
- **Section Peminjaman Terbaru:** Tabel 5 transaksi peminjaman teranyar dengan kolom Siswa, Kode Laptop, Waktu, dan Badge Status (`Dipinjam` / `Dikembalikan`), dilengkapi tautan "Lihat Semua".

# Flow

1. Pengguna membuka URL `/dashboard` (setelah lolos autentikasi login).
2. Request diarahkan ke `DashboardController@index`.
3. Controller menjalankan query agregasi metrik secara efisien:
   - `Laptop::count()`
   - `Laptop::where('status', 'tersedia')->count()`
   - `Laptop::where('status', 'dipinjam')->count()`
   - `Laptop::where('status', 'ujian')->count()`
   - `Laptop::where('status', 'maintenance')->count()`
   - `Student::count()`
4. Controller memuat 5 data transaksi terakhir dari tabel `loans` menggunakan *Eager Loading* `with(['student', 'laptop'])` untuk mencegah masalah performa *N+1 Query*.
5. Variabel `$stats` dan `$latestLoans` dikirim ke view `resources/views/dashboard.blade.php`.
6. Blade me-render seluruh angka statistik dan baris tabel transaksi secara dinamis.

# Example Code

### `app/Http/Controllers/DashboardController.php`
```php
namespace App\Http\Controllers;

use App\Models\Laptop;
use App\Models\Loan;
use App\Models\Student;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_laptops'       => Laptop::count(),
            'available_laptops'   => Laptop::where('status', 'tersedia')->count(),
            'borrowed_laptops'    => Laptop::where('status', 'dipinjam')->count(),
            'exam_laptops'        => Laptop::where('status', 'ujian')->count(),
            'maintenance_laptops' => Laptop::where('status', 'maintenance')->count(),
            'total_students'      => Student::count(),
        ];

        $latestLoans = Loan::with(['student', 'laptop'])
            ->latest('borrowed_at')
            ->limit(5)
            ->get();

        return view('dashboard', compact('stats', 'latestLoans'));
    }
}
```

### `resources/views/dashboard.blade.php` (Snippet Binding Data)
```blade
<!-- Metrik Total Laptop -->
<span class="fs-2 fw-bold text-dark">{{ $stats['total_laptops'] }}</span>

<!-- Metrik Tersedia -->
<span class="fs-2 fw-bold text-success">{{ $stats['available_laptops'] }}</span>

<!-- Metrik Dipinjam (Reguler + Ujian) -->
<span class="fs-2 fw-bold text-warning">{{ $stats['borrowed_laptops'] + $stats['exam_laptops'] }}</span>

<!-- Metrik Total Siswa -->
<span class="fs-2 fw-bold text-primary">{{ $stats['total_students'] }}</span>

<!-- Tabel 5 Transaksi Terbaru -->
@forelse ($latestLoans as $loan)
    <tr>
        <td class="fw-semibold">{{ $loan->student?->name ?? '-' }}</td>
        <td class="fw-bold text-primary">{{ $loan->laptop?->serial_number ?? '-' }}</td>
        <td class="text-muted small">{{ $loan->borrowed_at?->diffForHumans() ?? '-' }}</td>
        <td class="text-end">
            <span class="badge {{ $loan->status === 'dikembalikan' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' }} fw-bold">
                {{ ucfirst($loan->status) }}
            </span>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="4" class="text-center text-muted py-3">Belum ada transaksi peminjaman.</td>
    </tr>
@endforelse
```

# Edge Cases

- **Database Kosong (Fresh Install):** Seluruh counter bernilai `0` tanpa menimbulkan error, dan tabel transaksi peminjaman terbaru menampilkan *empty state* yang informatif (*"Belum ada transaksi peminjaman."*).
- **Data Siswa atau Laptop Terhapus:** Penulisan menggunakan nullsafe operator (`$loan->student?->name ?? '-'`) mencegah error fatal PHP (*Attempt to read property on null*).
- **Mode Ujian Sedang Berlangsung:** Laptop yang sedang dipakai ujian otomatis terhitung ke kategori peminjaman aktif sehingga staf tidak bingung mencari unit yang hilang dari status `tersedia`.

# Testing

- [x] Counter total laptop, laptop tersedia, dipinjam, dan total siswa akurat sesuai isi database.
- [x] Angka laptop dipinjam otomatis bertambah saat transaksi peminjaman (reguler maupun ujian) dibuat.
- [x] Angka laptop tersedia otomatis bertambah saat pengembalian diproses.
- [x] Tabel peminjaman terbaru hanya menampilkan maksimal 5 record teranyar urut waktu.
- [x] Tautan cepat Peminjaman, Pengembalian, dan Riwayat berfungsi membuka rute yang tepat.
- [x] Pengguna yang belum login dicekal dan dialihkan ke form login.

# Deployment

- [x] Pastikan tabel `laptops`, `loans`, `students`, dan `exam_loans` sudah termigrasi.
- [x] Pastikan controller `DashboardController` aktif dan rute `/dashboard` terdaftar.
- [x] Bersihkan cache rute dan tampilan: `php artisan route:clear && php artisan view:clear`.

# Changelog & Catatan

- **2026-09-28:** Desain awal antarmuka Dashboard Blade dibuat dengan data mockup statis.
- **2026-11-22:** Implementasi `DashboardController` untuk menyajikan data riil dari database.
- **2026-11-22:** Integrasi binding variabel `$stats` dan `$latestLoans` ke dalam view Blade.
- **2026-11-22:** Penambahan tombol aktivasi/deaktivasi Mode Ujian pada header dashboard.
- **2026-11-25:** Dokumentasi teknis diperbarui secara menyeluruh di `docs/engineering/dashboard.md`.

# Definition of Done

- [x] Tidak ada angka atau data transaksi yang di-hardcode.
- [x] Seluruh counter terhubung ke query database yang efisien.
- [x] Eager loading terpasang untuk mencegah N+1 query.
- [x] Dokumen spesifikasi teknis di [docs/engineering/dashboard.md](file:///d:/KELAS%2011/CBT%20semester%201/E-lap%20PPLG/docs/engineering/dashboard.md) diperbarui.

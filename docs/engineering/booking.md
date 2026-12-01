# Objective

Memfasilitasi layanan pemesanan / reservasi terencana (*booking*) unit laptop laboratorium bagi siswa dan guru sebelum hari pemakaian, menyediakan formulir pengajuan mandiri berbasis web tanpa kewajiban login awal, menerapkan sistem persetujuan (*approval / ACC*) oleh guru atau laboran, mencegah bentrok jadwal penggunaan unit pada tanggal yang sama, serta mengintegrasikan data reservasi yang disetujui secara otomatis ke loket peminjaman sirkulasi (reguler maupun mode ujian) dan menyinkronkan status pengembalian.

**Referensi:** Kebutuhan penjadwalan perangkat laboratorium di SMK Wikrama Bogor untuk keperluan presentasi proyek, uji sertifikasi, kegiatan belajar mandiri, dan penugasan kejuruan PPLG.

---

# Acceptance Criteria

### A. Pengajuan Booking Publik (Murid & Guru)
- [x] **Akses Publik Tanpa Login:** Formulir booking dapat diakses secara publik pada rute `/booking` oleh siswa maupun guru. Jika pengguna telah login, data akun terisi otomatis.
- [x] **Lookup NIS Siswa Otomatis:** Saat siswa mengetik NIS pada formulir, sistem melakukan pencarian via AJAX (`/booking/siswa/{nis}`) untuk mengisi nama, kelas/rombel, dan kompetensi keahlian/jurusan secara otomatis.
- [x] **Pilihan Peran Peminjam:** Mendukung tipe peminjam `murid` (wajib mencantumkan NIS, nama, rayon, rombel) dan `guru` (nama pendidik/pengajar).
- [x] **Input Metadata Reservasi:** Mencatat keperluan penggunaan (`purpose`), ruangan/lab tempat laptop digunakan (`room`), tanggal peminjaman (`booking_date`), jam mulai (`start_time`), dan jam selesai (`end_time`).
- [x] **Validasi Jadwal Pemakaian:**
  - `booking_date` wajib tanggal hari ini atau masa depan (`after_or_equal:today`).
  - `end_time` wajib lebih akhir dari `start_time` (`after:start_time`).
- [x] **Aturan Khusus Peminjaman Massal (Aturan H-1):**
  - Jika meminjam **lebih dari 1 unit laptop (`count > 1`)**, pengajuan wajib dilakukan minimal **H-1 sebelum hari H** (tidak boleh diajukan mendadak pada hari pemakaian).
  - Peminjaman pada hari H hanya diizinkan maksimal 1 unit laptop.
- [x] **Katalog & Filter Unit Laptop:**
  - Hanya menampilkan laptop yang kondisinya bukan rusak (`condition != 'rusak'`).
  - Menampilkan badge indikator jika laptop sudah memiliki jadwal booking aktif lain.
- [x] **Pencegahan Bentrok Tanggal (Conflict Detection):** Sistem menolak pengajuan jika salah satu laptop yang dipilih sudah disetujui (`disetujui`) atau sedang dipinjam (`dipinjam`) pada tanggal yang sama oleh peminjam lain.
- [x] **Klausul Persetujuan SOP Laboratorium:** Peminjam wajib mencentang persetujuan Standard Operating Procedure (SOP) Laboratorium PPLG (`sop_agreed = true`).
- [x] **Halaman Konfirmasi & Cek Status Mandiri:**
  - Setelah berhasil submit, peminjam diarahkan ke halaman sukses (`/booking/sukses`).
  - Siswa/guru dapat memantau status persetujuan kapan saja via rute `/booking/cek-status` menggunakan kata kunci NIS atau nama lengkap.

### B. Manajemen & Persetujuan (ACC) Petugas / Guru
- [x] **Portal Manajemen Khusus Petugas:** Halaman `/persetujuan-booking` hanya dapat diakses oleh user yang telah terautentikasi (guru / laboran).
- [x] **Tab Filter Status Komprehensif:** Menyaring daftar pengajuan berdasarkan status: `Semua`, `Menunggu ACC`, `Disetujui`, `Sedang Dipinjam`, `Sudah Kembali`, dan `Ditolak`, dilengkapi counter agregat data real-time.
- [x] **Aksi Persetujuan (ACC / Approve):**
  - Petugas dapat menyetujui pengajuan berstatus `'menunggu'`.
  - Sistem melakukan validasi ulang bentrok tanggal untuk mencegah persetujuan ganda pada unit yang sama.
  - Petugas dapat menyertakan instruksi/catatan pengambilan (`pickup_note`) yang otomatis tampil pada status tracking peminjam.
  - Status berubah menjadi `'disetujui'`, merekam `approved_by` dan `approved_at = now()`.
- [x] **Aksi Penolakan (Reject):** Petugas dapat menolak pengajuan dengan mencantumkan alasan penolakan (`rejection_reason`). Status berubah menjadi `'ditolak'`.

### C. Integrasi Pengambilan & Pengembalian di Sirkulasi
- [x] **Deteksi Booking di Loket Reguler (`/peminjaman`):**
  - Saat NIS siswa dipindai via QR scanner atau di-lookup, sistem mendeteksi apakah siswa memiliki booking berstatus `'disetujui'`.
  - Jika ada, form mengunci pilihan unit sesuai laptop yang di-booking dan menghubungkan transaksi ke `reservation_id`.
- [x] **Pemberian Unit & Transisi Status:**
  - Saat laptop diserahkan di loket peminjaman, status reservasi berubah menjadi `'dipinjam'`.
- [x] **Sinkronisasi Pengembalian Otomatis:**
  - Saat seluruh laptop terkait reservasi tersebut dikembalikan melalui loket pengembalian reguler atau ujian, method `syncReturnStatus()` otomatis mengubah status reservasi menjadi `'dikembalikan'` / `'selesai'` dan merekam `returned_at` serta `returned_by_teacher_id`.

**Out of scope:** Pembayaran sewa unit (layanan inventaris sekolah gratis untuk kebutuhan pembelajaran).

---

# Table

### 1. Tabel Header: `reservations`

- **Table name:** `reservations`
- **Model:** `App\Models\Reservation`
- **Migrations:**
  - `2026_11_28_045830_create_reservations_and_reservation_laptops_tables.php` (Skema awal)
  - `2026_11_28_051430_add_handover_fields_to_reservations_table.php` (Field serah terima fisik)
  - `2026_11_28_090000_add_return_and_pickup_fields_to_reservations_and_exam_loans.php` (Field catatan penyerahan & pengembalian)
  - `2026_11_28_093656_add_reservation_id_to_loans_table.php` (Foreign key penghubung ke loans & exam_laptops)
- **Relasi Eloquent:**
  - `Reservation belongsTo Student` (`id_student` -> `students.id_student`)
  - `Reservation belongsTo User` (`id_user` -> `users.id_user`)
  - `Reservation belongsTo User (approver)` (`approved_by` -> `users.id_user`)
  - `Reservation belongsTo Teacher (handoverTeacher)` (`handover_by_teacher_id` -> `teachers.id_teacher`)
  - `Reservation belongsTo Teacher (returnTeacher)` (`returned_by_teacher_id` -> `teachers.id_teacher`)
  - `Reservation hasMany ReservationLaptop` (`id_reservation` -> `reservation_laptops.id_reservation`)
  - `Reservation hasMany Loan` (`id_reservation` -> `loans.reservation_id`)
  - `Reservation hasMany ExamLaptop` (`id_reservation` -> `exam_laptops.reservation_id`)

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id_reservation` | bigint (PK) | No | auto increment | ID unik reservasi |
| `borrower_type` | varchar(20) | No | 'murid' | Tipe peminjam: `'murid'` / `'guru'` |
| `id_student` | bigint (FK) | Yes | null | Relasi ke `students.id_student` (jika murid terdaftar) |
| `id_user` | bigint (FK) | Yes | null | Relasi ke `users.id_user` (jika diajukan guru login) |
| `nis` | varchar(20) | Yes | null | Nomor Induk Siswa |
| `name` | varchar(100) | No | - | Nama lengkap peminjam |
| `rayon` | varchar(50) | Yes | null | Rayon bimbingan siswa |
| `rombel` | varchar(50) | Yes | null | Rombongan belajar / kelas |
| `purpose` | varchar(255) | No | - | Tujuan/alasan peminjaman laptop |
| `room` | varchar(100) | Yes | null | Ruangan / laboratorium lokasi penggunaan |
| `booking_date` | date | No | - | Tanggal laptop akan digunakan |
| `start_time` | time | No | - | Jam mulai peminjaman |
| `end_time` | time | No | - | Jam selesai peminjaman |
| `status` | varchar(30) | No | 'menunggu' | Status: `menunggu`, `disetujui`, `dipinjam`, `dikembalikan`, `ditolak`, `selesai`, `dibatalkan` |
| `approved_by` | bigint (FK) | Yes | null | ID user staf/laboran yang menyetujui / menolak |
| `approved_at` | datetime | Yes | null | Waktu saat pengajuan disetujui / ditolak |
| `pickup_note` | text | Yes | null | Catatan instruksi pengambilan dari laboran |
| `rejection_reason` | text | Yes | null | Alasan penolakan pengajuan |
| `handover_by_teacher_id` | bigint (FK) | Yes | null | Guru yang menyerahkan unit fisik di lab |
| `handed_over_at` | datetime | Yes | null | Waktu laptop fisik diserahkan |
| `returned_by_teacher_id` | bigint (FK) | Yes | null | Guru yang menerima pengembalian laptop |
| `returned_at` | datetime | Yes | null | Waktu saat seluruh laptop dikembalikan |
| `sop_agreed` | boolean | No | true | Bukti persetujuan terhadap SOP lab |

---

### 2. Tabel Detail Unit: `reservation_laptops`

- **Table name:** `reservation_laptops`
- **Model:** `App\Models\ReservationLaptop`
- **Migration:** `2026_11_28_045830_create_reservations_and_reservation_laptops_tables.php`
- **Relasi Eloquent:**
  - `ReservationLaptop belongsTo Reservation` (`id_reservation` -> `reservations.id_reservation`)
  - `ReservationLaptop belongsTo Laptop` (`id_laptop` -> `laptops.id_laptop`)

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id_reservation_laptop` | bigint (PK) | No | auto increment | ID unik item reservasi laptop |
| `id_reservation` | bigint (FK) | No | - | Relasi ke header `reservations` (cascade delete) |
| `id_laptop` | bigint (FK) | No | - | Relasi ke master `laptops` (cascade delete) |

---

### 3. Tabel Penghubung Transaksi Terdampak

- **`loans.reservation_id` (bigint nullable):** Menyimpan relasi booking saat peminjaman reguler diambil di loket.
- **`exam_laptops.reservation_id` (bigint nullable):** Menyimpan relasi booking saat unit diambil untuk sesi ujian.

---

# Controller & Route

**Controller:** `App\Http\Controllers\ReservationController`

| Method | URL | Route Name | Middleware | Keterangan |
|---|---|---|---|---|
| **GET** | `/booking` | `booking.create` | `web` (Publik) | Form pengajuan booking mandiri publik |
| **POST** | `/booking` | `booking.store` | `web` (Publik) | Submit pengajuan booking baru |
| **GET** | `/booking/sukses` | `booking.sukses` | `web` (Publik) | Halaman konfirmasi setelah booking diajukan |
| **GET** | `/booking/cek-status` | `booking.status` | `web` (Publik) | Cek status persetujuan via NIS / Nama |
| **GET** | `/booking/siswa/{nis}` | `booking.student.lookup` | `web` (Publik) | Endpoint AJAX pencarian profil siswa via NIS |
| **GET** | `/persetujuan-booking` | `booking.admin.index` | `web`, `auth` | Portal manajemen persetujuan booking bagi guru/lab |
| **POST** | `/persetujuan-booking/{id}/approve` | `booking.admin.approve` | `web`, `auth` | Eksekusi ACC / persetujuan pengajuan booking |
| **POST** | `/persetujuan-booking/{id}/reject` | `booking.admin.reject` | `web`, `auth` | Eksekusi penolakan pengajuan booking |

### Aturan Validasi Input:

1. **Submit Pengajuan Booking (`ReservationController@store`):**
   ```php
   $validated = $request->validate([
       'borrower_type' => ['nullable', 'string', 'in:murid,guru'],
       'name'          => ['required', 'string', 'max:100'],
       'nis'           => ['nullable', 'string', 'max:20'],
       'rayon'         => ['nullable', 'string', 'max:50'],
       'rombel'        => ['nullable', 'string', 'max:50'],
       'purpose'       => ['required', 'string', 'max:255'],
       'room'          => ['required', 'string', 'max:100'],
       'booking_date'  => ['required', 'date', 'after_or_equal:today'],
       'start_time'    => ['required', 'date_format:H:i'],
       'end_time'      => ['required', 'date_format:H:i', 'after:start_time'],
       'laptop_ids'    => ['required', 'array', 'min:1'],
       'laptop_ids.*'  => ['required', 'integer', 'exists:laptops,id_laptop', 'distinct'],
       'sop_agreed'    => ['required', 'accepted'],
   ]);
   ```

2. **Aturan Bisnis H-1 untuk Multi-Laptop (`count > 1`):**
   ```php
   if (count($validated['laptop_ids']) > 1 && Carbon::parse($validated['booking_date'])->isSameDay(Carbon::today())) {
       throw ValidationException::withMessages([
           'booking_date' => 'Peminjaman banyak laptop (> 1 unit) wajib diajukan minimal H-1 sebelum hari pemakaian.',
       ]);
   }
   ```

3. **Persetujuan Petugas (`ReservationController@approve`):**
   ```php
   $validated = $request->validate([
       'pickup_note' => ['nullable', 'string', 'max:1000'],
   ]);
   ```

4. **Penolakan Petugas (`ReservationController@reject`):**
   ```php
   $validated = $request->validate([
       'rejection_reason' => ['required', 'string', 'max:255'],
   ]);
   ```

---

# Middleware & Request Pipeline

Modul Booking mengimplementasikan pemisahan hak akses antara area publik (peminjam siswa/guru) dan area operasional terproteksi (persetujuan oleh laboran/guru), serta rangkaian inspeksi aturan bisnis pada siklus reservasi.

### 1. Daftar Middleware Terkait

| Nama Middleware | Alias / Handler | Lokasi Berkas | Tujuan & Cakupan |
|---|---|---|---|
| **Web Group** | `\Illuminate\Cookie\Middleware\EncryptCookies`, `\Illuminate\Session\Middleware\StartSession`, `\Illuminate\View\Middleware\ShareErrorsFromSession`, `\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken` | Kernel / `bootstrap/app.php` | Mengelola enkripsi cookie, session state untuk flash messages notifikasi, error bag formulir, serta perlindungan token CSRF pada form booking publik (`@csrf`). |
| **Authenticate** | `auth` (`Illuminate\Auth\Middleware\Authenticate`) | Vendor Laravel / Kernel | Membatasi rute `/persetujuan-booking` dan endpoint eksekusi approval/rejection agar hanya dapat diakses staf yang telah login. Tamu yang belum login otomatis dialihkan (*redirect*) ke rute `/` (login). |
| **EnsureBookingH1 (Business Rule)** | Inline Controller & Form Request / Dedicated Middleware | `app/Http/Controllers/ReservationController.php` (dapat diekstrak ke `app/Http/Middleware/EnsureBookingH1.php`) | Memeriksa kuota dan tenggat waktu peminjaman massal: jika jumlah unit laptop yang diajukan lebih dari 1 unit (`count > 1`), pengajuan wajib dilakukan minimal H-1 sebelum tanggal pemakaian. Pengajuan pada hari H dibatasi maksimal 1 unit. |
| **CheckBookingConflict (Business Rule)** | Atomic Pre-check | `app/Http/Controllers/ReservationController.php` | Memverifikasi ketersediaan jadwal laptop pada tanggal yang dipilih (`booking_date`). Mencegah double-booking terhadap unit laptop yang status reservasinya sudah `'disetujui'` atau sedang `'dipinjam'`. |
| **ValidateSOPAgreement (Business Rule)** | Form Request / Rule Check | `app/Http/Controllers/ReservationController.php` | Memastikan peminjam mencentang persetujuan Standard Operating Procedure (`sop_agreed = accepted`). |

---

### 2. Implementasi Kodingan Middleware

#### A. Kodingan Proteksi Autentikasi Staf (`Authenticate`)
Rute pengelolaan persetujuan booking dibungkus dalam middleware `auth`:
```php
// routes/web.php
Route::middleware('auth')->group(function () {
    Route::get('/persetujuan-booking', [ReservationController::class, 'index'])->name('booking.admin.index');
    Route::post('/persetujuan-booking/{id}/approve', [ReservationController::class, 'approve'])->name('booking.admin.approve');
    Route::post('/persetujuan-booking/{id}/reject', [ReservationController::class, 'reject'])->name('booking.admin.reject');
});
```

Penanganan internal redirect saat unauthenticated (Laravel Framework / Bootstrap):
```php
namespace Illuminate\Auth\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class Authenticate
{
    public function handle(Request $request, Closure $next, ...$guards)
    {
        if (Auth::guard($guards)->guest()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }
            return redirect()->guest(route('login'));
        }

        return $next($request);
    }
}
```

#### B. Kodingan Middleware Aturan H-1 (`EnsureBookingH1`)
Berikut implementasi kodingan middleware untuk menyaring reservasi massal sebelum masuk ke controller:
```php
namespace App\Http\Middleware;

use Closure;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class EnsureBookingH1
{
    /**
     * Handle an incoming request.
     * Aturan: Jika laptop > 1 unit, booking_date wajib minimal H-1 dari hari ini.
     */
    public function handle(Request $request, Closure $next)
    {
        $laptopIds = $request->input('laptop_ids', []);
        $bookingDateInput = $request->input('booking_date');

        if (is_array($laptopIds) && count($laptopIds) > 1 && $bookingDateInput) {
            $bookingDate = Carbon::parse($bookingDateInput)->startOfDay();
            $today = Carbon::today();

            if ($bookingDate->isSameDay($today)) {
                throw ValidationException::withMessages([
                    'booking_date' => 'Peminjaman banyak laptop (> 1 unit) wajib diajukan minimal H-1 sebelum hari pemakaian. Jika butuh hari ini, peminjaman hanya diperbolehkan maksimal 1 laptop atau koordinasikan langsung dengan laboran.',
                ]);
            }
        }

        return $next($request);
    }
}
```

#### C. Kodingan Middleware Pencegahan Bentrok Jadwal Unit (`CheckBookingConflict`)
Berikut implementasi kodingan middleware untuk mengecek tabrakan tanggal terhadap unit yang sudah disetujui:
```php
namespace App\Http\Middleware;

use Closure;
use Carbon\Carbon;
use App\Models\ReservationLaptop;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CheckBookingConflict
{
    /**
     * Handle an incoming request.
     * Mencegah pemesanan unit laptop yang sudah di-ACC/dipinjam pada tanggal yang sama.
     */
    public function handle(Request $request, Closure $next)
    {
        $laptopIds = $request->input('laptop_ids', []);
        $bookingDate = $request->input('booking_date');

        if (!empty($laptopIds) && !empty($bookingDate)) {
            $conflicting = ReservationLaptop::whereIn('id_laptop', (array) $laptopIds)
                ->whereHas('reservation', function ($query) use ($bookingDate) {
                    $query->where('booking_date', $bookingDate)
                          ->whereIn('status', ['disetujui', 'dipinjam']);
                })
                ->with(['laptop', 'reservation'])
                ->first();

            if ($conflicting) {
                $laptopName = $conflicting->laptop?->serial_number . ' (' . $conflicting->laptop?->name . ')';
                $bookedBy = $conflicting->reservation?->name;
                $dateFormatted = Carbon::parse($bookingDate)->translatedFormat('d F Y');

                throw ValidationException::withMessages([
                    'laptop_ids' => "Unit laptop {$laptopName} sudah disetujui atau sedang dipinjam oleh {$bookedBy} pada tanggal {$dateFormatted}. Silakan pilih unit laptop lain.",
                ]);
            }
        }

        return $next($request);
    }
}
```

---

# View (Blade)

1. **`resources/views/booking/create.blade.php` (Publik):**
   - Header aplikasi dengan tombol navigasi *"Cek Status Booking"* dan tautan portal login petugas.
   - Pilihan tab identitas peran: Siswa atau Guru.
   - Kolom pencarian otomatis NIS dengan respon data siswa via AJAX.
   - Grid pemilihan unit laptop interaktif (`.laptop-card`) dengan filter live search, badge ketersediaan, dan peringatan unit nonaktif.
   - Card pedoman SOP Laboratorium PPLG dan checkbox wajib persetujuan.
2. **`resources/views/booking/success.blade.php` (Publik):**
   - Halaman ucapan sukses pemesanan dengan ikon ilustrasi, informasi alur selanjutnya, dan tombol langsung ke pengecekan status.
3. **`resources/views/booking/check.blade.php` (Publik):**
   - Kotak pencarian status berbasis NIS siswa atau Nama peminjam.
   - Hasil pencarian menampilkan kartu status pengajuan:
     - Badge warna status (`Menunggu`, `Disetujui`, `Dipinjam`, `Selesai`, `Ditolak`).
     - Detail unit laptop yang dipesan (Nomor seri & spesifikasi).
     - Kotak instruksi pengambilan (`pickup_note`) dari laboran jika sudah di-ACC.
     - Alasan penolakan jika status ditolak.
4. **`resources/views/booking/admin_index.blade.php` (Petugas):**
   - Dashboard tab filter status pemesanan lengkap dengan badge jumlah counter.
   - Tabel responsif menampilkan Nama Peminjam, Identitas (NIS/Kelas/Rayon), Jadwal Pemakaian, Ruangan, Tujuan, dan Daftar Laptop.
   - Modal Konfirmasi ACC dengan opsi pengisian instruksi pengambilan kustom.
   - Modal Penolakan dengan kewajiban mengisi alasan pembatalan.

---

# Flow

```
                      [Peminjam Buka /booking]
                                 │
                   (Isi Identitas Siswa / Guru)
                   - Input NIS ──► AJAX Lookup Data Siswa
                   - Isi Keperluan, Ruangan, Tanggal, & Jam
                                 │
                                 ▼
                   [Pilih Unit Laptop Tersedia]
                                 │
                   (Validasi Logika Bisnis)
                   ├── Booking > 1 Unit pada Hari H? ──► Ditolak (Wajib H-1)
                   ├── Unit sudah di-ACC orang lain di tanggal tsb? ──► Ditolak
                   └── Centang Persetujuan SOP Lab
                                 │
                                 ▼
                     [POST ke /booking (Store)]
                     - Simpan ke `reservations` (status = 'menunggu')
                     - Simpan rincian unit ke `reservation_laptops`
                                 │
                                 ▼
                     [Redirect ke /booking/sukses]
                                 │
               ┌─────────────────┴─────────────────┐
               ▼                                   ▼
[Peminjam Cek Status: /booking/cek-status]  [Petugas Login: /persetujuan-booking]
- Cari via NIS / Nama                        - Verifikasi pengajuan
- Pantau status Menunggu/ACC                 ├── Klik Tolak ──► status = 'ditolak'
                                             └── Klik ACC ──► status = 'disetujui'
                                                              (Beri Catatan Pickup)
                                                   │
                                                   ▼
                                     [Hari H: Pengambilan di Loket]
                                     - Scan NIS di /peminjaman
                                     - Sistem auto-detect reservation_id
                                     - Status reservasi ➔ 'dipinjam'
                                     - Laptop status ➔ 'dipinjam'
                                                   │
                                                   ▼
                                     [Selesai Pemakaian: Pengembalian]
                                     - Petugas proses pengembalian laptop
                                     - Trigger syncReturnStatus()
                                     - Status reservasi ➔ 'selesai'
```

---

# Example Code

### 1. Eksekusi Pengajuan Booking (`ReservationController@store`):

```php
DB::transaction(function () use ($validated, $borrowerType, $userId, $studentId) {
    $reservation = Reservation::create([
        'borrower_type' => $borrowerType,
        'id_student'    => $studentId,
        'id_user'       => $userId,
        'nis'           => $borrowerType === 'murid' ? ($validated['nis'] ?? null) : null,
        'name'          => $validated['name'],
        'rayon'         => $borrowerType === 'murid' ? ($validated['rayon'] ?? null) : null,
        'rombel'        => $borrowerType === 'murid' ? ($validated['rombel'] ?? null) : null,
        'purpose'       => $validated['purpose'],
        'room'          => $validated['room'],
        'booking_date'  => $validated['booking_date'],
        'start_time'    => $validated['start_time'],
        'end_time'      => $validated['end_time'],
        'status'        => 'menunggu',
        'sop_agreed'    => true,
    ]);

    foreach ($validated['laptop_ids'] as $laptopId) {
        ReservationLaptop::create([
            'id_reservation' => $reservation->id_reservation,
            'id_laptop'      => $laptopId,
        ]);
    }
});
```

### 2. Sinkronisasi Pengembalian Otomatis (`Reservation::syncReturnStatus`):

```php
public function syncReturnStatus(int $returnedByTeacherId): void
{
    // Jika masih ada pinjaman aktif pada sesi reguler atau ujian, jangan selesaikan reservasi
    if ($this->loans()->where('status', 'dipinjam')->exists()
        || $this->examLaptops()->where('returned', false)->exists()) {
        return;
    }

    $this->update([
        'status'                 => 'dikembalikan',
        'returned_by_teacher_id' => $returnedByTeacherId,
        'returned_at'            => now(),
    ]);
}
```

---

# Edge Cases & Penanganan

1. **Pengajuan Banyak Unit di Hari H:**
   - *Masalah:* Peminjam meminjam 10 unit laptop mendadak di pagi hari pemakaian tanpa koordinasi kesiapan teknisi laboratorium.
   - *Solusi:* Validasi aturan bisnis menolak jika `count(laptop_ids) > 1` dan `booking_date` sama dengan hari ini, mengharuskan pengajuan minimal H-1 atau hanya boleh 1 unit.
2. **Tabrakan Jadwal Reservasi:**
   - *Masalah:* Dua orang mengajukan unit laptop yang sama pada tanggal yang identik.
   - *Solusi:* Pengecekan relasi `whereHas('reservation')` pada status `disetujui` atau `dipinjam` menggagalkan submit form dan memberikan pesan spesifik nama unit yang bentrok.
3. **Pengambilan Laptop oleh Siswa Lain:**
   - *Masalah:* Siswa B mencoba mengambil unit yang di-booking Siswa A.
   - *Solusi:* Loket sirkulasi memvalidasi kecocokan NIS siswa pada kartu QR scanner dengan `reservation.nis`. Jika tidak cocok, unit tidak dapat diserahkan atas nama reservasi tersebut.
4. **Pembatalan / Penolakan Setelah di-ACC:**
   - *Masalah:* Terjadi perubahan jadwal kelas atau kerusakan unit sebelum hari H.
   - *Solusi:* Petugas dapat membatalkan atau menolak reservasi dengan catatan tertulis yang transparan terbaca di tracking peminjam.

---

# Testing Checklist

- [x] Formulir `/booking` dapat diakses dan disubmit tanpa login.
- [x] AJAX lookup NIS `/booking/siswa/{nis}` mengembalikan data nama, rombel, dan jurusan siswa dengan benar.
- [x] Pengajuan lebih dari 1 laptop pada hari yang sama ditolak oleh validasi aturan H-1.
- [x] Pengajuan laptop yang telah disetujui untuk peminjam lain di tanggal yang sama ditolak otomatis.
- [x] Form menolak jika checkbox SOP belum dicentang (`accepted`).
- [x] Petugas dapat memfilter daftar pengajuan berdasarkan status di `/persetujuan-booking`.
- [x] Petugas berhasil menyetujui pengajuan (ACC) dengan instruksi catatan pengambilan.
- [x] Petugas berhasil menolak pengajuan dengan mencantumkan alasan penolakan.
- [x] Pencarian status di `/booking/cek-status` menampilkan status ter-update dan instruksi pengambilan.
- [x] Loket peminjaman reguler berhasil mengenali `reservation_id` saat scan siswa berhak.
- [x] Status reservasi otomatis berubah menjadi `'dikembalikan'` setelah seluruh unit dikembalikan di loket sirkulasi.

---

# Deployment

1. Pastikan migrasi tabel reservasi telah dijalankan:
   ```bash
   php artisan migrate
   ```
2. Pastikan rute publik dan terproteksi telah terdaftar di `routes/web.php`.
3. Bersihkan cache:
   ```bash
   php artisan route:clear && php artisan view:clear
   ```

---

# Changelog & Catatan

- **2026-11-28:** Pembuatan skema tabel `reservations` dan `reservation_laptops`.
- **2026-11-28:** Penambahan kolom serah terima fisik (`handover_by_teacher_id`, `returned_by_teacher_id`).
- **2026-11-28:** Pembuatan formulir publik booking mandiri, sistem cek status, dan dashboard verifikasi ACC petugas.
- **2026-11-28:** Integrasi keterkaitan `reservation_id` pada transaksi `loans` reguler dan `exam_laptops` ujian.
- **2026-11-28:** Dokumentasi teknis komprehensif disusun pada `docs/engineering/booking.md`.

---

# Definition of Done

- [x] Pengajuan booking publik mandiri berfungsi dan teruji.
- [x] Validasi bentrok tanggal dan aturan peminjaman massal H-1 berjalan konsisten.
- [x] Alur persetujuan (ACC / Reject) oleh guru/laboran terintegrasi dengan database.
- [x] Keterkaitan loket sirkulasi peminjaman dan sinkronisasi status pengembalian bekerja otomatis.
- [x] Dokumen spesifikasi teknis di [docs/engineering/booking.md](file:///d:/KELAS%2011/CBT%20semester%201/E-lap%20PPLG/docs/engineering/booking.md) lengkap dan mutakhir.

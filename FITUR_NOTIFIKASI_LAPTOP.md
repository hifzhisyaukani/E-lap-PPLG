# SPESIFIKASI FITUR: PENGINGAT PENGEMBALIAN OTOMATIS PADA LAPTOP SISWA (DEVICE CLIENT AGENT)

Dokumen ini menjelaskan rancangan arsitektur, basis data, dan implementasi teknis untuk fitur **Notifikasi Peringatan Otomatis pada Laptop Fisik Siswa (10 Menit Sebelum Batas Waktu Pengembalian)** pada aplikasi **E-lap PPLG**.

---

## 1. Latar Belakang & Objective

### 1.1 Masalah Nyata di Sekolah
Pada operasional laboratorium komputer/PPLG, batas peminjaman laptop harian biasanya ditentukan pada jam tertentu (misalnya pukul 15:00 WIB sebelum jam pulang sekolah). Namun, sering terjadi kendala:
- Siswa asyik praktik/ngoding sehingga lupa melihat jam.
- Pengembalian menumpuk lewat dari jam batas dan menyulitkan laboran yang harus menutup lab tepat waktu.
- Pihak lab tidak memiliki media langsung untuk "mengetuk" atau menegur siswa saat laptop sedang dipakai di ruang kelas lain.

### 1.2 Solusi (Objective)
Membangun integrasi antara **Web Server E-lap PPLG (Laravel)** dengan **Sistem Operasi pada Laptop yang Dipinjam (Windows Client Agent)**:
- Laptop lab secara periodik melakukan pengecekan status ke server.
- Tepat **10 menit sebelum jam 15:00 (pada pukul 14:50)**, layar laptop peminjam akan otomatis memunculkan **Windows Toast Notification (Pop-up resmi OS Windows)** berisi peringatan agar siswa segera merapikan pekerjaan dan mengembalikan laptop ke lab.

---

## 2. Cara Kerja Sistem (System Architecture)

Alur komunikasi menggunakan metode **Lightweight HTTP Polling**:

```
 ┌──────────────────────────────────────────────────────────────┐
 │                  LAPTOP FISIK SISWA (CLIENT)                 │
 │  - Berjalan di background saat Windows menyala               │
 │  - Membaca Serial Number laptop (misal: "L-PPLG-012")        │
 │  - Setiap 60 detik mengirim request via WiFi lokal           │
 └──────────────────────────────┬───────────────────────────────┘
                                │
                                │ HTTP GET /api/device/check-loan?serial=L-PPLG-012
                                ▼
 ┌──────────────────────────────────────────────────────────────┐
 │                 WEB SERVER E-LAP PPLG (LARAVEL)              │
 │  1. Cari laptop di tabel `laptops` berdasarkan nomor seri.   │
 │  2. Cek apakah ada pinjaman aktif di tabel `loans`.          │
 │  3. Hitung selisih waktu sekarang dengan `due_at` (15:00).   │
 │                                                              │
 │  KONDISI:                                                    │
 │  - Waktu sisa > 10 menit  ──► Return: alert = false          │
 │  - Waktu sisa <= 10 menit ──► Catat log & Return: alert = true│
 │  - Waktu sudah lewat (0m) ──► Return: alert = overdue        │
 └──────────────────────────────┬───────────────────────────────┘
                                │
                                │ Response JSON { "alert": true, "message": "..." }
                                ▼
 ┌──────────────────────────────────────────────────────────────┐
 │                   LAYAR LAPTOP SISWA (OS WINDOWS)            │
 │  - Script menangkap respons `alert: true`                    │
 │  - Memunculkan Windows Toast Notification + Suara Notifikasi │
 │  - "PERINGATAN: Waktu peminjaman sisa 10 menit! Segera balik"│
 └──────────────────────────────────────────────────────────────┘
```

---

## 3. Skema Database & Penambahan Tabel

Untuk mendukung fitur ini dan memenuhi syarat penambahan tabel untuk laporan/pengujian, dibuat tabel baru: **`device_notifications`**.

### 3.1 Tabel: `device_notifications`
Mencatat riwayat seluruh notifikasi yang berhasil dipicu ke perangkat laptop peminjam:

- **Model:** `App\Models\DeviceNotification`
- **Migration:** `database/migrations/2026_11_22_100000_create_device_notifications_table.php`

| Kolom | Tipe Data | Nullable | Keterangan |
| :--- | :--- | :--- | :--- |
| `id_notification` | BigInteger (PK) | No | Auto increment primary key |
| `id_loan` | BigInteger (FK) | No | Relasi ke transaksi peminjaman di tabel `loans` |
| `id_laptop` | BigInteger (FK) | No | Relasi ke laptop di tabel `laptops` |
| `notification_type`| Enum | No | `'warning_10_min'`, `'warning_5_min'`, `'overdue'`, `'broadcast'` |
| `message` | Text | No | Teks pesan notifikasi yang dikirimkan |
| `is_delivered` | Boolean | No | Status apakah notifikasi sukses diterima perangkat (default: 0) |
| `delivered_at` | DateTime | Yes | Waktu perangkat mengonfirmasi penerimaan notifikasi |
| `created_at` | Timestamp | Yes | Waktu dibuat |
| `updated_at` | Timestamp | Yes | Waktu diupdate |

---

## 4. Implementasi Backend (Laravel)

### 4.1 Route API (`routes/api.php`)
```php
use App\Http\Controllers\Api\DeviceNotificationController;
use Illuminate\Support\Facades\Route;

Route::get('/device/check-loan', [DeviceNotificationController::class, 'checkStatus'])
    ->name('api.device.check');

Route::post('/device/acknowledge', [DeviceNotificationController::class, 'acknowledge'])
    ->name('api.device.ack');
```

### 4.2 Controller Backend (`app/Http/Controllers/Api/DeviceNotificationController.php`)
```php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceNotification;
use App\Models\Laptop;
use App\Models\Loan;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceNotificationController extends Controller
{
    public function checkStatus(Request $request): JsonResponse
    {
        $serial = $request->query('serial_number');

        if (! $serial) {
            return response()->json(['success' => false, 'message' => 'Serial number wajib diisi.'], 400);
        }

        $laptop = Laptop::where('serial_number', $serial)->first();

        if (! $laptop) {
            return response()->json(['success' => false, 'message' => 'Laptop tidak terdaftar.'], 404);
        }

        // Cari transaksi peminjaman aktif untuk unit ini
        $activeLoan = Loan::with('student')
            ->where('id_laptop', $laptop->id_laptop)
            ->where('status', 'dipinjam')
            ->latest('borrowed_at')
            ->first();

        if (! $activeLoan) {
            return response()->json([
                'active_loan' => false,
                'alert' => false,
                'message' => 'Laptop sedang tidak dalam masa peminjaman aktif.',
            ]);
        }

        $now = Carbon::now();
        $dueAt = Carbon::parse($activeLoan->due_at);
        $minutesLeft = (int) $now->diffInMinutes($dueAt, false); // Nilai minus jika sudah lewat batas

        // KASUS 1: Waktu peminjaman sudah habis (Terlambat / Overdue)
        if ($minutesLeft <= 0) {
            return response()->json([
                'active_loan'  => true,
                'alert'        => true,
                'alert_type'   => 'overdue',
                'minutes_left' => $minutesLeft,
                'student_name' => $activeLoan->student?->name,
                'laptop_code'  => $laptop->serial_number,
                'message'      => "WAKTU HABIS! Batas peminjaman laptop {$laptop->serial_number} telah berakhir. Harap segera kembalikan ke Lab PPLG sekarang juga!",
            ]);
        }

        // KASUS 2: Sisa waktu 10 menit atau kurang (Peringatan Awal)
        if ($minutesLeft <= 10) {
            // Cek apakah notifikasi 10 menit sudah pernah dikirim agar tidak spam setiap menit
            $alreadySent = DeviceNotification::where('id_loan', $activeLoan->id_loan)
                ->where('notification_type', 'warning_10_min')
                ->exists();

            if (! $alreadySent) {
                DeviceNotification::create([
                    'id_loan'           => $activeLoan->id_loan,
                    'id_laptop'         => $laptop->id_laptop,
                    'notification_type' => 'warning_10_min',
                    'message'           => "Peringatan! Waktu peminjaman sisa {$minutesLeft} menit lagi.",
                    'is_delivered'      => false,
                ]);
            }

            return response()->json([
                'active_loan'  => true,
                'alert'        => true,
                'alert_type'   => 'warning_10_min',
                'minutes_left' => $minutesLeft,
                'student_name' => $activeLoan->student?->name,
                'laptop_code'  => $laptop->serial_number,
                'message'      => "Peringatan! Waktu peminjaman laptop {$laptop->serial_number} tersisa {$minutesLeft} menit lagi (Batas: " . $dueAt->format('H:i') . " WIB). Segera simpan pekerjaan Anda dan kembalikan ke Lab PPLG.",
            ]);
        }

        // KASUS 3: Waktu masih aman (> 10 menit)
        return response()->json([
            'active_loan'  => true,
            'alert'        => false,
            'minutes_left' => $minutesLeft,
        ]);
    }
}
```

---

## 5. Implementasi Client Agent di Laptop Siswa

Script ringan dijalankan di latar belakang (*background service*) OS Windows pada setiap unit laptop laboratorium.

### 5.1 Spesifikasi Program Agen Laptop
- **Bahasa:** Python 3 (dapat di-*compile* menjadi file `.exe` tunggal menggunakan `PyInstaller`).
- **Dependencies:** `requests`, `plyer` atau `win10toast` (library resmi Windows Toast Notification).
- **Penempatan:** Disimpan di `C:\ELapAgent\agent.pyw` (ekstensi `.pyw` berjalan tanpa membuka jendela terminal hitam).
- **Autostart:** Didaftarkan pada registry Windows `Run` atau folder `shell:startup` sehingga otomatis aktif saat laptop dinyalakan.

### 5.2 Kode Script Laptop (`agent.pyw`)
```python
import time
import requests
from plyer import notification

# Konfigurasi Identitas Laptop
SERIAL_NUMBER = "L-PPLG-012"  # Disesuaikan dengan stiker unit laptop fisik
SERVER_API_URL = "http://192.168.1.50:8000/api/device/check-loan"  # Alamat IP Server Laravel Lab
CHECK_INTERVAL_SECONDS = 60  # Polling setiap 1 menit

last_notified_type = None

def show_windows_toast(title, message):
    try:
        notification.notify(
            title=title,
            message=message,
            app_name="E-lap PPLG Reminder",
            timeout=10  # Notifikasi tampil selama 10 detik di layar
        )
    except Exception as e:
        print(f"Gagal memunculkan notifikasi: {e}")

while True:
    try:
        response = requests.get(
            f"{SERVER_API_URL}?serial_number={SERIAL_NUMBER}",
            timeout=10
        )
        
        if response.status_code == 200:
            data = response.json()
            
            # Jika server menginstruksikan untuk memunculkan notifikasi
            if data.get("alert") is True:
                alert_type = data.get("alert_type")
                message = data.get("message")
                
                # Munculkan hanya jika tipe notif berbeda agar tidak mengganggu setiap menit
                if alert_type != last_notified_type:
                    show_windows_toast("🔔 Pengingat Pengembalian Laptop", message)
                    last_notified_type = alert_type
            else:
                # Reset status jika laptop sudah dikembalikan / tidak ada alert
                last_notified_type = None

    except requests.RequestException:
        # Jika laptop sedang offline / di luar jangkauan WiFi lab, lewati secara halus
        pass

    time.sleep(CHECK_INTERVAL_SECONDS)
```

---

## 6. Nilai Tambah & Keunggulan Akademis (Untuk Dinilai Guru/Penguji)

Jika ide ini dipresentasikan di hadapan guru atau penguji kejuruan PPLG, beberapa keunggulan utama proyek ini adalah:

1. **Bukan Sekadar Web CRUD Biasa:**
   Proyek melintasi batas web browser (*cross-platform integration*) dengan menghubungkan backend Laravel ke sistem operasi desktop Windows secara riil.
2. **Menyelesaikan Masalah Riil Sekolah:**
   Mengeliminasi alasan siswa *"Saya lupa waktu, Pak"* karena laptop yang mereka gunakan memberikan peringatan visual dan suara tepat 10 menit sebelum batas waktu.
3. **Pemanfaatan API (RESTful Service):**
   Membuktikan pemahaman arsitektur *Client-Server*, di mana server Laravel tidak hanya melayani tampilan web Blade, melainkan juga menyediakan antarmuka API JSON untuk agen pihak ketiga.
4. **Skalabilitas:**
   Di masa depan, agen ini bisa dikembangkan lebih lanjut untuk fitur:
   - **Broadcast Pesan dari Lab:** Laboran mengetik pengumuman darurat di web, pesan langsung muncul di semua laptop siswa.
   - **Remote Lockout:** Jika siswa tidak kunjung mengembalikan laptop setelah 30 menit lewat batas, laptop bisa otomatis terkunci (*lock screen*).

---

## 7. Tahapan Implementasi

1. **Fase 1 (Database):**
   - Buat migrasi tabel `device_notifications`.
   - Jalankan `php artisan migrate`.
2. **Fase 2 (API Laravel):**
   - Buat `DeviceNotificationController.php`.
   - Daftarkan route `/api/device/check-loan` dan `/api/device/acknowledge`.
   - Uji respon JSON menggunakan Postman atau browser.
3. **Fase 3 (Client Laptop):**
   - Pasang Python & script `agent.pyw` pada salah satu laptop uji coba.
   - Set transaksi peminjaman di web dengan waktu jatuh tempo 10 menit ke depan.
   - Verifikasi apakah pop-up notifikasi Windows muncul di layar tepat pada sisa 10 menit.

---

## 8. Panduan Implementasi Bertahap (Versi Eksekusi)

Bagian ini adalah urutan kerja yang disarankan untuk mengubah rancangan di atas menjadi implementasi. Nama kolom mengikuti project saat ini: primary key laptop adalah `id_laptop`, primary key pinjaman adalah `id_loan`, nomor seri adalah `serial_number`, dan relasi pinjaman aktif memakai status `dipinjam`.

Gunakan contoh di bagian ini sebagai acuan implementasi. Contoh pada bagian 4 dan 5 menjelaskan alur awal; bagian ini melengkapinya dengan perlindungan endpoint dan acknowledgement.

### Langkah 1 — Aktifkan routing API Laravel

Saat ini `bootstrap/app.php` hanya mendaftarkan route web dan console, sedangkan `routes/api.php` belum tersedia. Tambahkan konfigurasi `api` di dalam `withRouting`:

```php
->withRouting(
    web: __DIR__.'/../routes/web.php',
    api: __DIR__.'/../routes/api.php',
    commands: __DIR__.'/../routes/console.php',
    health: '/up',
)
```

Buat file `routes/api.php`. Route di file ini otomatis memiliki prefix `/api`, jadi path yang didaftarkan sebagai `/device/check-loan` akan diakses sebagai `/api/device/check-loan`.

```php
<?php

use App\Http\Controllers\Api\DeviceNotificationController;
use Illuminate\Support\Facades\Route;

Route::middleware('device.agent')->group(function () {
    Route::get('/device/check-loan', [DeviceNotificationController::class, 'checkStatus'])
        ->name('api.device.check');

    Route::post('/device/acknowledge', [DeviceNotificationController::class, 'acknowledge'])
        ->name('api.device.ack');
});
```

Buat middleware dan daftarkan alias-nya di `bootstrap/app.php`:

```powershell
php artisan make:middleware AuthenticateDeviceAgent --no-interaction
```

Isi `app/Http/Middleware/AuthenticateDeviceAgent.php`:

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateDeviceAgent
{
    public function handle(Request $request, Closure $next): Response
    {
        $expectedToken = (string) config('services.device_agent.token');
        $providedToken = (string) $request->bearerToken();

        if ($expectedToken === '' || $providedToken === '' || ! hash_equals($expectedToken, $providedToken)) {
            return response()->json(['message' => 'Token perangkat tidak valid.'], 401);
        }

        return $next($request);
    }
}
```

Tambahkan alias di callback `withMiddleware` yang sudah ada pada `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->alias([
        'device.agent' => \App\Http\Middleware\AuthenticateDeviceAgent::class,
    ]);
})
```

Tambahkan konfigurasi di `config/services.php`:

```php
'device_agent' => [
    'token' => env('DEVICE_AGENT_TOKEN'),
],
```

Isi `DEVICE_AGENT_TOKEN` di `.env` server dengan secret acak yang tidak disimpan di Git. Set nilai yang sama pada environment variable `ELAP_DEVICE_TOKEN` di laptop uji agar contoh agent dapat mengakses API. Contoh ini menggunakan satu token bersama agar mudah diuji; untuk penggunaan sekolah sungguhan, lebih aman menggunakan token unik per perangkat, HTTPS, dan mekanisme pencabutan token. Jangan membiarkan endpoint publik menerima serial laptop tanpa autentikasi.

### Langkah 2 — Buat tabel dan model notifikasi

Buat model beserta migration:

```powershell
php artisan make:model DeviceNotification --migration --no-interaction
```

Isi migration dengan struktur berikut. Unique index mencegah satu pinjaman membuat notifikasi bertipe sama berulang kali:

```php
Schema::create('device_notifications', function (Blueprint $table) {
    $table->id('id_notification');
    $table->foreignId('id_loan')->constrained('loans', 'id_loan')->cascadeOnDelete();
    $table->foreignId('id_laptop')->constrained('laptops', 'id_laptop')->cascadeOnDelete();
    $table->string('notification_type', 30);
    $table->text('message');
    $table->boolean('is_delivered')->default(false);
    $table->dateTime('delivered_at')->nullable();
    $table->timestamps();

    $table->unique(['id_loan', 'notification_type']);
});
```

Kemudian atur model `app/Models/DeviceNotification.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviceNotification extends Model
{
    protected $primaryKey = 'id_notification';

    protected $fillable = [
        'id_loan',
        'id_laptop',
        'notification_type',
        'message',
        'is_delivered',
        'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'is_delivered' => 'boolean',
            'delivered_at' => 'datetime',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class, 'id_loan', 'id_loan');
    }

    public function laptop(): BelongsTo
    {
        return $this->belongsTo(Laptop::class, 'id_laptop', 'id_laptop');
    }
}
```

Setelah memeriksa konfigurasi database di `.env`, jalankan migration:

```powershell
php artisan migrate
```

Jangan jalankan migration pada database produksi sebelum membuat backup dan memastikan target koneksi database benar.

### Langkah 3 — Buat controller untuk pengecekan dan acknowledgement

Buat controller:

```powershell
php artisan make:controller Api/DeviceNotificationController --no-interaction
```

Endpoint pengecekan harus mencari laptop menggunakan `serial_number`, mengambil loan aktif dengan `status = dipinjam`, dan menghitung waktu terhadap `due_at`. Record dibuat dengan `is_delivered = false`; baru setelah agent mencoba menampilkan toast dan mengirim acknowledgement, server mengubahnya menjadi terkirim.

Contoh inti method controller:

```php
public function checkStatus(Request $request): JsonResponse
{
    $validated = $request->validate([
        'serial_number' => ['required', 'string', 'max:100'],
    ]);

    $laptop = Laptop::where('serial_number', $validated['serial_number'])->first();

    if (! $laptop) {
        return response()->json(['message' => 'Laptop tidak terdaftar.'], 404);
    }

    $loan = Loan::with('student')
        ->where('id_laptop', $laptop->id_laptop)
        ->where('status', 'dipinjam')
        ->latest('borrowed_at')
        ->first();

    if (! $loan) {
        return response()->json([
            'active_loan' => false,
            'alert' => false,
        ]);
    }

    $secondsLeft = now()->diffInSeconds($loan->due_at, false);

    if ($secondsLeft > 600) {
        return response()->json([
            'active_loan' => true,
            'alert' => false,
            'minutes_left' => (int) ceil($secondsLeft / 60),
        ]);
    }

    $notificationType = $secondsLeft <= 0 ? 'overdue' : 'warning_10_min';
    $minutesLeft = (int) ceil($secondsLeft / 60);
    $message = $notificationType === 'overdue'
        ? "Waktu peminjaman laptop {$laptop->serial_number} telah berakhir. Harap segera kembalikan ke Lab PPLG."
        : "Waktu peminjaman laptop {$laptop->serial_number} tersisa {$minutesLeft} menit. Segera simpan pekerjaan dan kembalikan laptop.";

    $notification = DeviceNotification::firstOrCreate(
        [
            'id_loan' => $loan->id_loan,
            'notification_type' => $notificationType,
        ],
        [
            'id_laptop' => $laptop->id_laptop,
            'message' => $message,
            'is_delivered' => false,
        ],
    );

    return response()->json([
        'active_loan' => true,
        'alert' => ! $notification->is_delivered,
        'alert_type' => $notification->notification_type,
        'notification_id' => $notification->id_notification,
        'minutes_left' => $minutesLeft,
        'student_name' => $loan->student?->name,
        'laptop_code' => $laptop->serial_number,
        'message' => $notification->message,
    ]);
}
```

Method acknowledgement menerima ID notifikasi dan serial laptop, lalu hanya mengubah status jika notifikasi tersebut memang milik laptop yang sama:

```php
public function acknowledge(Request $request): JsonResponse
{
    $validated = $request->validate([
        'serial_number' => ['required', 'string', 'max:100'],
        'notification_id' => ['required', 'integer'],
    ]);

    $laptop = Laptop::where('serial_number', $validated['serial_number'])->first();

    if (! $laptop) {
        return response()->json(['message' => 'Laptop tidak terdaftar.'], 404);
    }

    $notification = DeviceNotification::where('id_notification', $validated['notification_id'])
        ->where('id_laptop', $laptop->id_laptop)
        ->first();

    if (! $notification) {
        return response()->json(['message' => 'Notifikasi tidak ditemukan untuk laptop ini.'], 404);
    }

    $notification->update([
        'is_delivered' => true,
        'delivered_at' => now(),
    ]);

    return response()->json(['success' => true]);
}
```

Pastikan controller mengimpor `DeviceNotification`, `Laptop`, `Loan`, `JsonResponse`, dan `Request`. Middleware autentikasi perangkat harus melindungi kedua endpoint, termasuk acknowledgement.

### Langkah 4 — Jalankan dan uji API

Jalankan server Laravel pada jaringan yang dapat dijangkau laptop client. Pastikan firewall mengizinkan koneksi yang diperlukan dan gunakan alamat server yang benar; `127.0.0.1` pada laptop client menunjuk ke laptop itu sendiri, bukan komputer server.

Periksa route yang terdaftar:

```powershell
php artisan route:list --path=api/device
```

Uji dengan Postman atau client HTTP:

- GET `/api/device/check-loan?serial_number=L-PPLG-012` dengan bearer token.
- POST `/api/device/acknowledge` dengan JSON `serial_number` dan `notification_id`, serta bearer token yang sama.
- Coba serial yang tidak terdaftar, laptop tanpa loan aktif, waktu lebih dari 10 menit, waktu dalam 10 menit, dan waktu yang sudah lewat.

### Langkah 5 — Pasang agent pada satu laptop uji

Pasang Python 3, lalu dependency:

```powershell
py -m pip install requests plyer
```

Simpan konfigurasi server, serial perangkat, dan token sebagai environment variable perangkat. Jangan commit token atau alamat server produksi ke repository. Agent berikut hanya mengirim acknowledgement setelah pemanggilan toast selesai tanpa exception:

```python
import os
import time

import requests
from plyer import notification

SERVER_API_URL = os.environ["ELAP_API_URL"].rstrip("/")
SERIAL_NUMBER = os.environ["ELAP_SERIAL_NUMBER"]
DEVICE_TOKEN = os.environ["ELAP_DEVICE_TOKEN"]
CHECK_INTERVAL_SECONDS = 60

headers = {"Authorization": f"Bearer {DEVICE_TOKEN}"}

while True:
    try:
        response = requests.get(
            f"{SERVER_API_URL}/device/check-loan",
            params={"serial_number": SERIAL_NUMBER},
            headers=headers,
            timeout=10,
        )
        response.raise_for_status()
        data = response.json()

        if data.get("alert") is True:
            notification.notify(
                title="Pengingat Pengembalian Laptop",
                message=data["message"],
                app_name="E-lap PPLG",
                timeout=10,
            )

            ack_response = requests.post(
                f"{SERVER_API_URL}/device/acknowledge",
                json={
                    "serial_number": SERIAL_NUMBER,
                    "notification_id": data["notification_id"],
                },
                headers=headers,
                timeout=10,
            )
            ack_response.raise_for_status()
    except (requests.RequestException, KeyError, ValueError) as error:
        print(f"Gagal memeriksa notifikasi E-lap: {error}")

    time.sleep(CHECK_INTERVAL_SECONDS)
```

Simpan script dengan ekstensi `.pyw` agar tidak membuka terminal. Pengujian toast harus dilakukan pada sesi Windows user yang sedang login; toast belum tentu muncul saat agent berjalan sebagai service tanpa sesi desktop interaktif. Ack di contoh ini berarti pemanggilan library toast berhasil, bukan bukti bahwa siswa benar-benar membaca notifikasi.

### Langkah 6 — Uji dan pasang bertahap

1. Uji satu laptop, satu serial, dan satu transaksi terlebih dahulu.
2. Pastikan warning tidak dibuat berulang untuk loan yang sama; unique index `id_loan` + `notification_type` membantu menjaga hal tersebut.
3. Pastikan notifikasi belum dianggap terkirim sebelum acknowledgement berhasil.
4. Uji koneksi terputus, server tidak tersedia, token salah, laptop sudah dikembalikan, dan loan overdue.
5. Setelah berhasil, baru atur agent untuk berjalan saat Windows user login melalui Startup. Hindari Remote Lockout; fitur tersebut berada di luar lingkup pengingat ini dan berisiko mengganggu pekerjaan/perangkat.

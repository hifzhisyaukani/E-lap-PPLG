# Objective

Menyediakan modul rekapitulasi dan pelaporan peminjaman laptop bulanan yang terstruktur, komprehensif, dan akurat di laboratorium PPLG SMK Wikrama Bogor. Fitur ini memungkinkan staf laboran dan ketua program keahlian untuk memantau ringkasan kinerja sirkulasi unit, menyaring data berdasarkan bulan dan tahun, serta mengekspor dokumen rekapitulasi ke format spreadsheet Excel (`.xlsx`) dan format cetak/PDF resmi berstandar Kop Surat SMK Wikrama Bogor.

**Referensi:** Kebutuhan pelaporan berkala, audit aset inventaris lab, dan arsip pertanggungjawaban sirkulasi laptop bulanan.

---

# Acceptance Criteria

- [x] **Filter Periode Dinamis:** Staf dapat memilih bulan (Januari s.d. Desember), tahun pelaksanaan, dan kategori transaksi (`semua`, `reguler`, `ujian`).
- [x] **Ringkasan Kartu Metrik (KPI):**
  - **Total Peminjaman:** Akumulasi seluruh unit laptop yang dipinjam pada bulan terpilih.
  - **Sudah Dikembalikan:** Jumlah transaksi yang telah selesai dikembalikan ke lab.
  - **Sedang Dipinjam:** Jumlah transaksi yang saat ini masih berstatus aktif dipinjam.
  - **Terlambat (Overdue):** Jumlah peminjaman yang telah melewati batas waktu pengembalian.
- [x] **Tabel Pratinjau Transaksi:** Menampilkan daftar rincian transaksi pada bulan terpilih secara jelas (No, Kode Transaksi, Peminjam, NIS/Kelas, Nomor Seri Laptop, Model/Merk, Waktu Pinjam & Kembali, Ruang, Penanggung Jawab, dan Status).
- [x] **Ekspor Excel (.xlsx):**
  - Menggunakan library `maatwebsite/excel` melalui kelas `App\Exports\MonthlyLoanExport`.
  - Dilengkapi judul formal, ringkasan statistik, format kolom otomatis (`ShouldAutoSize`), dan tempat tanda tangan pengesahan.
- [x] **Ekspor & Cetak PDF Resmi:**
  - Dilengkapi Kop Surat resmi SMK Wikrama Bogor & Laboratorium PPLG.
  - Format kertas standar A4 Landscape dengan layout siap cetak (`@media print`).
  - Kolom tanda tangan resmi untuk Kepala Program Keahlian PPLG dan Laboran Penanggung Jawab.
  - Tombol aksi cepat untuk mencetak atau menyimpan langsung sebagai PDF melalui browser print engine (`window.print()`).
- [x] **Navigasi Terintegrasi:** Tautan menu navigasi "Laporan Rekap" tersedia pada komponen sidebar aplikasi (`resources/views/components/sidebar.blade.php`).

---

# Arsitektur & Sumber Data

Modul Laporan Rekapitulasi mengagregasi data transaksi dari dua entitas peminjaman utama:
1. **Peminjaman Reguler (`loans`):** Transaksi individual per siswa dengan relasi ke siswa, laptop, guru penanggung jawab, dan staf pengelola.
2. **Peminjaman Ujian (`exam_loans`):** Sesi peminjaman massal kelas untuk asesmen/ujian dengan relasi ke penanggung jawab sesi dan daftar unit laptop (`exam_laptops`).

### Skema Relasi Modul Laporan

```
                 [Month & Year Filter]
                           │
             ┌─────────────┴─────────────┐
             ▼                           ▼
      [Loan Model]              [ExamLoan Model]
  (whereMonth & whereYear)    (whereMonth & whereYear)
             │                           │
  • student (Major)           • user (Admin/PJ)
  • laptop (SN & Model)       • examLaptops (Units)
  • givenBy (User)            • room & description
  • teacher (PJ Guru)
             │                           │
             └─────────────┬─────────────┘
                           ▼
                  [ReportController]
                           │
       ┌───────────────────┼───────────────────┐
       ▼                   ▼                   ▼
 [laporan.index]     [laporan.excel]     [laporan.pdf]
 (Web Interactive)  (MonthlyLoanExport) (Kop Surat Resmi)
```

---

# Alur Kerja Fitur (Workflow)

```mermaid
sequenceDiagram
    autonumber
    actor Admin as Laboran / Admin
    participant View as Web UI (laporan.index)
    participant Ctrl as ReportController
    participant Export as MonthlyLoanExport
    participant DB as MySQL Database

    Admin->>View: Akses Menu "Laporan Rekap"
    View->>Ctrl: GET /laporan?bulan=11&tahun=2026&kategori=semua
    Ctrl->>DB: Query Loans & ExamLoans per bulan & tahun
    DB-->>Ctrl: Data transaksi & agregat status
    Ctrl-->>View: Render tabel & 4 KPI cards

    alt Klik "Export Excel"
        Admin->>Ctrl: GET /laporan/export-excel?bulan=11&tahun=2026
        Ctrl->>Export: Instantiate MonthlyLoanExport(month, year, cat)
        Export->>Ctrl: Generate binary XLSX
        Ctrl-->>Admin: Download "Rekap_Peminjaman_Laptop_11_2026.xlsx"
    else Klik "Cetak / Simpan PDF"
        Admin->>Ctrl: GET /laporan/export-pdf?bulan=11&tahun=2026
        Ctrl-->>Admin: Buka tab baru view cetak formal (Kop Surat)
        Admin->>Admin: Klik "Cetak / Simpan PDF" -> window.print()
    end
```

---

# Implementasi Komponen Kode

### 1. Controller: `app/Http/Controllers/ReportController.php`

Menangani permintaan kalkulasi agregat, penyaringan data transaksi, ekspor excel, dan tampilan dokumen cetak PDF.

```php
namespace App\Http\Controllers;

use App\Exports\MonthlyLoanExport;
use App\Models\ExamLoan;
use App\Models\Loan;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $month = (int) $request->input('bulan', date('n'));
        $year = (int) $request->input('tahun', date('Y'));
        $category = $request->input('kategori', 'semua');

        // Query transaksi reguler & ujian yang difilter berdasarkan bulan dan tahun
        // Kalkulasi $stats (total, returned, borrowed, overdue)
        return view('laporan.index', compact('loans', 'stats', 'month', 'year', 'category', 'monthNames'));
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $month = (int) $request->input('bulan', date('n'));
        $year = (int) $request->input('tahun', date('Y'));
        $category = $request->input('kategori', 'semua');

        $filename = "Rekap_Peminjaman_Laptop_{$month}_{$year}.xlsx";
        return Excel::download(new MonthlyLoanExport($month, $year, $category), $filename);
    }

    public function exportPdf(Request $request): View
    {
        // Menyiapkan dataset terurut ascending untuk dokumen cetak formal
        return view('laporan.pdf', compact('loans', 'stats', 'month', 'year', 'category', 'monthName'));
    }
}
```

---

### 2. Export Class: `app/Exports/MonthlyLoanExport.php`

Mengimplementasikan kontrak `FromView`, `ShouldAutoSize`, `WithStyles`, dan `WithTitle` dari `Maatwebsite\Excel`:

```php
namespace App\Exports;

use App\Models\ExamLoan;
use App\Models\Loan;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MonthlyLoanExport implements FromView, ShouldAutoSize, WithStyles, WithTitle
{
    public function __construct(
        protected int $month,
        protected int $year,
        protected string $category = 'semua'
    ) {}

    public function view(): View
    {
        // Mengumpulkan dan memformat data pinjaman untuk template excel
        return view('laporan.excel', [...]);
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 14]],
            2 => ['font' => ['bold' => true, 'size' => 12]],
            5 => ['font' => ['bold' => true]],
        ];
    }

    public function title(): string
    {
        return 'Rekap ' . $this->month . '-' . $this->year;
    }
}
```

---

### 3. Pendaftaran Route & Middleware Pipeline (`routes/web.php`)

Modul Laporan Bulanan dan Ekspor Dokumen Resmi dilindungi oleh middleware autentikasi guna mencegah kebocoran data sirkulasi internal ke publik:

| Nama Middleware | Alias / Komponen | Peran dalam Modul Rekapitulasi |
|---|---|---|
| **Authenticate** | `auth` | Menjaga agar tampilan preview rekapitulasi (`/laporan`), unduhan Excel (`/laporan/export-excel`), dan cetak PDF (`/laporan/export-pdf`) hanya bisa diakses oleh staf berwenang. |
| **ValidateCsrfToken** | Web Group | Memvalidasi integritas request web. |

Kodingan pendaftaran rute terproteksi:
```php
Route::middleware('auth')->group(function () {
    Route::get('/laporan', [ReportController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/export-excel', [ReportController::class, 'exportExcel'])->name('laporan.export.excel');
    Route::get('/laporan/export-pdf', [ReportController::class, 'exportPdf'])->name('laporan.export.pdf');
});
```

---

### 4. Berkas Blade Views

1. **`resources/views/laporan/index.blade.php`**: Antarmuka web utama dengan filter bulan/tahun/kategori, 4 kartu KPI statistik, tombol ekspor, dan tabel pratinjau.
2. **`resources/views/laporan/excel.blade.php`**: Template tabel HTML yang diproses oleh Maatwebsite Excel untuk menghasilkan lembar kerja `.xlsx` terstruktur.
3. **`resources/views/laporan/pdf.blade.php`**: Halaman cetak dokumen resmi berstandar Kop Surat SMK Wikrama Bogor dengan layout A4 landscape, tombol cetak, dan tanda tangan pengesahan.

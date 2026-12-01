# Dokumentasi Alur Proyek E-Lap PPLG

Dokumen ini menjelaskan alur pembangunan dan cara kerja sistem **E-Lap PPLG** untuk keperluan presentasi kepada guru pembimbing. Isi dokumentasi berfokus pada masalah yang diselesaikan, pengguna, alur aplikasi, data yang diproses, hubungan antar tabel, dan penjelasan alur request sampai tersimpan ke database.

---

## 1. Identitas dan Tujuan Proyek

### Nama proyek

**E-Lap PPLG** adalah aplikasi pengelolaan peminjaman laptop untuk laboratorium PPLG di lingkungan sekolah.

### Masalah yang diselesaikan

Pengelolaan laptop secara manual dapat menyebabkan beberapa masalah:

- Sulit mengetahui unit laptop yang tersedia, sedang dipinjam, digunakan untuk ujian, atau dalam perbaikan.
- Tidak ada pencatatan yang jelas mengenai siswa atau guru yang meminjam.
- Pengembalian laptop mudah tidak tercatat.
- Kondisi laptop saat dikembalikan sulit dilacak.
- Dua peminjaman dapat menggunakan unit laptop yang sama pada waktu yang berdekatan.
- Riwayat peminjaman dan laporan bulanan sulit dibuat.

### Solusi

Aplikasi ini menyediakan:

1. Data master siswa, guru, laptop, dan jurusan.
2. Peminjaman laptop reguler.
3. Pengembalian laptop dengan pencatatan kondisi.
4. Booking atau reservasi laptop oleh murid dan guru.
5. Persetujuan booking oleh laboran atau guru.
6. Peminjaman massal khusus mode ujian.
7. Riwayat sirkulasi.
8. Rekap dan laporan bulanan.
9. Import data melalui file Excel.
10. Ekspor laporan Excel dan dokumen cetak/PDF.

---

## 2. Teknologi yang Digunakan

| Komponen | Teknologi |
|---|---|
| Bahasa backend | PHP 8.3 |
| Framework | Laravel 13 |
| Template antarmuka | Blade |
| CSS / komponen UI | Bootstrap dan custom CSS |
| ORM database | Eloquent ORM |
| Database | SQLite pada pengembangan lokal dan dapat disesuaikan melalui konfigurasi Laravel |
| Import/ekspor Excel | Maatwebsite Excel |
| DataTables | Yajra Laravel DataTables |
| Scanner kamera | Html5Qrcode pada tampilan peminjaman dan pengembalian |
| Session autentikasi | Laravel Auth dengan middleware `auth` |
| Build aset frontend | Vite |
| Pengujian | PHPUnit / Laravel Test |

Polanya adalah aplikasi **MVC**:

- **Model** mengatur representasi tabel dan relasi Eloquent.
- **View** menampilkan halaman menggunakan Blade.
- **Controller** memvalidasi input, menjalankan proses, dan berinteraksi dengan Model.
- **Route** menghubungkan URL dengan Controller.
- **Migration** mendefinisikan struktur tabel database.

---

## 3. Pengguna dan Hak Akses

### Laboran atau admin

Memiliki akses ke seluruh halaman administrasi:

- Dashboard.
- Persetujuan booking.
- Peminjaman.
- Pengembalian.
- Master laptop.
- Master siswa.
- Master guru.
- Riwayat.
- Laporan.
- Mode ujian.

### Guru

Guru dapat menjadi:

- Pengguna sistem yang login.
- Penanggung jawab peminjaman.
- Penerima laptop saat pengembalian.
- Pembuat atau peminjam melalui booking.
- Pengawas pada peminjaman mode ujian.

### Murid

Murid tidak harus login untuk mengajukan booking. Murid dapat:

- Mengisi formulir booking mandiri.
- Memilih unit laptop.
- Memeriksa status pengajuan menggunakan nama atau NIS.

---

## 4. Gambaran Besar Sistem

```mermaid
flowchart LR
    A[Murid atau Guru] --> B[Form Booking Publik]
    B --> C[Data Reservasi]
    C --> D[ACC oleh Laboran atau Guru]
    D --> E[Status Disetujui]
    E --> F[Loket Peminjaman]

    G[Login Laboran atau Guru] --> H[Dashboard]
    H --> I[Peminjaman Reguler]
    H --> J[Pengembalian Reguler]
    H --> K[Mode Ujian]
    H --> L[Master Data]
    H --> M[Riwayat dan Laporan]

    F --> I
    I --> N[Record Loan]
    N --> O[Status Laptop Dipinjam]
    J --> P[Record Kembali]
    P --> Q[Status Laptop Tersedia atau Maintenance]

    K --> R[ExamLoan dan ExamLaptop]
    R --> S[Pengembalian Unit atau Massal]
    S --> Q
```

Alur inti sistem terdiri atas tiga proses utama:

1. **Booking atau peminjaman langsung**.
2. **Pencatatan penggunaan dan perubahan status laptop**.
3. **Pengembalian serta pembaruan kondisi unit**.

---

## 5. Struktur Database Utama

### Kelompok data master

| Tabel | Fungsi |
|---|---|
| `users` | Akun login, role `guru` atau `laboran`. |
| `majors` | Kompetensi keahlian atau jurusan. |
| `students` | Data siswa termasuk NIS dan rombel. |
| `teachers` | Data guru atau penanggung jawab. |
| `laptops` | Data inventaris dan status laptop. |

### Kelompok booking

| Tabel | Fungsi |
|---|---|
| `reservations` | Kepala pengajuan booking. |
| `reservation_laptops` | Daftar laptop yang dipilih dalam satu booking. |

### Kelompok peminjaman

| Tabel | Fungsi |
|---|---|
| `loans` | Peminjaman reguler satu siswa dan satu laptop. |
| `exam_loans` | Satu sesi peminjaman mode ujian. |
| `exam_laptops` | Detail unit laptop dalam satu sesi ujian. |

### Diagram relasi ringkas

```mermaid
erDiagram
    MAJOR ||--o{ STUDENT : memiliki
    USER ||--o{ LOAN : memberi_atau_menerima
    STUDENT ||--o{ LOAN : meminjam
    LAPTOP ||--o{ LOAN : dipinjam_dalam
    TEACHER ||--o{ LOAN : bertanggung_jawab

    STUDENT ||--o{ RESERVATION : mengajukan
    USER ||--o{ RESERVATION : menyetujui
    RESERVATION ||--o{ RESERVATION_LAPTOP : memuat
    LAPTOP ||--o{ RESERVATION_LAPTOP : dipilih

    USER ||--o{ EXAM_LOAN : membuka_sesi
    TEACHER ||--o{ EXAM_LOAN : bertanggung_jawab
    EXAM_LOAN ||--o{ EXAM_LAPTOP : memuat
    LAPTOP ||--o{ EXAM_LAPTOP : dipakai
```

---

## 6. Status Penting

### Status laptop

| Status | Arti |
|---|---|
| `tersedia` | Laptop dapat dipinjam. |
| `dipinjam` | Laptop digunakan dalam peminjaman reguler. |
| `ujian` | Laptop berada dalam sesi mode ujian. |
| `maintenance` | Laptop rusak, hilang, atau diperlakukan perlu perbaikan. |

### Kondisi laptop

| Kondisi | Arti |
|---|---|
| `baik` | Kondisi normal. |
| `kurang_baik` | Ada kerusakan ringan atau perlu perhatian. |
| `rusak` | Tidak layak dipinjam. |

Pada proses pengembalian, pilihan tambahan `hilang` dapat diproses sebagai kondisi `rusak` pada data laptop dan status `maintenance`.

### Status booking

| Status | Arti |
|---|---|
| `menunggu` | Pengajuan baru dan belum diproses. |
| `disetujui` | Booking diterima oleh laboran/guru. |
| `dipinjam` | Unit sudah diambil atau dicatat sebagai peminjaman. |
| `dikembalikan` | Booking dan unit yang terkait sudah dikembalikan. |
| `ditolak` | Pengajuan ditolak beserta alasan. |
| `dibatalkan` | Booking dibatalkan. |
| `selesai` | Proses dianggap selesai. |

### Status peminjaman reguler

- `dipinjam`
- `dikembalikan`

### Status sesi ujian

- `berlangsung`
- `selesai`

---

## 7. Alur Autentikasi

### Login

1. Pengguna membuka halaman `/`.
2. Data email dan password dikirim ke `LoginController@login`.
3. Sistem memvalidasi input.
4. Sistem menjalankan `Auth::attempt`.
5. Sistem memeriksa role:
   - `guru`
   - `laboran`
6. Jika berhasil, session diregenerasi untuk mencegah session fixation.
7. Pengguna diarahkan ke `/dashboard`.
8. Jika gagal, pengguna diberi pesan kredensial tidak valid.

### Akses halaman administrasi

Route administrasi ditempatkan di dalam middleware `auth`. Jadi:

- Pengguna yang belum login akan diarahkan ke login.
- Session yang sudah terautentikasi dapat mengakses route yang dilindungi.

### Logout

Logout menjalankan:

1. `Auth::logout()`
2. Penghapusan session.
3. Regenerasi CSRF token.
4. Redirect ke halaman login.

---

## 8. Alur Dashboard

`DashboardController@index` mengambil data dari database secara langsung:

- Jumlah seluruh laptop.
- Jumlah laptop tersedia.
- Jumlah laptop dipinjam.
- Jumlah laptop mode ujian.
- Jumlah laptop maintenance.
- Jumlah siswa.
- Jumlah booking menunggu.
- Lima peminjaman reguler terbaru.
- Empat booking menunggu terbaru.

Dashboard juga menyediakan tombol aktifkan atau nonaktifkan mode ujian. Mode ujian disimpan di session sebagai `exam_mode`.

---

## 9. Alur Master Data

## 9.1 Manajemen Laptop

Alur CRUD:

1. Laboran membuka `/laptop`.
2. Sistem menampilkan daftar laptop menggunakan Yajra DataTables.
3. Data dapat dicari dan dipisahkan berdasarkan status.
4. Laboran dapat menambah, mengubah, atau menghapus laptop.
5. Laptop dapat diimport dari Excel.
6. Template Excel dapat diunduh sebagai format acuan.

Setiap laptop memiliki:

- Nama atau tipe.
- Serial number sebagai kode unik.
- Kondisi.
- Status.
- Ruang.
- Pengguna penanggung jawab, jika ada.

## 9.2 Manajemen Siswa

1. Laboran membuka `/siswa`.
2. Sistem memuat siswa beserta relasi jurusan.
3. Laboran dapat menambah atau mengubah data siswa.
4. NIS memiliki aturan unik.
5. Data dapat diimport massal melalui Excel.

## 9.3 Manajemen Guru

1. Laboran membuka `/guru`.
2. Data guru dapat ditambah, diedit, dihapus, atau diimport.
3. Guru digunakan sebagai pilihan penanggung jawab peminjaman dan penerima pengembalian.

## 9.4 Import Data

Import menggunakan class pada `app/Imports`:

- `LaptopImport`
- `StudentImport`
- `TeacherImport`

Umumnya proses import melalui:

1. Validasi file upload.
2. Pembacaan baris Excel.
3. Pengecekan data duplikat atau tidak valid.
4. Penyimpanan data yang lolos.
5. Pelaporan jumlah berhasil dan dilewati.

---

## 10. Alur Booking Publik

Route booking dapat diakses tanpa login:

- `/booking`
- `/booking/sukses`
- `/booking/cek-status`

### 10.1 Pengajuan booking

```mermaid
sequenceDiagram
    actor Peminjam
    participant UI as Form Booking
    participant C as ReservationController
    participant DB as Database

    Peminjam->>UI: Memilih tipe murid/guru
    Peminjam->>UI: Mengisi nama, tujuan, ruang, waktu
    Peminjam->>UI: Memilih satu atau lebih laptop
    Peminjam->>UI: Menyetujui SOP
    UI->>C: POST /booking
    C->>C: Validasi input
    C->>C: Cek aturan H-1 untuk banyak laptop
    C->>C: Cek bentrok unit pada tanggal sama
    C->>DB: Simpan reservation
    C->>DB: Simpan reservation_laptops
    C-->>Peminjam: Pengajuan menunggu ACC
```

### Aturan booking

1. Tanggal tidak boleh lebih awal dari hari ini.
2. Jam selesai harus lebih akhir daripada jam mulai.
3. Minimal satu unit dipilih.
4. Peminjaman lebih dari satu unit tidak boleh diajukan pada hari yang sama.
5. Unit yang sudah disetujui atau dipinjam pada tanggal yang sama tidak boleh dipilih.
6. SOP laboratorium harus disetujui.

### Lookup murid

Saat murid memasukkan NIS, JavaScript memanggil endpoint pencarian siswa. Sistem mengembalikan:

- Nama.
- NIS.
- Rombel.
- Nama jurusan.

### Persetujuan booking

Laboran atau guru membuka `/persetujuan-booking`, kemudian:

- Melihat daftar booking berdasarkan status.
- Mengecek bentrok unit.
- Menyetujui atau menolak.
- Menambahkan catatan pengambilan.
- Jika ditolak, wajib memberikan alasan.

Ketika disetujui:

- Status berubah menjadi `disetujui`.
- Petugas yang menyetujui dicatat pada `approved_by`.
- Waktu persetujuan dicatat pada `approved_at`.
- Catatan pengambilan disimpan pada `pickup_note`.

---

## 11. Alur Peminjaman Reguler

Route peminjaman:

- `/peminjaman`
- `/peminjaman/siswa/{nis}`
- `POST /peminjaman`

### Langkah pengguna

1. Laboran membuka halaman peminjaman.
2. Sistem menampilkan laptop yang:
   - Status `tersedia`.
   - Kondisi bukan `rusak`.
3. Laboran memindai NIS atau memasukkan NIS.
4. Sistem menampilkan data siswa.
5. Jika siswa memiliki booking disetujui, sistem menampilkan unit laptop yang termasuk dalam booking.
6. Laboran memilih guru penanggung jawab.
7. Laboran mengisi waktu peminjaman, batas waktu, ruangan, dan ruangan siswa.
8. Sistem menyimpan transaksi.

### Langkah backend

```mermaid
sequenceDiagram
    participant L as Laboran
    participant C as LoanController
    participant DB as Database
    participant LT as Laptop

    L->>C: Cari siswa berdasarkan NIS
    C->>DB: Cari Student
    C->>DB: Cari peminjaman aktif
    C->>DB: Cari booking siswa
    C-->>L: Data siswa dan pilihan laptop

    L->>C: Submit peminjaman
    C->>C: Validasi seluruh input
    C->>DB: Mulai database transaction
    C->>DB: Lock siswa dan laptop
    C->>C: Cek siswa tidak meminjam aktif
    C->>C: Cek laptop tersedia
    C->>DB: Buat record Loan
    C->>LT: Ubah status laptop menjadi dipinjam
    C->>DB: Jika booking, ubah reservation menjadi dipinjam
    C-->>L: Redirect dengan pesan berhasil
```

### Penjagaan konsistensi

Sebelum peminjaman disimpan, sistem melakukan pemeriksaan:

- Siswa harus ditemukan.
- Laptop harus ditemukan.
- Laptop statusnya harus `tersedia`.
- Kondisi laptop tidak boleh `rusak`.
- Siswa tidak boleh masih memiliki peminjaman aktif.
- Laptop tidak boleh sedang dipakai oleh peminjaman lain.
- Jika berasal dari booking, booking harus disetujui atau sudah dipinjam dan laptop harus termasuk dalam daftar reservasi.
- Unit yang sudah pernah diterbitkan dari booking tidak boleh diterbitkan dua kali.

Semua perubahan disimpan dalam **database transaction**, sehingga jika ada kesalahan, perubahan tidak dibuat sebagian.

---

## 12. Alur Pengembalian Reguler

Route pengembalian:

- `/pengembalian`
- `/pengembalian/cari/{id}`
- `POST /pengembalian`

### Cara pencarian

Petugas dapat memasukkan:

- NIS siswa, atau
- Serial number laptop.

Sistem akan mencari peminjaman aktif dengan status `dipinjam`.

### Langkah pengembalian

```mermaid
flowchart TD
    A[Petugas membuka pengembalian] --> B{Input NIS atau kode laptop}
    B --> C[Cari Loan aktif]
    C --> D{Ditemukan?}
    D -->|Tidak| E[Cari booking lama]
    D -->|Ya| F[Tampilkan data siswa dan laptop]
    E --> F
    F --> G[Pilih guru penerima]
    G --> H[Pilih kondisi: baik, kurang baik, rusak, hilang]
    H --> I[Submit pengembalian]
    I --> J[Database transaction]
    J --> K[Loan selesai dan waktu kembali dicatat]
    K --> L{Rusak atau hilang?}
    L -->|Ya| M[Status laptop maintenance]
    L -->|Tidak| N[Status laptop tersedia]
    M --> O[Jika booking, sinkronkan status booking]
    N --> O
```

Pada data peminjaman, sistem mencatat:

- Petugas penerima melalui `returned_to`.
- Guru penerima melalui `returned_by_teacher_id`.
- Waktu kembali pada `return_at`.
- Kondisi pada `return_condition`.
- Catatan pada `return_notes`.

Jika unit berasal dari booking, method `syncReturnStatus()` akan mengecek apakah seluruh unit reguler atau unit ujian sudah dikembalikan. Baru setelah itu status booking menjadi `dikembalikan`.

---

## 13. Alur Mode Ujian

Mode ujian diaktifkan dari dashboard. Sistem menyimpan flag `exam_mode` di session.

Ketika mode aktif:

- Halaman peminjaman reguler otomatis diarahkan ke `/ujian/peminjaman`.
- Halaman pengembalian reguler otomatis diarahkan ke `/ujian/pengembalian`.

### Peminjaman ujian massal

Data yang dicatat:

- Sesi peminjaman: `exam_loans`.
- Daftar unit: `exam_laptops`.
- Guru penanggung jawab.
- Ruangan.
- Deskripsi ujian.
- Waktu peminjaman.
- Batas waktu kembali.

Alur:

1. Laboran mengaktifkan mode ujian.
2. Sistem menampilkan unit berstatus `tersedia`.
3. Laboran memilih guru penanggung jawab.
4. Laboran dapat memilih data siswa jika berasal dari booking.
5. Laboran memilih satu atau beberapa laptop.
6. Sistem membuat satu record `ExamLoan`.
7. Untuk setiap laptop dibuat satu record `ExamLaptop`.
8. Status setiap laptop berubah menjadi `ujian`.

Jika peminjaman berasal dari booking murid, sistem memastikan laptop yang dipilih benar-benar unit yang disetujui dalam booking.

### Pengembalian ujian per unit

Petugas dapat mencari berdasarkan:

- Kode laptop, atau
- NIS siswa.

Saat satu unit dikembalikan:

1. Record `ExamLaptop` ditandai `returned = true`.
2. Waktu pengembalian dicatat.
3. Guru penerima dan catatan kondisi dicatat.
4. Laptop menjadi `tersedia` atau `maintenance`.
5. Jika seluruh unit dalam sesi sudah dikembalikan, `ExamLoan.status` menjadi `selesai`.

### Pengembalian massal

Laboran dapat mengembalikan seluruh unit dalam satu sesi ujian sekaligus. Sistem akan memproses semua `ExamLaptop` yang masih aktif, memberi kondisi umum dan guru penerima yang sama, lalu menutup sesi ujian.

---

## 14. Alur Riwayat

Halaman riwayat menggabungkan beberapa jenis aktivitas:

- Peminjaman reguler.
- Peminjaman dan pengembalian mode ujian.
- Pemindaian unit maintenance.
- Data booking yang terkait.

Riwayat menyediakan filter untuk memudahkan pencarian, misalnya:

- Semua aktivitas.
- Peminjaman reguler.
- Mode ujian.
- Perbaikan atau maintenance.
- Rentang waktu.

Tujuannya adalah menghasilkan jejak audit transaksi sehingga perubahan status dapat dilacak dari pencatatannya.

---

## 15. Alur Laporan

Halaman laporan dapat:

- Memfilter bulan dan tahun.
- Memfilter kategori peminjaman.
- Menampilkan KPI ringkasan.
- Menampilkan data pada pratinjau.
- Mengekspor spreadsheet Excel.
- Membuka tampilan cetak atau PDF.

Laporan juga berisi kop surat sebagai identitas sekolah pada dokumen cetak.

---

## 16. Alur Request Aplikasi

Contoh alur teknis untuk peminjaman:

```text
Browser
  -> Route /peminjaman
  -> Middleware auth
  -> LoanController@index
  -> Eloquent Laptop dan Teacher
  -> Blade peminjaman.blade.php
  -> Browser mengirim POST
  -> Request Validation
  -> Database Transaction
  -> Loan dibuat
  -> Laptop.status diperbarui
  -> Redirect dan flash message
```

Contoh alur data untuk booking:

```text
Browser publik
  -> Route /booking
  -> ReservationController@create
  -> Blade booking/create.blade.php
  -> POST form booking
  -> Validasi dan cek bentrok
  -> Insert reservations
  -> Insert reservation_laptops
  -> Redirect halaman sukses
```

Contoh alur database untuk pengembalian:

```text
Browser
  -> GET /pengembalian/cari/{NIS atau kode laptop}
  -> LoanController@findActiveLoan
  -> Pencarian student atau laptop
  -> Pengembalian JSON ke browser
  -> POST /pengembalian
  -> Database Transaction
  -> Update Loan
  -> Update Laptop
  -> Sinkronisasi Reservation
```

---

## 17. Pola Keamanan

Fitur keamanan yang diterapkan antara lain:

- Validasi seluruh input request.
- Autentikasi berdasarkan session Laravel.
- Middleware `auth` untuk halaman administrasi.
- CSRF token pada form POST.
- Password disimpan dalam bentuk hash.
- Penggunaan transaksi database untuk proses kritis.
- `lockForUpdate()` untuk mencegah data yang sama diproses bersamaan.
- Cek status sebelum peminjaman atau pengembalian.
- Cek bentrok unit pada booking.
- Role login dibatasi pada `guru` atau `laboran`.
- Pesan error ditampilkan melalui flash message dan notifikasi Blade.

---

## 18. Struktur Folder Penting

| Folder atau file | Fungsi |
|---|---|
| `routes/web.php` | Menentukan URL dan Controller yang dipanggil. |
| `app/Http/Controllers` | Proses aplikasi dan validasi request. |
| `app/Models` | Model tabel dan relasi Eloquent. |
| `app/Imports` | Proses import Excel. |
| `app/Exports` | Proses ekspor Excel. |
| `database/migrations` | Struktur tabel database. |
| `database/seeders` | Data awal atau akun awal. |
| `resources/views` | Tampilan Blade. |
| `resources/views/components/sidebar.blade.php` | Navigasi utama. |
| `resources/views/layout/app.blade.php` | Kerangka layout aplikasi. |
| `public/` | Asset publik. |
| `tests/` | Pengujian otomatis. |
| `docs/` | Dokumentasi pengguna dan teknis. |

---

## 19. Urutan Presentasi yang Disarankan

Untuk presentasi ke guru, urutan 7 sampai 10 menit yang dapat digunakan adalah:

### Menit 1 — Pembuka

Sebutkan nama aplikasi dan tujuan: mengubah pencatatan peminjaman laptop dari manual menjadi digital.

### Menit 2 — Masalah dan solusi

Jelaskan masalah pencatatan unit, status laptop, pengembalian, dan laporan.

### Menit 3 — Teknologi

Sebutkan PHP, Laravel, Blade, database, Eloquent, Excel, dan Vite.

### Menit 4 — Role pengguna

Jelaskan peran murid, guru, dan laboran.

### Menit 5 — Demo booking

1. Buka `/booking`.
2. Isi formulir.
3. Pilih laptop.
4. Kirim pengajuan.
5. Login sebagai laboran/guru.
6. ACC atau tolak booking.

### Menit 6 — Demo peminjaman dan pengembalian

1. Masukkan NIS atau pindai kartu.
2. Pilih laptop dan guru penanggung jawab.
3. Simpan peminjaman.
4. Buka pengembalian.
5. Cari NIS atau kode laptop.
6. Pilih kondisi dan guru penerima.

### Menit 7 — Demo dashboard, mode ujian, dan laporan

1. Tunjukkan KPI dashboard.
2. Aktifkan mode ujian.
3. Jelaskan peminjaman massal.
4. Tunjukkan riwayat.
5. Tunjukkan laporan dan ekspor.

---

## 20. Skenario Demo Lengkap

### Skenario A — Booking satu laptop

1. Murid membuka form booking.
2. Murid mengisi NIS yang terdaftar.
3. Murid memilih satu laptop.
4. Murid memilih waktu dan ruangan.
5. Murid menyetujui SOP.
6. Data tersimpan dengan status `menunggu`.
7. Laboran membuka halaman persetujuan.
8. Laboran menyetujui booking.
9. Status berubah menjadi `disetujui`.
10. Saat pengambilan, laboran mencatat peminjaman.
11. Status laptop menjadi `dipinjam`.
12. Saat dikembalikan, status laptop kembali `tersedia`.

### Skenario B — Peminjaman langsung tanpa booking

1. Laboran membuka `/peminjaman`.
2. Input NIS siswa.
3. Sistem memastikan siswa tidak memiliki peminjaman aktif.
4. Pilih laptop tersedia.
5. Isi guru penanggung jawab.
6. Data peminjaman dibuat.
7. Status laptop berubah menjadi `dipinjam`.

### Skenario C — Pengembalian rusak

1. Laboran membuka `/pengembalian`.
2. Cari siswa atau kode laptop.
3. Pilih kondisi `rusak`.
4. Pilih guru penerima.
5. Sistem menyelesaikan peminjaman.
6. Laptop diubah menjadi status `maintenance`.

### Skenario D — Mode ujian

1. Laboran mengaktifkan mode ujian.
2. Sistem menampilkan menu peminjaman ujian.
3. Pilih guru PJ.
4. Pilih banyak laptop.
5. Sistem membuat satu sesi `ExamLoan`.
6. Setiap unit masuk ke `ExamLaptop`.
7. Saat selesai, unit dikembalikan satu per satu atau massal.
8. Jika semua unit selesai, sesi ujian ditutup.

---

## 21. Pertanyaan Guru dan Jawaban Singkat

### Mengapa memakai Laravel?

Karena Laravel menyediakan routing, validasi, autentikasi, ORM, migration, Blade, dan sistem session dalam satu kerangka kerja. Pola MVC membuat kode lebih terstruktur dan mudah dipelihara.

### Apa perbedaan peminjaman dan booking?

**Booking** adalah pengajuan untuk memakai laptop pada waktu tertentu dan masih perlu persetujuan. **Peminjaman** adalah pencatatan bahwa unit laptop sudah benar-benar diserahkan kepada peminjam.

### Bagaimana aplikasi mencegah satu laptop dipinjam dua kali?

Sistem mengecek data peminjaman aktif dan status laptop sebelum menyimpan peminjaman. Selain itu, transaksi database menggunakan lock agar kondisi tidak berubah saat proses berjalan.

### Bagaimana mencegah bentrok booking?

Saat booking disimpan dan disetujui, sistem mengecek unit yang dipilih pada tanggal yang sama dengan status `disetujui` atau `dipinjam`.

### Apa fungsi database transaction?

Transaction memastikan beberapa perubahan database dijalankan sebagai satu kesatuan. Jika ada kegagalan di tengah proses, perubahan dibatalkan dan data tidak menjadi tidak konsisten.

### Apa itu Eloquent ORM?

Eloquent adalah ORM Laravel. Kelas Model digunakan untuk membaca dan menulis tabel database serta membuat relasi antar tabel tanpa menulis seluruh SQL secara manual.

### Bagaimana cara mengubah status laptop?

Status laptop diubah dari controller saat peminjaman atau pengembalian:

- Saat dipinjam: `dipinjam`.
- Saat mode ujian: `ujian`.
- Saat dikembalikan normal: `tersedia`.
- Saat rusak atau hilang: `maintenance`.

### Apa perbedaan `loans` dan `exam_loans`?

`loans` untuk peminjaman reguler satu siswa dan satu laptop. `exam_loans` untuk satu sesi ujian yang dapat memuat banyak laptop melalui tabel `exam_laptops`.

### Bagaimana menjaga konsistensi booking?

Relasi `reservation_id` menghubungkan peminjaman atau unit ujian kembali ke booking. Saat seluruh unit dikembalikan, method `syncReturnStatus()` menyimpan status booking menjadi `dikembalikan`.

### Apakah aplikasi ini sudah memakai logika real-time?

Data dashboard dan status modul diambil dari database pada saat halaman dibuka atau data direfresh. Scanner menggunakan browser dan JavaScript untuk membaca QR/barcode. Sistem belum mengandalkan WebSocket untuk pembaruan otomatis lintas perangkat.

---

## 22. Edge Case atau Kondisi Khusus

### Siswa sudah meminjam

Sistem menolak pencatatan peminjaman baru sampai peminjaman lama dikembalikan.

### Laptop sudah dipakai

Sistem menolak pilihan laptop yang tidak berstatus `tersedia` atau sudah tercatat pada peminjaman aktif.

### Laptop rusak

Laptop kondisi `rusak` tidak ditampilkan sebagai pilihan peminjaman.

### Booking lebih dari satu unit pada hari yang sama

Sistem menolak karena aturan memperbolehkan maksimal satu unit untuk pengajuan pada hari H.

### Unit sudah pernah diterbitkan dari booking

Sistem mengecek `loans` dan `exam_laptops` agar unit yang sama tidak dicatat sebagai peminjaman dua kali.

### Pengembalian massal ujian

Semua unit dalam sesi diproses dalam satu transaksi dan sesi ditutup setelah unit selesai.

### Kondisi bervariasi

Pada booking yang memiliki unit dengan kondisi pengembalian berbeda, `syncReturnStatus()` menyimpan ringkasan kondisi sebagai `bervariasi`.

---

## 23. Catatan Pengembangan

Dokumen ini menggambarkan alur implementasi yang ada pada source code saat ini. Jika guru meminta penjelasan struktur, gunakan urutan berikut:

1. URL dan route.
2. Controller.
3. Validasi.
4. Model dan relasi.
5. Migration dan struktur tabel.
6. Database transaction.
7. Pembaruan status.
8. Blade view.
9. Riwayat dan laporan.

Untuk menjelaskan satu fitur kepada guru, gunakan pola penjelasan:

> Pengguna membuka halaman -> request dikirim ke route -> middleware dan controller memvalidasi -> controller berinteraksi dengan model -> data disimpan atau diperbarui dalam database -> view menampilkan hasil.

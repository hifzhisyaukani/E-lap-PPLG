# Engineering Documentation - E-lap PPLG

Dokumentasi teknis arsitektur dan spesifikasi fitur aplikasi E-lap PPLG menggunakan format standar: Objective, Acceptance Criteria, Table, Controller & Route, View (Blade), Flow, Example, Edge Cases, Testing, Deployment, Changelog & Catatan, dan Definition of Done.

## Daftar Dokumen Spesifikasi Fitur

1. [Autentikasi (Login & Logout)](/docs/engineering/authentication.md) — Manajemen autentikasi berbasis session, hash bcrypt, role guard (`guru`, `laboran`), dan pembersihan session.
2. [Dashboard](/docs/engineering/dashboard.md) — Agregat KPI real-time (total laptop, unit dipinjam, unit tersedia, unit perbaikan), 5 peminjaman terkini, dan toggle mode ujian.
3. [Manajemen Laptop](/docs/engineering/laptop.md) — CRUD master data inventaris laptop dengan Yajra DataTables server-side, import massal Excel, filter kondisi, dan status operasional.
4. [Manajemen Siswa](/docs/engineering/student.md) — CRUD data siswa terintegrasi jurusan, Yajra DataTables server-side, modal CRUD, dan import massal Excel dengan chunking/batching.
5. [Manajemen Guru](/docs/engineering/teacher.md) — CRUD data guru pembimbing/penanggung jawab, import Excel dengan sanitasi NIP/kontak, dan relasi peminjaman.
6. [Peminjaman Laptop (Reguler)](/docs/engineering/loan.md) — Sirkulasi peminjaman reguler dengan pemindai kamera QR (Html5Qrcode), parser multi-format (SISWA|..., JSON, Plain), pencatatan guru PJ, dan transaksi atomik database.
7. [Pengembalian Laptop](/docs/engineering/return.md) — Sirkulasi pengembalian unit dengan dual-scanner (kartu siswa & barcode laptop), pencatatan guru penerima (`returned_by_teacher_id`), update kondisi unit, dan penyesuaian status otomatis.
8. [Peminjaman & Pengembalian Mode Ujian](/docs/engineering/exam-loan.md) — Siklus lengkap Mode Ujian: peminjaman massal multi-unit, pencatatan guru PJ (`id_teacher`), live search, pengembalian bertahap per-unit, inspeksi kondisi fisik, dan auto-close status sesi.
9. [Riwayat Sirkulasi](/docs/engineering/history.md) — Log audit terpadu sirkulasi (gabungan pinjam reguler, ujian, dan unit perbaikan) dengan tab filter kategori dan riwayat detail.
10. [Rekapitulasi & Laporan Bulanan](/docs/engineering/report.md) — Pelaporan sirkulasi berkala dengan filter bulan/tahun/kategori, KPI sirkulasi, pratinjau tabel, ekspor spreadsheet Excel, dan cetak dokumen resmi berstandar Kop Surat SMK Wikrama Bogor.
11. [Master Jurusan](/docs/engineering/major.md) — Pengelolaan master data kompetensi keahlian/jurusan untuk relasi siswa.
12. [Booking & Reservasi Laptop](/docs/engineering/booking.md) — Pengajuan booking mandiri publik (murid & guru), validasi aturan H-1 (> 1 unit), persetujuan (ACC) laboran/guru, pencegahan bentrok tanggal, integrasi loket pengambilan sirkulasi, dan sinkronisasi status pengembalian.
13. [Manajemen Maintenance Laptop](/docs/engineering/maintenance.md) — Pencatatan kerusakan fisik, pelacakan perbaikan, DataTables server-side, otomatisasi status unit (`maintenance` / `rusak` ➔ `tersedia` / `baik`), dan log audit teknisi lab.

## Status Implementasi Fitur

- **Selesai Diimplementasikan:**
  - Autentikasi (Login & Logout aman dengan validasi role dan proteksi CSRF).
  - Dashboard interaktif dengan metrik agregat langsung dari database.
  - CRUD & Import massal Excel untuk Laptop, Siswa, dan Guru.
  - Alur Peminjaman Laptop Reguler dengan kamera QR scanner & transaksi database.
  - Alur Pengembalian Laptop Reguler dengan dual-scanner & penyesuaian kondisi unit.
  - Peminjaman & Pengembalian Mode Ujian (batch session, guru PJ, multi-laptop, pengembalian bertahap, auto-close sesi).
  - Riwayat Sirkulasi komprehensif (Reguler, Ujian, Perbaikan).
  - Modul Rekapitulasi & Pelaporan Bulanan (Filter periode, Ekspor Excel via Maatwebsite, Dokumen Cetak/PDF Kop Surat resmi).
  - Booking & Reservasi Laptop Terencana (Pengajuan publik, verifikasi ACC guru/lab, proteksi bentrok jadwal, aturan H-1, integrasi loket sirkulasi).
  - Manajemen Maintenance & Perbaikan Laptop (Form perbaikan, filter status, pelaporan teknisi, auto-restore ketersediaan unit).
- **Pengembangan Lanjutan (Optional/Planned):**
  - UI Manajemen Jurusan mandiri (`MajorController` & route dedicated).
  - Desktop Client Agent (Notifikasi pop-up pengingat pengembalian laptop 10 menit sebelum pukul 15:00 WIB).

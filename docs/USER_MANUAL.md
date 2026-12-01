# USER MANUAL (BUKU PANDUAN PENGGUNA)
# APLIKASI E-LAP PPLG (SISTEM PEMINJAMAN LAPTOP)
**SMK Wikrama Bogor**

---

## KATA PENGANTAR

Puji syukur kami panjatkan ke hadirat Tuhan Yang Maha Esa karena atas rahmat dan karunia-Nya, penyusunan Buku Panduan Pengguna (*User Manual*) Aplikasi **E-lap PPLG** ini dapat diselesaikan dengan baik.

Aplikasi E-lap PPLG dirancang untuk mendigitalkan proses peminjaman, pengembalian, reservasi, serta pengelolaan inventaris laptop di Laboratorium Kejuruan Pengembangan Perangkat Lunak dan Gim (PPLG) SMK Wikrama Bogor. Buku panduan ini disusun secara sederhana dan praktis agar dapat memandu pengguna (Laboran, Guru, dan Siswa) dalam mengoperasikan seluruh fitur yang tersedia dengan mudah dan tanpa kesulitan.

Semoga buku panduan ini bermanfaat bagi kelancaran operasional laboratorium dan kegiatan belajar mengajar di sekolah.

Bogor, November 2026  
**Tim Pengembang E-lap PPLG**

---

## DAFTAR ISI

```text
KATA PENGANTAR ..................................................................... 2
Daftar Isi ......................................................................... 3
Aplikasi E-lap PPLG ................................................................ 4
User / Pengguna Aplikasi ........................................................... 4
Alur Program ....................................................................... 5
Interface Aplikasi ................................................................. 6
   1. Login User ................................................................... 6
   2. Logout Sistem ................................................................ 7
   3. User Laboran (Admin Lab) ..................................................... 8
      a. Dashboard Admin ........................................................... 8
      b. Data Laptop ............................................................... 9
      c. Data Maintenance .......................................................... 10
      d. Data Siswa ................................................................ 11
      e. Data Guru ................................................................. 12
      f. ACC Booking ............................................................... 13
      g. Peminjaman Laptop ......................................................... 14
      h. Pengembalian Laptop ....................................................... 15
      i. Mode Ujian (Peminjaman & Pengembalian) .................................... 16
      j. Riwayat Sirkulasi ......................................................... 17
      k. Laporan Rekap ............................................................. 18
   4. User Siswa & Guru ............................................................ 19
      a. Halaman Booking Mandiri ................................................... 19
      b. Halaman Cek Status Booking ................................................ 20
```

---

## APLIKASI E-LAP PPLG

**E-lap PPLG** adalah aplikasi manajemen laboratorium berbasis web untuk mencatat sirkulasi peminjaman laptop secara cepat dan akurat. Sistem ini menggantikan buku catatan manual dengan pemindaian barcode laptop dan kartu siswa berbasis QR code.

**Fungsi Utama Aplikasi:**
1. **Peminjaman Cepat:** Memindai kartu siswa dan stiker barcode laptop dengan kamera.
2. **Pemeriksaan Kondisi Fisik:** Mencatat kondisi laptop (*Baik*, *Kurang Baik*, atau *Rusak*) saat dikembalikan.
3. **Booking Mandiri:** Siswa dan guru dapat memesan unit laptop sebelum hari pemakaian.
4. **Mode Ujian:** Meminjam puluhan laptop sekaligus untuk keperluan ujian (CBT/UKK).
5. **Laporan & Ekspor:** Mengunduh rekapitulasi data ke file Excel dan mencetak dokumen resmi ber-Kop Surat sekolah.

---

## USER / PENGGUNA APLIKASI

Aplikasi ini digunakan oleh 3 tingkatan pengguna:

1. **Laboran (Admin Lab)**  
   Pengelola penuh laboratorium. Bertugas mengelola data master laptop/siswa/guru, menyetujui booking, melayani peminjaman dan pengembalian, serta mencetak laporan bulanan.
2. **Guru**  
   Pengajar atau pembimbing. Bertindak sebagai penanggung jawab peminjaman di kelas, pengawas sesi ujian, serta dapat menyetujui booking laptop siswa.
3. **Siswa**  
   Peminjam unit laptop untuk KBM atau ujian. Siswa dapat mengajukan booking laptop secara mandiri dan memantau status persetujuan tanpa perlu login.

---

## ALUR PROGRAM

### 1. Alur Peminjaman Reguler
```text
Siswa Bawa Kartu Pelajar ➔ Petugas Scan QR Siswa ➔ Petugas Scan Barcode Laptop ➔ Pilih Guru PJ & Ruangan ➔ Simpan Transaksi ➔ Laptop Diserahkan
```

### 2. Alur Pengembalian Reguler
```text
Siswa Kembalikan Laptop ➔ Petugas Scan Unit / Kartu ➔ Cek Kondisi Fisik (Baik / Kurang / Rusak) ➔ Simpan Pengembalian ➔ Status Laptop Update Otomatis
```

### 3. Alur Booking Mandiri
```text
Siswa/Guru Buka /booking ➔ Isi NIS & Pilih Jadwal ➔ Pilih Unit Laptop ➔ Kirim Pengajuan ➔ Petugas ACC di Menu 'ACC Booking' ➔ Ambil Unit pada Hari H
```

### 4. Alur Mode Ujian
```text
Aktifkan Mode Ujian ➔ Pilih Guru PJ & Ruang Ujian ➔ Centang Laptop yang Dipakai (Bisa Pilih Semua) ➔ Mulai Ujian ➔ Pengembalian Bertahap / Massal ➔ Sesi Selesai Otomatis
```

### 5. Alur Maintenance & Perbaikan Laptop
```text
Laptop Dilaporkan Rusak / Kendala Fisik ➔ Petugas Input ke Menu 'Maintenance' (Status: Dalam Perbaikan) ➔ Status Laptop Otomatis Berubah 'Maintenance' & 'Rusak' ➔ Teknisi Selesai Memperbaiki ➔ Petugas Ubah Status ke 'Selesai' ➔ Laptop Otomatis Kembali 'Tersedia' & 'Baik'
```

---

## INTERFACE APLIKASI

### 1. Login User
Digunakan oleh Laboran dan Guru untuk masuk ke sistem.
- **URL:** `/` (Halaman utama)
- **Input:** Alamat Email dan Password.
- **Tombol:** Klik tombol **Masuk ke Sistem**.
- Jika data benar, pengguna akan diarahkan ke halaman Dashboard.

---

### 2. Logout Sistem
Digunakan untuk keluar dari sistem agar akun tetap aman.
- **Posisi:** Terletak di bagian bawah bilah menu samping (*Sidebar*).
- **Langkah:** Klik tombol **Logout** (ikon pintu merah) ➔ Klik **OK** pada dialog konfirmasi.

---

### 3. User Laboran (Admin Lab)

#### a. Dashboard Admin
Menampilkan rangkuman status laptop secara langsung:
- **Kartu Statistik:** Total Laptop, Sedang Dipinjam, Unit Tersedia, dan Unit Perbaikan.
- **Tabel Peminjaman Terkini:** Menampilkan 5 transaksi peminjaman siswa terbaru.
- **Tombol Mode Ujian:** Tombol oranye untuk mengaktifkan alur peminjaman ujian massal.

#### b. Data Laptop
Halaman untuk mengelola seluruh aset unit laptop di lab:
- **Tambah Laptop:** Klik tombol **+ Tambah Laptop**, isi nama unit, nomor seri barcode, kondisi, status, dan ruang rak simpan.
- **Edit & Hapus:** Gunakan ikon pensil untuk mengubah data atau ikon tempat sampah untuk menghapus.
- **Import Excel:** Klik **Import Excel**, unduh template resmi, isi data puluhan laptop sekaligus, lalu unggah kembali.

#### c. Data Maintenance
Halaman untuk mencatat dan memantau riwayat perbaikan laptop yang mengalami kendala teknis/fisik:
- **Filter Cepat:** Menyaring data berdasarkan status (*Semua, Dalam Perbaikan, Selesai*) atau unit laptop tertentu.
- **Tambah Maintenance:** Klik **Tambah Maintenance**, pilih laptop yang bermasalah, masukkan tanggal, deskripsi kerusakan, catatan/komentar tindakan teknisi, dan pilih status (*Dalam Perbaikan*).
- **Otomatisasi Status Unit:** Saat dicatat *Dalam Perbaikan*, status laptop di inventaris otomatis berubah menjadi **Maintenance** dan kondisinya menjadi **Rusak** (tidak dapat dipinjam siswa).
- **Selesai Perbaikan:** Saat unit selesai diperbaiki, klik tombol **Edit**, ubah status menjadi **Selesai**, dan isi komentar perbaikan. Sistem otomatis memulihkan status laptop kembali menjadi **Tersedia** dan kondisinya menjadi **Baik**.
- **Hapus Data:** Menghapus catatan perbaikan jika terjadi kesalahan input.

#### d. Data Siswa
Halaman untuk mengelola data siswa peminjam:
- **Tambah Siswa:** Masukkan NIS, Nama Lengkap, Jurusan (PPLG), dan Rombel (misal: *XI PPLG 2*).
- **Import Siswa:** Mendukung import massal file Excel untuk memasukkan data siswa satu angkatan baru sekaligus.

#### e. Data Guru
Halaman untuk mencatat guru pembimbing/pengajar:
- **Tambah Guru:** Masukkan nama guru, mata pelajaran yang diampu, dan nomor kontak aktif.
- Data guru akan muncul pada pilihan "Guru Penanggung Jawab" saat peminjaman.

#### f. ACC Booking
Halaman untuk menyetujui pengajuan pemesanan laptop dari siswa atau guru:
- **Indikator Badge:** Menampilkan angka jumlah pengajuan yang menunggu persetujuan.
- **Tab Status:** Menyaring daftar pengajuan (*Semua, Menunggu, Disetujui, Sedang Dipinjam, Selesai, Ditolak*).
- **Tombol Setujui (ACC):** Klik ACC dan masukkan catatan pengambilan (*pickup note*), misal: *"Ambil di Lab PPLG 1 jam ke-2"*.
- **Tombol Tolak:** Klik Tolak dan sertakan alasan penolakan jika unit sedang penuh.

#### g. Peminjaman Laptop
Halaman pelayanan sirkulasi peminjaman harian:
- **Scan Kartu Siswa:** Arahkan QR kartu pelajar ke kamera pemindai (atau ketik NIS manual). Data siswa otomatis terisi.
- **Deteksi Booking Otomatis:** Jika siswa sudah di-ACC booking-nya, unit laptop pesanannya langsung terkunci otomatis.
- **Scan Barcode Laptop:** Arahkan stiker barcode laptop ke kamera pemindai (atau ketik nomor seri).
- **Pilih Guru PJ & Ruang:** Tentukan guru pengajar dan kelas tempat laptop digunakan.
- **Simpan:** Klik **Simpan Peminjaman**. Status laptop berubah menjadi *Dipinjam*.

#### h. Pengembalian Laptop
Halaman penerimaan laptop setelah selesai dipakai:
- **Cari Pinjaman:** Pindai barcode laptop atau kartu siswa peminjam.
- **Pilih Guru Penerima:** Tentukan nama petugas yang menerima barang di lab.
- **Pemeriksaan Kondisi Fisik:**
  - **Baik / Kurang Baik:** Status laptop otomatis kembali menjadi **Tersedia** (siap dipinjam lagi).
  - **Rusak:** Status laptop otomatis dialihkan ke **Perbaikan (Maintenance)**.
- **Simpan:** Klik **Proses Pengembalian**. Transaksi selesai dicatat.

#### i. Mode Ujian (Peminjaman & Pengembalian)
Digunakan khusus saat asesmen massal sekolah (CBT / UKK):
- **Peminjaman Ujian:** Pilih guru pengawas, ruang lab, lalu centang unit laptop yang dipakai (tersedia tombol *Pilih Semua*).
- **Pengembalian Bertahap:** Siswa yang selesai ujian duluan dapat langsung mengembalikan laptop satu per satu.
- **Scan Barcode Cepat:** Scanner dapat digunakan langsung di halaman pengembalian ujian untuk mencari unit secara instan.
- **Pengembalian Massal (Bulk):** Mengembalikan seluruh sisa laptop di ruangan sekaligus dengan satu klik.
- **Auto-Close:** Jika seluruh unit laptop sudah lengkap kembali, sesi ujian otomatis ditutup (*Selesai*).

#### j. Riwayat Sirkulasi
Halaman rekaman jejak audit sirkulasi laboratorium:
- **Tab Reguler:** Seluruh riwayat pinjam-kembali harian siswa.
- **Tab Ujian:** Seluruh arsip sesi peminjaman ujian massal.
- **Tab Perbaikan:** Catatan laptop yang pernah/sedang diperbaiki di lab.

#### k. Laporan Rekap
Halaman rekapitulasi data untuk pihak sekolah:
- **Filter Periode:** Pilih bulan dan tahun laporan.
- **Ringkasan KPI:** Menampilkan total transaksi, durasi pakai rata-rata, dan insiden kerusakan unit.
- **Export Excel:** Mengunduh file rekap `.xlsx` yang sudah diformat rapi.
- **Cetak PDF:** Membuka pratinjau cetak resmi lengkap dengan **Kop Surat SMK Wikrama Bogor** dan kolom tanda tangan pengesahan Kepala Lab.

---

### 4. User Siswa & Guru

#### a. Halaman Booking Mandiri
Formulir publik yang bisa diakses tanpa login di alamat `/booking`:
- **Pilih Peran:** Siswa (ketik NIS ➔ data nama & kelas otomatis muncul) atau Guru.
- **Jadwal & Ruangan:** Masukkan tanggal pinjam, jam mulai, jam selesai, dan ruang kelas.
- **Aturan H-1:** Peminjaman lebih dari 1 unit wajib dipesan minimal H-1 sebelum hari H.
- **Pilih Laptop:** Pilih unit laptop yang statusnya masih tersedia.
- **Centang SOP Lab:** Centang persetujuan aturan lab ➔ Klik **Kirim Pengajuan Booking**.

#### b. Halaman Cek Status Booking
Halaman mandiri untuk memantau status pengajuan di alamat `/booking/cek-status`:
- Masukkan NIS atau Nama Peminjam.
- Sistem menampilkan status pengajuan secara transparan:
  - 🟡 **Menunggu:** Sedang ditinjau petugas.
  - 🟢 **Disetujui:** Sudah di-ACC (bisa dibaca catatan tempat & waktu pengambilan unit).
  - 🔵 **Sedang Dipinjam:** Laptop fisik sedang digunakan.
  - ⚪ **Sudah Kembali:** Laptop sudah selesai dikembalikan.
  - 🔴 **Ditolak:** Pengajuan ditolak (alasan tertera jelas di layar).

---

*Buku Panduan Pengguna E-lap PPLG SMK Wikrama Bogor*

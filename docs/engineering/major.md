# Objective

Mengelola master jurusan yang digunakan oleh data siswa.

# Acceptance Criteria

- [ ] Jurusan dapat ditambah.
- [ ] Jurusan dapat diubah.
- [ ] Jurusan dapat dihapus.
- [ ] Nama jurusan dapat digunakan pada import siswa.
- [ ] Jurusan yang sedang digunakan siswa tidak dihapus tanpa aturan khusus.

**Out of scope:** subjurusan dan grouping kompetensi keahlian tambahan.

# Table

**Table name:** `majors`

**Model:** `App\Models\Major`

**Migration:** `2026_09_24_052214_create_majors_table.php`

| Kolom | Tipe | Null |
|---|---|---|
| id_major | bigint (PK) | No |
| name_major | varchar(100) | No |

**Relasi:** `Major` hasMany `Student`.

# Controller & Route

Belum ada `MajorController`.

Route yang diperlukan:

| Method | URL | Route name |
|---|---|---|
| GET | `/jurusan` | major.index |
| POST | `/jurusan` | major.store |
| PUT/PATCH | `/jurusan/{major}` | major.update |
| DELETE | `/jurusan/{major}` | major.destroy |

# View (Blade)

Belum ada halaman khusus.

Komponen yang diperlukan:

- Daftar jurusan.
- Modal tambah jurusan.
- Modal edit jurusan.
- Tombol hapus.
- Informasi jumlah siswa dalam setiap jurusan.

# Flow

1. Pengguna membuka halaman Jurusan.
2. Sistem memuat daftar jurusan.
3. Pengguna menambah atau mengubah nama jurusan.
4. Sistem menyimpan perubahan.
5. Data siswa dapat memilih `id_major`.
6. Import siswa dapat mencari jurusan berdasarkan `name_major`.

# Edge Cases

- Nama jurusan kosong.
- Nama jurusan duplikat.
- Jurusan masih digunakan siswa.
- Import siswa menggunakan nama jurusan yang tidak ada.

# Testing

- [ ] Create jurusan.
- [ ] Update jurusan.
- [ ] Delete jurusan kosong.
- [ ] Delete jurusan yang dipakai ditolak.
- [ ] Nama jurusan tersedia pada dropdown siswa.

# Deployment

- Jalankan migrasi `majors`.
- Pastikan data PPLG tersedia.

# Changelog & Catatan

- Model dan tabel sudah tersedia.
- Tidak ada UI atau controller saat ini.

# Definition of Done

- [ ] Controller dan route tersedia.
- [ ] UI tersedia.
- [ ] Validasi duplikat tersedia.
- [ ] Relasi siswa diperiksa sebelum penghapusan.

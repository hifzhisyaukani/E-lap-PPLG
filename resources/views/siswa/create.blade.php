<!-- MODAL TAMBAH DATA SISWA -->
<div class="modal fade" id="tambahSiswaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 520px;">
        <div class="modal-content border-0 shadow-lg rounded-4 p-3 bg-white">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-dark fs-5">Tambah Data Siswa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <hr class="my-3" style="border-color: #E2E8F0;">
            <form action="{{ route('siswa.store') }}" method="POST">
                @csrf
                <div class="modal-body py-0 d-flex flex-column gap-3">
                    <div>
                        <label class="form-label fw-semibold small mb-1">Nomor Induk Siswa (NIS)</label>
                        <input type="text" name="nis" class="form-control bg-light border-0 py-2 px-3 rounded-3"
                            placeholder="Masukkan NIS..." required>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small mb-1">Nama Lengkap</label>
                        <input type="text" name="name" class="form-control bg-light border-0 py-2 px-3 rounded-3"
                            placeholder="Masukkan nama lengkap..." required>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small mb-1">Jurusan</label>
                        <select name="id_major" class="form-select bg-light border-0 py-2 px-3 rounded-3" required>
                            <option value="" disabled selected>Pilih Jurusan</option>
                            @foreach ($majors as $major)
                                <option value="{{ $major->id_major }}">{{ $major->name_major }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small mb-1">Kelas Kejuruan (Rombel)</label>
                        <select name="rombel" class="form-select bg-light border-0 py-2 px-3 rounded-3" required>
                            <option value="" disabled selected>Pilih Rombel</option>
                            <option value="XII PPLG 1">XII PPLG 1</option>
                            <option value="XII PPLG 2">XII PPLG 2</option>
                            <option value="XII PPLG 3">XII PPLG 3</option>
                            <option value="XI PPLG 1">XI PPLG 1</option>
                            <option value="XI PPLG 2">XI PPLG 2</option>
                            <option value="X PPLG 1">X PPLG 1</option>
                            <option value="X PPLG 2">X PPLG 2</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-4">
                    <button type="button" class="btn btn-link text-muted text-decoration-none"
                        data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4 py-2 rounded-3">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>
</div>
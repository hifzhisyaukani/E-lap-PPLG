<!-- MODAL EDIT SISWA DINAMIS -->
<div class="modal fade" id="editSiswaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 520px;">
        <div class="modal-content border-0 shadow-lg rounded-4 p-3 bg-white">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Edit Data Siswa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <hr class="my-3" style="border-color: #E2E8F0;">
            <form id="formEditSiswa" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body py-0 d-flex flex-column gap-3">
                    <div>
                        <label class="form-label fw-semibold small mb-1">NIS</label>
                        <input type="text" id="edit_nis" name="nis"
                            class="form-control bg-light border-0 py-2 px-3 rounded-3" required>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small mb-1">Nama Lengkap</label>
                        <input type="text" id="edit_name" name="name"
                            class="form-control bg-light border-0 py-2 px-3 rounded-3" required>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small mb-1">Jurusan</label>
                        <select id="edit_id_major" name="id_major"
                            class="form-select bg-light border-0 py-2 px-3 rounded-3" required>
                            @foreach($majors as $major)
                                <option value="{{ $major->id_major }}">{{ $major->name_major }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small mb-1">Rombel</label>
                        <!-- Biar gampang, input text biasa atau samain select option-nya kayak di file create -->
                        <input type="text" id="edit_rombel" name="rombel"
                            class="form-control bg-light border-0 py-2 px-3 rounded-3" required>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-4">
                    <button type="button" class="btn btn-link text-muted text-decoration-none"
                        data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4 py-2 rounded-3">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
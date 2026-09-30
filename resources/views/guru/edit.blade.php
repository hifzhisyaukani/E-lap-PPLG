<div class="modal fade" id="editGuruModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 520px;">
        <div class="modal-content border-0 shadow-lg rounded-4 p-3 bg-white">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-dark fs-5">Edit Data Guru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <hr class="my-3" style="border-color: #E2E8F0;">
            <form id="formEditGuru" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body py-0 d-flex flex-column gap-3">
                    <div>
                        <label class="form-label fw-semibold small mb-1">Nama Lengkap</label>
                        <input type="text" id="edit_name" name="name"
                            class="form-control bg-light border-0 py-2 px-3 rounded-3" required>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small mb-1">Mata Pelajaran</label>
                        <input type="text" id="edit_subject" name="subject"
                            class="form-control bg-light border-0 py-2 px-3 rounded-3">
                    </div>
                    <div>
                        <label class="form-label fw-semibold small mb-1">No. HP / WA</label>
                        <input type="text" id="edit_phone" name="phone"
                            class="form-control bg-light border-0 py-2 px-3 rounded-3">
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
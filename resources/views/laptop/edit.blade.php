<div class="modal fade" id="editLaptopModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 520px;">
        <div class="modal-content border-0 shadow-lg rounded-4 p-3 bg-white">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Edit Data Laptop</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <hr class="my-3" style="border-color: #E2E8F0;">
            <form id="formEditLaptop" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body py-0 d-flex flex-column gap-3">
                    <div>
                        <label class="form-label fw-semibold small mb-1">Nama Barang</label>
                        <input type="text" id="edit_name" name="name"
                            class="form-control bg-light border-0 py-2 px-3 rounded-3" required>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small mb-1">ID Barang</label>
                        <input type="text" id="edit_serial" name="serial_number"
                            class="form-control bg-light border-0 py-2 px-3 rounded-3" required>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small mb-1">Kondisi</label>
                        <select id="edit_condition" name="condition"
                            class="form-select bg-light border-0 py-2 px-3 rounded-3" required>
                            <option value="baik">Baik</option>
                            <option value="kurang_baik">Kurang Baik</option>
                            <option value="rusak">Rusak</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small mb-1">Status</label>
                        <select id="edit_status" name="status" class="form-select bg-light border-0 py-2 px-3 rounded-3"
                            required>
                            <option value="tersedia">Tersedia</option>
                            <option value="dipinjam">Dipinjam</option>
                            <option value="ujian">Ujian</option>
                            <option value="maintenance">Maintenance</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small mb-1">Ruangan</label>
                        <input type="text" id="edit_room" name="room"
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
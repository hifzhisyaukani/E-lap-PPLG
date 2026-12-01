<div class="modal fade" id="editMaintenanceModal" tabindex="-1" aria-labelledby="editMaintenanceLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <form id="formEditMaintenance" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="editMaintenanceLabel">Edit Data Maintenance</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label for="edit_id_laptop" class="form-label fw-semibold small">Laptop</label>
                        <select name="id_laptop" id="edit_id_laptop" class="form-select" required>
                            <option value="">Pilih Laptop</option>
                            @foreach ($laptops as $laptop)
                                <option value="{{ $laptop->id_laptop }}">{{ $laptop->name }} ({{ $laptop->serial_number }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="edit_tanggal" class="form-label fw-semibold small">Tanggal</label>
                        <input type="date" name="tanggal" id="edit_tanggal" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_kerusakan" class="form-label fw-semibold small">Kerusakan</label>
                        <textarea name="kerusakan" id="edit_kerusakan" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="edit_komentar" class="form-label fw-semibold small">Komentar</label>
                        <textarea name="komentar" id="edit_komentar" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="edit_status" class="form-label fw-semibold small">Status</label>
                        <select name="status" id="edit_status" class="form-select" required>
                            <option value="dalam_perbaikan">Dalam Perbaikan</option>
                            <option value="selesai">Selesai</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-bold rounded-3">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

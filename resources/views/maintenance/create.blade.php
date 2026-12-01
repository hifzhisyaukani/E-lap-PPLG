<div class="modal fade" id="tambahMaintenanceModal" tabindex="-1" aria-labelledby="tambahMaintenanceLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <form action="{{ route('maintenance.store') }}" method="POST">
                @csrf
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="tambahMaintenanceLabel">Tambah Data Maintenance</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label for="id_laptop" class="form-label fw-semibold small">Laptop</label>
                        <select name="id_laptop" id="id_laptop" class="form-select" required>
                            <option value="">Pilih Laptop</option>
                            @foreach ($laptops as $laptop)
                                <option value="{{ $laptop->id_laptop }}">{{ $laptop->name }} ({{ $laptop->serial_number }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="tanggal" class="form-label fw-semibold small">Tanggal</label>
                        <input type="date" name="tanggal" id="tanggal" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="mb-3">
                        <label for="kerusakan" class="form-label fw-semibold small">Kerusakan</label>
                        <textarea name="kerusakan" id="kerusakan" class="form-control" rows="3" placeholder="Deskripsi kerusakan..." required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="komentar" class="form-label fw-semibold small">Komentar</label>
                        <textarea name="komentar" id="komentar" class="form-control" rows="2" placeholder="Catatan tambahan (opsional)"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="status" class="form-label fw-semibold small">Status</label>
                        <select name="status" id="status" class="form-select" required>
                            <option value="dalam_perbaikan">Dalam Perbaikan</option>
                            <option value="selesai">Selesai</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-bold rounded-3">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

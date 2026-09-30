<div class="modal fade" id="tambahLaptopModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 520px;">
        <div class="modal-content border-0 shadow-lg rounded-4 p-3 bg-white">
            <div class="modal-header border-0 pb-0 d-flex justify-content-between align-items-center">
                <h5 class="modal-title fw-bold text-dark fs-5">Tambah Data Laptop</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <hr class="my-3" style="border-color: #E2E8F0;">
            <form action="{{ route('laptop.store') }}" method="POST">
                @csrf
                <div class="modal-body py-0 d-flex flex-column gap-3">
                    <div>
                        <label class="form-label fw-semibold text-dark small mb-1">Nama Laptop</label>
                        <input type="text" name="name" class="form-control bg-light border-0 py-2 px-3 rounded-3"
                            placeholder="Contoh: Lenovo Thinkpad T480" required>
                    </div>
                    <div>
                        <label class="form-label fw-semibold text-dark small mb-1">Serial Number</label>
                        <input type="text" name="serial_number"
                            class="form-control bg-light border-0 py-2 px-3 rounded-3"
                            placeholder="Masukkan Serial Number..." required>
                    </div>
                    <div>
                        <label class="form-label fw-semibold text-dark small mb-1">Kondisi</label>
                        <select name="condition" class="form-select bg-light border-0 py-2 px-3 rounded-3" required>
                            <option value="baik" selected>Baik</option>
                            <option value="kurang_baik">Kurang Baik</option>
                            <option value="rusak">Rusak</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label fw-semibold text-dark small mb-1">Status</label>
                        <select name="status" class="form-select bg-light border-0 py-2 px-3 rounded-3" required>
                            <option value="tersedia" selected>Tersedia</option>
                            <option value="dipinjam">Dipinjam</option>
                            <option value="ujian">Ujian</option>
                            <option value="maintenance">Maintenance</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label fw-semibold text-dark small mb-1">Ruangan (Opsional)</label>
                        <input type="text" name="room" class="form-control bg-light border-0 py-2 px-3 rounded-3"
                            placeholder="Contoh: Lab PPLG 1">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-4 d-flex justify-content-end align-items-center gap-3">
                    <button type="button" class="btn btn-link text-decoration-none fw-semibold text-muted p-0 m-0"
                        data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4 py-2 rounded-3">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>
</div>
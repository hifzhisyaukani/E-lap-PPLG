<!-- MODAL IMPORT DATA SISWA -->
<div class="modal fade" id="importSiswaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 p-3 bg-white">
            <div class="modal-header border-0 pb-2 d-flex justify-content-between align-items-center">
                <h4 class="modal-title fw-bold text-dark" style="font-weight: 800; color: #1e293b;">Import Excel Siswa
                </h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('siswa.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body py-2 d-flex flex-column gap-3">
                    <div class="alert rounded-3 mb-0"
                        style="background-color: #d9f7ff; border: 1px solid #a3e6ff; color: #005b7f; font-size: 14px; padding: 16px;">
                        Silakan unduh template Excel terlebih dahulu, isi data sesuai format, lalu unggah file tersebut.
                    </div>
                    <a href="{{ route('template.download') }}"
                        class="btn btn-outline-primary w-100 rounded-3 py-2 fw-bold" style="border-width: 1px;">
                        Unduh Template Excel
                    </a>
                    <div class="mt-2">
                        <label class="form-label fw-semibold text-dark small mb-2"
                            style="color: #334155; font-size: 14px;">Unggah File (.xlsx, .xls, .csv)</label>
                        <input type="file" name="file" class="form-control py-2 rounded-3" accept=".xlsx,.xls,.csv"
                            required>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-3 pb-2 d-flex justify-content-end align-items-center gap-3">
                    <button type="button" class="btn btn-link text-decoration-none fw-bold p-0 m-0"
                        data-bs-dismiss="modal" style="color: #64748b; font-size: 14px;">Batal</button>
                    <button type="submit" class="btn fw-bold px-4 py-2 rounded-3 text-white"
                        style="background-color: #198754; font-size: 14px;">Import Data</button>
                </div>
            </form>
        </div>
    </div>
</div>
@extends('layout.app')

@push('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
@endpush

@section('content')
    <div class="container-fluid p-4">
        <!-- HEADER HALAMAN -->
        <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
            <div>
                <h1 class="h3 fw-bold text-dark mb-1">Data Siswa</h1>
                <p class="text-muted small mb-0">Kelola data siswa seluruh rombel dengan DataTables</p>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show rounded-3 mb-4" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if (session('import_errors'))
            <div class="alert alert-warning alert-dismissible fade show rounded-3 mb-4" role="alert">
                <strong>Perhatian:</strong> {{ session('import_errors') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <!-- FILTER ROMBEL -->
                <div class="d-flex align-items-center gap-2">
                    <label class="text-muted small fw-semibold">Filter Rombel:</label>
                    <select id="filter-rombel" class="form-select bg-light border-0 small" style="width: 200px;">
                        <option value="">Semua Rombel</option>
                        <option value="XII PPLG 1">XII PPLG 1</option>
                        <option value="XII PPLG 2">XII PPLG 2</option>
                        <option value="XI PPLG 1">XI PPLG 1</option>
                        <option value="XI PPLG 2">XI PPLG 2</option>
                        <option value="X PPLG 1">X PPLG 1</option>
                        <option value="X PPLG 2">X PPLG 2</option>
                    </select>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-success fw-bold text-white px-3 py-2 rounded-3"
                        data-bs-toggle="modal" data-bs-target="#importSiswaModal">
                        Import Excel
                    </button>
                    <button type="button" class="btn btn-primary fw-bold text-white px-3 py-2 rounded-3"
                        data-bs-toggle="modal" data-bs-target="#tambahSiswaModal">
                        Tambah Siswa
                    </button>
                </div>
            </div>

            <!-- TABEL YAJRA -->
            <div class="table-responsive">
                <table class="table table-hover align-middle w-100" id="table-siswa">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th>Nomor Induk (NIS)</th>
                            <th>Nama Lengkap</th>
                            <th>Rombel</th>
                            <th class="text-end" style="width: 150px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- SEMUA MODAL DIPANGGIL DI SINI -->
    @include('siswa.create')
    @include('siswa.edit')
    @include('siswa.import')

@endsection

@push('script')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script>
        $(document).ready(function () {
            let table = $('#table-siswa').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('siswa.index') }}',
                    data: function (d) {
                        d.rombel = $('#filter-rombel').val();
                    }
                },
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'nis', name: 'nis' },
                    { data: 'name', name: 'name' },
                    { data: 'rombel', name: 'rombel' },
                    { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-end' },
                ]
            });

            $('#filter-rombel').change(function () {
                table.ajax.reload();
            });

            $('body').on('click', '.btn-edit', function () {
                $('#formEditSiswa').attr('action', '/siswa/' + $(this).data('id'));
                $('#edit_nis').val($(this).data('nis'));
                $('#edit_name').val($(this).data('name'));
                $('#edit_id_major').val($(this).data('id_major'));
                $('#edit_rombel').val($(this).data('rombel'));
            });
        });
    </script>
@endpush
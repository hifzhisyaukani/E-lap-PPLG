@extends('layout.app')

@push('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
@endpush

@section('content')
    <div class="container-fluid p-4">
        <!-- HEADER HALAMAN -->
        <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
            <div>
                <h1 class="h3 fw-bold text-dark mb-1">Data Laptop</h1>
                <p class="text-muted small mb-0">Kelola inventaris data laptop dengan Yajra DataTables</p>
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
                <!-- FILTER STATUS AJAX -->
                <div class="d-flex align-items-center gap-2">
                    <label class="text-muted small fw-semibold">Filter Status:</label>
                    <select id="filter-status" class="form-select bg-light border-0 small" style="width: 200px;">
                        <option value="">Semua Status</option>
                        <option value="tersedia">Tersedia</option>
                        <option value="dipinjam">Dipinjam</option>
                        <option value="ujian">Ujian</option>
                        <option value="maintenance">Maintenance</option>
                    </select>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-success fw-bold text-white px-3 py-2 rounded-3" data-bs-toggle="modal" data-bs-target="#importLaptopModal">
                        Import Excel
                    </button>
                    <button type="button" class="btn btn-primary fw-bold text-white px-3 py-2 rounded-3" data-bs-toggle="modal" data-bs-target="#tambahLaptopModal">
                        Tambah Laptop
                    </button>
                </div>
            </div>

            <!-- TABEL YAJRA -->
            <div class="table-responsive">
                <table class="table table-hover align-middle w-100" id="table-laptop">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th>Nama Barang</th>
                            <th>ID Barang</th>
                            <th>Kondisi</th>
                            <th>Status</th>
                            <th>Ruangan</th>
                            <th class="text-end" style="width: 150px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- PANGGIL MODAL DARI FILE PARTIALS -->
    @include('laptop.create')
    @include('laptop.edit')
    @include('laptop.import')

@endsection

@push('script')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script>
        $(document).ready(function() {
            let table = $('#table-laptop').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('laptop.index') }}',
                    data: function (d) {
                        d.status = $('#filter-status').val();
                    }
                },
                columns: [
                    {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
                    {data: 'name', name: 'name'},
                    {data: 'serial_number', name: 'serial_number'},
                    {data: 'condition', name: 'condition'},
                    {data: 'status', name: 'status'},
                    {data: 'room', name: 'room'},
                    {data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-end'},
                ]
            });

            $('#filter-status').change(function(){
                table.ajax.reload();
            });

            $('body').on('click', '.btn-edit', function () {
                $('#formEditLaptop').attr('action', '/laptop/' + $(this).data('id'));
                $('#edit_name').val($(this).data('name'));
                $('#edit_serial').val($(this).data('serial'));
                $('#edit_condition').val($(this).data('condition'));
                $('#edit_status').val($(this).data('status'));
                $('#edit_room').val($(this).data('room'));
            });
        });
    </script>
@endpush
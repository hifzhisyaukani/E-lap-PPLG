@extends('layout.app')

@push('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
@endpush

@section('content')
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
            <div>
                <h1 class="h4 fw-bold text-dark mb-1">Data Maintenance</h1>
                <p class="text-muted small mb-0">Riwayat kerusakan dan perbaikan laptop</p>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">

            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <label class="text-muted small fw-semibold">Filter Status:</label>
                    <select id="filter-status" class="form-select bg-light border-0 small" style="width: 200px;">
                        <option value="">Semua Status</option>
                        <option value="dalam_perbaikan">Dalam Perbaikan</option>
                        <option value="selesai">Selesai</option>
                    </select>

                    <label class="text-muted small fw-semibold ms-2">Filter Laptop:</label>
                    <select id="filter-laptop" class="form-select bg-light border-0 small" style="width: 250px;">
                        <option value="">Semua Laptop</option>
                        @foreach ($laptops as $laptop)
                            <option value="{{ $laptop->id_laptop }}">{{ $laptop->name }} ({{ $laptop->serial_number }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-primary fw-bold text-white px-3 py-2 rounded-3" data-bs-toggle="modal" data-bs-target="#tambahMaintenanceModal">
                        Tambah Maintenance
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle w-100" id="table-maintenance">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th>Tanggal</th>
                            <th>Laptop</th>
                            <th>Kerusakan</th>
                            <th>Komentar</th>
                            <th>Status</th>
                            <th>Dilaporkan Oleh</th>
                            <th class="text-end" style="width: 150px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    @include('maintenance.create')
    @include('maintenance.edit')

@endsection

@push('script')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script>
        $(document).ready(function() {
            let table = $('#table-maintenance').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('maintenance.index') }}',
                    data: function (d) {
                        d.status = $('#filter-status').val();
                        d.id_laptop = $('#filter-laptop').val();
                    }
                },
                order: [[1, 'desc']],
                columns: [
                    {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
                    {data: 'tanggal', name: 'tanggal'},
                    {data: 'laptop_name', name: 'laptop.name'},
                    {data: 'kerusakan', name: 'kerusakan'},
                    {data: 'komentar', name: 'komentar', defaultContent: '-'},
                    {data: 'status', name: 'status'},
                    {data: 'reporter_name', name: 'reporter.name', orderable: false},
                    {data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-end'},
                ]
            });

            $('#filter-status, #filter-laptop').change(function(){
                table.ajax.reload();
            });

            $('body').on('click', '.btn-edit', function () {
                $('#formEditMaintenance').attr('action', '/maintenance/' + $(this).data('id'));
                $('#edit_id_laptop').val($(this).data('id_laptop'));
                $('#edit_tanggal').val($(this).data('tanggal'));
                $('#edit_kerusakan').val($(this).data('kerusakan'));
                $('#edit_komentar').val($(this).data('komentar'));
                $('#edit_status').val($(this).data('status'));
            });
        });
    </script>
@endpush

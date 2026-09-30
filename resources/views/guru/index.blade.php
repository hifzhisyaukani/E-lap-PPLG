@extends('layout.app')

@push('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
@endpush

@section('content')
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
            <div>
                <h1 class="h3 fw-bold text-dark mb-1">Data Guru</h1>
                <p class="text-muted small mb-0">Kelola data guru dengan Yajra DataTables</p>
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
            <div class="d-flex justify-content-end mb-4 gap-2">
                <button type="button" class="btn btn-success fw-bold text-white px-3 py-2 rounded-3" data-bs-toggle="modal"
                    data-bs-target="#importGuruModal">
                    Import Excel
                </button>
                <button type="button" class="btn btn-primary fw-bold text-white px-3 py-2 rounded-3" data-bs-toggle="modal"
                    data-bs-target="#tambahGuruModal">
                    Tambah Guru
                </button>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-4 w-100" id="table-guru">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th>Nama Lengkap</th>
                            <th>Mata Pelajaran</th>
                            <th>No. HP / WA</th>
                            <th class="text-end" style="width: 150px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    @include('guru.create')
    @include('guru.edit')
    @include('guru.import')

@endsection

@push('script')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script>
        $(document).ready(function () {
            $('#table-guru').DataTable({
                processing: true,
                serverSide: true,
                ajax: '{{ route('guru.index') }}',
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'name', name: 'name' },
                    { data: 'subject', name: 'subject' },
                    { data: 'phone', name: 'phone' },
                    { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-end' },
                ]
            });

            $('body').on('click', '.btn-edit', function () {
                $('#formEditGuru').attr('action', '/guru/' + $(this).data('id'));
                $('#edit_name').val($(this).data('name'));
                $('#edit_subject').val($(this).data('subject'));
                $('#edit_phone').val($(this).data('phone'));
            });
        });
    </script>
@endpush
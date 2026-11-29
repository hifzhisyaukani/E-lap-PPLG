@extends('layout.app')

@push('style')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">

    <style>
        #history-table {
            min-width: 980px;
        }

        #history-table thead th {
            white-space: nowrap;
            background: #f8fafc;
            color: #64748b;
            font-size: 12px;
            padding: 10px 12px;
            border-bottom: 1px solid #e2e8f0;
        }

        #history-table tbody td {
            vertical-align: middle;
            font-size: 13px;
            padding: 10px 12px;
        }

        .history-category {
            min-height: 36px;
            padding: 7px 14px;
        }

        #history-table_wrapper .dataTables_filter {
            margin-bottom: 0;
        }

        #history-table_wrapper .dataTables_filter label {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0;
            color: #64748b;
            font-size: 13px;
        }

        #history-table_wrapper .dataTables_filter input {
            width: 220px;
            height: 38px;
            margin: 0;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background: #f8fafc;
            padding: 7px 10px;
            outline: none;
        }

        #history-table_wrapper .dataTables_info {
            color: #64748b;
            font-size: 12px;
            padding-top: 8px;
        }

        #history-table_wrapper .pagination {
            margin: 0;
        }

        #history-table_wrapper .page-link {
            min-width: 38px;
            text-align: center;
            border-radius: 7px;
            margin-left: 4px;
            font-size: 12px;
        }

        #history-table_wrapper .page-item.active .page-link {
            background: #2563eb;
            border-color: #2563eb;
        }
    </style>
@endpush

@section('content')
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
            <div>
                <h1 class="h4 fw-bold text-dark mb-1">Riwayat Transaksi Laptop</h1>
                <p class="text-muted small mb-0">Catatan transaksi reguler, ujian, dan maintenance laptop</p>
            </div>
            <div class="bg-white border px-3 py-2 rounded-pill shadow-sm">
                <span class="text-dark small" id="current-date">Memuat tanggal...</span>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
                <div class="d-flex gap-2 flex-wrap" id="history-category">
                    <button type="button" class="btn btn-primary btn-sm rounded-pill history-category" data-category="semua">
                        Semua Transaksi
                    </button>
                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill history-category" data-category="reguler">
                        Reguler
                    </button>
                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill history-category" data-category="ujian">
                        Ujian
                    </button>
                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill history-category" data-category="maintenance">
                        Maintenance
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table id="history-table" class="table table-hover align-middle mb-0 w-100">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Jenis Transaksi</th>
                            <th>Siswa / Kelas</th>
                            <th>Laptop</th>
                            <th>Tanggal</th>
                            <th>Penanggung Jawab</th>
                            <th>Ruang</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const dateElement = document.getElementById('current-date');

            if (dateElement) {
                dateElement.textContent = new Date().toLocaleDateString('id-ID', {
                    weekday: 'long',
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric'
                });
            }

            let category = 'semua';

            const table = $('#history-table').DataTable({
                processing: true,
                serverSide: true,
                searching: true,
                pageLength: 10,
                dom: '<"d-flex justify-content-end align-items-center mb-3"f>t<"d-flex justify-content-between align-items-center mt-3"ip>',
                ajax: {
                    url: '{{ route('riwayat.data') }}',
                    data: function (data) {
                        data.category = category;
                    }
                },
                columns: [
                    {
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'category',
                        name: 'category'
                    },
                    {
                        data: 'student',
                        name: 'student',
                        render: function (data, type, row) {
                            return '<div class="fw-semibold text-dark">' +
                                $('<div>').text(data).html() +
                                '</div><div class="text-muted small">' +
                                $('<div>').text(row.student_detail).html() +
                                '</div>';
                        }
                    },
                    {
                        data: 'laptop',
                        name: 'laptop',
                        render: function (data, type, row) {
                            return '<span class="fw-bold text-primary">' +
                                $('<div>').text(data).html() +
                                '</span>';
                        }
                    },
                    {
                        data: 'date',
                        name: 'date_sort'
                    },
                    {
                        data: 'officer',
                        name: 'officer',
                        render: function (data) {
                            return '<span class="fw-medium text-dark">' + $('<div>').text(data).html() + '</span>';
                        }
                    },
                    {
                        data: 'room',
                        name: 'room'
                    },
                    {
                        data: 'status',
                        name: 'status',
                        className: 'text-end'
                    }
                ],
                language: {
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ transaksi',
                    infoEmpty: 'Tidak ada transaksi',
                    zeroRecords: 'Data riwayat tidak ditemukan',
                    paginate: {
                        previous: 'Sebelumnya',
                        next: 'Selanjutnya'
                    }
                },
                order: []
            });

            document.querySelectorAll('#history-category button').forEach(function (button) {
                button.addEventListener('click', function () {
                    document.querySelectorAll('#history-category button').forEach(function (item) {
                        item.classList.remove('btn-primary');
                        item.classList.add('btn-outline-primary');
                    });

                    button.classList.remove('btn-outline-primary');
                    button.classList.add('btn-primary');

                    category = button.dataset.category;
                    table.ajax.reload();
                });
            });
        });
    </script>
@endpush

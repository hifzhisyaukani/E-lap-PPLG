<table>
    <thead>
        <tr>
            <th colspan="15" style="font-size: 14px; font-weight: bold; text-align: center;">
                REKAPITULASI PEMINJAMAN LAPTOP LABORATORIUM PPLG
            </th>
        </tr>
        <tr>
            <th colspan="15" style="font-size: 12px; font-weight: bold; text-align: center;">
                SMK WIKRAMA BOGOR
            </th>
        </tr>
        <tr>
            <th colspan="15" style="font-size: 10px; text-align: center; font-style: italic;">
                Periode: Bulan {{ $monthName }} {{ $year }} (Kategori: {{ ucfirst($category) }})
            </th>
        </tr>
        <tr>
            <th colspan="15"></th>
        </tr>
        <tr>
            <th colspan="2" style="font-weight: bold; background-color: #E2E8F0;">Ringkasan Data:</th>
            <th colspan="13"></th>
        </tr>
        <tr>
            <td style="background-color: #F8FAFC;">Total Transaksi:</td>
            <td style="font-weight: bold; text-align: left;">{{ $stats['total'] }}</td>
            <td colspan="13"></td>
        </tr>
        <tr>
            <td style="background-color: #F8FAFC;">Sudah Dikembalikan:</td>
            <td style="font-weight: bold; color: #166534; text-align: left;">{{ $stats['returned'] }}</td>
            <td colspan="13"></td>
        </tr>
        <tr>
            <td style="background-color: #F8FAFC;">Sedang Dipinjam:</td>
            <td style="font-weight: bold; color: #92400E; text-align: left;">{{ $stats['borrowed'] }}</td>
            <td colspan="13"></td>
        </tr>
        <tr>
            <td style="background-color: #F8FAFC;">Terlambat (Overdue):</td>
            <td style="font-weight: bold; color: #991B1B; text-align: left;">{{ $stats['overdue'] }}</td>
            <td colspan="13"></td>
        </tr>
        <tr>
            <td style="background-color: #F8FAFC;">Transaksi dengan kerusakan:</td>
            <td style="font-weight: bold; color: #991B1B; text-align: left;">{{ $stats['damaged'] }}</td>
            <td colspan="13"></td>
        </tr>
        <tr>
            <td style="background-color: #F8FAFC;">Transaksi dengan kehilangan:</td>
            <td style="font-weight: bold; color: #334155; text-align: left;">{{ $stats['lost'] }}</td>
            <td colspan="13"></td>
        </tr>
        <tr>
            <th colspan="15"></th>
        </tr>
        <tr>
            <th style="font-weight: bold; background-color: #2563EB; color: #FFFFFF; text-align: center;">No</th>
            <th style="font-weight: bold; background-color: #2563EB; color: #FFFFFF; text-align: center;">Kode Transaksi</th>
            <th style="font-weight: bold; background-color: #2563EB; color: #FFFFFF;">Jenis</th>
            <th style="font-weight: bold; background-color: #2563EB; color: #FFFFFF;">Peminjam</th>
            <th style="font-weight: bold; background-color: #2563EB; color: #FFFFFF;">NIS / Keterangan</th>
            <th style="font-weight: bold; background-color: #2563EB; color: #FFFFFF;">No. Seri Laptop</th>
            <th style="font-weight: bold; background-color: #2563EB; color: #FFFFFF;">Nama / Model Laptop</th>
            <th style="font-weight: bold; background-color: #2563EB; color: #FFFFFF; text-align: center;">Waktu Pinjam</th>
            <th style="font-weight: bold; background-color: #2563EB; color: #FFFFFF; text-align: center;">Waktu Kembali</th>
            <th style="font-weight: bold; background-color: #2563EB; color: #FFFFFF; text-align: center;">Ruangan</th>
            <th style="font-weight: bold; background-color: #2563EB; color: #FFFFFF;">PJ Peminjaman</th>
            <th style="font-weight: bold; background-color: #2563EB; color: #FFFFFF;">PJ Pengembalian</th>
            <th style="font-weight: bold; background-color: #2563EB; color: #FFFFFF;">Kondisi Kembali</th>
            <th style="font-weight: bold; background-color: #2563EB; color: #FFFFFF;">Catatan Kerusakan / Kehilangan</th>
            <th style="font-weight: bold; background-color: #2563EB; color: #FFFFFF; text-align: center;">Status</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($loans as $index => $item)
            <tr>
                <td style="text-align: center;">{{ $index + 1 }}</td>
                <td style="text-align: center;">{{ $item['code'] }}</td>
                <td>{{ $item['type'] }}</td>
                <td>{{ $item['borrower'] }}</td>
                <td>{{ $item['identity'] }}</td>
                <td style="text-align: left;">{{ $item['laptop_sn'] }}</td>
                <td>{{ $item['laptop_name'] }}</td>
                <td style="text-align: center;">{{ $item['borrowed_at'] }}</td>
                <td style="text-align: center;">{{ $item['returned_at'] }}</td>
                <td style="text-align: center;">{{ $item['room'] }}</td>
                <td>{{ $item['borrow_responsible'] }}</td>
                <td>{{ $item['return_responsible'] }}</td>
                <td>{{ $item['return_condition'] }}</td>
                <td>{{ $item['return_notes'] }}</td>
                <td style="text-align: center; font-weight: bold;">
                    @if (in_array($item['status'], ['dikembalikan', 'selesai', 'returned']))
                        Dikembalikan
                    @elseif (in_array($item['status'], ['dipinjam', 'berlangsung', 'borrowed']))
                        Dipinjam
                    @elseif ($item['status'] === 'overdue')
                        Terlambat
                    @else
                        {{ ucfirst($item['status']) }}
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="15" style="text-align: center; font-style: italic;">
                    Tidak ada transaksi peminjaman pada periode ini.
                </td>
            </tr>
        @endforelse
        <tr>
            <td colspan="15"></td>
        </tr>
        <tr>
            <td colspan="3" style="text-align: center;">
                Mengetahui,<br>
                Kepala Program Keahlian PPLG
            </td>
            <td colspan="7"></td>
            <td colspan="5" style="text-align: center;">
                Bogor, {{ date('d') }} {{ $monthName }} {{ $year }}<br>
                Laboran Lab PPLG
            </td>
        </tr>
        <tr>
            <td colspan="15" style="height: 40px;"></td>
        </tr>
        <tr>
            <td colspan="3" style="text-align: center; font-weight: bold; text-decoration: underline;">
                ( _________________________ )
            </td>
            <td colspan="7"></td>
            <td colspan="5" style="text-align: center; font-weight: bold; text-decoration: underline;">
                ( {{ Auth::user()->name ?? 'Laboran PPLG' }} )
            </td>
        </tr>
    </tbody>
</table>

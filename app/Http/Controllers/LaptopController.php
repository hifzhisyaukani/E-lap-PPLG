<?php

namespace App\Http\Controllers;

use App\Imports\LaptopImport;
use App\Models\Laptop;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;

class LaptopController extends Controller
{
    public function index(Request $request)
    {
        // JIKA REQUEST DARI YAJRA DATATABLES (AJAX)
        if ($request->ajax()) {
            $query = Laptop::query()->with(['reservationLaptops.reservation' => function ($q) {
                $q->whereIn('status', ['menunggu', 'disetujui'])
                    ->whereDate('booking_date', '>=', today());
            }]);

            // Fitur Filter Status
            if ($request->filled('status')) {
                $query->where('status', $request->status);

            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('condition', function ($row) {
                    if ($row->condition == 'baik') {
                        return '<span class="badge bg-success-subtle text-success fw-bold">Baik</span>';
                    } elseif ($row->condition == 'kurang_baik') {
                        return '<span class="badge bg-warning-subtle text-warning fw-bold">Kurang Baik</span>';
                    } else {
                        return '<span class="badge bg-danger-subtle text-danger fw-bold">Rusak</span>';
                    }
                })
                ->editColumn('status', function ($row) {
                    // Cari reservasi aktif (menunggu atau disetujui)
                    $activeReservation = $row->reservationLaptops
                        ?->map(fn ($rl) => $rl->reservation)
                        ?->filter(fn ($r) => $r && in_array($r->status, ['menunggu', 'disetujui']))
                        ?->first();

                    $bookingBadge = '';
                    if ($activeReservation) {
                        $labelStatus = $activeReservation->status === 'disetujui' ? 'Sudah di-ACC' : 'Menunggu ACC';
                        $bgClass = $activeReservation->status === 'disetujui' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-info-subtle text-info-emphasis';
                        $bookingBadge = '<div class="mt-1"><span class="badge '.$bgClass.' border small" style="font-size:11px;">Sudah di-booking oleh '.e($activeReservation->name).' ('.$labelStatus.')</span></div>';
                    }

                    if ($row->status == 'tersedia') {
                        return '<span class="badge bg-primary-subtle text-primary fw-bold">Tersedia</span>'.$bookingBadge;
                    } elseif ($row->status == 'dipinjam') {
                        return '<span class="badge bg-info-subtle text-info fw-bold">Dipinjam</span>'.$bookingBadge;
                    } elseif ($row->status == 'ujian') {
                        return '<span class="badge bg-secondary-subtle text-secondary fw-bold">Ujian</span>'.$bookingBadge;
                    } else {
                        return '<span class="badge bg-danger-subtle text-danger fw-bold">Maintenance</span>'.$bookingBadge;
                    }
                })
                ->addColumn('action', function ($row) {
                    $btn = '<div class="d-flex justify-content-end align-items-center gap-2">
                                <button type="button" class="btn btn-outline-primary btn-sm rounded-3 btn-edit" 
                                    data-id="'.$row->id_laptop.'" 
                                    data-name="'.$row->name.'" 
                                    data-serial="'.$row->serial_number.'" 
                                    data-condition="'.$row->condition.'" 
                                    data-status="'.$row->status.'" 
                                    data-room="'.$row->room.'" 
                                    data-bs-toggle="modal" data-bs-target="#editLaptopModal">
                                    Edit
                                </button>
                                <form action="'.route('laptop.destroy', $row->id_laptop).'" method="POST" onsubmit="return confirm(\'Yakin ingin menghapus data ini?\')">
                                    '.csrf_field().'
                                    '.method_field('DELETE').'
                                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-3">Hapus</button>
                                </form>
                            </div>';

                    return $btn;
                })
                ->rawColumns(['condition', 'status', 'action']) // Biar tag HTML badge-nya jalan
                ->make(true);
        }

        // JIKA BUKAN AJAX, TAMPILKAN VIEW
        return view('laptop.index');
    }

    public function qrLabels(): View
    {
        $laptops = Laptop::query()
            ->orderBy('name')
            ->get(['asset_code', 'name', 'serial_number']);

        return view('laptop.qr-labels', compact('laptops'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'serial_number' => 'required|string|max:100|unique:laptops,serial_number',
            'condition' => 'required|in:baik,kurang_baik,rusak',
            'status' => 'required|in:tersedia,dipinjam,ujian,maintenance',
            'room' => 'nullable|string|max:100',
        ]);

        $validated['asset_code'] = Laptop::generateAssetCode();
        Laptop::create($validated);

        return redirect()->route('laptop.index')->with('success', 'Data laptop berhasil ditambahkan!');
    }

    public function update(Request $request, string $id)
    {
        $laptop = Laptop::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'serial_number' => 'required|string|max:100|unique:laptops,serial_number,'.$id.',id_laptop',
            'condition' => 'required|in:baik,kurang_baik,rusak',
            'status' => 'required|in:tersedia,dipinjam,ujian,maintenance',
            'room' => 'nullable|string|max:100',
        ]);

        $laptop->update($validated);

        return redirect()->route('laptop.index')->with('success', 'Data laptop berhasil diperbarui!');
    }

    public function destroy(string $id)
    {
        $laptop = Laptop::findOrFail($id);
        $laptop->delete();

        return redirect()->route('laptop.index')->with('success', 'Data laptop berhasil dihapus!');
    }

    public function downloadTemplate()
    {
        // Format disesuaikan dengan ID dan Nama Barang
        $templateData = [
            ['id_barang' => 'L001', 'nama_barang' => 'Lenovo 01', 'kondisi' => 'baik', 'status' => 'tersedia', 'ruangan' => 'Lab PPLG 1'],
            ['id_barang' => 'L002', 'nama_barang' => 'Lenovo 02', 'kondisi' => 'kurang_baik', 'status' => 'dipinjam', 'ruangan' => 'Lab PPLG 2'],
            ['id_barang' => 'A001', 'nama_barang' => 'Asus 01', 'kondisi' => 'rusak', 'status' => 'maintenance', 'ruangan' => 'Gudang'],
        ];

        return Excel::download(
            new class($templateData) implements FromArray, WithHeadings, WithStrictNullComparison
            {
                private array $data;

                public function __construct(array $data)
                {
                    $this->data = $data;
                }

                public function array(): array
                {
                    return $this->data;
                }

                // Heading di excel berubah jadi id_barang dan nama_barang
                public function headings(): array
                {
                    return ['id_barang', 'nama_barang', 'kondisi', 'status', 'ruangan'];
                }
            },
            'template_import_laptop.xlsx'
        );
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'mimes:xlsx,xls,csv'],
        ]);

        $import = new LaptopImport;
        Excel::import($import, $request->file('file'));

        $imported = $import->getImportedCount();
        $skipped = $import->getSkippedCount();
        $errors = $import->getErrors();

        $message = "Import selesai: {$imported} data berhasil ditambahkan";
        if ($skipped > 0) {
            $message .= ", {$skipped} data dilewati";
        }

        $response = redirect()->route('laptop.index')->with('success', $message);

        if (! empty($errors)) {
            $errorMessage = 'Detail error: '.implode('; ', array_slice($errors, 0, 10));
            if (count($errors) > 10) {
                $errorMessage .= ' ... dan '.(count($errors) - 10).' error lainnya';
            }
            $response->with('import_errors', $errorMessage);
        }

        return $response;
    }
}

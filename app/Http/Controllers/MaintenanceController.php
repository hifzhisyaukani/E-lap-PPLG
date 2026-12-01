<?php

namespace App\Http\Controllers;

use App\Models\Laptop;
use App\Models\Maintenance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class MaintenanceController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Maintenance::with(['laptop', 'reporter']);

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            if ($request->filled('id_laptop')) {
                $query->where('id_laptop', $request->id_laptop);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('tanggal', function ($row) {
                    return $row->tanggal->format('d M Y');
                })
                ->addColumn('laptop_name', function ($row) {
                    return $row->laptop
                        ? e($row->laptop->name).' <span class="text-muted small">('.e($row->laptop->serial_number).')</span>'
                        : '-';
                })
                ->editColumn('status', function ($row) {
                    if ($row->status === 'dalam_perbaikan') {
                        return '<span class="badge bg-warning-subtle text-warning fw-bold">Dalam Perbaikan</span>';
                    }

                    return '<span class="badge bg-success-subtle text-success fw-bold">Selesai</span>';
                })
                ->addColumn('reporter_name', function ($row) {
                    return $row->reporter ? e($row->reporter->name) : '-';
                })
                ->addColumn('action', function ($row) {
                    return '<div class="d-flex justify-content-end align-items-center gap-2">
                                <button type="button" class="btn btn-outline-primary btn-sm rounded-3 btn-edit"
                                    data-id="'.$row->id_maintenance.'"
                                    data-id_laptop="'.$row->id_laptop.'"
                                    data-tanggal="'.$row->tanggal->format('Y-m-d').'"
                                    data-kerusakan="'.e($row->kerusakan).'"
                                    data-komentar="'.e($row->komentar).'"
                                    data-status="'.$row->status.'"
                                    data-bs-toggle="modal" data-bs-target="#editMaintenanceModal">
                                    Edit
                                </button>
                                <form action="'.route('maintenance.destroy', $row->id_maintenance).'" method="POST" onsubmit="return confirm(\'Yakin ingin menghapus data ini?\')">
                                    '.csrf_field().'
                                    '.method_field('DELETE').'
                                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-3">Hapus</button>
                                </form>
                            </div>';
                })
                ->rawColumns(['laptop_name', 'status', 'action'])
                ->make(true);
        }

        $laptops = Laptop::orderBy('name')->get(['id_laptop', 'name', 'serial_number']);

        return view('maintenance.index', compact('laptops'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_laptop' => 'required|exists:laptops,id_laptop',
            'tanggal' => 'required|date',
            'kerusakan' => 'required|string|max:1000',
            'komentar' => 'nullable|string|max:1000',
            'status' => 'required|in:dalam_perbaikan,selesai',
        ]);

        $maintenance = Maintenance::create([
            ...$request->only(['id_laptop', 'tanggal', 'kerusakan', 'komentar', 'status']),
            'reported_by' => Auth::id(),
        ]);

        $laptop = Laptop::find($request->id_laptop);
        if ($laptop) {
            if ($request->status === 'dalam_perbaikan') {
                $laptop->update([
                    'status' => 'maintenance',
                    'condition' => 'rusak',
                ]);
            } else {
                // Jika langsung dicatat selesai, pastikan cek apakah masih ada maintenance lain yang aktif
                $hasActiveMaintenance = Maintenance::where('id_laptop', $laptop->id_laptop)
                    ->where('id_maintenance', '!=', $maintenance->id_maintenance)
                    ->where('status', 'dalam_perbaikan')
                    ->exists();

                if (! $hasActiveMaintenance && $laptop->status === 'maintenance') {
                    $laptop->update([
                        'status' => 'tersedia',
                        'condition' => 'baik',
                    ]);
                }
            }
        }

        return redirect()->route('maintenance.index')->with('success', 'Data maintenance berhasil ditambahkan!');
    }

    public function update(Request $request, string $id)
    {
        $maintenance = Maintenance::findOrFail($id);
        $oldLaptopId = $maintenance->id_laptop;

        $request->validate([
            'id_laptop' => 'required|exists:laptops,id_laptop',
            'tanggal' => 'required|date',
            'kerusakan' => 'required|string|max:1000',
            'komentar' => 'nullable|string|max:1000',
            'status' => 'required|in:dalam_perbaikan,selesai',
        ]);

        $maintenance->update($request->only(['id_laptop', 'tanggal', 'kerusakan', 'komentar', 'status']));

        // Sinkronisasi status laptop yang dipilih sekarang
        $laptop = Laptop::find($request->id_laptop);
        if ($laptop) {
            if ($request->status === 'dalam_perbaikan') {
                $laptop->update([
                    'status' => 'maintenance',
                    'condition' => 'rusak',
                ]);
            } else {
                // Jika status diubah jadi selesai, periksa apakah masih ada maintenance lain yang masih dalam perbaikan
                $hasActiveMaintenance = Maintenance::where('id_laptop', $laptop->id_laptop)
                    ->where('id_maintenance', '!=', $maintenance->id_maintenance)
                    ->where('status', 'dalam_perbaikan')
                    ->exists();

                if (! $hasActiveMaintenance && $laptop->status === 'maintenance') {
                    $laptop->update([
                        'status' => 'tersedia',
                        'condition' => 'baik',
                    ]);
                }
            }
        }

        // Jika id_laptop diganti saat edit, periksa juga laptop yang sebelumnya
        if ($oldLaptopId != $request->id_laptop) {
            $prevLaptop = Laptop::find($oldLaptopId);
            if ($prevLaptop) {
                $hasActiveForOld = Maintenance::where('id_laptop', $oldLaptopId)
                    ->where('status', 'dalam_perbaikan')
                    ->exists();

                if (! $hasActiveForOld && $prevLaptop->status === 'maintenance') {
                    $prevLaptop->update([
                        'status' => 'tersedia',
                        'condition' => 'baik',
                    ]);
                }
            }
        }

        return redirect()->route('maintenance.index')->with('success', 'Data maintenance berhasil diperbarui!');
    }

    public function destroy(string $id)
    {
        $maintenance = Maintenance::findOrFail($id);
        $laptopId = $maintenance->id_laptop;
        $maintenance->delete();

        // Cek apakah masih ada maintenance lain yang aktif
        $laptop = Laptop::find($laptopId);
        if ($laptop) {
            $hasActiveMaintenance = Maintenance::where('id_laptop', $laptopId)
                ->where('status', 'dalam_perbaikan')
                ->exists();

            if (! $hasActiveMaintenance && $laptop->status === 'maintenance') {
                $laptop->update([
                    'status' => 'tersedia',
                    'condition' => 'baik',
                ]);
            }
        }

        return redirect()->route('maintenance.index')->with('success', 'Data maintenance berhasil dihapus!');
    }
}

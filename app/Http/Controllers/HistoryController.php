<?php

namespace App\Http\Controllers;

use App\Models\ExamLoan;
use App\Models\Laptop;
use App\Models\Loan;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class HistoryController extends Controller
{
    public function index(): View
    {
        return view('riwayat');
    }

    public function data(Request $request)
    {
        $category = strtolower($request->string('category')->toString());
        $search = strtolower($request->input('search.value', ''));
        $rows = collect();

        if ($category === '' || $category === 'semua' || $category === 'reguler') {
            $loans = Loan::with([
                'student',
                'laptop',
                'givenBy',
                'teacher',
                'returnedTo',
                'returnedByTeacher',
            ])
                ->orderByDesc('borrowed_at')
                ->get();

            foreach ($loans as $loan) {
                // Tampilkan hanya Guru Penanggung Jawab utama, jika tidak ada baru petugas penyerah
                $officer = $loan->teacher?->name ?? ($loan->givenBy?->name ?? '-');

                $rows->push([
                    'category' => 'Reguler',
                    'student' => $loan->student?->name ?? '-',
                    'student_detail' => ($loan->student?->nis ?? '-').' / '.($loan->student?->rombel ?? '-'),
                    'laptop' => $loan->laptop?->serial_number ?? '-',
                    'laptop_detail' => $loan->laptop?->name ?? '-',
                    'date' => $loan->borrowed_at?->format('d-m-Y H:i') ?? '-',
                    'date_sort' => $loan->borrowed_at?->format('Y-m-d H:i:s') ?? '',
                    'officer' => $officer,
                    'room' => $loan->student_room ?: $loan->room,
                    'status' => $loan->status === 'dikembalikan' ? 'Selesai' : 'Dipinjam',
                ]);
            }
        }

        if ($category === '' || $category === 'semua' || $category === 'ujian') {
            $examLoans = ExamLoan::with([
                'user',
                'teacher',
                'examLaptops.laptop',
            ])
                ->orderByDesc('borrowed_at')
                ->get();

            foreach ($examLoans as $examLoan) {
                $laptopCodes = $examLoan->examLaptops
                    ->map(fn ($examLaptop) => $examLaptop->laptop?->serial_number)
                    ->filter()
                    ->values();

                $laptopCount = $examLoan->examLaptops->count();
                $responsiblePerson = $examLoan->teacher?->name ?? ($examLoan->user?->name ?? '-');

                $rows->push([
                    'category' => 'Ujian',
                    'student' => $laptopCount.' laptop',
                    'student_detail' => $examLoan->description ?: '-',
                    'laptop' => $laptopCodes->isEmpty() ? '-' : $laptopCodes->join(', '),
                    'laptop_detail' => $laptopCount.' unit',
                    'date' => $examLoan->borrowed_at?->format('d-m-Y H:i') ?? '-',
                    'date_sort' => $examLoan->borrowed_at?->format('Y-m-d H:i:s') ?? '',
                    'officer' => $responsiblePerson,
                    'room' => $examLoan->room,
                    'status' => $examLoan->status === 'selesai' ? 'Selesai' : 'Berlangsung',
                ]);
            }
        }

        if ($category === '' || $category === 'semua' || $category === 'maintenance') {
            $maintenanceLaptops = Laptop::query()
                ->where('status', 'maintenance')
                ->orderBy('serial_number')
                ->get();

            foreach ($maintenanceLaptops as $laptop) {
                $rows->push([
                    'category' => 'Maintenance',
                    'student' => 'Perawatan harian',
                    'student_detail' => '-',
                    'laptop' => $laptop->serial_number,
                    'laptop_detail' => $laptop->name,
                    'date' => '-',
                    'date_sort' => '',
                    'officer' => '-',
                    'room' => $laptop->room ?: 'Gudang',
                    'status' => 'Maintenance',
                ]);
            }
        }

        if ($search !== '') {
            $rows = $rows->filter(function (array $row) use ($search) {
                return str_contains(strtolower(implode(' ', $row)), $search);
            })->values();
        }

        $rows = $rows->sortByDesc('date_sort')->values();

        return DataTables::of($rows)
            ->addIndexColumn()
            ->editColumn('category', function (array $row) {
                return '<span class="text-primary fw-bold">'.e($row['category']).'</span>';
            })
            ->editColumn('status', function (array $row) {
                if ($row['status'] === 'Dipinjam' || $row['status'] === 'Berlangsung') {
                    $class = 'bg-warning-subtle text-warning';
                } elseif ($row['status'] === 'Maintenance') {
                    $class = 'bg-primary-subtle text-primary';
                } else {
                    $class = 'bg-success-subtle text-success';
                }

                return '<span class="badge '.$class.' fw-bold">'.e($row['status']).'</span>';
            })
            ->rawColumns(['category', 'status'])
            ->make(true);
    }
}

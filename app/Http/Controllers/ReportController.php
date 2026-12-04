<?php

namespace App\Http\Controllers;

use App\Exports\MonthlyLoanExport;
use App\Models\ExamLoan;
use App\Models\Loan;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Yajra\DataTables\Facades\DataTables;

class ReportController extends Controller
{
    /**
     * Tampilkan halaman rekapitulasi peminjaman bulanan.
     */
    public function index(Request $request)
    {
        $month = (int) $request->input('bulan', date('n'));
        $year = (int) $request->input('tahun', date('Y'));
        $category = $request->input('kategori', 'semua');
        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $loans = collect();

        if ($category === 'semua' || $category === 'reguler') {
            $regLoans = Loan::with([
                'student.major',
                'laptop',
                'givenBy',
                'teacher',
                'returnedTo',
                'returnedByTeacher',
            ])
                ->whereMonth('borrowed_at', $month)
                ->whereYear('borrowed_at', $year)
                ->whereNull('reservation_id')
                ->orderBy('borrowed_at', 'asc')
                ->get();

            foreach ($regLoans as $loan) {
                $loans->push([
                    'type' => 'Reguler',
                    'code' => 'REG-'.$loan->id_loan,
                    'borrower' => $loan->student?->name ?? '-',
                    'identity' => ($loan->student?->nis ?? '-').' / '.($loan->student?->rombel ?? '-'),
                    'laptop_sn' => $loan->laptop?->serial_number ?? '-',
                    'laptop_name' => $loan->laptop?->name ?? '-',
                    'borrowed_at' => $loan->borrowed_at?->format('d/m/Y H:i') ?? '-',
                    'returned_at' => $loan->return_at?->format('d/m/Y H:i') ?? '-',
                    'room' => $loan->room ?? ($loan->student_room ?? '-'),
                    'borrow_responsible' => $loan->teacher?->name ?? ($loan->givenBy?->name ?? '-'),
                    'return_responsible' => $loan->returnedByTeacher?->name ?? ($loan->returnedTo?->name ?? '-'),
                    'return_condition' => $loan->return_condition ?? 'Belum kembali',
                    'return_notes' => $loan->return_notes ?? '-',
                    'status' => $loan->status,
                ]);
            }
        }

        if ($category === 'semua' || $category === 'ujian') {
            $examLoans = ExamLoan::with([
                'user',
                'teacher',
                'returnTeacher',
                'examLaptops.laptop',
                'examLaptops.returnTeacher',
                'examLaptops.reservation',
            ])
                ->whereMonth('borrowed_at', $month)
                ->whereYear('borrowed_at', $year)
                ->orderBy('borrowed_at', 'asc')
                ->get();

            foreach ($examLoans as $examLoan) {
                $examItems = $examLoan->examLaptops->whereNull('reservation_id');
                if ($examItems->isEmpty()) {
                    continue;
                }

                $laptopSerials = $examItems->map(fn ($item) => $item->laptop?->serial_number ?? '-')->join(', ');
                $returnTeachers = $examItems->map(fn ($item) => $item->returnTeacher?->name)->filter()->unique()->join(', ');
                $returnConditions = $examItems->map(fn ($item) => $item->return_condition)->filter()->unique()->join(', ');
                $returnNotes = $examItems->map(fn ($item) => $item->return_notes)->filter()->unique()->join('; ');
                $responsibleName = $examLoan->teacher?->name ?? ($examLoan->user?->name ?? '-');

                $loans->push([
                    'type' => 'Ujian',
                    'code' => 'EXAM-'.$examLoan->id_exam_loan,
                    'borrower' => $responsibleName,
                    'identity' => 'PJ Ujian ('.$examItems->count().' Unit)',
                    'laptop_sn' => $laptopSerials ?: '-',
                    'laptop_name' => 'Paket Laptop Ujian',
                    'borrowed_at' => $examLoan->borrowed_at?->format('d/m/Y H:i') ?? '-',
                    'returned_at' => $examLoan->returned_at?->format('d/m/Y H:i') ?? '-',
                    'room' => $examLoan->room ?? '-',
                    'borrow_responsible' => $responsibleName,
                    'return_responsible' => $returnTeachers ?: ($examLoan->returnTeacher?->name ?? '-'),
                    'return_condition' => $returnConditions ?: 'Belum kembali',
                    'return_notes' => $returnNotes ?: '-',
                    'status' => $examLoan->status,
                ]);
            }
        }

        if ($category === 'semua' || $category === 'booking') {
            $reservations = Reservation::with([
                'handoverTeacher',
                'returnTeacher',
                'reservationLaptops.laptop',
                'loans.teacher',
                'loans.returnedByTeacher',
                'examLaptops.examLoan.teacher',
                'examLaptops.returnTeacher',
            ])
                ->whereIn('status', ['dipinjam', 'dikembalikan', 'selesai'])
                ->whereMonth('handed_over_at', $month)
                ->whereYear('handed_over_at', $year)
                ->orderBy('handed_over_at')
                ->get();

            foreach ($reservations as $reservation) {
                $borrowTeachers = $reservation->loans->map(fn ($loan) => $loan->teacher?->name)
                    ->merge($reservation->examLaptops->map(fn ($item) => $item->examLoan?->teacher?->name))
                    ->filter()
                    ->unique()
                    ->join(', ');
                $returnTeachers = $reservation->loans->map(fn ($loan) => $loan->returnedByTeacher?->name)
                    ->merge($reservation->examLaptops->map(fn ($item) => $item->returnTeacher?->name))
                    ->filter()
                    ->unique()
                    ->join(', ');
                $returnConditions = $reservation->loans->pluck('return_condition')
                    ->merge($reservation->examLaptops->pluck('return_condition'))
                    ->filter()
                    ->unique()
                    ->join(', ');
                $returnNotes = $reservation->loans->pluck('return_notes')
                    ->merge($reservation->examLaptops->pluck('return_notes'))
                    ->filter()
                    ->unique()
                    ->join('; ');

                $loans->push([
                    'type' => 'Booking',
                    'code' => 'BOOK-'.$reservation->id_reservation,
                    'borrower' => $reservation->name,
                    'identity' => $reservation->borrower_type === 'guru'
                        ? 'Guru'
                        : (($reservation->nis ?? '-').' / '.($reservation->rombel ?? '-')),
                    'laptop_sn' => $reservation->reservationLaptops->map(fn ($item) => $item->laptop?->serial_number ?? '-')->join(', '),
                    'laptop_name' => $reservation->reservationLaptops->map(fn ($item) => $item->laptop?->name)->filter()->unique()->join(', ') ?: '-',
                    'borrowed_at' => $reservation->handed_over_at?->format('d/m/Y H:i') ?? '-',
                    'returned_at' => $reservation->returned_at?->format('d/m/Y H:i') ?? '-',
                    'room' => $reservation->room ?? '-',
                    'borrow_responsible' => $borrowTeachers ?: ($reservation->handoverTeacher?->name ?? '-'),
                    'return_responsible' => $returnTeachers ?: ($reservation->returnTeacher?->name ?? '-'),
                    'return_condition' => $returnConditions ?: ($reservation->return_condition ?? 'Belum kembali'),
                    'return_notes' => $returnNotes ?: ($reservation->return_notes ?? '-'),
                    'status' => $reservation->status,
                ]);
            }
        }

        if ($request->ajax()) {
            return DataTables::of($loans)
                ->addIndexColumn()
                ->addColumn('code_type', function ($item) {
                    $badgeClass = $item['type'] === 'Reguler'
                        ? 'bg-primary-subtle text-primary'
                        : ($item['type'] === 'Ujian' ? 'bg-warning-subtle text-warning' : 'bg-info-subtle text-info-emphasis');

                    return '<span class="fw-semibold text-dark d-block">'.e($item['code']).'</span>'
                        .'<span class="badge '.$badgeClass.'" style="font-size: 10px;">'.e($item['type']).'</span>';
                })
                ->addColumn('borrower_info', function ($item) {
                    return '<span class="fw-semibold text-dark d-block">'.e($item['borrower']).'</span>'
                        .'<small class="text-muted">'.e($item['identity']).'</small>';
                })
                ->addColumn('laptop_info', function ($item) {
                    return '<span class="fw-bold text-primary font-monospace d-block">'.e($item['laptop_sn']).'</span>'
                        .'<small class="text-muted">'.e($item['laptop_name']).'</small>';
                })
                ->editColumn('room', fn ($item) => '<span class="badge bg-light text-dark border">'.e($item['room']).'</span>')
                ->editColumn('return_condition', function ($item) {
                    $cond = $item['return_condition'];
                    $cls = (str_contains($cond, 'hilang') || str_contains($cond, 'rusak'))
                        ? 'bg-danger'
                        : (str_contains($cond, 'kurang_baik') ? 'bg-warning text-dark' : 'bg-success-subtle text-success');

                    return '<span class="badge '.$cls.'">'.e($cond).'</span>';
                })
                ->addColumn('status_badge', function ($item) {
                    if (in_array($item['status'], ['dikembalikan', 'selesai', 'returned'])) {
                        return '<span class="badge-status-returned">Dikembalikan</span>';
                    }
                    if (in_array($item['status'], ['dipinjam', 'berlangsung', 'borrowed'])) {
                        $label = $item['type'] === 'Ujian' ? 'Berlangsung' : 'Dipinjam';

                        return '<span class="badge-status-borrowed">'.$label.'</span>';
                    }
                    if (in_array($item['status'], ['overdue', 'terlambat'])) {
                        return '<span class="badge-status-overdue">Terlambat</span>';
                    }

                    return '<span class="badge bg-secondary">'.e(ucfirst($item['status'])).'</span>';
                })
                ->rawColumns(['code_type', 'borrower_info', 'laptop_info', 'room', 'return_condition', 'status_badge'])
                ->make(true);
        }
        $stats = [
            'total' => $loans->count(),
            'returned' => $loans->whereIn('status', ['dikembalikan', 'selesai', 'returned'])->count(),
            'borrowed' => $loans->whereIn('status', ['dipinjam', 'berlangsung', 'borrowed'])->count(),
            'overdue' => $loans->whereIn('status', ['overdue', 'terlambat'])->count(),
            'damaged' => $loans->filter(fn (array $loan) => str_contains($loan['return_condition'], 'rusak') || str_contains($loan['return_condition'], 'kurang_baik'))->count(),
            'lost' => $loans->filter(fn (array $loan) => str_contains($loan['return_condition'], 'hilang'))->count(),
        ];

        return view('laporan.index', [
            'loans' => $loans,
            'stats' => $stats,
            'month' => $month,
            'year' => $year,
            'category' => $category,
            'monthNames' => $monthNames,
        ]);
    }

    /**
     * Ekspor data rekapitulasi bulanan ke Excel (.xlsx).
     */
    public function exportExcel(Request $request): BinaryFileResponse
    {
        $month = (int) $request->input('bulan', date('n'));
        $year = (int) $request->input('tahun', date('Y'));
        $category = $request->input('kategori', 'semua');

        $filename = "Rekap_Peminjaman_Laptop_{$month}_{$year}.xlsx";

        return Excel::download(new MonthlyLoanExport($month, $year, $category), $filename);
    }

    /**
     * Tampilkan halaman siap cetak / PDF format resmi SMK Wikrama Bogor.
     */
    public function exportPdf(Request $request): View
    {
        $month = (int) $request->input('bulan', date('n'));
        $year = (int) $request->input('tahun', date('Y'));
        $category = $request->input('kategori', 'semua');

        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $loans = collect();

        if ($category === 'semua' || $category === 'reguler') {
            $regLoans = Loan::with([
                'student.major',
                'laptop',
                'givenBy',
                'teacher',
                'returnedTo',
                'returnedByTeacher',
            ])
                ->whereMonth('borrowed_at', $month)
                ->whereYear('borrowed_at', $year)
                ->whereNull('reservation_id')
                ->orderBy('borrowed_at', 'asc')
                ->get();

            foreach ($regLoans as $l) {
                $loans->push([
                    'type' => 'Reguler',
                    'code' => 'REG-'.$l->id_loan,
                    'borrower' => $l->student?->name ?? '-',
                    'identity' => ($l->student?->nis ?? '-').' / '.($l->student?->rombel ?? '-'),
                    'laptop_sn' => $l->laptop?->serial_number ?? '-',
                    'laptop_name' => $l->laptop?->name ?? '-',
                    'borrowed_at' => $l->borrowed_at?->format('d/m/Y H:i') ?? '-',
                    'returned_at' => $l->return_at?->format('d/m/Y H:i') ?? '-',
                    'room' => $l->room ?? ($l->student_room ?? '-'),
                    'borrow_responsible' => $l->teacher?->name ?? ($l->givenBy?->name ?? '-'),
                    'return_responsible' => $l->returnedByTeacher?->name ?? ($l->returnedTo?->name ?? '-'),
                    'return_condition' => $l->return_condition ?? 'Belum kembali',
                    'return_notes' => $l->return_notes ?? '-',
                    'status' => $l->status,
                ]);
            }
        }

        if ($category === 'semua' || $category === 'ujian') {
            $examLoans = ExamLoan::with(['user', 'teacher', 'returnTeacher', 'examLaptops.laptop', 'examLaptops.returnTeacher', 'examLaptops.reservation'])
                ->whereMonth('borrowed_at', $month)
                ->whereYear('borrowed_at', $year)
                ->orderBy('borrowed_at', 'asc')
                ->get();

            foreach ($examLoans as $el) {
                $examItems = $el->examLaptops->whereNull('reservation_id');
                if ($examItems->isEmpty()) {
                    continue;
                }

                $laptopSerials = $examItems->map(fn ($item) => $item->laptop?->serial_number ?? '-')->join(', ');
                $returnTeachers = $examItems->map(fn ($item) => $item->returnTeacher?->name)->filter()->unique()->join(', ');
                $returnConditions = $examItems->map(fn ($item) => $item->return_condition)->filter()->unique()->join(', ');
                $returnNotes = $examItems->map(fn ($item) => $item->return_notes)->filter()->unique()->join('; ');
                $pjName = $el->teacher?->name ?? ($el->user?->name ?? '-');
                $loans->push([
                    'type' => 'Ujian',
                    'code' => 'EXAM-'.$el->id_exam_loan,
                    'borrower' => $pjName,
                    'identity' => 'PJ Ujian ('.$examItems->count().' Unit)',
                    'laptop_sn' => $laptopSerials ?: '-',
                    'laptop_name' => 'Paket Laptop Ujian',
                    'borrowed_at' => $el->borrowed_at?->format('d/m/Y H:i') ?? '-',
                    'returned_at' => $el->returned_at?->format('d/m/Y H:i') ?? '-',
                    'room' => $el->room ?? '-',
                    'borrow_responsible' => $pjName,
                    'return_responsible' => $returnTeachers ?: ($el->returnTeacher?->name ?? '-'),
                    'return_condition' => $returnConditions ?: 'Belum kembali',
                    'return_notes' => $returnNotes ?: '-',
                    'status' => $el->status,
                ]);
            }
        }

        if ($category === 'semua' || $category === 'booking') {
            $reservations = Reservation::with([
                'handoverTeacher',
                'returnTeacher',
                'reservationLaptops.laptop',
                'loans.teacher',
                'loans.returnedByTeacher',
                'examLaptops.examLoan.teacher',
                'examLaptops.returnTeacher',
            ])
                ->whereIn('status', ['dipinjam', 'dikembalikan', 'selesai'])
                ->whereMonth('handed_over_at', $month)
                ->whereYear('handed_over_at', $year)
                ->orderBy('handed_over_at')
                ->get();

            foreach ($reservations as $reservation) {
                $borrowTeachers = $reservation->loans->map(fn ($loan) => $loan->teacher?->name)
                    ->merge($reservation->examLaptops->map(fn ($item) => $item->examLoan?->teacher?->name))
                    ->filter()
                    ->unique()
                    ->join(', ');
                $returnTeachers = $reservation->loans->map(fn ($loan) => $loan->returnedByTeacher?->name)
                    ->merge($reservation->examLaptops->map(fn ($item) => $item->returnTeacher?->name))
                    ->filter()
                    ->unique()
                    ->join(', ');
                $returnConditions = $reservation->loans->pluck('return_condition')
                    ->merge($reservation->examLaptops->pluck('return_condition'))
                    ->filter()
                    ->unique()
                    ->join(', ');
                $returnNotes = $reservation->loans->pluck('return_notes')
                    ->merge($reservation->examLaptops->pluck('return_notes'))
                    ->filter()
                    ->unique()
                    ->join('; ');

                $loans->push([
                    'type' => 'Booking',
                    'code' => 'BOOK-'.$reservation->id_reservation,
                    'borrower' => $reservation->name,
                    'identity' => $reservation->borrower_type === 'guru'
                        ? 'Guru'
                        : (($reservation->nis ?? '-').' / '.($reservation->rombel ?? '-')),
                    'laptop_sn' => $reservation->reservationLaptops->map(fn ($item) => $item->laptop?->serial_number ?? '-')->join(', '),
                    'laptop_name' => $reservation->reservationLaptops->map(fn ($item) => $item->laptop?->name)->filter()->unique()->join(', ') ?: '-',
                    'borrowed_at' => $reservation->handed_over_at?->format('d/m/Y H:i') ?? '-',
                    'returned_at' => $reservation->returned_at?->format('d/m/Y H:i') ?? '-',
                    'room' => $reservation->room ?? '-',
                    'borrow_responsible' => $borrowTeachers ?: ($reservation->handoverTeacher?->name ?? '-'),
                    'return_responsible' => $returnTeachers ?: ($reservation->returnTeacher?->name ?? '-'),
                    'return_condition' => $returnConditions ?: ($reservation->return_condition ?? 'Belum kembali'),
                    'return_notes' => $returnNotes ?: ($reservation->return_notes ?? '-'),
                    'status' => $reservation->status,
                ]);
            }
        }

        $stats = [
            'total' => $loans->count(),
            'returned' => $loans->whereIn('status', ['dikembalikan', 'selesai', 'returned'])->count(),

            'borrowed' => $loans->whereIn('status', ['dipinjam', 'berlangsung', 'borrowed'])->count(),
            'overdue' => $loans->whereIn('status', ['overdue', 'terlambat'])->count(),
            'damaged' => $loans->filter(fn (array $loan) => str_contains($loan['return_condition'], 'rusak') || str_contains($loan['return_condition'], 'kurang_baik'))->count(),
            'lost' => $loans->filter(fn (array $loan) => str_contains($loan['return_condition'], 'hilang'))->count(),
        ];

        return view('laporan.pdf', [
            'loans' => $loans,
            'stats' => $stats,
            'month' => $month,
            'year' => $year,
            'category' => $category,
            'monthName' => $monthNames[$month] ?? '',
        ]);
    }
}

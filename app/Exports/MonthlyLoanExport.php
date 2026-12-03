<?php

namespace App\Exports;

use App\Models\ExamLoan;
use App\Models\Loan;
use App\Models\Reservation;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MonthlyLoanExport implements FromView, ShouldAutoSize, WithStyles, WithTitle
{
    public function __construct(
        protected int $month,
        protected int $year,
        protected string $category = 'semua'
    ) {}

    public function view(): View
    {
        $monthNames = [
            1 => 'Januari', 
            2 => 'Februari', 
            3 => 'Maret', 
            4 => 'April',
            5 => 'Mei', 
            6 => 'Juni', 
            7 => 'Juli', 
            8 => 'Agustus',
            9 => 'September', 
            10 => 'Oktober', 
            11 => 'November', 
            12 => 'Desember',
        ];

        $loans = collect();

        if ($this->category === 'semua' || $this->category === 'reguler') {
            $regLoans = Loan::with([
                'student.major',
                'laptop',
                'givenBy',
                'teacher',
                'returnedTo',
                'returnedByTeacher',
            ])
                ->whereMonth('borrowed_at', $this->month)
                ->whereYear('borrowed_at', $this->year)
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

        if ($this->category === 'semua' || $this->category === 'ujian') {
            $examLoans = ExamLoan::with(['user', 'teacher', 'returnTeacher', 'examLaptops.laptop', 'examLaptops.returnTeacher', 'examLaptops.reservation'])
                ->whereMonth('borrowed_at', $this->month)
                ->whereYear('borrowed_at', $this->year)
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

        if ($this->category === 'semua' || $this->category === 'booking') {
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
                ->whereMonth('handed_over_at', $this->month)
                ->whereYear('handed_over_at', $this->year)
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

        return view('laporan.excel', [
            'loans' => $loans,
            'stats' => $stats,
            'monthName' => $monthNames[$this->month] ?? '',
            'month' => $this->month,
            'year' => $this->year,
            'category' => $this->category,
        ]);
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 14]],
            2 => ['font' => ['bold' => true, 'size' => 12]],
            3 => ['font' => ['italic' => true, 'size' => 10]],
            5 => ['font' => ['bold' => true]],
        ];
    }

    public function title(): string
    {
        return 'Rekap '.$this->month.'-'.$this->year;
    }
}

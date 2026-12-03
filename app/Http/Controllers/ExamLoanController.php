<?php

namespace App\Http\Controllers;

use App\Models\ExamLaptop;
use App\Models\ExamLoan;
use App\Models\Laptop;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\Student;
use App\Models\Teacher;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ExamLoanController extends Controller
{
    public function activateMode(Request $request): RedirectResponse
    {
        $request->session()->put('exam_mode', true);

        return redirect()
            ->route('dashboard')
            ->with('success', 'Mode Ujian berhasil diaktifkan.');
    }

    public function deactivateMode(Request $request): RedirectResponse
    {
        $request->session()->forget('exam_mode');

        return redirect()
            ->route('dashboard')
            ->with('success', 'Mode Ujian berhasil dinonaktifkan.');
    }

    public function index(Request $request): View|RedirectResponse
    {
        if (! $request->session()->get('exam_mode')) {
            return redirect()->route('dashboard');
        }

        $laptops = Laptop::query()
            ->where('status', 'tersedia')
            ->where('condition', '!=', 'rusak')
            ->orderBy('serial_number')
            ->get();

        $teachers = Teacher::query()
            ->orderBy('name')
            ->get();

        return view('ujian.peminjaman', compact('laptops', 'teachers'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $request->session()->get('exam_mode')) {
            return redirect()->route('dashboard');
        }

        $validated = $request->validate([
            'id_teacher' => ['required', 'integer', 'exists:teachers,id_teacher'],
            'id_student' => ['nullable', 'integer', 'exists:students,id_student'],
            'room' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'due_at' => ['required', 'date', 'after:now'],
            'reservation_id' => ['nullable', 'integer', 'exists:reservations,id_reservation'],
            'laptop_ids' => ['required', 'array', 'min:1'],
            'laptop_ids.*' => ['required', 'integer', 'exists:laptops,id_laptop', 'distinct'],
        ], [
            'id_teacher.required' => 'Guru penanggung jawab wajib dipilih.',
            'room.required' => 'Ruangan ujian wajib diisi.',
            'due_at.required' => 'Batas waktu ujian wajib diisi.',
            'due_at.after' => 'Batas waktu ujian harus lebih setelah waktu sekarang.',
            'laptop_ids.required' => 'Pilih minimal satu laptop.',
            'laptop_ids.min' => 'Pilih minimal satu laptop.',
        ]);

        DB::transaction(function () use ($validated) {
            $reservation = null;
            if (! empty($validated['reservation_id'])) {
                $reservation = Reservation::query()
                    ->whereKey($validated['reservation_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $reservation
                    || ! in_array($reservation->status, ['disetujui', 'dipinjam'], true)
                    || $reservation->borrower_type !== 'murid'
                    || empty($validated['id_student'])
                    || $reservation->nis !== Student::query()
                        ->whereKey($validated['id_student'])
                        ->value('nis')) {
                    throw ValidationException::withMessages([
                        'reservation_id' => 'Booking tidak valid atau belum disetujui.',
                    ]);
                }

                $reservedLaptopIds = $reservation->reservationLaptops()
                    ->pluck('id_laptop')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                foreach ($validated['laptop_ids'] as $laptopId) {
                    $alreadyIssued = Loan::query()
                        ->where('reservation_id', $reservation->id_reservation)
                        ->where('id_laptop', $laptopId)
                        ->exists()
                        || ExamLaptop::query()
                            ->where('reservation_id', $reservation->id_reservation)
                            ->where('laptop_id', $laptopId)
                            ->exists();

                    if (! in_array((int) $laptopId, $reservedLaptopIds, true) || $alreadyIssued) {
                        throw ValidationException::withMessages([
                            'laptop_ids' => 'Pilih hanya unit booking yang disetujui dan belum pernah dipinjam.',
                        ]);
                    }
                }

                $hasActiveRegularLoan = Loan::query()
                    ->where('status', 'dipinjam')
                    ->whereHas('student', fn ($query) => $query->where('nis', $reservation->nis))
                    ->where(function ($query) use ($reservation) {
                        $query->whereNull('reservation_id')
                            ->orWhere('reservation_id', '!=', $reservation->id_reservation);
                    })
                    ->exists();

                $hasOtherActiveExamBooking = Reservation::query()
                    ->where('borrower_type', 'murid')
                    ->where('nis', $reservation->nis)
                    ->where('status', 'dipinjam')
                    ->where('id_reservation', '!=', $reservation->id_reservation)
                    ->whereHas('examLaptops', fn ($query) => $query->where('returned', false))
                    ->exists();

                $hasOtherActiveLegacyBooking = Reservation::query()
                    ->where('borrower_type', 'murid')
                    ->where('nis', $reservation->nis)
                    ->where('status', 'dipinjam')
                    ->where('id_reservation', '!=', $reservation->id_reservation)
                    ->whereDoesntHave('loans')
                    ->whereDoesntHave('examLaptops')
                    ->exists();

                if ($hasActiveRegularLoan || $hasOtherActiveExamBooking || $hasOtherActiveLegacyBooking) {
                    throw ValidationException::withMessages([
                        'reservation_id' => 'Peminjam masih memiliki unit booking lain yang belum dikembalikan.',
                    ]);
                }
            }

            $laptops = Laptop::query()
                ->whereIn('id_laptop', $validated['laptop_ids'])
                ->lockForUpdate()
                ->get()
                ->keyBy('id_laptop');

            foreach ($validated['laptop_ids'] as $laptopId) {
                $laptop = $laptops->get((int) $laptopId);

                if (! $laptop || $laptop->status !== 'tersedia' || $laptop->condition === 'rusak') {
                    throw ValidationException::withMessages([
                        'laptop_ids' => 'Ada laptop yang tidak tersedia untuk dipinjam ujian.',
                    ]);
                }
            }

            $examLoan = ExamLoan::create([
                'user_id' => Auth::id(),
                'id_teacher' => $validated['id_teacher'],
                'room' => $validated['room'],
                'description' => $validated['description'] ?? null,
                'borrowed_at' => now(),
                'due_at' => $validated['due_at'],
                'status' => 'berlangsung',
            ]);

            foreach ($validated['laptop_ids'] as $laptopId) {
                ExamLaptop::create([
                    'exam_loan_id' => $examLoan->id_exam_loan,
                    'laptop_id' => $laptopId,
                    'reservation_id' => $reservation?->id_reservation,
                    'returned' => false,
                    'returned_at' => null,
                ]);

                $laptops->get((int) $laptopId)->update(['status' => 'ujian']);
            }

            if ($reservation) {
                $reservation->update([
                    'status' => 'dipinjam',
                    'handover_by_teacher_id' => $reservation->handover_by_teacher_id ?? $validated['id_teacher'],
                    'handed_over_at' => $reservation->handed_over_at ?? now(),
                ]);
            }
        });

        return redirect()
            ->route('ujian.peminjaman')
            ->with('success', empty($validated['reservation_id'])
                ? 'Peminjaman laptop ujian berhasil dicatat.'
                : 'Pengambilan booking berhasil dicatat melalui peminjaman mode ujian.');
    }

    public function returnIndex(Request $request): View|RedirectResponse
    {
        if (! $request->session()->get('exam_mode')) {
            return redirect()->route('dashboard');
        }

        $examLoans = ExamLoan::with([
            'examLaptops.laptop',
            'examLaptops.returnTeacher',
            'examLaptops.reservation',
        ])
            ->where('status', 'berlangsung')
            ->orderByDesc('borrowed_at')
            ->get();

        $teachers = Teacher::query()
            ->orderBy('name')
            ->get();

        return view('ujian.pengembalian', compact('examLoans', 'teachers'));
    }

    public function findActiveLaptop(string $identifier): JsonResponse
    {
        $student = Student::query()
            ->where('nis', $identifier)
            ->first();

        if ($student) {
            $examLaptop = ExamLaptop::with(['examLoan.teacher', 'laptop', 'reservation'])
                ->where('returned', false)
                ->whereHas('reservation', fn ($query) => $query->where('nis', $student->nis))
                ->latest('id_exam_laptop')
                ->first();
        } else {
            $laptop = Laptop::query()
                ->where(function ($query) use ($identifier) {
                    $query->where('asset_code', $identifier)
                        ->orWhere('serial_number', $identifier);
                })
                ->first();

            if (! $laptop) {
                return response()->json([
                    'success' => false,
                    'message' => 'NIS atau kode laptop tidak ditemukan.',
                ], 404);
            }

            $examLaptop = ExamLaptop::with(['examLoan.teacher', 'laptop', 'reservation'])
                ->where('laptop_id', $laptop->id_laptop)
                ->where('returned', false)
                ->latest('id_exam_laptop')
                ->first();
        }

        if ($examLaptop) {
            return response()->json([
                'success' => true,
                'loan' => [
                    'id_exam_laptop' => $examLaptop->id_exam_laptop,
                    'id_reservation' => null,
                    'student_name' => $examLaptop->reservation?->name
                        ?? $examLaptop->examLoan->teacher?->name
                        ?? 'Peminjaman Ujian',
                    'nis' => $examLaptop->reservation?->nis ?? '-',
                    'room' => $examLaptop->examLoan->room,
                    'laptop_name' => $examLaptop->laptop?->name ?? '-',
                    'laptop_code' => $examLaptop->laptop?->asset_code ?? $examLaptop->laptop?->serial_number ?? '-',
                    'borrowed_at' => $examLaptop->examLoan->borrowed_at?->format('d-m-Y H:i'),
                    'due_at' => $examLaptop->examLoan->due_at?->format('d-m-Y H:i'),
                    'booking' => $examLaptop->reservation_id !== null,
                ],
            ]);
        }

        $legacyReservationQuery = Reservation::with(['reservationLaptops.laptop'])
            ->where('status', 'dipinjam')
            ->whereDoesntHave('loans')
            ->whereDoesntHave('examLaptops');

        if ($student) {
            $legacyReservation = $legacyReservationQuery
                ->where('borrower_type', 'murid')
                ->where('nis', $student->nis)
                ->latest('handed_over_at')
                ->first();
        } else {
            $legacyReservation = $legacyReservationQuery
                ->whereHas('reservationLaptops', fn ($query) => $query->where('id_laptop', $laptop->id_laptop))
                ->latest('handed_over_at')
                ->first();
        }

        if ($legacyReservation) {
            $reservedLaptop = $student
                ? $legacyReservation->reservationLaptops->first()?->laptop
                : $laptop;

            return response()->json([
                'success' => true,
                'loan' => [
                    'id_exam_laptop' => null,
                    'id_reservation' => $legacyReservation->id_reservation,
                    'student_name' => $legacyReservation->name,
                    'nis' => $legacyReservation->nis ?? '-',
                    'room' => $legacyReservation->room,
                    'laptop_name' => $reservedLaptop?->name ?? 'Unit booking',
                    'laptop_code' => $reservedLaptop?->asset_code ?? $reservedLaptop?->serial_number ?? '-',
                    'borrowed_at' => $legacyReservation->handed_over_at?->format('d-m-Y H:i'),
                    'due_at' => Carbon::parse(
                        $legacyReservation->getRawOriginal('booking_date').' '.$legacyReservation->end_time
                    )->format('d-m-Y H:i'),
                    'booking' => true,
                ],
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Tidak ada peminjaman ujian aktif untuk identitas tersebut.',
        ], 404);
    }

    public function processReturn(Request $request): RedirectResponse
    {
        if (! $request->session()->get('exam_mode')) {
            return redirect()->route('dashboard');
        }

        $validated = $request->validate([
            'id_exam_laptop' => ['nullable', 'required_without:id_reservation', 'integer', 'exists:exam_laptops,id_exam_laptop'],
            'id_reservation' => ['nullable', 'required_without:id_exam_laptop', 'integer', 'exists:reservations,id_reservation'],
            'condition' => ['required', 'in:baik,kurang_baik,rusak,hilang'],
            'returned_by_teacher_id' => ['required', 'integer', 'exists:teachers,id_teacher'],
            'return_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'id_exam_laptop.required' => 'Pilih laptop yang dikembalikan.',
            'id_exam_laptop.exists' => 'Data laptop ujian tidak ditemukan.',
            'condition.required' => 'Pilih kondisi laptop.',
            'condition.in' => 'Kondisi laptop tidak valid.',
            'returned_by_teacher_id.required' => 'Pilih guru yang menerima pengembalian.',
            'returned_by_teacher_id.exists' => 'Data guru penerima tidak ditemukan.',
            'return_notes.max' => 'Catatan pengembalian maksimal 1000 karakter.',
        ]);

        DB::transaction(function () use ($validated) {
            if (! empty($validated['id_reservation'])) {
                $reservation = Reservation::query()
                    ->whereKey($validated['id_reservation'])
                    ->lockForUpdate()
                    ->first();

                if (! $reservation
                    || $reservation->status !== 'dipinjam'
                    || $reservation->loans()->exists()
                    || $reservation->examLaptops()->exists()) {
                    throw ValidationException::withMessages([
                        'id_reservation' => 'Booking ini tidak dapat dikembalikan melalui data lama.',
                    ]);
                }

                $reservation->update([
                    'status' => 'dikembalikan',
                    'returned_by_teacher_id' => $validated['returned_by_teacher_id'],
                    'returned_at' => now(),
                    'return_condition' => $validated['condition'],
                    'return_notes' => $validated['return_notes'] ?? null,
                ]);

                $laptopStatus = in_array($validated['condition'], ['rusak', 'hilang'], true)
                    ? 'maintenance'
                    : 'tersedia';
                $laptopCondition = $validated['condition'] === 'hilang'
                    ? 'rusak'
                    : $validated['condition'];

                foreach ($reservation->reservationLaptops()->with('laptop')->get() as $reservationLaptop) {
                    $reservationLaptop->laptop?->update([
                        'condition' => $laptopCondition,
                        'status' => $laptopStatus,
                    ]);
                }

                return;
            }

            $examLaptop = ExamLaptop::with('examLoan', 'laptop')
                ->whereKey($validated['id_exam_laptop'])
                ->lockForUpdate()
                ->first();

            if (! $examLaptop || $examLaptop->returned) {
                throw ValidationException::withMessages([
                    'id_exam_laptop' => 'Laptop ini sudah dikembalikan.',
                ]);
            }

            $examLaptop->update([
                'returned' => true,
                'returned_at' => now(),
                'returned_by_teacher_id' => $validated['returned_by_teacher_id'],
                'return_condition' => $validated['condition'],
                'return_notes' => $validated['return_notes'] ?? null,
            ]);
            $examLaptop->examLoan->update([
                'returned_by_teacher_id' => $validated['returned_by_teacher_id'],
            ]);

            $examLaptop->laptop->update([
                'condition' => $validated['condition'] === 'hilang'
                    ? 'rusak'
                    : $validated['condition'],
                'status' => in_array($validated['condition'], ['rusak', 'hilang'], true)
                    ? 'maintenance'
                    : 'tersedia',
            ]);

            $remaining = ExamLaptop::query()
                ->where('exam_loan_id', $examLaptop->exam_loan_id)
                ->where('returned', false)
                ->exists();

            if (! $remaining) {
                $examLaptop->examLoan->update([
                    'status' => 'selesai',
                    'returned_at' => now(),
                ]);
            }

            if ($examLaptop->reservation_id) {
                Reservation::query()
                    ->whereKey($examLaptop->reservation_id)
                    ->lockForUpdate()
                    ->first()
                    ?->syncReturnStatus((int) $validated['returned_by_teacher_id']);
            }
        });

        return redirect()
            ->route('ujian.pengembalian')
            ->with('success', 'Laptop ujian berhasil dikembalikan.');
    }

    public function processBulkReturn(Request $request): RedirectResponse
    {
        if (! $request->session()->get('exam_mode')) {
            return redirect()->route('dashboard');
        }

        $validated = $request->validate([
            'id_exam_loan' => ['required', 'integer', 'exists:exam_loans,id_exam_loan'],
            'condition' => ['required', 'in:baik,kurang_baik,rusak,hilang'],
            'returned_by_teacher_id' => ['required', 'integer', 'exists:teachers,id_teacher'],
            'return_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'id_exam_loan.required' => 'Pilih sesi ujian yang akan dikembalikan.',
            'id_exam_loan.exists' => 'Sesi ujian tidak ditemukan.',
            'condition.required' => 'Pilih kondisi umum laptop.',
            'condition.in' => 'Kondisi laptop tidak valid.',
            'returned_by_teacher_id.required' => 'Pilih guru yang menerima pengembalian.',
            'returned_by_teacher_id.exists' => 'Data guru penerima tidak ditemukan.',
            'return_notes.max' => 'Catatan pengembalian maksimal 1000 karakter.',
        ]);

        DB::transaction(function () use ($validated) {
            $examLoan = ExamLoan::with(['examLaptops.laptop'])
                ->whereKey($validated['id_exam_loan'])
                ->lockForUpdate()
                ->first();

            if (! $examLoan || $examLoan->status !== 'berlangsung') {
                throw ValidationException::withMessages([
                    'id_exam_loan' => 'Sesi ujian ini sudah selesai atau tidak aktif.',
                ]);
            }

            foreach ($examLoan->examLaptops as $examLaptop) {
                if (! $examLaptop->returned && ! $examLaptop->reservation_id) {
                    $examLaptop->update([
                        'returned' => true,
                        'returned_at' => now(),
                        'returned_by_teacher_id' => $validated['returned_by_teacher_id'],
                        'return_condition' => $validated['condition'],
                        'return_notes' => $validated['return_notes'] ?? null,
                    ]);

                    if ($examLaptop->laptop) {
                        $examLaptop->laptop->update([
                            'condition' => $validated['condition'] === 'hilang'
                                ? 'rusak'
                                : $validated['condition'],
                            'status' => in_array($validated['condition'], ['rusak', 'hilang'], true)
                                ? 'maintenance'
                                : 'tersedia',
                        ]);
                    }
                }
            }

            $remaining = ExamLaptop::query()
                ->where('exam_loan_id', $examLoan->id_exam_loan)
                ->where('returned', false)
                ->exists();

            if (! $remaining) {
                $examLoan->update([
                    'returned_by_teacher_id' => $validated['returned_by_teacher_id'],
                    'status' => 'selesai',
                    'returned_at' => now(),
                ]);
            }
        });

        return redirect()
            ->route('ujian.pengembalian')
            ->with('success', 'Unit non-booking pada sesi ujian berhasil dikembalikan secara massal.');
    }
}
    
<?php

namespace App\Http\Controllers;

use App\Models\ExamLaptop;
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

class LoanController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        if ($request->session()->get('exam_mode')) {
            return redirect()->route('ujian.peminjaman');
        }

        $laptops = Laptop::query()
            ->with(['reservationLaptops.reservation' => function ($q) {
                $q->whereIn('status', ['menunggu', 'disetujui', 'dipinjam']);
            }])
            ->where('status', 'tersedia')
            ->where('condition', '!=', 'rusak')
            ->orderBy('serial_number')
            ->get();

        $teachers = Teacher::query()
            ->orderBy('name')
            ->get();

        return view('peminjaman', compact('laptops', 'teachers'));
    }

    public function findStudent(string $nis): JsonResponse
    {
        $student = Student::with('major')
            ->where('nis', $nis)
            ->first();

        if (! $student) {
            return response()->json([
                'success' => false,
                'message' => 'Siswa dengan NIS tersebut tidak ditemukan.',
            ], 404);
        }

        $reservations = Reservation::with(['reservationLaptops.laptop'])
            ->where('borrower_type', 'murid')
            ->where('nis', $student->nis)
            ->whereIn('status', ['disetujui', 'dipinjam'])
            ->orderBy('booking_date')
            ->get();

        foreach ($reservations as $reservation) {
            $issuedLaptopIds = Loan::query()
                ->where('reservation_id', $reservation->id_reservation)
                ->pluck('id_laptop')
                ->merge(ExamLaptop::query()
                    ->where('reservation_id', $reservation->id_reservation)
                    ->pluck('laptop_id'))
                ->map(fn ($id) => (int) $id)
                ->all();

            if ($reservation->status === 'dipinjam' && $issuedLaptopIds === []) {
                continue;
            }

            $pendingLaptops = $reservation->reservationLaptops
                ->reject(fn ($item) => in_array((int) $item->id_laptop, $issuedLaptopIds, true))
                ->values();

            if ($pendingLaptops->isEmpty()) {
                continue;
            }

            $otherActiveLoan = Loan::query()
                ->where('id_student', $student->id_student)
                ->where('status', 'dipinjam')
                ->where(function ($query) use ($reservation) {
                    $query->whereNull('reservation_id')
                        ->orWhere('reservation_id', '!=', $reservation->id_reservation);
                })
                ->with('laptop')
                ->first();

            // /
            $otherActiveExamBooking = Reservation::query()
                ->where('borrower_type', 'murid')
                ->where('nis', $student->nis)
                ->where('status', 'dipinjam')
                ->where('id_reservation', '!=', $reservation->id_reservation)
                ->whereHas('examLaptops', fn ($query) => $query->where('returned', false))
                ->exists();

            $otherActiveLegacyBooking = Reservation::query()
                ->where('borrower_type', 'murid')
                ->where('nis', $student->nis)
                ->where('status', 'dipinjam')
                ->where('id_reservation', '!=', $reservation->id_reservation)
                ->whereDoesntHave('loans')
                ->whereDoesntHave('examLaptops')
                ->exists();

            if ($otherActiveLoan || $otherActiveExamBooking || $otherActiveLegacyBooking) {
                $laptopCode = $otherActiveLoan?->laptop?->serial_number;

                return response()->json([
                    'success' => false,
                    'message' => $laptopCode
                        ? "Siswa ini masih meminjam {$laptopCode} dan belum dikembalikan."
                        : 'Siswa ini masih memiliki peminjaman booking lain yang belum dikembalikan.',
                ], 422);
            }

            return response()->json([
                'success' => true,
                'student' => $this->studentPayload($student),
                'booking' => [
                    'id_reservation' => $reservation->id_reservation,
                    'booking_date' => $reservation->booking_date->format('Y-m-d'),
                    'start_time' => substr($reservation->start_time, 0, 5),
                    'end_time' => substr($reservation->end_time, 0, 5),
                    'room' => $reservation->room,
                    'purpose' => $reservation->purpose,
                    'pickup_note' => $reservation->pickup_note,
                    'laptops' => $pendingLaptops->map(fn ($item) => [
                        'id_laptop' => $item->id_laptop,
                        'serial_number' => $item->laptop?->serial_number,
                        'name' => $item->laptop?->name,
                    ])->values(),
                ],
            ]);
            // //////
        }

        $activeLoan = Loan::with('laptop')
            ->where('id_student', $student->id_student)
            ->where('status', 'dipinjam')
            ->first();

        $activeExamBooking = Reservation::query()
            ->where('borrower_type', 'murid')
            ->where('nis', $student->nis)
            ->where('status', 'dipinjam')
            ->whereHas('examLaptops', fn ($query) => $query->where('returned', false))
            ->first();

        $activeLegacyBooking = Reservation::query()
            ->where('borrower_type', 'murid')
            ->where('nis', $student->nis)
            ->where('status', 'dipinjam')
            ->whereDoesntHave('loans')
            ->whereDoesntHave('examLaptops')
            ->first();

        if ($activeLoan || $activeExamBooking || $activeLegacyBooking) {
            $laptopCode = $activeLoan?->laptop?->serial_number ?? 'unit laptop';

            return response()->json([
                'success' => false,
                'message' => $activeLoan
                    ? "Siswa ini masih meminjam {$laptopCode} dan belum dikembalikan."
                    : 'Siswa ini masih memiliki booking yang belum dikembalikan.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'student' => $this->studentPayload($student),
            'booking' => null,
        ]);
    }

    private function studentPayload(Student $student): array
    {
        return [
            'id_student' => $student->id_student,
            'nis' => $student->nis,
            'name' => $student->name,
            'rombel' => $student->rombel,
            'major' => $student->major?->name_major,
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_student' => ['required', 'integer', 'exists:students,id_student'],
            'id_laptop' => ['required', 'integer', 'exists:laptops,id_laptop'],
            'reservation_id' => ['nullable', 'integer', 'exists:reservations,id_reservation'],
            'id_teacher' => ['required', 'integer', 'exists:teachers,id_teacher'],
            'borrowed_at' => ['required', 'date'],
            'due_at' => ['required', 'date', 'after_or_equal:borrowed_at'],
            'room' => ['required', 'string', 'max:100'],
            'student_room' => ['nullable', 'string', 'max:100'],
        ], [
            'id_student.required' => 'Pilih atau masukkan data siswa terlebih dahulu.',
            'id_student.exists' => 'Data siswa tidak ditemukan.',
            'id_laptop.required' => 'Pilih laptop yang akan dipinjam.',
            'id_laptop.exists' => 'Data laptop tidak ditemukan.',
            'id_teacher.required' => 'Pilih guru penanggung jawab.',
            'id_teacher.exists' => 'Data guru tidak ditemukan.',
            'borrowed_at.required' => 'Waktu peminjaman wajib diisi.',
            'due_at.required' => 'Batas waktu peminjaman wajib diisi.',
            'due_at.after_or_equal' => 'Batas waktu tidak boleh mendahului waktu peminjaman.',
            'room.required' => 'Ruangan penggunaan wajib diisi.',
        ]);

        DB::transaction(function () use ($validated) {
            $student = Student::query()
                ->whereKey($validated['id_student'])
                ->lockForUpdate()
                ->first();

            $laptop = Laptop::query()
                ->whereKey($validated['id_laptop'])
                ->lockForUpdate()
                ->first();

            $reservation = null;
            if (! empty($validated['reservation_id'])) {
                $reservation = Reservation::query()
                    ->whereKey($validated['reservation_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $reservation
                    || ! in_array($reservation->status, ['disetujui', 'dipinjam'], true)
                    || $reservation->borrower_type !== 'murid'
                    || $reservation->nis !== $student?->nis
                    || ! $reservation->reservationLaptops()
                        ->where('id_laptop', $validated['id_laptop'])
                        ->exists()) {
                    throw ValidationException::withMessages([
                        'reservation_id' => 'Booking tidak valid atau laptop bukan bagian dari booking yang disetujui.',
                    ]);
                }

                $alreadyIssued = Loan::query()
                    ->where('reservation_id', $reservation->id_reservation)
                    ->where('id_laptop', $validated['id_laptop'])
                    ->exists()
                    || ExamLaptop::query()
                        ->where('reservation_id', $reservation->id_reservation)
                        ->where('laptop_id', $validated['id_laptop'])
                        ->exists();

                if ($alreadyIssued) {
                    throw ValidationException::withMessages([
                        'id_laptop' => 'Laptop booking ini sudah pernah dicatat sebagai dipinjam.',
                    ]);
                }
            }

            if (! $student) {
                throw ValidationException::withMessages([
                    'id_student' => 'Data siswa tidak ditemukan.',
                ]);
            }

            $activeLoanQuery = Loan::query()
                ->where('id_student', $student->id_student)
                ->where('status', 'dipinjam');

            if ($reservation) {
                $activeLoanQuery->where(function ($query) use ($reservation) {
                    $query->whereNull('reservation_id')
                        ->orWhere('reservation_id', '!=', $reservation->id_reservation);
                });
            }

            $studentHasActiveLoan = $activeLoanQuery->exists();

            $studentHasActiveExamBooking = Reservation::query()
                ->where('borrower_type', 'murid')
                ->where('nis', $student->nis)
                ->where('status', 'dipinjam')
                ->when($reservation, fn ($query) => $query->where('id_reservation', '!=', $reservation->id_reservation))
                ->whereHas('examLaptops', fn ($query) => $query->where('returned', false))
                ->exists();

            $studentHasActiveLegacyBooking = Reservation::query()
                ->where('borrower_type', 'murid')
                ->where('nis', $student->nis)
                ->where('status', 'dipinjam')
                ->when($reservation, fn ($query) => $query->where('id_reservation', '!=', $reservation->id_reservation))
                ->whereDoesntHave('loans')
                ->whereDoesntHave('examLaptops')
                ->exists();

            if ($studentHasActiveLoan || $studentHasActiveExamBooking || $studentHasActiveLegacyBooking) {
                throw ValidationException::withMessages([
                    'id_student' => 'Siswa masih memiliki peminjaman laptop aktif yang belum dikembalikan.',
                ]);
            }

            if (! $laptop || $laptop->status !== 'tersedia' || $laptop->condition === 'rusak') {
                throw ValidationException::withMessages([
                    'id_laptop' => 'Laptop tidak tersedia untuk dipinjam.',
                ]);
            }

            $alreadyBorrowed = Loan::query()
                ->where('id_laptop', $laptop->id_laptop)
                ->where('status', 'dipinjam')
                ->exists();

            if ($alreadyBorrowed) {
                throw ValidationException::withMessages([
                    'id_laptop' => 'Laptop sedang digunakan dalam peminjaman lain.',
                ]);
            }

            Loan::create([
                'id_student' => $student->id_student,
                'reservation_id' => $reservation?->id_reservation,
                'id_laptop' => $laptop->id_laptop,
                'id_teacher' => $validated['id_teacher'],
                'given_by' => $this->authUserId(),
                'borrowed_at' => $validated['borrowed_at'],
                'due_at' => $validated['due_at'],
                'room' => $validated['room'],
                'student_room' => $validated['student_room'] ?? null,
                'status' => 'dipinjam',
            ]);

            $laptop->update(['status' => 'dipinjam']);

            if ($reservation) {
                $reservation->update([
                    'status' => 'dipinjam',
                    'handover_by_teacher_id' => $reservation->handover_by_teacher_id ?? $validated['id_teacher'],
                    'handed_over_at' => $reservation->handed_over_at ?? now(),
                ]);
            }
        });

        return redirect()
            ->route('peminjaman')
            ->with('success', empty($validated['reservation_id'])
                ? 'Peminjaman berhasil dicatat.'
                : 'Pengambilan booking berhasil dicatat melalui peminjaman reguler.');
    }

    private function authUserId(): int
    {
        $userId = Auth::id();

        if ($userId === null) {
            abort(401);
        }

        return (int) $userId;
    }

    public function returnIndex(Request $request): View|RedirectResponse
    {
        if ($request->session()->get('exam_mode')) {
            return redirect()->route('ujian.pengembalian');
        }

        $teachers = Teacher::query()
            ->orderBy('name')
            ->get();

        return view('pengembalian', compact('teachers'));
    }

    public function findActiveLoan(string $id): JsonResponse
    {
        $student = Student::query()
            ->where('nis', $id)
            ->first();

        if ($student) {
            $loan = Loan::with([
                'student.major',
                'laptop',
                'givenBy',
                'reservation',
            ])
                ->where('id_student', $student->id_student)
                ->where('status', 'dipinjam')
                ->latest('borrowed_at')
                ->first();
        } else {
            $laptop = Laptop::query()
                ->where(function ($query) use ($id) {
                    $query->where('asset_code', $id)
                        ->orWhere('serial_number', $id);
                })
                ->first();

            if (! $laptop) {
                return response()->json([
                    'success' => false,
                    'message' => 'NIS atau kode laptop tidak ditemukan.',
                ], 404);
            }

            $loan = Loan::with([
                'student.major',
                'laptop',
                'givenBy',
                'reservation',
            ])
                ->where('id_laptop', $laptop->id_laptop)
                ->where('status', 'dipinjam')
                ->latest('borrowed_at')
                ->first();
        }

        if (! $loan) {
            $reservationQuery = Reservation::with(['reservationLaptops.laptop'])
                ->where('status', 'dipinjam')
                ->whereDoesntHave('loans')
                ->whereDoesntHave('examLaptops');

            if ($student) {
                $legacyReservation = $reservationQuery
                    ->where('borrower_type', 'murid')
                    ->where('nis', $student->nis)
                    ->latest('handed_over_at')
                    ->first();
            } else {
                $legacyReservation = $reservationQuery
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
                        'id_loan' => null,
                        'id_reservation' => $legacyReservation->id_reservation,
                        'student_name' => $legacyReservation->name,
                        'nis' => $legacyReservation->nis ?? '-',
                        'rombel' => $legacyReservation->rombel ?? '-',
                        'major' => null,
                        'laptop_name' => $reservedLaptop?->name ?? 'Unit booking',
                        'laptop_code' => $reservedLaptop?->asset_code ?? $reservedLaptop?->serial_number ?? '-',
                        'borrowed_at' => $legacyReservation->handed_over_at?->format('d-m-Y H:i'),
                        'due_at' => Carbon::parse(
                            $legacyReservation->getRawOriginal('booking_date').' '.$legacyReservation->end_time
                        )->format('d-m-Y H:i'),
                        'room' => $legacyReservation->room,
                        'student_room' => $legacyReservation->room,
                        'booking' => true,
                    ],
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Tidak ada peminjaman aktif untuk identitas tersebut.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'loan' => [
                'id_loan' => $loan->id_loan,
                'id_reservation' => null,
                'student_name' => $loan->student->name,
                'nis' => $loan->student->nis,
                'rombel' => $loan->student->rombel,
                'major' => $loan->student->major?->name_major,
                'laptop_name' => $loan->laptop->name,
                'laptop_code' => $loan->laptop?->asset_code ?? $loan->laptop?->serial_number ?? '-',
                'borrowed_at' => $loan->borrowed_at?->format('d-m-Y H:i'),
                'due_at' => $loan->due_at?->format('d-m-Y H:i'),
                'room' => $loan->room,
                'student_room' => $loan->student_room,
                'booking' => $loan->reservation_id !== null,
            ],
        ]);
    }

    public function processReturn(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_loan' => [
                'nullable',
                'required_without:id_reservation',
                'integer',
                'exists:loans,id_loan',
            ],
            'id_reservation' => [
                'nullable',
                'required_without:id_loan',
                'integer',
                'exists:reservations,id_reservation',
            ],
            'returned_by_teacher_id' => [
                'required',
                'integer',
                'exists:teachers,id_teacher',
            ],
            'condition' => [
                'required',
                'in:baik,kurang_baik,rusak,hilang',
            ],
            'return_notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ], [
            'id_loan.required' => 'Cari peminjaman terlebih dahulu.',
            'id_loan.exists' => 'Data peminjaman tidak ditemukan.',
            'returned_by_teacher_id.required' => 'Pilih guru yang menerima pengembalian.',
            'returned_by_teacher_id.exists' => 'Data guru penerima tidak ditemukan.',
            'condition.required' => 'Pilih kondisi laptop saat dikembalikan.',
            'condition.in' => 'Kondisi laptop tidak valid.',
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

            $loan = Loan::query()
                ->whereKey($validated['id_loan'])
                ->lockForUpdate()
                ->first();

            if (! $loan || $loan->status !== 'dipinjam') {
                throw ValidationException::withMessages([
                    'id_loan' => 'Peminjaman sudah selesai atau tidak aktif.',
                ]);
            }

            $laptop = Laptop::query()
                ->whereKey($loan->id_laptop)
                ->lockForUpdate()
                ->first();

            if (! $laptop) {
                throw ValidationException::withMessages([
                    'id_loan' => 'Laptop pada peminjaman ini tidak ditemukan.',
                ]);
            }

            $loan->update([
                'returned_to' => Auth::id(),
                'returned_by_teacher_id' => $validated['returned_by_teacher_id'],
                'return_at' => now(),
                'return_condition' => $validated['condition'],
                'return_notes' => $validated['return_notes'] ?? null,
                'status' => 'dikembalikan',
            ]);

            $laptop->update([
                'condition' => $validated['condition'] === 'hilang'
                    ? 'rusak'
                    : $validated['condition'],
                'status' => in_array($validated['condition'], ['rusak', 'hilang'], true)
                    ? 'maintenance'
                    : 'tersedia',
            ]);

            if ($loan->reservation_id) {
                Reservation::query()
                    ->whereKey($loan->reservation_id)
                    ->lockForUpdate()
                    ->first()
                    ?->syncReturnStatus((int) $validated['returned_by_teacher_id']);
            }
        });

        return redirect()
            ->route('pengembalian')
            ->with('success', 'Pengembalian laptop berhasil diproses.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Laptop;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\ReservationLaptop;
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
use Yajra\DataTables\Facades\DataTables; //

class ReservationController extends Controller
{
    /**
     * Halaman Formulir Booking Publik untuk Siswa / Guru (Tanpa Login / Dengan Login)
     */
    public function create(): View
    {
        $laptops = Laptop::query()
            ->with(['reservationLaptops.reservation' => function ($q) {
                $q->whereIn('status', ['menunggu', 'disetujui', 'dipinjam']);
            }])
            ->where('condition', '!=', 'rusak')
            ->orderBy('serial_number')
            ->get();

        $teachers = Teacher::orderBy('name')->get();

        return view('booking.create', compact('laptops', 'teachers'));
    }

    /**
     * Lookup NIS siswa saat mengisi form booking mandiri
     */
    public function findStudent(string $nis): JsonResponse
    {
        $student = Student::with('major')
            ->where('nis', $nis)
            ->first();

        if (! $student) {
            return response()->json([
                'success' => false,
                'message' => 'Siswa dengan NIS tersebut tidak ditemukan di master data.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'student' => [
                'id_student' => $student->id_student,
                'nis' => $student->nis,
                'name' => $student->name,
                'rombel' => $student->rombel,
                'major' => $student->major?->name_major,
            ],
        ]);
    }

    /**
     * Simpan pengajuan booking dari Murid / Guru
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'borrower_type' => ['nullable', 'string', 'in:murid,guru'],
            'name' => ['required', 'string', 'max:100'],
            'nis' => ['nullable', 'string', 'max:20'],
            'rombel' => ['nullable', 'string', 'max:50'],
            'purpose' => ['required', 'string', 'max:255'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'laptop_ids' => ['required', 'array', 'min:1'],
            'laptop_ids.*' => ['required', 'integer', 'exists:laptops,id_laptop', 'distinct'],
            'sop_agreed' => ['required', 'accepted'],
        ], [
            'name.required' => 'Nama lengkap peminjam wajib diisi.',
            'purpose.required' => 'Tujuan penggunaan laptop wajib diisi.',
            'room.required' => 'Ruangan / Lab tempat penggunaan wajib diisi.',
            'booking_date.required' => 'Tanggal peminjaman wajib diisi.',
            'booking_date.after_or_equal' => 'Tanggal peminjaman tidak boleh tanggal yang sudah lewat.',
            'start_time.required' => 'Jam mulai peminjaman wajib diisi.',
            'end_time.required' => 'Jam selesai peminjaman wajib diisi.',
            'end_time.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
            'laptop_ids.required' => 'Pilih minimal satu unit laptop yang ingin dipinjam.',
            'laptop_ids.min' => 'Pilih minimal satu unit laptop yang ingin dipinjam.',
            'sop_agreed.accepted' => 'Anda wajib membaca dan menyetujui SOP Laboratorium sebelum mengajukan booking.',
        ]);

        $laptopCount = count($validated['laptop_ids']);
        $bookingDate = Carbon::parse($validated['booking_date'])->startOfDay();
        $today = Carbon::today();

        // ATURAN ATRIBUT: Jika pinjam LEBIH DARI 1 laptop, harus dari H-1 (tidak boleh hari H)
        if ($laptopCount > 1 && $bookingDate->isSameDay($today)) {
            throw ValidationException::withMessages([
                'booking_date' => 'Peminjaman banyak laptop (> 1 unit) wajib diajukan minimal H-1 sebelum hari pemakaian. Jika butuh hari ini, peminjaman hanya diperbolehkan maksimal 1 laptop atau koordinasikan langsung dengan laboran.',
            ]);
        }

        // Cek apakah ada laptop yang sudah di-ACC (status 'disetujui') pada tanggal peminjaman tersebut
        $conflictingReservation = ReservationLaptop::whereIn('id_laptop', $validated['laptop_ids'])
            ->whereHas('reservation', function ($query) use ($validated) {
                $query->where('booking_date', $validated['booking_date'])
                    ->whereIn('status', ['disetujui', 'dipinjam']);
            })
            ->with(['laptop', 'reservation'])
            ->first();

        if ($conflictingReservation) {
            $laptopName = $conflictingReservation->laptop?->serial_number.' ('.$conflictingReservation->laptop?->name.')';
            $bookedBy = $conflictingReservation->reservation?->name;
            $dateFormatted = Carbon::parse($validated['booking_date'])->translatedFormat('d F Y');
            throw ValidationException::withMessages([
                'laptop_ids' => "Unit laptop {$laptopName} sudah disetujui atau sedang dipinjam oleh {$bookedBy} pada tanggal {$dateFormatted}. Silakan pilih unit laptop lain.",
            ]);
        }

        $borrowerType = $validated['borrower_type'] ?? (Auth::check() ? Auth::user()->role : 'murid');

        // Cari relasi student jika tipe peminjam adalah murid dan ada NIS yang cocok
        $studentId = null;
        if ($borrowerType === 'murid' && ! empty($validated['nis'])) {
            $student = Student::where('nis', $validated['nis'])->first();
            if ($student) {
                $studentId = $student->id_student;
            }
        }

        $userId = Auth::check() ? Auth::id() : null;
        //
        $firstLaptop = Laptop::find($validated['laptop_ids'][0]);
        $autoRoom = $firstLaptop?->room ?? 'Lab PPLG';
        //
        DB::transaction(function () use ($validated, $borrowerType, $userId, $studentId, $autoRoom) { //
            $reservation = Reservation::create([
                'borrower_type' => $borrowerType,
                'id_student' => $studentId,
                'id_user' => $userId,
                'nis' => $borrowerType === 'murid' ? ($validated['nis'] ?? null) : null,
                'name' => $validated['name'],
                'rombel' => $borrowerType === 'murid' ? ($validated['rombel'] ?? null) : null,
                'purpose' => $validated['purpose'],
                'room' => $autoRoom, //
                'booking_date' => $validated['booking_date'],
                'start_time' => $validated['start_time'],
                'end_time' => $validated['end_time'],
                'status' => 'menunggu',
                'sop_agreed' => true,
            ]);

            foreach ($validated['laptop_ids'] as $laptopId) {
                ReservationLaptop::create([
                    'id_reservation' => $reservation->id_reservation,
                    'id_laptop' => $laptopId,
                ]);
            }
        });

        return redirect()->route('booking.sukses')
            ->with('success', 'Pengajuan booking laptop berhasil dikirim! Menunggu persetujuan (ACC) dari Guru / Laboran.');
    }

    /**
     * Halaman Konfirmasi Sukses Booking Murid
     */
    public function success(): View
    {
        return view('booking.success');
    }

    /**
     * Cek Status Booking Berdasarkan NIS / Nama
     */
    public function checkStatus(Request $request): View
    {
        $keyword = $request->query('keyword');
        $reservations = collect();

        if ($keyword) {
            $reservations = Reservation::with([
                'reservationLaptops.laptop',
                'approver',
                'handoverTeacher',
                'returnTeacher',
            ])
                ->where('nis', 'like', "%{$keyword}%")
                ->orWhere('name', 'like', "%{$keyword}%")
                ->orderByDesc('created_at')
                ->limit(10)
                ->get();
        }

        return view('booking.check', compact('reservations', 'keyword'));
    }

    /**
     * [KHUSUS GURU/LABORAN] Halaman Manajemen & ACC Booking
     */
    public function index(Request $request)
    {
        $teachers = Teacher::orderBy('name')->get();
        $statusFilter = $request->query('status', 'semua');

        if ($request->ajax()) {
            $query = Reservation::with([
                'reservationLaptops.laptop',
                'approver',
                'handoverTeacher',
                'returnTeacher',
            ])
                ->orderByRaw("FIELD(status, 'menunggu', 'disetujui', 'dipinjam', 'dikembalikan', 'ditolak', 'selesai', 'dibatalkan')")
                ->orderByDesc('booking_date')
                ->orderBy('start_time');

            if ($statusFilter === 'dikembalikan') {
                $query->whereIn('status', ['dikembalikan', 'selesai']);
            } elseif ($statusFilter !== 'semua' && in_array($statusFilter, ['menunggu', 'disetujui', 'dipinjam', 'ditolak', 'selesai', 'dibatalkan'])) {
                $query->where('status', $statusFilter);
            }

            return DataTables::of($query)
                ->addColumn('borrower', function ($r) {
                    if ($r->borrower_type === 'guru') {
                        $sub = '<span class="badge bg-primary-subtle text-primary border border-primary-subtle">Guru</span> Tenaga Pendidik / Pengajar';
                    } else {
                        $sub = '<span class="badge bg-light text-dark border">Murid</span> NIS: '.e($r->nis ?: '-').' | Kelas: '.e($r->rombel ?: '-');
                    }

                    return '<div class="fw-bold text-dark">'.e($r->name).'</div><div class="small text-muted">'.$sub.'</div>';
                })
                ->addColumn('schedule', function ($r) {
                    $date = $r->booking_date ? $r->booking_date->format('d M Y') : '-';
                    $time = substr($r->start_time, 0, 5).' - '.substr($r->end_time, 0, 5).' WIB';

                    return '<div class="fw-semibold text-dark">'.$date.'</div><div class="small text-muted">'.$time.'</div>';
                })
                ->addColumn('room_purpose', function ($r) {
                    return '<div class="fw-semibold">'.e($r->room).'</div>'
                        .'<div class="small text-muted text-truncate" style="max-width: 200px;">'.e($r->purpose).'</div>';
                })
                ->addColumn('laptops', function ($r) {
                    $count = $r->reservationLaptops->count();
                    $serials = $r->reservationLaptops->take(2)
                        ->map(fn ($rl) => '<span class="d-inline-block me-1">'.e($rl->laptop?->serial_number).'</span>')
                        ->implode('');
                    $extra = $count > 2 ? '<span>+'.($count - 2).' lainnya</span>' : '';

                    return '<span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">'
                        .$count.' Unit Laptop</span>'
                        .'<div class="small text-muted mt-1">'.$serials.$extra.'</div>';
                })
                ->addColumn('status_badge', function ($r) {
                    if ($r->status === 'menunggu') {
                        return '<span class="badge bg-warning text-dark px-3 py-2 rounded-pill">Menunggu ACC</span>';
                    }
                    if ($r->status === 'disetujui') {
                        return '<span class="badge bg-success px-3 py-2 rounded-pill">Disetujui</span>'
                            .'<div class="small text-muted mt-1" style="font-size: 11px;">Oleh: '.e($r->approver?->name ?? 'Admin').'</div>';
                    }
                    if ($r->status === 'ditolak') {
                        $reason = $r->rejection_reason ? '<div class="small text-danger mt-1" style="font-size: 11px;">"'.e($r->rejection_reason).'"</div>' : '';

                        return '<span class="badge bg-danger px-3 py-2 rounded-pill">Ditolak</span>'.$reason;
                    }

                    return '<span class="badge bg-secondary px-3 py-2 rounded-pill">'.e(ucfirst($r->status)).'</span>';
                })
                ->addColumn('action', function ($r) {
                    if ($r->status === 'menunggu') {
                        return '<div class="d-flex justify-content-end gap-2">'
                            .'<button type="button" class="btn btn-success btn-sm rounded-pill px-3 btn-approve" data-id="'.$r->id_reservation.'" data-name="'.e($r->name).'" data-bs-toggle="modal" data-bs-target="#approveModal">ACC</button>'
                            .'<button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3 btn-reject" data-id="'.$r->id_reservation.'" data-name="'.e($r->name).'" data-bs-toggle="modal" data-bs-target="#rejectModal">Tolak</button>'
                            .'</div>';
                    }
                    if ($r->status === 'disetujui') {
                        return '<button type="button" class="btn btn-primary btn-sm rounded-pill px-3 btn-pickup" '
                            .'data-id="'.$r->id_reservation.'" '
                            .'data-name="'.e($r->name).'" '
                            .'data-bs-toggle="modal" data-bs-target="#pickupModal">'
                            .'Pinjam / Serahkan</button>';
                    }
                    if ($r->status === 'dipinjam') {
                        return '<span class="small text-muted">Pindai QR pada halaman Pengembalian untuk mencatat unit.</span>';
                    }
                    if (in_array($r->status, ['dikembalikan', 'selesai'])) {
                        return '<div class="small text-success fw-bold">Sudah dikembalikan</div>'
                            .'<div class="small text-muted" style="font-size: 11px;">Oleh Guru: '.e($r->returnTeacher?->name ?? '-').'</div>';
                    }

                    return '<span class="text-muted small">Selesai diverifikasi</span>';
                })
                ->filterColumn('borrower', function ($q, $keyword) {
                    $q->where(function ($sub) use ($keyword) {
                        $sub->where('name', 'like', "%{$keyword}%")
                            ->orWhere('nis', 'like', "%{$keyword}%")
                            ->orWhere('rombel', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('room_purpose', function ($q, $keyword) {
                    $q->where(function ($sub) use ($keyword) {
                        $sub->where('room', 'like', "%{$keyword}%")
                            ->orWhere('purpose', 'like', "%{$keyword}%");
                    });
                })
                ->rawColumns(['borrower', 'schedule', 'room_purpose', 'laptops', 'status_badge', 'action'])
                ->make(true);
        }

        $counts = [
            'semua' => Reservation::count(),
            'menunggu' => Reservation::where('status', 'menunggu')->count(),
            'disetujui' => Reservation::where('status', 'disetujui')->count(),
            'dipinjam' => Reservation::where('status', 'dipinjam')->count(),
            'dikembalikan' => Reservation::whereIn('status', ['dikembalikan', 'selesai'])->count(),
            'ditolak' => Reservation::where('status', 'ditolak')->count(),
        ];

        return view('booking.admin_index', compact('counts', 'statusFilter', 'teachers'));
    }

    /**
     * [KHUSUS GURU/LABORAN] ACC / Setujui Booking
     */
    public function approve(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'pickup_note' => ['nullable', 'string', 'max:1000'],
        ], [
            'pickup_note.max' => 'Catatan pengambilan maksimal 1000 karakter.',
        ]);

        $reservation = Reservation::with('reservationLaptops.laptop')->findOrFail($id);

        if ($reservation->status !== 'menunggu') {
            return back()->with('error', 'Booking ini sudah diproses sebelumnya.');
        }

        // Cek apakah ada unit laptop yang sudah disetujui untuk peminjaman lain pada tanggal yang sama
        $laptopIds = $reservation->reservationLaptops->pluck('id_laptop')->toArray();
        $conflictingApproval = ReservationLaptop::whereIn('id_laptop', $laptopIds)
            ->where('id_reservation', '!=', $reservation->id_reservation)
            ->whereHas('reservation', function ($q) use ($reservation) {
                $q->where('booking_date', $reservation->booking_date->format('Y-m-d'))
                    ->whereIn('status', ['disetujui', 'dipinjam']);
            })
            ->with(['laptop', 'reservation'])
            ->first();

        if ($conflictingApproval) {
            $serial = $conflictingApproval->laptop?->serial_number ?? 'Laptop';
            $existingBorrower = $conflictingApproval->reservation?->name ?? 'peminjam lain';

            return back()->with('error', "Gagal ACC: Unit laptop {$serial} sudah disetujui atau sedang dipinjam oleh {$existingBorrower} pada tanggal yang sama.");
        }

        $defaultPickup = 'Bisa diambil pada tanggal '.$reservation->booking_date->translatedFormat('d F Y').' mulai pukul '.substr($reservation->start_time, 0, 5).' WIB di '.($reservation->room ?? 'Lab PPLG').'.';
        $pickupNote = $validated['pickup_note'] ?? null;
        $pickupNote = $pickupNote === null || trim($pickupNote) === ''
            ? $defaultPickup
            : trim($pickupNote);

        $reservation->update([
            'status' => 'disetujui',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'pickup_note' => $pickupNote,
        ]);

        return back()->with('success', "Booking oleh {$reservation->name} berhasil di-ACC (Disetujui).");
    }

    /**
     * [KHUSUS GURU/LABORAN] Tolak Booking
     */
    public function reject(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:255'],
        ], [
            'rejection_reason.required' => 'Berikan alasan penolakan booking.',
        ]);

        $reservation = Reservation::findOrFail($id);

        if ($reservation->status !== 'menunggu') {
            return back()->with('error', 'Booking ini sudah diproses sebelumnya.');
        }

        $reservation->update([
            'status' => 'ditolak',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        return back()->with('success', "Booking oleh {$reservation->name} telah ditolak.");
    }

    public function pickup(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'given_by' => ['required', 'exists:teachers,id_teacher'],
        ]);

        $reservation = Reservation::with('reservationLaptops.laptop')->findOrFail($id);

        if ($reservation->status !== 'disetujui') {
            return back()->with('error', 'Booking belum disetujui atau sudah diproses.');
        }

        $student = Student::where('nis', $reservation->nis)->first();

        foreach ($reservation->reservationLaptops as $rl) {
            if ($student) {
                Loan::create([
                    'id_student' => $student->id_student,
                    'reservation_id' => $reservation->id_reservation,
                    'id_laptop' => $rl->id_laptop,
                    'id_teacher' => $request->given_by,
                    'given_by' => Auth::id(),
                    'borrowed_at' => now(),
                    'due_at' => $reservation->booking_date->format('Y-m-d').' '.$reservation->end_time,
                    'room' => $reservation->room,
                    'status' => 'dipinjam',
                ]);
            }

            $rl->laptop->update(['status' => 'dipinjam']);
        }

        $reservation->update([
            'status' => 'dipinjam',
            'handover_by_teacher_id' => $request->given_by,
            'handed_over_at' => now(),
        ]);

        return back()->with('success', 'Laptop berhasil diserahkan dan dicatat.');

    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Laptop;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\Student;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_laptops' => Laptop::count(),
            'available_laptops' => Laptop::where('status', 'tersedia')->count(),
            'borrowed_laptops' => Laptop::where('status', 'dipinjam')->count(),
            'exam_laptops' => Laptop::where('status', 'ujian')->count(),
            'maintenance_laptops' => Laptop::where('status', 'maintenance')->count(),
            'total_students' => Student::count(),
            'pending_reservations' => Reservation::where('status', 'menunggu')->count(),
        ];

        $latestLoans = Loan::with(['student', 'laptop'])
            ->latest('borrowed_at')
            ->limit(5)
            ->get();

        $pendingReservations = Reservation::with(['reservationLaptops.laptop'])
            ->where('status', 'menunggu')
            ->orderBy('booking_date')
            ->limit(4)
            ->get();

        return view('dashboard', compact('stats', 'latestLoans', 'pendingReservations'));
    }
}

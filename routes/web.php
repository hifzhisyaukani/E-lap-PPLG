<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExamLoanController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\LaptopController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('login');
})->name('login');

Route::post('/login', [LoginController::class, 'login'])->name('login.process');

// RUTE PUBLIK BOOKING (Untuk Murid & Guru tanpa/dengan login)
Route::get('/booking', [ReservationController::class, 'create'])->name('booking.create');
Route::post('/booking', [ReservationController::class, 'store'])->name('booking.store');
Route::get('/booking/sukses', [ReservationController::class, 'success'])->name('booking.sukses');
Route::get('/booking/cek-status', [ReservationController::class, 'checkStatus'])->name('booking.status');
Route::get('/booking/siswa/{nis}', [ReservationController::class, 'findStudent'])->name('booking.student.lookup');

Route::middleware(['auth', 'role:guru,sapras'])->group(function () {
    Route::post('/laptop/import', [LaptopController::class, 'import'])->name('laptop.import');
    Route::get('/laptop/template', [LaptopController::class, 'downloadTemplate'])
        ->name('laptop.template.download');
    Route::get('/laptop/qr-labels', [LaptopController::class, 'qrLabels'])
        ->name('laptop.qr-labels');

    Route::resource('laptop', LaptopController::class)
        ->except(['create', 'edit', 'show']);

    Route::resource('maintenance', MaintenanceController::class)
        ->except(['create', 'edit', 'show']);
});

// Hanya Guru yang dapat mengakses fitur administrasi dan kontrol sistem.
Route::middleware(['auth', 'role:guru'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Manajemen & ACC Booking (Khusus Guru / Laboran)
    Route::get('/persetujuan-booking', [ReservationController::class, 'index'])->name('booking.admin.index');
    Route::post('/persetujuan-booking/{id}/approve', [ReservationController::class, 'approve'])->name('booking.admin.approve');
    Route::post('/persetujuan-booking/{id}/reject', [ReservationController::class, 'reject'])->name('booking.admin.reject');

    Route::post('/persetujuan-booking/{id}/pickup', [ReservationController::class, 'pickup'])
        ->name('booking.admin.pickup');

    Route::get('/peminjaman', [LoanController::class, 'index'])->name('peminjaman');
    Route::get('/peminjaman/siswa/{nis}', [LoanController::class, 'findStudent'])
        ->name('peminjaman.student.lookup');
    Route::post('/peminjaman', [LoanController::class, 'store'])->name('peminjaman.store');

    Route::get('/pengembalian', [LoanController::class, 'returnIndex'])
        ->name('pengembalian');

    Route::get('/pengembalian/cari/{id}', [LoanController::class, 'findActiveLoan'])
        ->name('pengembalian.lookup');

    Route::post('/pengembalian', [LoanController::class, 'processReturn'])
        ->name('pengembalian.store');

    Route::post('/guru/import', [TeacherController::class, 'import'])->name('guru.import');
    Route::get('/guru/template', [TeacherController::class, 'downloadTemplate'])->name('guru.template.download');

    Route::resource('guru', TeacherController::class)
        ->except(['create', 'edit', 'show']);

    Route::post('/siswa/import', [StudentController::class, 'import'])
        ->name('siswa.import');

    Route::get('/siswa/template', [StudentController::class, 'downloadTemplate'])
        ->name('template.download');

    Route::resource('siswa', StudentController::class)
        ->except(['show']);

    Route::get('/riwayat', [HistoryController::class, 'index'])->name('riwayat');
    Route::get('/riwayat/data', [HistoryController::class, 'data'])->name('riwayat.data');

    Route::get('/laporan', [ReportController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/export-excel', [ReportController::class, 'exportExcel'])->name('laporan.export.excel');
    Route::get('/laporan/export-pdf', [ReportController::class, 'exportPdf'])->name('laporan.export.pdf');

    Route::post('/mode-ujian/aktifkan', [ExamLoanController::class, 'activateMode'])
        ->name('ujian.mode.activate');
    Route::post('/mode-ujian/nonaktifkan', [ExamLoanController::class, 'deactivateMode'])
        ->name('ujian.mode.deactivate');

    Route::get('/ujian/peminjaman', [ExamLoanController::class, 'index'])
        ->name('ujian.peminjaman');
    Route::post('/ujian/peminjaman', [ExamLoanController::class, 'store'])
        ->name('ujian.peminjaman.store');
    Route::get('/ujian/pengembalian', [ExamLoanController::class, 'returnIndex'])
        ->name('ujian.pengembalian');
    Route::post('/ujian/pengembalian', [ExamLoanController::class, 'processReturn'])
        ->name('ujian.pengembalian.store');
    Route::get('/ujian/pengembalian/cari/{identifier}', [ExamLoanController::class, 'findActiveLaptop'])
        ->name('ujian.pengembalian.lookup');
    Route::post('/ujian/pengembalian-massal', [ExamLoanController::class, 'processBulkReturn'])
        ->name('ujian.pengembalian.bulk');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

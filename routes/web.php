<?php

use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\LaptopController;
use App\Http\Controllers\TeacherController;

Route::get('/', function () {
    return view('login');
})->name('login');

Route::post('/login', [LoginController::class, 'login'])->name('login.process');

// Middleware Auth fungsi khusus admin jika admin sudah login
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    Route::get('/peminjaman', function () {
        return view('peminjaman');
    })->name('peminjaman');

    Route::get('/pengembalian', function () {
        return view('pengembalian');
    })->name('pengembalian');

    Route::post('/guru/import', [TeacherController::class, 'import'])->name('guru.import');
    Route::get('/guru/template', [TeacherController::class, 'downloadTemplate'])->name('guru.template.download');

    Route::resource('guru', TeacherController::class);

    Route::post('/siswa/import', [StudentController::class, 'import'])
        ->name('siswa.import');

    Route::get('/siswa/template', [StudentController::class, 'downloadTemplate'])
        ->name('template.download');

    Route::resource('siswa', StudentController::class);

    Route::post('/laptop/import', [LaptopController::class, 'import'])->name('laptop.import');
    Route::get('/laptop/template', [LaptopController::class, 'downloadTemplate'])->name('laptop.template.download');

    Route::resource('laptop', LaptopController::class);

    Route::resource('guru', TeacherController::class);
    Route::get('/riwayat', function () {
        return view('riwayat');
    })->name('riwayat');


    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
});

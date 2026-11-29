<?php

namespace Tests\Feature;

use App\Models\Laptop;
use App\Models\Reservation;
use App\Models\ReservationLaptop;
use App\Models\User;
use Carbon\Carbon;
use Tests\TestCase;

class ReservationFeatureTest extends TestCase
{
    public function test_murid_can_access_booking_page_without_login(): void
    {
        $response = $this->get(route('booking.create'));
        $response->assertStatus(200);
        $response->assertSee('Formulir Booking Laptop Laboratorium');
        $response->assertSee('SOP Peminjaman Alat Laboratorium');
    }

    public function test_single_laptop_can_be_booked_for_today(): void
    {
        $laptop = Laptop::first() ?? Laptop::create([
            'serial_number' => 'TEST-LAP-001',
            'name' => 'Lenovo Test 1',
            'condition' => 'baik',
            'status' => 'tersedia',
            'room' => 'Lab PPLG 1',
        ]);

        $postData = [
            'name' => 'Ahmad Siswa',
            'nis' => '12345678',
            'rayon' => 'Ciawi 1',
            'rombel' => 'XII PPLG 2',
            'purpose' => 'Praktikum Web',
            'room' => 'Lab PPLG 2',
            'booking_date' => Carbon::today()->format('Y-m-d'),
            'start_time' => '08:00',
            'end_time' => '11:00',
            'laptop_ids' => [$laptop->id_laptop],
            'sop_agreed' => '1',
        ];

        $response = $this->post(route('booking.store'), $postData);
        $response->assertRedirect(route('booking.sukses'));

        $this->assertDatabaseHas('reservations', [
            'name' => 'Ahmad Siswa',
            'status' => 'menunggu',
            'sop_agreed' => 1,
        ]);
    }

    public function test_multiple_laptops_booked_today_is_rejected_due_to_h_minus_1_rule(): void
    {
        $laptops = Laptop::limit(2)->get();
        if ($laptops->count() < 2) {
            $laptops = collect([
                Laptop::create(['serial_number' => 'TEST-LAP-002', 'name' => 'L2', 'condition' => 'baik', 'status' => 'tersedia']),
                Laptop::create(['serial_number' => 'TEST-LAP-003', 'name' => 'L3', 'condition' => 'baik', 'status' => 'tersedia']),
            ]);
        }

        $postData = [
            'name' => 'Budi Siswa',
            'nis' => '12345679',
            'purpose' => 'Kerja Kelompok',
            'room' => 'Lab PPLG 1',
            'booking_date' => Carbon::today()->format('Y-m-d'),
            'start_time' => '09:00',
            'end_time' => '12:00',
            'laptop_ids' => [$laptops[0]->id_laptop, $laptops[1]->id_laptop],
            'sop_agreed' => '1',
        ];

        $response = $this->post(route('booking.store'), $postData);
        $response->assertSessionHasErrors('booking_date');
    }

    public function test_multiple_laptops_can_be_booked_for_tomorrow_h_minus_1(): void
    {
        $laptops = Laptop::limit(2)->get();

        $postData = [
            'name' => 'Citra Siswa',
            'nis' => '12345680',
            'purpose' => 'Ujian Praktik Tim',
            'room' => 'Lab PPLG 1',
            'booking_date' => Carbon::tomorrow()->format('Y-m-d'),
            'start_time' => '08:00',
            'end_time' => '14:00',
            'laptop_ids' => [$laptops[0]->id_laptop, $laptops[1]->id_laptop],
            'sop_agreed' => '1',
        ];

        $response = $this->post(route('booking.store'), $postData);
        $response->assertRedirect(route('booking.sukses'));

        $this->assertDatabaseHas('reservations', [
            'name' => 'Citra Siswa',
            'booking_date' => Carbon::tomorrow()->format('Y-m-d'),
            'status' => 'menunggu',
        ]);
    }

    public function test_guru_can_approve_booking(): void
    {
        $user = User::where('role', 'guru')->first() ?? User::first();
        $reservation = Reservation::where('status', 'menunggu')->first();

        if (! $reservation) {
            $reservation = Reservation::create([
                'name' => 'Test Siswa',
                'purpose' => 'Praktik',
                'room' => 'Lab',
                'booking_date' => Carbon::tomorrow()->format('Y-m-d'),
                'start_time' => '08:00',
                'end_time' => '10:00',
                'status' => 'menunggu',
                'sop_agreed' => 1,
            ]);
        }

        $response = $this->actingAs($user)->post(route('booking.admin.approve', $reservation->id_reservation));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('reservations', [
            'id_reservation' => $reservation->id_reservation,
            'status' => 'disetujui',
            'approved_by' => $user->id_user,
        ]);
    }

    public function test_cannot_book_laptop_already_approved_for_same_date(): void
    {
        $laptop = Laptop::first();

        // Buat reservasi yang sudah di-ACC
        $date = Carbon::tomorrow()->addDay()->format('Y-m-d');
        $approvedRes = Reservation::create([
            'name' => 'Siswa Pertama',
            'purpose' => 'Ujian',
            'room' => 'Lab',
            'booking_date' => $date,
            'start_time' => '08:00',
            'end_time' => '10:00',
            'status' => 'disetujui',
            'sop_agreed' => 1,
        ]);
        ReservationLaptop::create([
            'id_reservation' => $approvedRes->id_reservation,
            'id_laptop' => $laptop->id_laptop,
        ]);

        // Siswa kedua mencoba booking laptop yang sama di tanggal yang sama
        $postData = [
            'name' => 'Siswa Kedua',
            'purpose' => 'Praktikum',
            'room' => 'Lab 2',
            'booking_date' => $date,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'laptop_ids' => [$laptop->id_laptop],
            'sop_agreed' => '1',
        ];

        $response = $this->post(route('booking.store'), $postData);
        $response->assertSessionHasErrors('laptop_ids');
    }

    public function test_guru_can_book_laptop_via_booking_form(): void
    {
        $laptop = Laptop::first() ?? Laptop::create([
            'serial_number' => 'TEST-LAP-GURU',
            'name' => 'Laptop Guru',
            'condition' => 'baik',
            'status' => 'tersedia',
        ]);

        $postData = [
            'borrower_type' => 'guru',
            'name' => 'Budi Santoso, S.Kom',
            'purpose' => 'Mengajar Pemrograman Web',
            'room' => 'Ruang 202',
            'booking_date' => Carbon::tomorrow()->addDays(2)->format('Y-m-d'),
            'start_time' => '07:30',
            'end_time' => '12:00',
            'laptop_ids' => [$laptop->id_laptop],
            'sop_agreed' => '1',
        ];

        $response = $this->post(route('booking.store'), $postData);
        $response->assertRedirect(route('booking.sukses'));

        $this->assertDatabaseHas('reservations', [
            'borrower_type' => 'guru',
            'name' => 'Budi Santoso, S.Kom',
            'status' => 'menunggu',
            'nis' => null,
            'rombel' => null,
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\ExamLaptop;
use App\Models\Laptop;
use App\Models\Loan;
use App\Models\Major;
use App\Models\Reservation;
use App\Models\ReservationLaptop;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BookingLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_approved_booking_can_be_checked_out_and_returned_in_regular_flow(): void
    {
        [$user, $student, $teacher, $returnTeacher, $laptop, $reservation] = $this->createApprovedBookingFixture();

        $this->actingAs($user)
            ->get(route('peminjaman.student.lookup', $student->nis))
            ->assertOk()
            ->assertJsonPath('booking.id_reservation', $reservation->id_reservation)
            ->assertJsonPath('booking.laptops.0.id_laptop', $laptop->id_laptop);

        $this->actingAs($user)
            ->post(route('peminjaman.store'), [
                'id_student' => $student->id_student,
                'reservation_id' => $reservation->id_reservation,
                'id_laptop' => $laptop->id_laptop,
                'id_teacher' => $teacher->id_teacher,
                'borrowed_at' => now()->format('Y-m-d H:i:s'),
                'due_at' => now()->addHour()->format('Y-m-d H:i:s'),
                'room' => 'Ruang 202',
                'student_room' => 'Lab PPLG',
            ])
            ->assertSessionHasNoErrors();

        $loan = Loan::query()->where('reservation_id', $reservation->id_reservation)->firstOrFail();
        $this->assertSame('dipinjam', $reservation->fresh()->status);

        $this->actingAs($user)
            ->get(route('pengembalian.lookup', $student->nis))
            ->assertOk()
            ->assertJsonPath('loan.id_loan', $loan->id_loan)
            ->assertJsonPath('loan.booking', true);

        $this->actingAs($user)
            ->post(route('pengembalian.store'), [
                'id_loan' => $loan->id_loan,
                'returned_by_teacher_id' => $returnTeacher->id_teacher,
                'condition' => 'hilang',
                'return_notes' => 'Unit tidak ditemukan saat inventarisasi.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('reservations', [
            'id_reservation' => $reservation->id_reservation,
            'status' => 'dikembalikan',
            'returned_by_teacher_id' => $returnTeacher->id_teacher,
            'return_condition' => 'hilang',
        ]);
        $this->assertDatabaseHas('laptops', [
            'id_laptop' => $laptop->id_laptop,
            'condition' => 'rusak',
            'status' => 'maintenance',
        ]);

        $this->actingAs($user)
            ->get(route('laporan.index', [
                'bulan' => now()->month,
                'tahun' => now()->year,
                'kategori' => 'booking',
            ]))
            ->assertOk()
            ->assertSee('Guru Peminjaman')
            ->assertSee('Guru Pengembalian')
            ->assertSee('Unit tidak ditemukan saat inventarisasi.');
    }

    public function test_approved_booking_can_be_checked_out_and_returned_in_exam_flow(): void
    {
        [$user, $student, $teacher, $returnTeacher, $laptop, $reservation] = $this->createApprovedBookingFixture();
        $session = ['exam_mode' => true];

        $this->actingAs($user)
            ->withSession($session)
            ->get(route('peminjaman.student.lookup', $student->nis))
            ->assertOk()
            ->assertJsonPath('booking.id_reservation', $reservation->id_reservation);

        $this->actingAs($user)
            ->withSession($session)
            ->post(route('ujian.peminjaman.store'), [
                'reservation_id' => $reservation->id_reservation,
                'id_student' => $student->id_student,
                'id_teacher' => $teacher->id_teacher,
                'room' => 'Lab PPLG',
                'description' => 'Ujian praktik',
                'due_at' => now()->addHours(2)->format('Y-m-d\TH:i'),
                'laptop_ids' => [$laptop->id_laptop],
            ])
            ->assertSessionHasNoErrors();

        $examLaptop = ExamLaptop::query()
            ->where('reservation_id', $reservation->id_reservation)
            ->firstOrFail();

        $this->actingAs($user)
            ->withSession($session)
            ->get(route('ujian.pengembalian.lookup', $student->nis))
            ->assertOk()
            ->assertJsonPath('loan.id_exam_laptop', $examLaptop->id_exam_laptop)
            ->assertJsonPath('loan.booking', true);

        $this->actingAs($user)
            ->withSession($session)
            ->post(route('ujian.pengembalian.store'), [
                'id_exam_laptop' => $examLaptop->id_exam_laptop,
                'returned_by_teacher_id' => $returnTeacher->id_teacher,
                'condition' => 'baik',
                'return_notes' => 'Dikembalikan lengkap.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('reservations', [
            'id_reservation' => $reservation->id_reservation,
            'status' => 'dikembalikan',
            'returned_by_teacher_id' => $returnTeacher->id_teacher,
            'return_condition' => 'baik',
        ]);
        $this->assertDatabaseHas('exam_laptops', [
            'id_exam_laptop' => $examLaptop->id_exam_laptop,
            'returned' => true,
            'return_condition' => 'baik',
        ]);

        $this->actingAs($user)
            ->get(route('laporan.index', [
                'bulan' => now()->month,
                'tahun' => now()->year,
                'kategori' => 'booking',
            ]))
            ->assertOk()
            ->assertSee('Guru Peminjaman')
            ->assertSee('Guru Pengembalian')
            ->assertSee('Dikembalikan lengkap.');
    }

    public function test_legacy_booking_without_loan_record_can_be_returned_from_regular_return_page(): void
    {
        [$user, $student, , $returnTeacher, $laptop, $reservation] = $this->createApprovedBookingFixture();
        $reservation->update([
            'status' => 'dipinjam',
            'handed_over_at' => now(),
        ]);
        $laptop->update(['status' => 'dipinjam']);

        $this->actingAs($user)
            ->get(route('pengembalian.lookup', $student->nis))
            ->assertOk()
            ->assertJsonPath('loan.id_reservation', $reservation->id_reservation)
            ->assertJsonPath('loan.booking', true);

        $this->actingAs($user)
            ->post(route('pengembalian.store'), [
                'id_reservation' => $reservation->id_reservation,
                'returned_by_teacher_id' => $returnTeacher->id_teacher,
                'condition' => 'baik',
                'return_notes' => 'Unit booking lama dikembalikan.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('reservations', [
            'id_reservation' => $reservation->id_reservation,
            'status' => 'dikembalikan',
            'return_condition' => 'baik',
            'return_notes' => 'Unit booking lama dikembalikan.',
        ]);
        $this->assertDatabaseHas('laptops', [
            'id_laptop' => $laptop->id_laptop,
            'status' => 'tersedia',
        ]);
    }

    private function createApprovedBookingFixture(): array
    {
        $user = User::create([
            'name' => 'Petugas Booking',
            'email' => 'petugas-booking-'.uniqid().'@example.test',
            'password' => Hash::make('password'),
            'role' => 'guru',
        ]);
        $teacher = Teacher::create(['name' => 'Guru Peminjaman']);
        $returnTeacher = Teacher::create(['name' => 'Guru Pengembalian']);
        $major = Major::create(['name_major' => 'PPLG']);
        $student = Student::create([
            'nis' => (string) random_int(10000000, 99999999),
            'name' => 'Siswa Booking',
            'id_major' => $major->id_major,
            'rombel' => 'XI PPLG 1',
        ]);
        $laptop = Laptop::create([
            'serial_number' => 'BOOKING-TEST-'.uniqid(),
            'name' => 'Laptop Booking',
            'condition' => 'baik',
            'status' => 'tersedia',
        ]);
        $reservation = Reservation::create([
            'borrower_type' => 'murid',
            'id_student' => $student->id_student,
            'name' => $student->name,
            'nis' => $student->nis,
            'rombel' => $student->rombel,
            'purpose' => 'Ujian praktik',
            'room' => 'Lab PPLG',
            'booking_date' => now()->addDay()->toDateString(),
            'start_time' => '09:00',
            'end_time' => '17:00',
            'status' => 'menunggu',
            'sop_agreed' => true,
        ]);
        ReservationLaptop::create([
            'id_reservation' => $reservation->id_reservation,
            'id_laptop' => $laptop->id_laptop,
        ]);

        $this->actingAs($user)
            ->post(route('booking.admin.approve', $reservation->id_reservation), [
                'pickup_note' => 'Laptop bisa diambil pukul 09.00 di Lab PPLG.',
            ])
            ->assertSessionHasNoErrors();

        $this->get(route('booking.status', ['keyword' => $student->nis]))
            ->assertOk()
            ->assertSee('Laptop bisa diambil pukul 09.00 di Lab PPLG.');

        $reservation->refresh();

        return [$user, $student, $teacher, $returnTeacher, $laptop, $reservation];
    }
}

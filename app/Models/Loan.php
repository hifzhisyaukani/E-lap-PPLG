<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'id_student',
    'reservation_id',
    'id_laptop',
    'id_teacher',
    'given_by',
    'returned_to',
    'returned_by_teacher_id',
    'borrowed_at',
    'due_at',
    'return_at',
    'return_condition',
    'return_notes',
    'room',
    'student_room',
    'status',
])]

class Loan extends Model
{
    protected $primaryKey = 'id_loan';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'borrowed_at' => 'datetime',
            'due_at' => 'datetime',
            'return_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(
            Student::class,
            'id_student',
            'id_student'
        );
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(
            Reservation::class,
            'reservation_id',
            'id_reservation'
        );
    }

    public function laptop(): BelongsTo
    {
        return $this->belongsTo(
            Laptop::class,
            'id_laptop',
            'id_laptop'
        );
    }

    public function givenBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'given_by',
            'id_user'
        );
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(
            Teacher::class,
            'id_teacher',
            'id_teacher'
        );
    }

    public function returnedTo(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'returned_to',
            'id_user'
        );
    }

    public function returnedByTeacher(): BelongsTo
    {
        return $this->belongsTo(
            Teacher::class,
            'returned_by_teacher_id',
            'id_teacher'
        );
    }
}

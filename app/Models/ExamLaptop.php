<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'exam_loan_id',
    'laptop_id',
    'reservation_id',
    'returned',
    'returned_at',
    'returned_by_teacher_id',
    'return_condition',
    'return_notes',
])]

class ExamLaptop extends Model
{
    protected $primaryKey = 'id_exam_laptop';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'returned' => 'boolean',
            'returned_at' => 'datetime',
        ];
    }

    public function examLoan(): BelongsTo
    {
        return $this->belongsTo(
            ExamLoan::class,
            'exam_loan_id',
            'id_exam_loan'
        );
    }

    public function laptop(): BelongsTo
    {
        return $this->belongsTo(
            Laptop::class,
            'laptop_id',
            'id_laptop'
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

    public function returnTeacher(): BelongsTo
    {
        return $this->belongsTo(
            Teacher::class,
            'returned_by_teacher_id',
            'id_teacher'
        );
    }
}

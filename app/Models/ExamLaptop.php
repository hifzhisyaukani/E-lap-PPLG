<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'exam_loan_id',
    'laptop_id',
    'returned',
    'returned_at'
])]

class ExamLaptop extends Model
{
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
}
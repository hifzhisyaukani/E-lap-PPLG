<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'room',
    'description',
    'borrowed_at',
    'due_at',
    'returned_at',
    'status'
])]

class ExamLoan extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id',
            'id_user'
        );
    }

    public function examLaptops(): HasMany
    {
        return $this->hasMany(
            ExamLaptop::class,
            'exam_loan_id',
            'id_exam_loan'
        );
    }
}
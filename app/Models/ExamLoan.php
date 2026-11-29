<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'id_teacher',
    'returned_by_teacher_id',
    'room',
    'description',
    'borrowed_at',
    'due_at',
    'returned_at',
    'status',
])]

class ExamLoan extends Model
{
    protected $primaryKey = 'id_exam_loan';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'borrowed_at' => 'datetime',
            'due_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id',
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

    public function returnTeacher(): BelongsTo
    {
        return $this->belongsTo(
            Teacher::class,
            'returned_by_teacher_id',
            'id_teacher'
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

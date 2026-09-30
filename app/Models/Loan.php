<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'id_student',
    'id_laptop',
    'given_by',
    'returned_to',
    'borrowed_at',
    'due_at',
    'return_at',
    'room',
    'student_room',
    'status'
])]

class Loan extends Model
{
    public function student(): BelongsTo
    {
        return $this->belongsTo(
            Student::class,
            'id_student',
            'id_student'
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

    public function returnedTo(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'returned_to',
            'id_user'
        );
    }
}
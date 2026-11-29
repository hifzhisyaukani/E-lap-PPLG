<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reservation extends Model
{
    protected $table = 'reservations';

    protected $primaryKey = 'id_reservation';

    protected $fillable = [
        'borrower_type',
        'id_student',
        'id_user',
        'nis',
        'name',
        'rayon',
        'rombel',
        'purpose',
        'room',
        'booking_date',
        'start_time',
        'end_time',
        'status',
        'approved_by',
        'approved_at',
        'pickup_note',
        'handover_by_teacher_id',
        'handed_over_at',
        'handover_notes',
        'returned_by_teacher_id',
        'returned_at',
        'return_condition',
        'return_notes',
        'rejection_reason',
        'sop_agreed',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'approved_at' => 'datetime',
            'handed_over_at' => 'datetime',
            'returned_at' => 'datetime',
            'sop_agreed' => 'boolean',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'id_student', 'id_student');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by', 'id_user');
    }

    public function handoverTeacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'handover_by_teacher_id', 'id_teacher');
    }

    public function returnTeacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'returned_by_teacher_id', 'id_teacher');
    }

    public function reservationLaptops(): HasMany
    {
        return $this->hasMany(ReservationLaptop::class, 'id_reservation', 'id_reservation');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class, 'reservation_id', 'id_reservation');
    }

    public function examLaptops(): HasMany
    {
        return $this->hasMany(ExamLaptop::class, 'reservation_id', 'id_reservation');
    }

    public function syncReturnStatus(int $returnedByTeacherId): void
    {
        if ($this->loans()->where('status', 'dipinjam')->exists()
            || $this->examLaptops()->where('returned', false)->exists()) {
            return;
        }

        $loanReturns = $this->loans()
            ->whereNotNull('return_at')
            ->get(['return_condition', 'return_notes', 'return_at']);
        $examReturns = $this->examLaptops()
            ->where('returned', true)
            ->get(['return_condition', 'return_notes', 'returned_at']);

        $conditions = $loanReturns->pluck('return_condition')
            ->merge($examReturns->pluck('return_condition'))
            ->filter()
            ->unique()
            ->values();
        $notes = $loanReturns->pluck('return_notes')
            ->merge($examReturns->pluck('return_notes'))
            ->filter()
            ->unique()
            ->implode('; ');

        $this->update([
            'status' => 'dikembalikan',
            'returned_by_teacher_id' => $returnedByTeacherId,
            'returned_at' => now(),
            'return_condition' => $conditions->count() === 1
                ? $conditions->first()
                : ($conditions->isNotEmpty() ? 'bervariasi' : null),
            'return_notes' => $notes !== '' ? $notes : null,
        ]);
    }
}

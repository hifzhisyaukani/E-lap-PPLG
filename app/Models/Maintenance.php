<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Maintenance extends Model
{
    protected $primaryKey = 'id_maintenance';

    protected $fillable = [
        'id_laptop',
        'tanggal',
        'kerusakan',
        'komentar',
        'status',
        'reported_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function laptop(): BelongsTo
    {
        return $this->belongsTo(
            Laptop::class,
            'id_laptop',
            'id_laptop'
        );
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'reported_by',
            'id_user'
        );
    }
}

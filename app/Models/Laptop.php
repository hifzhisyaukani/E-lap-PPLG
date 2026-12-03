<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Laptop extends Model
{
    public $timestamps = false;

    protected $primaryKey = 'id_laptop';

    protected $fillable = [
        'asset_code',
        'serial_number',
        'name',
        'condition',
        'status',
        'room',
        'responsible_user_id',
    ];

    public static function generateAssetCode(): string
    {
        return 'LPT-'.(string) Str::ulid();
    }

    public function responsibleUser(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'responsible_user_id',
            'id_user'
        );
    }

    public function loans(): HasMany
    {
        return $this->hasMany(
            Loan::class,
            'id_laptop',
            'id_laptop'
        );
    }

    public function examLaptops(): HasMany
    {
        return $this->hasMany(
            ExamLaptop::class,
            'laptop_id',
            'id_laptop'
        );
    }

    public function reservationLaptops(): HasMany
    {
        return $this->hasMany(
            ReservationLaptop::class,
            'id_laptop',
            'id_laptop'
        );
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(
            Maintenance::class,
            'id_laptop',
            'id_laptop'
        );
    }
}

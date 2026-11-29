<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservationLaptop extends Model
{
    protected $table = 'reservation_laptops';

    protected $primaryKey = 'id_reservation_laptop';

    protected $fillable = [
        'id_reservation',
        'id_laptop',
    ];

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'id_reservation', 'id_reservation');
    }

    public function laptop(): BelongsTo
    {
        return $this->belongsTo(Laptop::class, 'id_laptop', 'id_laptop');
    }
}

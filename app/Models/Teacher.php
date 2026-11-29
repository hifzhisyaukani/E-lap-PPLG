<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Teacher extends Model
{
    // Kasih tau Laravel kalau primary key-nya id_teacher
    protected $primaryKey = 'id_teacher';

    protected $fillable = [
        'name',
        'subject',
        'phone',
    ];
}

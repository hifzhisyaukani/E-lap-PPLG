<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Teacher extends Model
{
    protected $primaryKey = 'id_teacher';

    protected $fillable = [
        'name',
        'subject',
        'phone'
    ];
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Major extends Model
{
    protected $table = 'majors';
    protected $primaryKey = 'id_major';
    public $timestamps = false;

    protected $fillable = ['name_major'];

    public function students()
    {
        return $this->hasMany(Student::class, 'id_major', 'id_major');
    }
}

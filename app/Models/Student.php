<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Student extends Model
{
    protected $table = 'students';
    protected $primaryKey = 'id_student';
    public $timestamps = false;
    protected $fillable = ['nis', 'name', 'id_major', 'rombel'];
    public function major()
    {
        return $this->belongsTo(Major::class, 'id_major', 'id_major');
    }
}
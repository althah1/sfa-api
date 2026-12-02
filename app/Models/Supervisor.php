<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supervisor extends Model
{
    protected $table = 'supervisors';
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'nik',
        'nama',
        'email',
        'kontak',
        'penanggung_jawab_area',
        'status',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function sales()
    {
        return $this->hasMany(Sales::class, 'supervisor_id');
    }
}
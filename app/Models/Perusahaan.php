<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Perusahaan extends Model
{
    protected $table = 'perusahaan';
    public $timestamps = false;

    protected $fillable = [
        'nama_perusahaan',
        'npwp',
        'nama_npwp',
        'alamat_npwp',
        'alamat',
        'logo',
        'kontak',
        'email',
    ];
}
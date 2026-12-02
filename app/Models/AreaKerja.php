<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AreaKerja extends Model
{
    protected $table = 'area_kerja';

    protected $fillable = [
        'kode_area',
        'nama_wilayah',
        'deskripsi_area',
        'status',
    ];
}
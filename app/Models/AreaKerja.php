<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AreaKerja extends Model
{
    protected $table = 'area_kerja';
    public $timestamps = false;

    protected $fillable = [
        'kode_area',
        'nama_wilayah',
        'kategori_area',
        'deskripsi_area',
        'latitude',
        'longitude',
        'radius_km',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'latitude'  => 'float',
            'longitude' => 'float',
            'radius_km' => 'float',
        ];
    }
}
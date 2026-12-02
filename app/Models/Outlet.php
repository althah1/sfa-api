<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Outlet extends Model
{
    protected $table = 'outlet';
    public $timestamps = false;

    protected $fillable = [
        'kode_outlet',
        'nama_outlet',
        'kategori_outlet',
        'foto_outlet',
        'alamat',
        'koordinat_gps',
        'latitude',
        'longitude',
        'kontak',
        'nama_pemilik',
        'penanggung_jawab_sales_id',
        'area_kerja_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'latitude'  => 'float',
            'longitude' => 'float',
        ];
    }

    public function sales()
    {
        return $this->belongsTo(Sales::class, 'penanggung_jawab_sales_id');
    }

    public function areaKerja()
    {
        return $this->belongsTo(AreaKerja::class, 'area_kerja_id');
    }
}
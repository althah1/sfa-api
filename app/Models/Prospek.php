<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Prospek extends Model
{
    protected $table = 'prospek';
    public $timestamps = false;

    protected $fillable = [
        'nama_toko',
        'nama_pemilik',
        'kontak',
        'alamat',
        'area_kerja_id',
        'penanggung_jawab_sales_id',
        'kategori_prospek_id',
        'latitude',
        'longitude',
        'status',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'latitude'  => 'float',
            'longitude' => 'float',
        ];
    }

    public function areaKerja()
    {
        return $this->belongsTo(AreaKerja::class, 'area_kerja_id');
    }

    public function sales()
    {
        return $this->belongsTo(Sales::class, 'penanggung_jawab_sales_id');
    }

    public function kategoriProspek()
    {
        return $this->belongsTo(KategoriProspek::class, 'kategori_prospek_id');
    }
}
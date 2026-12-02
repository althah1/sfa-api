<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProdukSatuan extends Model
{
    protected $table = 'produk_satuan';

    protected $fillable = [
        'produk_id',
        'satuan_id',
        'rasio_konversi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'rasio_konversi' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function satuan()
    {
        return $this->belongsTo(SatuanProduk::class, 'satuan_id');
    }
}
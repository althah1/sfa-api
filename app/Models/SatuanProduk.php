<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SatuanProduk extends Model
{
    protected $table = 'satuan_produk';
    public $timestamps = false;

    protected $fillable = [
        'kode_satuan',
        'nama_satuan',
        'deskripsi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
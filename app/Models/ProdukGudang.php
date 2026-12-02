<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProdukGudang extends Model
{
    protected $table = 'produk_gudang';
    public $timestamps = false;

    protected $fillable = [
        'produk_id',
        'gudang_id',
        'stok',
    ];

    protected function casts(): array
    {
        return [
            'stok' => 'float',
        ];
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProdukHargaLog extends Model
{
    protected $table = 'produk_harga_log';
    public $timestamps = false;

    protected $fillable = [
        'produk_id',
        'harga_beli_lama',
        'harga_beli_baru',
        'harga_jual_lama',
        'harga_jual_baru',
        'user_id',
        'created_at',
    ];
}
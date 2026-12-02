<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderDetail extends Model
{
    protected $table = 'order_details';
    public $timestamps = false;

    protected $fillable = [
        'order_id',
        'produk_id',
        'kuantitas',
        'satuan_id',
        'satuan',
        'rasio_konversi',
        'jumlah_dasar',
        'harga_satuan',
        'diskon',
        'subtotal',
        'dpp_item',
        'ppn_item',
        'total_item',
    ];

    protected function casts(): array
    {
        return [
            'kuantitas'      => 'float',
            'rasio_konversi' => 'float',
            'jumlah_dasar'   => 'float',
            'harga_satuan'   => 'float',
            'diskon'         => 'float',
            'subtotal'       => 'float',
            'dpp_item'       => 'float',
            'ppn_item'       => 'float',
            'total_item'     => 'float',
        ];
    }

    public function produk()
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }
}
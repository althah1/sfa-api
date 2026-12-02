<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuotationDetail extends Model
{
    protected $table = 'quotation_details';
    public $timestamps = false;

    protected $fillable = [
        'quotation_id',
        'produk_id',
        'satuan_id',
        'satuan',
        'rasio_konversi',
        'kuantitas',
        'harga_satuan',
        'diskon',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'rasio_konversi' => 'float',
            'kuantitas'      => 'float',
            'harga_satuan'   => 'float',
            'diskon'         => 'float',
            'subtotal'       => 'float',
        ];
    }

    public function produk()
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }
}
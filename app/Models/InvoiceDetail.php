<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceDetail extends Model
{
    protected $table = 'invoice_details';
    public $timestamps = false;

    protected $fillable = [
        'invoice_id',
        'produk_id',
        'kuantitas',
        'harga_satuan',
        'diskon',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'kuantitas'    => 'float',
            'harga_satuan' => 'float',
            'diskon'       => 'float',
            'subtotal'     => 'float',
        ];
    }

    public function produk()
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }
}
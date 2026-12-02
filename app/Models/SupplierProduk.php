<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierProduk extends Model
{
    protected $table = 'supplier_produk';
    public $timestamps = false;

    protected $fillable = [
        'supplier_id',
        'produk_id',
    ];

    public function produk()
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }
}
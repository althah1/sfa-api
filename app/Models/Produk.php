<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Produk extends Model
{
    protected $table = 'produk';
    public $timestamps = false;

    protected $fillable = [
        'odoo_product_id',
        'kode_produk',
        'nama_produk',
        'kategori_id',
        'satuan_dasar_id',
        'harga_beli',
        'harga_jual',
        'aturan_harga',
        'deskripsi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'harga_beli' => 'float',
            'harga_jual' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function kategori()
    {
        return $this->belongsTo(KategoriProduk::class, 'kategori_id');
    }

    public function satuanDasar()
    {
        return $this->belongsTo(SatuanProduk::class, 'satuan_dasar_id');
    }

    public function multiSatuan()
    {
        return $this->hasMany(ProdukSatuan::class, 'produk_id');
    }

    public function stokGudang()
    {
        return $this->hasMany(ProdukGudang::class, 'produk_id');
    }

    public function hargaLogs()
    {
        return $this->hasMany(ProdukHargaLog::class, 'produk_id')->orderByDesc('id');
    }
}
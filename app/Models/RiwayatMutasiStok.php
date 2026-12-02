<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatMutasiStok extends Model
{
    protected $table = 'riwayat_mutasi_stok';
    public $timestamps = false;

    protected $fillable = [
        'produk_id',
        'gudang_id',
        'tipe_mutasi',
        'jumlah',
        'stok_sebelum',
        'stok_sesudah',
        'referensi_id',
        'keterangan',
        'created_by',
        'created_at',
    ];
}
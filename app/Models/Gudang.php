<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Gudang extends Model
{
    protected $table = 'gudang';
    public $timestamps = false;

    protected $fillable = [
        'kode_gudang',
        'nama_gudang',
        'alamat',
        'is_utama',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'is_utama' => 'boolean',
        ];
    }
}
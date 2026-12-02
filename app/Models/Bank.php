<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bank extends Model
{
    protected $table = 'bank';
    public $timestamps = false;

    protected $fillable = [
        'kategori',
        'nama_bank',
        'no_rekening',
        'atas_nama_rekening',
        'is_active',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
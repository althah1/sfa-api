<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JenisTugas extends Model
{
    protected $table = 'jenis_tugas';
    public $timestamps = false;

    protected $fillable = [
        'nama_tugas',
        'tipe_aktivitas',
        'deskripsi',
        'estimasi_menit',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'estimasi_menit' => 'integer',
        ];
    }
}
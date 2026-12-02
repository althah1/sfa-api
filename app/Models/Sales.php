<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sales extends Model
{
    protected $table = 'sales';
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'supervisor_id',
        'area_kerja_id',
        'nik',
        'nama',
        'email',
        'kontak',
        'target_sales',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'target_sales' => 'float',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function supervisor()
    {
        return $this->belongsTo(Supervisor::class, 'supervisor_id');
    }

    public function areaKerja()
    {
        return $this->belongsTo(AreaKerja::class, 'area_kerja_id');
    }
}
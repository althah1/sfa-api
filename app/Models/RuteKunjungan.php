<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RuteKunjungan extends Model
{
    protected $table = 'rute_kunjungan';
    public $timestamps = false;

    protected $fillable = [
        'sales_id',
        'outlet_id',
        'tanggal_rute',
        'urutan_kunjungan',
        'status_kunjungan',
        'waktu_checkin',
        'waktu_checkout',
        'latitude_checkin',
        'longitude_checkin',
    ];

    protected function casts(): array
    {
        return [
            'urutan_kunjungan'  => 'integer',
            'latitude_checkin'  => 'float',
            'longitude_checkin' => 'float',
        ];
    }

    public function sales()
    {
        return $this->belongsTo(Sales::class, 'sales_id');
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class, 'outlet_id');
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatGpsSales extends Model
{
    protected $table = 'riwayat_gps_sales';
    public $timestamps = false;

    protected $fillable = [
        'sales_id',
        'latitude',
        'longitude',
        'battery_level',
        'network_status',
        'recorded_at',
        'is_mock_location',
        'is_out_of_bounds',
    ];

    protected function casts(): array
    {
        return [
            'latitude'         => 'float',
            'longitude'        => 'float',
            'battery_level'    => 'integer',
            'is_mock_location' => 'boolean',
            'is_out_of_bounds' => 'boolean',
        ];
    }

    public function sales()
    {
        return $this->belongsTo(Sales::class, 'sales_id');
    }
}
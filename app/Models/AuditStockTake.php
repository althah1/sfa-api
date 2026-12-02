<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditStockTake extends Model
{
    protected $table = 'audit_stock_take';
    public $timestamps = false;

    protected $fillable = [
        'audit_survey_id',
        'produk_id',
        'stok_fisik',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'stok_fisik' => 'float',
        ];
    }

    public function produk()
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }
}
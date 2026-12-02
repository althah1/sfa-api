<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Quotation extends Model
{
    protected $table = 'quotations';
    public $timestamps = false;

    protected $fillable = [
        'nomor_quotation',
        'perusahaan_id',
        'sales_id',
        'outlet_id',
        'approved_by',
        'approved_at',
        'metode_pembayaran',
        'bank_id',
        'tanggal_quotation',
        'masa_berlaku',
        'catatan_syarat',
        'catatan_penolakan',
        'grand_total',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'grand_total' => 'float',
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

    public function details()
    {
        return $this->hasMany(QuotationDetail::class, 'quotation_id');
    }
}
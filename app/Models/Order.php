<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $table = 'orders';
    public $timestamps = false;

    protected $fillable = [
        'quotation_id',
        'nomor_order',
        'sales_id',
        'outlet_id',
        'gudang_id',
        'metode_pembayaran',
        'bank_id',
        'tanggal_order',
        'subtotal',
        'diskon_tambahan',
        'total_dpp',
        'persentase_ppn',
        'nominal_ppn',
        'grand_total',
        'status_order',
        'odoo_sale_order_id',
        'status_sinkron_erp',
        'pesan_sinkron_erp',
        'catatan_pesanan',
        'alasan_penolakan',
    ];

    protected function casts(): array
    {
        return [
            'subtotal'        => 'float',
            'diskon_tambahan' => 'float',
            'total_dpp'       => 'float',
            'persentase_ppn'  => 'float',
            'nominal_ppn'     => 'float',
            'grand_total'     => 'float',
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

    public function gudang()
    {
        return $this->belongsTo(Gudang::class, 'gudang_id');
    }

    public function details()
    {
        return $this->hasMany(OrderDetail::class, 'order_id');
    }
}
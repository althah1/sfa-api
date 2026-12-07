<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $table = 'invoices';
    public $timestamps = false;

    protected $fillable = [
        'nomor_invoice',
        'order_id',
        'perusahaan_id',
        'user_id',
        'sales_id',
        'outlet_id',
        'metode_pembayaran',
        'tanggal_invoice',
        'jatuh_tempo',
        'grand_total',
        'sisa_tagihan',
        'status_dokumen',
        'status_pembayaran',
        'tanggal_terbit',
        'diterbitkan_oleh',
    ];

    protected function casts(): array
    {
        return [
            'grand_total'  => 'float',
            'sisa_tagihan' => 'float',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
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
        return $this->hasMany(InvoiceDetail::class, 'invoice_id');
    }

    public function banks()
    {
        return $this->hasMany(InvoiceBank::class, 'invoice_id');
    }

    public function pembayaran()
    {
        return $this->hasMany(PembayaranInvoice::class, 'invoice_id')->orderByDesc('id');
    }

    public function riwayatStatus()
    {
        return $this->hasMany(RiwayatStatusInvoice::class, 'invoice_id')->orderByDesc('id');
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class, 'order_id');
    }
}
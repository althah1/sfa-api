<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PembayaranInvoice extends Model
{
    protected $table = 'pembayaran_invoice';
    public $timestamps = false;

    protected $fillable = [
        'invoice_id',
        'user_id',
        'nomor_pembayaran',
        'tanggal_bayar',
        'jumlah_bayar',
        'metode_bayar',
        'bukti_pembayaran',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_bayar' => 'float',
        ];
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }
}
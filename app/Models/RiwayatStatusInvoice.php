<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatStatusInvoice extends Model
{
    protected $table = 'riwayat_status_invoice';
    public $timestamps = false;

    protected $fillable = [
        'invoice_id',
        'user_id',
        'status_lama',
        'status_baru',
        'waktu_perubahan',
        'keterangan',
    ];
}
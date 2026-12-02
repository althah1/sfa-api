<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceBank extends Model
{
    protected $table = 'invoice_bank';
    public $timestamps = false;

    protected $fillable = [
        'invoice_id',
        'bank_id',
    ];
}
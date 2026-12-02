<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $table = 'supplier';
    public $timestamps = false;

    protected $fillable = [
        'kode_supplier',
        'nama',
        'supervisor_id',
        'email',
        'alamat',
        'kontak',
        'bank_id',
        'status',
        'created_at',
    ];

    public function supervisor()
    {
        return $this->belongsTo(Supervisor::class, 'supervisor_id');
    }

    public function bank()
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

    public function produkItems()
    {
        return $this->hasMany(SupplierProduk::class, 'supplier_id');
    }
}
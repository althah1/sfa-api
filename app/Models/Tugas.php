<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tugas extends Model
{
    protected $table = 'tugas';
    public $timestamps = false;

    protected $fillable = [
        'tanggal_tugas',
        'sales_id',
        'outlet_id',
        'prospek_id',
        'jenis_tugas_id',
        'status_tugas',
        'catatan',
    ];

    public function sales()
    {
        return $this->belongsTo(Sales::class, 'sales_id');
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class, 'outlet_id');
    }

    public function prospek()
    {
        return $this->belongsTo(Prospek::class, 'prospek_id');
    }

    public function jenisTugas()
    {
        return $this->belongsTo(JenisTugas::class, 'jenis_tugas_id');
    }
}
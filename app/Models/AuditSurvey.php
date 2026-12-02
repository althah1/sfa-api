<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditSurvey extends Model
{
    protected $table = 'audit_survey';
    public $timestamps = false;

    protected $fillable = [
        'tugas_id',
        'template_id',
        'sales_id',
        'outlet_id',
        'waktu_audit',
        'total_skor',
        'foto_bukti',
        'latitude',
        'longitude',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'total_skor' => 'float',
            'latitude'   => 'float',
            'longitude'  => 'float',
        ];
    }

    public function template()
    {
        return $this->belongsTo(AuditFormTemplate::class, 'template_id');
    }

    public function sales()
    {
        return $this->belongsTo(Sales::class, 'sales_id');
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class, 'outlet_id');
    }

    public function answers()
    {
        return $this->hasMany(AuditAnswer::class, 'audit_survey_id');
    }

    public function stockTakes()
    {
        return $this->hasMany(AuditStockTake::class, 'audit_survey_id');
    }
}
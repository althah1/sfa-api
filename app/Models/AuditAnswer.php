<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditAnswer extends Model
{
    protected $table = 'audit_answers';
    public $timestamps = false;

    protected $fillable = [
        'audit_survey_id',
        'question_id',
        'jawaban_teks',
        'skor_diperoleh',
        'foto_jawaban',
        'ukuran_file',
        'tipe_file',
    ];

    protected function casts(): array
    {
        return [
            'skor_diperoleh' => 'float',
        ];
    }

    public function question()
    {
        return $this->belongsTo(AuditQuestion::class, 'question_id');
    }
}
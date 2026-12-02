<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditQuestion extends Model
{
    protected $table = 'audit_questions';
    public $timestamps = false;

    protected $fillable = [
        'template_id',
        'pertanyaan',
        'tipe_jawaban',
        'opsi_jawaban',
        'bobot_nilai',
        'is_mandatory',
        'version_number',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'bobot_nilai'    => 'float',
            'is_mandatory'   => 'boolean',
            'version_number' => 'integer',
            'is_active'      => 'boolean',
        ];
    }
}
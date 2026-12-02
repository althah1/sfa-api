<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditFormTemplate extends Model
{
    protected $table = 'audit_form_templates';
    public $timestamps = false;

    protected $fillable = [
        'judul_form',
        'deskripsi',
        'versi',
        'is_active',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function questions()
    {
        return $this->hasMany(AuditQuestion::class, 'template_id');
    }
}
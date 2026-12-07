<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuditFormTemplateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'judul_form' => $this->judul_form,
            'deskripsi'  => $this->deskripsi,
            'versi'      => $this->versi,
            'is_active'  => (bool) ($this->is_active ?? true),
            'created_at' => $this->created_at,
            'questions'  => $this->whenLoaded('questions', function () {
                return $this->questions
                    ->filter(fn ($q) => $q->is_active !== false)
                    ->sortBy('id')
                    ->values()
                    ->map(fn ($q) => [
                        'id'             => $q->id,
                        'template_id'    => $q->template_id,
                        'pertanyaan'     => $q->pertanyaan,
                        'tipe_jawaban'   => $q->tipe_jawaban,
                        'opsi_jawaban'   => $q->opsi_jawaban,
                        'bobot_nilai'    => (float) ($q->bobot_nilai ?? 1),
                        'is_mandatory'   => (bool) ($q->is_mandatory ?? true),
                        'version_number' => (int) ($q->version_number ?? 1),
                        'is_active'      => (bool) ($q->is_active ?? true),
                    ]);
            }),
        ];
    }
}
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
            'questions'  => $this->whenLoaded('questions'),
        ];
    }
}
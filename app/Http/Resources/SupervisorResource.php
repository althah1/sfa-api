<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SupervisorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                    => $this->id,
            'user_id'               => $this->user_id,
            'nik'                   => $this->nik,
            'nama'                  => $this->nama,
            'email'                 => $this->email,
            'kontak'                => $this->kontak,
            'penanggung_jawab_area' => $this->penanggung_jawab_area,
            'status'                => $this->status ?? 'active',
            'sales_count'           => $this->whenCounted('sales'),
        ];
    }
}
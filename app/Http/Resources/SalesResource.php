<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SalesResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'user_id'       => $this->user_id,
            'supervisor_id' => $this->supervisor_id,
            'supervisor'    => new SupervisorResource($this->whenLoaded('supervisor')),
            'area_kerja_id' => $this->area_kerja_id,
            'area_kerja'    => new AreaKerjaResource($this->whenLoaded('areaKerja')),
            'nik'           => $this->nik,
            'nama'          => $this->nama,
            'email'         => $this->email,
            'kontak'        => $this->kontak,
            'target_sales'  => (float) ($this->target_sales ?? 0),
            'status'        => $this->status ?? 'active',
        ];
    }
}
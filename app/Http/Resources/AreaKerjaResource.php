<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AreaKerjaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'kode_area'      => $this->kode_area,
            'nama_wilayah'   => $this->nama_wilayah,
            'deskripsi_area' => $this->deskripsi_area,
            'status'         => $this->status ?? 'active',
            'created_at'     => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at'     => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
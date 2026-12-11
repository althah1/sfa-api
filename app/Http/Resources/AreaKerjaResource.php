<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AreaKerjaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $usage = [
            'sales'   => (int) ($this->sales_count ?? 0),
            'outlet'  => (int) ($this->outlet_count ?? 0),
            'prospek' => (int) ($this->prospek_count ?? 0),
        ];

        return [
            'id'             => $this->id,
            'kode_area'      => $this->kode_area,
            'nama_wilayah'   => $this->nama_wilayah,
            'kategori_area'  => $this->kategori_area ?? 'Urban',
            'deskripsi_area' => $this->deskripsi_area,
            'latitude'       => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude'      => $this->longitude !== null ? (float) $this->longitude : null,
            'radius_km'      => $this->radius_km !== null ? (float) $this->radius_km : 0,
            'status'         => $this->status ?? 'active',
            'usage'          => $usage,
            'is_used'        => array_sum($usage) > 0,
        ];
    }
}
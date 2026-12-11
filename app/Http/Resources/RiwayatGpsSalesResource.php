<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RiwayatGpsSalesResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $sales = $this->whenLoaded('sales');

        return [
            'id'               => $this->id,
            'sales_id'         => $this->sales_id,
            'nik'              => $sales?->nik,
            'nama_sales'       => $sales?->nama,
            'area_kerja_id'    => $sales?->area_kerja_id,
            'area_kerja'       => $sales && $sales->relationLoaded('areaKerja')
                ? new AreaKerjaResource($sales->areaKerja)
                : null,
            'sales'            => new SalesResource($sales),
            'latitude'         => (float) $this->latitude,
            'longitude'        => (float) $this->longitude,
            'battery_level'    => $this->battery_level,
            'network_status'   => $this->network_status,
            'recorded_at'      => $this->recorded_at,
            'is_mock_location' => (bool) ($this->is_mock_location ?? false),
            'is_out_of_bounds' => (bool) ($this->is_out_of_bounds ?? false),
        ];
    }
}
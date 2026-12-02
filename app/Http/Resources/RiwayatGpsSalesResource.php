<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RiwayatGpsSalesResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'sales_id'         => $this->sales_id,
            'sales'            => new SalesResource($this->whenLoaded('sales')),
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
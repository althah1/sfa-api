<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RuteKunjunganResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'sales_id'          => $this->sales_id,
            'sales'             => new SalesResource($this->whenLoaded('sales')),
            'outlet_id'         => $this->outlet_id,
            'outlet'            => new OutletResource($this->whenLoaded('outlet')),
            'tanggal_rute'      => $this->tanggal_rute,
            'urutan_kunjungan'  => $this->urutan_kunjungan,
            'status_kunjungan'  => $this->status_kunjungan,
            'waktu_checkin'     => $this->waktu_checkin,
            'waktu_checkout'    => $this->waktu_checkout,
            'latitude_checkin'  => $this->latitude_checkin !== null ? (float) $this->latitude_checkin : null,
            'longitude_checkin' => $this->longitude_checkin !== null ? (float) $this->longitude_checkin : null,
        ];
    }
}
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OutletResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                        => $this->id,
            'kode_outlet'               => $this->kode_outlet,
            'nama_outlet'               => $this->nama_outlet,
            'kategori_outlet'           => $this->kategori_outlet,
            'foto_outlet'               => $this->foto_outlet,
            'alamat'                    => $this->alamat,
            'koordinat_gps'             => $this->koordinat_gps,
            'latitude'                  => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude'                 => $this->longitude !== null ? (float) $this->longitude : null,
            'kontak'                    => $this->kontak,
            'nama_pemilik'              => $this->nama_pemilik,
            'penanggung_jawab_sales_id' => $this->penanggung_jawab_sales_id,
            'sales'                     => new SalesResource($this->whenLoaded('sales')),
            'area_kerja_id'             => $this->area_kerja_id,
            'area_kerja'                => new AreaKerjaResource($this->whenLoaded('areaKerja')),
            'status'                    => $this->status ?? 'active',
        ];
    }
}
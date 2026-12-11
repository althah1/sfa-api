<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProspekResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $usage = [
            'tugas' => (int) ($this->tugas_count ?? 0),
        ];

        return [
            'id'                        => $this->id,
            'nama_toko'                 => $this->nama_toko,
            'nama_pemilik'              => $this->nama_pemilik,
            'kontak'                    => $this->kontak,
            'alamat'                    => $this->alamat,
            'area_kerja_id'             => $this->area_kerja_id,
            'area_kerja'                => new AreaKerjaResource($this->whenLoaded('areaKerja')),
            'penanggung_jawab_sales_id' => $this->penanggung_jawab_sales_id,
            'sales'                     => new SalesResource($this->whenLoaded('sales')),
            'kategori_prospek_id'       => $this->kategori_prospek_id,
            'kategori_prospek'          => new KategoriProspekResource($this->whenLoaded('kategoriProspek')),
            'latitude'                  => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude'                 => $this->longitude !== null ? (float) $this->longitude : null,
            'status'                    => $this->status,
            'catatan'                   => $this->catatan,
            'usage'                     => $usage,
            'is_used'                   => array_sum($usage) > 0,
        ];
    }
}
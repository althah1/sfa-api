<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SatuanProdukResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'kode_satuan' => $this->kode_satuan,
            'nama_satuan' => $this->nama_satuan,
            'deskripsi'   => $this->deskripsi,
            'is_active'   => (bool) ($this->is_active ?? true),
        ];
    }
}
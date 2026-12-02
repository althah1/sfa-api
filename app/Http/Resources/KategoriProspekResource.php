<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KategoriProspekResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'nama_kategori' => $this->nama_kategori,
            'deskripsi'     => $this->deskripsi,
            'prioritas'     => $this->prioritas,
            'status'        => $this->status ?? 'active',
        ];
    }
}
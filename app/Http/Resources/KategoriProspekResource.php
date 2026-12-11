<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KategoriProspekResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $usage = [
            'prospek' => (int) ($this->prospek_count ?? 0),
        ];

        return [
            'id'            => $this->id,
            'nama_kategori' => $this->nama_kategori,
            'deskripsi'     => $this->deskripsi,
            'prioritas'     => $this->prioritas,
            'status'        => $this->status ?? 'active',
            'usage'         => $usage,
            'is_used'       => array_sum($usage) > 0,
        ];
    }
}
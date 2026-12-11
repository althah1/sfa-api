<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KategoriProdukResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $usage = [
            'produk' => (int) ($this->produk_count ?? 0),
        ];

        return [
            'id'            => $this->id,
            'kode_kategori' => $this->kode_kategori,
            'nama_kategori' => $this->nama_kategori,
            'deskripsi'     => $this->deskripsi,
            'is_active'     => (bool) ($this->is_active ?? true),
            'usage'         => $usage,
            'is_used'       => array_sum($usage) > 0,
        ];
    }
}
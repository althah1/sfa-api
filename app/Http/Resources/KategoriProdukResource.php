<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KategoriProdukResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'kode_kategori' => $this->kode_kategori,
            'nama_kategori' => $this->nama_kategori,
            'nama'          => $this->nama_kategori,
            'deskripsi'     => $this->deskripsi,
            'is_active'     => (bool) $this->is_active,
            'status'        => $this->is_active ? 'active' : 'inactive',
            'produk_count'  => (int) ($this->produk_count ?? 0),
        ];
    }
}
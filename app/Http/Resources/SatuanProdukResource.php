<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SatuanProdukResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $usage = [
            'produk'     => (int) ($this->produk_count ?? 0),
            'multi-unit' => (int) ($this->produk_satuan_count ?? 0),
            'quotation'  => (int) ($this->quotation_count ?? 0),
            'order'      => (int) ($this->order_count ?? 0),
        ];

        return [
            'id'          => $this->id,
            'kode_satuan' => $this->kode_satuan,
            'nama_satuan' => $this->nama_satuan,
            'deskripsi'   => $this->deskripsi,
            'is_active'   => (bool) ($this->is_active ?? true),
            'usage'       => $usage,
            'is_used'     => array_sum($usage) > 0,
        ];
    }
}
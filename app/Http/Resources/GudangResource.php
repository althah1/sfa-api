<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GudangResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $usage = [
            'produk'      => (int) ($this->produk_count ?? 0),
            'order'       => (int) ($this->order_count ?? 0),
            'mutasi stok' => (int) ($this->mutasi_count ?? 0),
        ];

        return [
            'id'          => $this->id,
            'kode_gudang' => $this->kode_gudang,
            'nama_gudang' => $this->nama_gudang,
            'alamat'      => $this->alamat,
            'is_utama'    => (bool) ($this->is_utama ?? false),
            'status'      => $this->status ?? 'active',
            'usage'       => $usage,
            'is_used'     => array_sum($usage) > 0,
        ];
    }
}
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SupplierResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $usage = [
            'produk dipasok' => (int) ($this->produk_count ?? 0),
        ];

        return [
            'id'            => $this->id,
            'kode_supplier' => $this->kode_supplier,
            'nama'          => $this->nama,
            'supervisor_id' => $this->supervisor_id,
            'supervisor'    => new SupervisorResource($this->whenLoaded('supervisor')),
            'email'         => $this->email,
            'alamat'        => $this->alamat,
            'kontak'        => $this->kontak,
            'bank_id'       => $this->bank_id,
            'bank'          => new BankResource($this->whenLoaded('bank')),
            'status'        => $this->status ?? 'active',
            'produk_ids'    => $this->whenLoaded(
                'produkItems',
                fn () => $this->produkItems->pluck('produk_id')->values()->all(),
                []
            ),
            'produk_items'  => $this->whenLoaded('produkItems'),
            'usage'         => $usage,
            'is_used'       => array_sum($usage) > 0,
            'created_at'    => $this->created_at,
        ];
    }
}
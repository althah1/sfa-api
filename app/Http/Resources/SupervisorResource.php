<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SupervisorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $salesCount = (int) ($this->sales_count ?? 0);
        $supplierCount = (int) ($this->supplier_count ?? 0);
        $usage = [
            'sales'    => $salesCount,
            'supplier' => $supplierCount,
        ];

        return [
            'id'                    => $this->id,
            'user_id'               => $this->user_id,
            'nik'                   => $this->nik,
            'nama'                  => $this->nama,
            'email'                 => $this->email,
            'kontak'                => $this->kontak,
            'penanggung_jawab_area' => $this->penanggung_jawab_area,
            'status'                => $this->status ?? 'active',
            'sales_count'           => $salesCount,
            'usage'                 => $usage,
            'is_used'               => array_sum($usage) > 0,
        ];
    }
}
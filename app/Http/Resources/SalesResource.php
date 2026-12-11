<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SalesResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $usage = [
            'outlet'    => (int) ($this->outlet_count ?? 0),
            'prospek'   => (int) ($this->prospek_count ?? 0),
            'tugas'     => (int) ($this->tugas_count ?? 0),
            'rute'      => (int) ($this->rute_count ?? 0),
            'quotation' => (int) ($this->quotation_count ?? 0),
            'order'     => (int) ($this->order_count ?? 0),
            'invoice'   => (int) ($this->invoice_count ?? 0),
            'audit'     => (int) ($this->audit_count ?? 0),
        ];

        return [
            'id'            => $this->id,
            'user_id'       => $this->user_id,
            'supervisor_id' => $this->supervisor_id,
            'supervisor'    => new SupervisorResource($this->whenLoaded('supervisor')),
            'area_kerja_id' => $this->area_kerja_id,
            'area_kerja'    => new AreaKerjaResource($this->whenLoaded('areaKerja')),
            'nik'           => $this->nik,
            'nama'          => $this->nama,
            'email'         => $this->email,
            'kontak'        => $this->kontak,
            'target_sales'  => (float) ($this->target_sales ?? 0),
            'status'        => $this->status ?? 'active',
            'usage'         => $usage,
            'is_used'       => array_sum($usage) > 0,
        ];
    }
}
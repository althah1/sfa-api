<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TugasResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'tanggal_tugas'  => $this->tanggal_tugas,
            'sales_id'       => $this->sales_id,
            'sales'          => new SalesResource($this->whenLoaded('sales')),
            'outlet_id'      => $this->outlet_id,
            'outlet'         => new OutletResource($this->whenLoaded('outlet')),
            'prospek_id'     => $this->prospek_id,
            'prospek'        => new ProspekResource($this->whenLoaded('prospek')),
            'jenis_tugas_id' => $this->jenis_tugas_id,
            'jenis_tugas'    => new JenisTugasResource($this->whenLoaded('jenisTugas')),
            'status_tugas'   => $this->status_tugas,
            'catatan'        => $this->catatan,
        ];
    }
}
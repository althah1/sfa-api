<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuditSurveyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'tugas_id'    => $this->tugas_id,
            'template_id' => $this->template_id,
            'template'    => new AuditFormTemplateResource($this->whenLoaded('template')),
            'sales_id'    => $this->sales_id,
            'sales'       => new SalesResource($this->whenLoaded('sales')),
            'outlet_id'   => $this->outlet_id,
            'outlet'      => new OutletResource($this->whenLoaded('outlet')),
            'waktu_audit' => $this->waktu_audit,
            'total_skor'  => (float) ($this->total_skor ?? 0),
            'foto_bukti'  => $this->foto_bukti,
            'latitude'    => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude'   => $this->longitude !== null ? (float) $this->longitude : null,
            'catatan'     => $this->catatan,
            'answers'     => $this->whenLoaded('answers'),
            'stock_takes' => $this->whenLoaded('stockTakes'),
        ];
    }
}
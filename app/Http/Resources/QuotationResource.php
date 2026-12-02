<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuotationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'nomor_quotation'   => $this->nomor_quotation,
            'perusahaan_id'     => $this->perusahaan_id,
            'sales_id'          => $this->sales_id,
            'sales'             => new SalesResource($this->whenLoaded('sales')),
            'outlet_id'         => $this->outlet_id,
            'outlet'            => new OutletResource($this->whenLoaded('outlet')),
            'approved_by'       => $this->approved_by,
            'approved_at'       => $this->approved_at,
            'metode_pembayaran' => $this->metode_pembayaran,
            'bank_id'           => $this->bank_id,
            'tanggal_quotation' => $this->tanggal_quotation,
            'masa_berlaku'      => $this->masa_berlaku,
            'catatan_syarat'    => $this->catatan_syarat,
            'catatan_penolakan' => $this->catatan_penolakan,
            'grand_total'       => (float) ($this->grand_total ?? 0),
            'status'            => $this->status,
            'details'           => $this->whenLoaded('details'),
        ];
    }
}
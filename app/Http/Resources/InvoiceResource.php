<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'nomor_invoice'     => $this->nomor_invoice,
            'order_id'          => $this->order_id,
            'order'             => new OrderResource($this->whenLoaded('order')),
            'perusahaan_id'     => $this->perusahaan_id,
            'user_id'           => $this->user_id,
            'sales_id'          => $this->sales_id,
            'sales'             => new SalesResource($this->whenLoaded('sales')),
            'outlet_id'         => $this->outlet_id,
            'outlet'            => new OutletResource($this->whenLoaded('outlet')),
            'metode_pembayaran' => $this->metode_pembayaran,
            'tanggal_invoice'   => $this->tanggal_invoice,
            'jatuh_tempo'       => $this->jatuh_tempo,
            'grand_total'       => (float) ($this->grand_total ?? 0),
            'sisa_tagihan'      => (float) ($this->sisa_tagihan ?? 0),
            'status_dokumen'    => $this->status_dokumen,
            'status_pembayaran' => $this->status_pembayaran,
            'tanggal_terbit'    => $this->tanggal_terbit,
            'diterbitkan_oleh'  => $this->diterbitkan_oleh,
            'details'           => $this->whenLoaded('details'),
            'banks'             => $this->whenLoaded('banks'),
            'pembayaran'        => $this->whenLoaded('pembayaran'),
            'riwayat_status'    => $this->whenLoaded('riwayatStatus'),
        ];
    }
}
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PembayaranInvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'invoice_id'       => $this->invoice_id,
            'invoice'          => new InvoiceResource($this->whenLoaded('invoice')),
            'user_id'          => $this->user_id,
            'nomor_pembayaran' => $this->nomor_pembayaran,
            'tanggal_bayar'    => $this->tanggal_bayar,
            'jumlah_bayar'     => (float) $this->jumlah_bayar,
            'metode_bayar'     => $this->metode_bayar,
            'bukti_pembayaran' => $this->bukti_pembayaran,
            'catatan'          => $this->catatan,
        ];
    }
}
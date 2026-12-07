<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'quotation_id'       => $this->quotation_id,
            'nomor_order'        => $this->nomor_order,
            'sales_id'           => $this->sales_id,
            'sales'              => new SalesResource($this->whenLoaded('sales')),
            'outlet_id'          => $this->outlet_id,
            'outlet'             => new OutletResource($this->whenLoaded('outlet')),
            'gudang_id'          => $this->gudang_id,
            'gudang'             => new GudangResource($this->whenLoaded('gudang')),
            'invoice'            => $this->whenLoaded('invoice', function () {
                if (! $this->invoice) {
                    return null;
                }
                return [
                    'id'                => $this->invoice->id,
                    'nomor_invoice'     => $this->invoice->nomor_invoice,
                    'status_dokumen'    => $this->invoice->status_dokumen,
                    'status_pembayaran' => $this->invoice->status_pembayaran,
                    'grand_total'       => (float) ($this->invoice->grand_total ?? 0),
                    'sisa_tagihan'      => (float) ($this->invoice->sisa_tagihan ?? 0),
                ];
            }),
            'metode_pembayaran'  => $this->metode_pembayaran,
            'bank_id'            => $this->bank_id,
            'tanggal_order'      => $this->tanggal_order,
            'subtotal'           => (float) ($this->subtotal ?? 0),
            'diskon_tambahan'    => (float) ($this->diskon_tambahan ?? 0),
            'total_dpp'          => (float) ($this->total_dpp ?? 0),
            'persentase_ppn'     => (float) ($this->persentase_ppn ?? 0),
            'nominal_ppn'        => (float) ($this->nominal_ppn ?? 0),
            'grand_total'        => (float) ($this->grand_total ?? 0),
            'status_order'       => $this->status_order,
            'approved_by'        => $this->approved_by ?? null,
            'approved_at'        => $this->approved_at ?? null,
            'odoo_sale_order_id' => $this->odoo_sale_order_id,
            'status_sinkron_erp' => $this->status_sinkron_erp,
            'pesan_sinkron_erp'  => $this->pesan_sinkron_erp,
            'catatan_pesanan'    => $this->catatan_pesanan,
            'alasan_penolakan'   => $this->alasan_penolakan,
            'details'            => $this->whenLoaded('details'),
        ];
    }
}
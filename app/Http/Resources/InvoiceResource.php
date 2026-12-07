<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $role = strtolower((string) $request->user()?->role);
        $canSeeHargaBeli = in_array($role, ['admin', 'supervisor'], true);

        $grandTotal = (float) ($this->grand_total ?? 0);
        $sisa = (float) ($this->sisa_tagihan ?? 0);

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
            'grand_total'       => $grandTotal,
            'sisa_tagihan'      => $sisa,

            // Satu sumber kebenaran untuk progres bayar di frontend
            'jumlah_terbayar'   => max(0, round($grandTotal - $sisa, 2)),
            'is_lunas'          => $this->status_pembayaran === 'paid' || ($grandTotal > 0 && $sisa <= 0),

            'status_dokumen'    => $this->status_dokumen,
            'status_pembayaran' => $this->status_pembayaran,
            'tanggal_terbit'    => $this->tanggal_terbit,
            'diterbitkan_oleh'  => $this->diterbitkan_oleh,

            // Penyerahan faktur fisik (kolom dari migrasi add_faktur_delivery_to_invoices_table)
            'faktur_delivered'    => (bool) ($this->faktur_delivered ?? false),
            'faktur_delivered_at' => $this->faktur_delivered_at ?? null,
            'faktur_delivered_by' => $this->faktur_delivered_by ?? null,

            // harga_beli disembunyikan dari role selain Admin & Supervisor
            'details'           => $this->whenLoaded('details', function () use ($canSeeHargaBeli) {
                return $this->details->map(function ($detail) use ($canSeeHargaBeli) {
                    if (! $canSeeHargaBeli && $detail->relationLoaded('produk') && $detail->produk) {
                        $detail->produk->makeHidden(['harga_beli']);
                    }

                    return $detail;
                });
            }),
            'banks'             => $this->whenLoaded('banks'),
            'pembayaran'        => PembayaranInvoiceResource::collection($this->whenLoaded('pembayaran')),
            'riwayat_status'    => $this->whenLoaded('riwayatStatus'),
        ];
    }
}
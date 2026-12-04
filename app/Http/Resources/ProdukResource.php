<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProdukResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $role = strtolower((string) $request->user()?->role);
        $canSeeHargaBeli = in_array($role, ['admin', 'supervisor'], true);

        return [
            'id'              => $this->id,
            'odoo_product_id' => $this->odoo_product_id,
            'kode_produk'     => $this->kode_produk,
            'nama_produk'     => $this->nama_produk,
            'kategori_id'     => $this->kategori_id,
            'kategori'        => new KategoriProdukResource($this->whenLoaded('kategori')),
            'satuan_dasar_id' => $this->satuan_dasar_id,
            'satuan_dasar'    => new SatuanProdukResource($this->whenLoaded('satuanDasar')),
            'harga_beli'      => $this->when($canSeeHargaBeli, (float) $this->harga_beli),
            'harga_jual'      => (float) $this->harga_jual,
            'aturan_harga'    => $this->aturan_harga,
            'deskripsi'       => $this->deskripsi,
            'is_active'       => (bool) ($this->is_active ?? true),
            'multi_satuan'    => $this->whenLoaded('multiSatuan'),
            'stok_gudang'     => $this->whenLoaded('stokGudang'),
            'harga_logs'      => $this->whenLoaded('hargaLogs'),
        ];
    }
}
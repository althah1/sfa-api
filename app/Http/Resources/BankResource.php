<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BankResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $usage = [
            'quotation' => (int) ($this->quotations_count ?? 0),
            'order'     => (int) ($this->orders_count ?? 0),
            'invoice'   => (int) ($this->invoices_count ?? 0),
            'supplier'  => (int) ($this->suppliers_count ?? 0),
        ];

        return [
            'id'                 => $this->id,
            'kategori'           => $this->kategori,
            'nama_bank'          => $this->nama_bank,
            'no_rekening'        => $this->no_rekening,
            'atas_nama_rekening' => $this->atas_nama_rekening,
            'is_active'          => (bool) ($this->is_active ?? true),
            'usage'              => $usage,
            'is_used'            => array_sum($usage) > 0,
            'created_at'         => $this->created_at,
        ];
    }
}
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('order');

        return [
            'quotation_id'             => ['nullable', 'integer', 'exists:quotations,id'],
            'nomor_order'              => ['required', 'string', 'max:50', Rule::unique('orders', 'nomor_order')->ignore($id)],
            'sales_id'                 => ['required', 'integer', 'exists:sales,id'],
            'outlet_id'                => ['required', 'integer', 'exists:outlet,id'],
            'gudang_id'                => ['required', 'integer', 'exists:gudang,id'],
            'metode_pembayaran'        => ['nullable', 'string', 'max:50'],
            'bank_id'                  => ['nullable', 'integer', 'exists:bank,id'],
            'tanggal_order'            => ['required', 'date'],
            'diskon_tambahan'          => ['nullable', 'numeric', 'min:0'],
            'persentase_ppn'           => ['nullable', 'numeric', 'min:0', 'max:100'],
            'status_order'             => ['nullable', 'string', 'max:50'],
            'catatan_pesanan'          => ['nullable', 'string'],
            'alasan_penolakan'         => ['nullable', 'string'],
            'details'                  => ['required', 'array', 'min:1'],
            'details.*.produk_id'      => ['required', 'integer', 'exists:produk,id'],
            'details.*.kuantitas'      => ['required', 'numeric', 'min:0.01'],
            'details.*.satuan_id'      => ['nullable', 'integer', 'exists:satuan_produk,id'],
            'details.*.satuan'         => ['nullable', 'string', 'max:50'],
            'details.*.rasio_konversi' => ['nullable', 'numeric', 'min:0.0001'],
            'details.*.harga_satuan'   => ['required', 'numeric', 'min:0'],
            'details.*.diskon'         => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
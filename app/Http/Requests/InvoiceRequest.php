<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('invoice');

        return [
            'nomor_invoice'          => ['required', 'string', 'max:50', Rule::unique('invoices', 'nomor_invoice')->ignore($id)],
            'order_id'               => ['nullable', 'integer', 'exists:orders,id'],
            'perusahaan_id'          => ['nullable', 'integer', 'exists:perusahaan,id'],
            'sales_id'               => ['nullable', 'integer', 'exists:sales,id'],
            'outlet_id'              => ['required', 'integer', 'exists:outlet,id'],
            'metode_pembayaran'      => ['nullable', 'string', 'max:50'],
            'tanggal_invoice'        => ['required', 'date'],
            'jatuh_tempo'            => ['nullable', 'date'],
            'status_dokumen'         => ['nullable', 'string', 'max:50'],
            'bank_ids'               => ['nullable', 'array'],
            'bank_ids.*'             => ['integer', 'exists:bank,id'],
            'details'                => ['required', 'array', 'min:1'],
            'details.*.produk_id'    => ['required', 'integer', 'exists:produk,id'],
            'details.*.kuantitas'    => ['required', 'numeric', 'min:0.01'],
            'details.*.harga_satuan' => ['required', 'numeric', 'min:0'],
            'details.*.diskon'       => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
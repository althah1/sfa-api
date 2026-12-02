<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuotationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('quotation');

        return [
            'nomor_quotation'          => ['required', 'string', 'max:50', Rule::unique('quotations', 'nomor_quotation')->ignore($id)],
            'perusahaan_id'            => ['nullable', 'integer', 'exists:perusahaan,id'],
            'sales_id'                 => ['required', 'integer', 'exists:sales,id'],
            'outlet_id'                => ['required', 'integer', 'exists:outlet,id'],
            'approved_by'              => ['nullable', 'integer', 'exists:users,id'],
            'approved_at'              => ['nullable', 'date'],
            'metode_pembayaran'        => ['nullable', 'string', 'max:50'],
            'bank_id'                  => ['nullable', 'integer', 'exists:bank,id'],
            'tanggal_quotation'        => ['required', 'date'],
            'masa_berlaku'             => ['nullable', 'date'],
            'catatan_syarat'           => ['nullable', 'string'],
            'catatan_penolakan'        => ['nullable', 'string'],
            'status'                   => ['nullable', 'string', 'max:50'],
            'details'                  => ['required', 'array', 'min:1'],
            'details.*.produk_id'      => ['required', 'integer', 'exists:produk,id'],
            'details.*.satuan_id'      => ['nullable', 'integer', 'exists:satuan_produk,id'],
            'details.*.satuan'         => ['nullable', 'string', 'max:50'],
            'details.*.rasio_konversi' => ['nullable', 'numeric', 'min:0.0001'],
            'details.*.kuantitas'      => ['required', 'numeric', 'min:0.01'],
            'details.*.harga_satuan'   => ['required', 'numeric', 'min:0'],
            'details.*.diskon'         => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
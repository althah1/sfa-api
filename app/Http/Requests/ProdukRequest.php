<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProdukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('produk');

        return [
            'odoo_product_id' => ['nullable', 'integer'],
            'kode_produk'     => [
                'required',
                'string',
                'max:50',
                Rule::unique('produk', 'kode_produk')->ignore($id),
            ],
            'nama_produk'     => ['required', 'string', 'max:200'],
            'kategori_id'     => ['nullable', 'integer', 'exists:kategori_produk,id'],
            'satuan_dasar_id' => ['nullable', 'integer', 'exists:satuan_produk,id'],
            'harga_beli'      => ['required', 'numeric', 'min:0'],
            'harga_jual'      => ['required', 'numeric', 'min:0'],
            'aturan_harga'    => ['nullable', 'string', 'max:100'],
            'deskripsi'       => ['nullable', 'string'],
            'is_active'       => ['nullable', 'boolean'],
        ];
    }
}
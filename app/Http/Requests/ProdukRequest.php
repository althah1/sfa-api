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

    protected function prepareForValidation(): void
    {
        if ($this->has('status') && !$this->has('is_active')) {
            $status = strtolower((string) $this->input('status'));
            if (in_array($status, ['active', 'inactive'], true)) {
                $this->merge([
                    'is_active' => $status === 'active',
                ]);
            }
        }
    }

    public function rules(): array
    {
        $id = $this->route('produk') ?? $this->route('id');
        $req = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'odoo_product_id' => ['nullable', 'integer'],
            'kode_produk'     => [
                $req,
                'string',
                'max:50',
                Rule::unique('produk', 'kode_produk')->ignore($id),
            ],
            'nama_produk'     => [$req, 'string', 'max:200'],
            'kategori_id'     => ['nullable', 'integer', 'exists:kategori_produk,id'],
            'satuan_dasar_id' => ['nullable', 'integer', 'exists:satuan_produk,id'],
            'harga_beli'      => [$req, 'numeric', 'min:0'],
            'harga_jual'      => [$req, 'numeric', 'min:0'],
            'aturan_harga'    => ['nullable', 'integer'],
            'deskripsi'       => ['nullable', 'string'],
            'is_active'       => ['nullable', 'boolean'],
            'multi_satuan'    => ['nullable', 'array'],
            'stok_gudang'     => ['nullable', 'array'],
        ];
    }
}
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SatuanProdukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('satuan_produk') ?? $this->route('id');
        $req = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'kode_satuan' => [
                $req,
                'string',
                'max:50',
                Rule::unique('satuan_produk', 'kode_satuan')->ignore($id),
            ],
            'nama_satuan' => [$req, 'string', 'max:100'],
            'deskripsi'   => ['nullable', 'string'],
            'is_active'   => ['nullable', 'boolean'],
        ];
    }
}
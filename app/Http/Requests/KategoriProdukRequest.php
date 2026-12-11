<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KategoriProdukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('kategori_produk') ?? $this->route('id');
        $req = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'kode_kategori' => [
                $req,
                'string',
                'max:50',
                Rule::unique('kategori_produk', 'kode_kategori')->ignore($id),
            ],
            'nama_kategori' => [$req, 'string', 'max:150'],
            'deskripsi'     => ['nullable', 'string'],
            'is_active'     => ['nullable', 'boolean'],
        ];
    }
}
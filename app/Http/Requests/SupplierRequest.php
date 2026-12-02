<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('supplier');

        return [
            'kode_supplier' => ['required', 'string', 'max:50', Rule::unique('supplier', 'kode_supplier')->ignore($id)],
            'nama'          => ['required', 'string', 'max:150'],
            'supervisor_id' => ['nullable', 'integer', 'exists:supervisors,id'],
            'email'         => ['nullable', 'email', 'max:150'],
            'alamat'        => ['nullable', 'string'],
            'kontak'        => ['nullable', 'string', 'max:30'],
            'bank_id'       => ['nullable', 'integer', 'exists:bank,id'],
            'status'        => ['nullable', 'in:active,inactive'],
            'produk_ids'    => ['nullable', 'array'],
            'produk_ids.*'  => ['integer', 'exists:produk,id'],
        ];
    }
}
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

    protected function prepareForValidation(): void
    {
        if ($this->isMethod('PATCH')) {
            $input = $this->all();
            if (array_key_exists('supervisor_id', $input) && ($input['supervisor_id'] === null || $input['supervisor_id'] === '')) {
                unset($input['supervisor_id']);
                $this->replace($input);
            }
        }
    }

    public function rules(): array
    {
        $id = $this->route('supplier') ?? $this->route('id');
        $isPatch = $this->isMethod('PATCH');
        $req = $isPatch ? 'sometimes' : 'required';

        return [
            'kode_supplier' => [$req, 'string', 'max:50', Rule::unique('supplier', 'kode_supplier')->ignore($id)],
            'nama'          => [$req, 'string', 'max:150'],
            'supervisor_id' => [$req, 'nullable', 'integer', 'exists:supervisors,id'],
            'email'         => ['nullable', 'email', 'max:150'],
            'alamat'        => ['nullable', 'string'],
            'kontak'        => ['nullable', 'string', 'max:30'],
            'bank_id'       => ['nullable', 'integer', 'exists:bank,id'],
            'status'        => ['nullable', 'in:active,inactive'],
            'produk_ids'    => [$req, 'nullable', 'array', 'min:1'],
            'produk_ids.*'  => ['integer', 'exists:produk,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'supervisor_id.required' => 'Supervisor / PIC wajib dipilih.',
            'produk_ids.required'    => 'Minimal pilih 1 produk yang dipasok oleh supplier.',
            'produk_ids.min'         => 'Minimal harus ada 1 produk yang dipasok oleh supplier.',
        ];
    }
}
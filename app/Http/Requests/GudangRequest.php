<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GudangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('gudang');

        return [
            'kode_gudang' => ['required', 'string', 'max:50', Rule::unique('gudang', 'kode_gudang')->ignore($id)],
            'nama_gudang' => ['required', 'string', 'max:150'],
            'alamat'      => ['nullable', 'string'],
            'is_utama'    => ['nullable', 'boolean'],
            'status'      => ['nullable', 'in:active,inactive'],
        ];
    }
}
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BankRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kategori'           => ['nullable', 'string', 'max:50'],
            'nama_bank'          => ['required', 'string', 'max:100'],
            'no_rekening'        => ['required', 'string', 'max:50'],
            'atas_nama_rekening' => ['required', 'string', 'max:150'],
            'is_active'          => ['nullable', 'boolean'],
        ];
    }
}
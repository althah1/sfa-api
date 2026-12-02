<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PerusahaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_perusahaan' => ['required', 'string', 'max:150'],
            'npwp'            => ['nullable', 'string', 'max:50'],
            'nama_npwp'       => ['nullable', 'string', 'max:150'],
            'alamat_npwp'     => ['nullable', 'string'],
            'alamat'          => ['nullable', 'string'],
            'logo'            => ['nullable', 'string'],
            'kontak'          => ['nullable', 'string', 'max:50'],
            'email'           => ['nullable', 'email', 'max:150'],
        ];
    }
}
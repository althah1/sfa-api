<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AreaKerjaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('area_kerja'); // Ambil ID saat proses update (PUT/PATCH)

        return [
            'kode_area' => [
                'required',
                'string',
                'max:50',
                Rule::unique('area_kerja', 'kode_area')->ignore($id),
            ],
            'nama_wilayah'   => ['required', 'string', 'max:150'],
            'deskripsi_area' => ['nullable', 'string'],
            'status'         => ['nullable', 'in:active,inactive'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode_area.required'    => 'Kode area wajib diisi.',
            'kode_area.unique'      => 'Kode area sudah terdaftar.',
            'nama_wilayah.required' => 'Nama wilayah wajib diisi.',
        ];
    }
}
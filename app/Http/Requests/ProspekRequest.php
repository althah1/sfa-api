<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProspekRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_toko'                 => ['required', 'string', 'max:150'],
            'nama_pemilik'              => ['nullable', 'string', 'max:150'],
            'kontak'                    => ['nullable', 'string', 'max:30'],
            'alamat'                    => ['required', 'string'],
            'area_kerja_id'             => ['nullable', 'integer', 'exists:area_kerja,id'],
            'penanggung_jawab_sales_id' => ['nullable', 'integer', 'exists:sales,id'],
            'kategori_prospek_id'       => ['nullable', 'integer', 'exists:kategori_prospek,id'],
            'latitude'                  => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'                 => ['nullable', 'numeric', 'between:-180,180'],
            'status'                    => ['nullable', 'string', 'max:50'],
            'catatan'                   => ['nullable', 'string'],
        ];
    }
}
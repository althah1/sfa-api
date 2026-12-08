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
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');
        $req = $isUpdate ? 'sometimes' : 'required';

        return [
            'nama_toko'                 => [$req, 'string', 'max:100'],
            'nama_pemilik'              => ['nullable', 'string', 'max:100'],
            'kontak'                    => ['nullable', 'string', 'max:20'],
            'alamat'                    => ['nullable', 'string'],
            'area_kerja_id'             => [$req, 'integer', 'exists:area_kerja,id'],
            'penanggung_jawab_sales_id' => ['nullable', 'integer', 'exists:sales,id'],
            'kategori_prospek_id'       => [$req, 'integer', 'exists:kategori_prospek,id'],
            'latitude'                  => ['nullable', 'numeric'],
            'longitude'                 => ['nullable', 'numeric'],
            'status'                    => ['nullable', 'string', 'max:20'],
            'catatan'                   => ['nullable', 'string'],
        ];
    }
}
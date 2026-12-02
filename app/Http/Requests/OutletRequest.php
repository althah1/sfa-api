<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OutletRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('outlet');

        return [
            'kode_outlet'               => ['required', 'string', 'max:50', Rule::unique('outlet', 'kode_outlet')->ignore($id)],
            'nama_outlet'               => ['required', 'string', 'max:150'],
            'kategori_outlet'           => ['nullable', 'string', 'max:100'],
            'foto_outlet'               => ['nullable', 'string'],
            'alamat'                    => ['required', 'string'],
            'koordinat_gps'             => ['nullable', 'string', 'max:100'],
            'latitude'                  => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'                 => ['nullable', 'numeric', 'between:-180,180'],
            'kontak'                    => ['nullable', 'string', 'max:30'],
            'nama_pemilik'              => ['nullable', 'string', 'max:150'],
            'penanggung_jawab_sales_id' => ['nullable', 'integer', 'exists:sales,id'],
            'area_kerja_id'             => ['nullable', 'integer', 'exists:area_kerja,id'],
            'status'                    => ['nullable', 'in:active,inactive'],
        ];
    }
}
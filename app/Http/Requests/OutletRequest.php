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
        $id = $this->route('outlet') ?? $this->route('id');
        $req = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'kode_outlet'               => [$req, 'string', 'max:30', Rule::unique('outlet', 'kode_outlet')->ignore($id)],
            'nama_outlet'               => [$req, 'string', 'max:100'],
            'kategori_outlet'           => ['nullable', 'string', 'max:30'],
            'foto_outlet'               => ['nullable', 'string'],
            'alamat'                    => ['nullable', 'string'],
            'koordinat_gps'             => ['nullable', 'string', 'max:100'],
            'latitude'                  => [$req, 'numeric', 'between:-90,90'],
            'longitude'                 => [$req, 'numeric', 'between:-180,180'],
            'kontak'                    => ['nullable', 'string', 'max:20'],
            'nama_pemilik'              => ['nullable', 'string', 'max:100'],
            'penanggung_jawab_sales_id' => ['nullable', 'integer', 'exists:sales,id'],
            'area_kerja_id'             => ['nullable', 'integer', 'exists:area_kerja,id'],
            'status'                    => ['nullable', 'string', 'in:active,inactive'],
        ];
    }
}
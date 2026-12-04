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
        $id = $this->route('area_kerja') ?? $this->route('id');

        return [
            'kode_area'      => ['required', 'string', 'max:50', Rule::unique('area_kerja', 'kode_area')->ignore($id)],
            'nama_wilayah'   => ['required', 'string', 'max:150'],
            'kategori_area'  => ['nullable', 'in:Urban,Sub-urban,Rural'],
            'deskripsi_area' => ['nullable', 'string'],
            'latitude'       => ['required', 'numeric', 'between:-90,90'],
            'longitude'      => ['required', 'numeric', 'between:-180,180'],
            'radius_km'      => ['nullable', 'numeric', 'min:0'],
            'status'         => ['nullable', 'in:active,inactive'],
        ];
    }
}
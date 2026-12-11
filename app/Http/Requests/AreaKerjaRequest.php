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

    protected function prepareForValidation(): void
    {
        $merged = [];

        if ($this->has('kode_area') || $this->has('kode')) {
            $merged['kode_area'] = $this->input('kode_area') ?? $this->input('kode');
        }
        if ($this->has('nama_wilayah') || $this->has('nama')) {
            $merged['nama_wilayah'] = $this->input('nama_wilayah') ?? $this->input('nama');
        }
        if ($this->has('deskripsi_area') || $this->has('deskripsi')) {
            $merged['deskripsi_area'] = $this->input('deskripsi_area') ?? $this->input('deskripsi');
        }
        if ($this->has('latitude') || $this->has('lat')) {
            $merged['latitude'] = $this->input('latitude') ?? $this->input('lat');
        }
        if ($this->has('longitude') || $this->has('lng')) {
            $merged['longitude'] = $this->input('longitude') ?? $this->input('lng');
        }

        if (!empty($merged)) {
            $this->merge($merged);
        }
    }

    public function rules(): array
    {
        $id = $this->route('area_kerja') ?? $this->route('id');
        $reqRule = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'kode_area'      => [$reqRule, 'string', 'max:50', Rule::unique('area_kerja', 'kode_area')->ignore($id)],
            'nama_wilayah'   => [$reqRule, 'string', 'max:150'],
            'kategori_area'  => ['nullable', 'in:Urban,Sub-urban,Rural'],
            'deskripsi_area' => ['nullable', 'string'],
            'latitude'       => [$reqRule, 'numeric', 'between:-90,90'],
            'longitude'      => [$reqRule, 'numeric', 'between:-180,180'],
            'radius_km'      => ['nullable', 'numeric', 'min:0'],
            'status'         => ['nullable', 'in:active,inactive'],
        ];
    }
}
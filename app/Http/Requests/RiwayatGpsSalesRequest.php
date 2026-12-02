<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RiwayatGpsSalesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sales_id'         => ['required', 'integer', 'exists:sales,id'],
            'latitude'         => ['required', 'numeric', 'between:-90,90'],
            'longitude'        => ['required', 'numeric', 'between:-180,180'],
            'battery_level'    => ['nullable', 'integer', 'between:0,100'],
            'network_status'   => ['nullable', 'string', 'max:50'],
            'recorded_at'      => ['nullable', 'date'],
            'is_mock_location' => ['nullable', 'boolean'],
            'is_out_of_bounds' => ['nullable', 'boolean'],
        ];
    }
}
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RuteKunjunganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sales_id'          => ['required', 'integer', 'exists:sales,id'],
            'outlet_id'         => ['required', 'integer', 'exists:outlet,id'],
            'tanggal_rute'      => ['required', 'date'],
            'urutan_kunjungan'  => ['nullable', 'integer', 'min:1'],
            'status_kunjungan'  => ['nullable', 'string', 'max:50'],
            'waktu_checkin'     => ['nullable', 'date'],
            'waktu_checkout'    => ['nullable', 'date'],
            'latitude_checkin'  => ['nullable', 'numeric', 'between:-90,90'],
            'longitude_checkin' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }
}
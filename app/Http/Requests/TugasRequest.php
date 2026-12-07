<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TugasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $sometimes = $this->isMethod('PUT') || $this->isMethod('PATCH') ? ['sometimes'] : [];

        return [
            'tanggal_tugas'  => [...$sometimes, 'required', 'date'],
            'sales_id'       => [...$sometimes, 'required', 'integer', 'exists:sales,id'],
            'outlet_id'      => ['nullable', 'integer', 'exists:outlet,id'],
            'prospek_id'     => ['nullable', 'integer', 'exists:prospek,id'],
            'jenis_tugas_id' => [...$sometimes, 'required', 'integer', 'exists:jenis_tugas,id'],
            'status_tugas'   => ['nullable', 'string', 'max:50'],
            'catatan'        => ['nullable', 'string'],
        ];
    }
}
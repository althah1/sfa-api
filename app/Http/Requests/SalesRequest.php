<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SalesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('sale'); // Nama parameter default apiResource('sales') adalah 'sale'

        return [
            'user_id'       => ['nullable', 'integer', 'exists:users,id'],
            'supervisor_id' => ['nullable', 'integer', 'exists:supervisors,id'],
            'area_kerja_id' => ['nullable', 'integer', 'exists:area_kerja,id'],
            'nik'           => ['required', 'string', 'max:50', Rule::unique('sales', 'nik')->ignore($id)],
            'nama'          => ['required', 'string', 'max:150'],
            'email'         => ['required', 'email', 'max:150', Rule::unique('sales', 'email')->ignore($id)],
            'kontak'        => ['nullable', 'string', 'max:30'],
            'target_sales'  => ['nullable', 'numeric', 'min:0'],
            'status'        => ['nullable', 'in:active,inactive'],
        ];
    }
}
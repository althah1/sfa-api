<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TugasRequest extends FormRequest
{
    public function authorize(): bool
    {
        $role = strtolower((string) ($this->user()?->role ?? ''));

        if ($this->isMethod('POST')) {
            return $role === 'supervisor';
        }

        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            return in_array($role, ['supervisor', 'sales'], true);
        }

        return false;
    }

    public function rules(): array
    {
        $role = strtolower((string) ($this->user()?->role ?? ''));
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        if ($isUpdate && $role === 'sales') {
            return [
                'status_tugas' => ['sometimes', 'string', 'max:50'],
                'catatan'      => ['nullable', 'string'],
            ];
        }

        $sometimes = $isUpdate ? ['sometimes'] : [];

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
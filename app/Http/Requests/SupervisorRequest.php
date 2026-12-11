<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupervisorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('supervisor') ?? $this->route('id');
        $req = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'user_id'               => ['nullable', 'integer', 'exists:users,id'],
            'nik'                   => [$req, 'string', 'max:30', Rule::unique('supervisors', 'nik')->ignore($id)],
            'nama'                  => [$req, 'string', 'max:100'],
            'email'                 => [$req, 'email', 'max:100', Rule::unique('supervisors', 'email')->ignore($id)],
            'kontak'                => ['nullable', 'string', 'max:20'],
            'penanggung_jawab_area' => ['nullable', 'string', 'max:100'],
            'status'                => ['nullable', 'string', 'in:active,inactive'],
        ];
    }
}
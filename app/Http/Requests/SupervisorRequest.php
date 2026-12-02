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
        $id = $this->route('supervisor');

        return [
            'user_id'               => ['nullable', 'integer', 'exists:users,id'],
            'nik'                   => ['required', 'string', 'max:50', Rule::unique('supervisors', 'nik')->ignore($id)],
            'nama'                  => ['required', 'string', 'max:150'],
            'email'                 => ['required', 'email', 'max:150', Rule::unique('supervisors', 'email')->ignore($id)],
            'kontak'                => ['nullable', 'string', 'max:30'],
            'penanggung_jawab_area' => ['nullable', 'string', 'max:150'],
            'status'                => ['nullable', 'in:active,inactive'],
        ];
    }
}
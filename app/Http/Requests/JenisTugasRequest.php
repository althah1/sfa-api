<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class JenisTugasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_tugas'     => ['required', 'string', 'max:150'],
            'tipe_aktivitas' => ['nullable', 'string', 'max:100'],
            'deskripsi'      => ['nullable', 'string'],
            'estimasi_menit' => ['nullable', 'integer', 'min:1'],
            'status'         => ['nullable', 'in:active,inactive'],
        ];
    }
}
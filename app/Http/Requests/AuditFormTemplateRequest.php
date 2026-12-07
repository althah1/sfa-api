<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AuditFormTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'judul_form'                 => ['required', 'string', 'max:150'],
            'deskripsi'                  => ['nullable', 'string'],
            'versi'                      => ['nullable', 'string', 'max:30'],
            'is_active'                  => ['nullable', 'boolean'],
            'questions'                  => ['nullable', 'array'],
            'questions.*.id'             => ['nullable', 'integer'],
            'questions.*.pertanyaan'     => ['required', 'string'],
            'questions.*.tipe_jawaban'   => ['required', 'string', 'max:50'],
            'questions.*.opsi_jawaban'   => ['nullable', 'string'],
            'questions.*.bobot_nilai'    => ['nullable', 'numeric', 'min:0'],
            'questions.*.is_mandatory'   => ['nullable', 'boolean'],
            'questions.*.version_number' => ['nullable', 'integer', 'min:1'],
            'questions.*.is_active'      => ['nullable', 'boolean'],
        ];
    }
}
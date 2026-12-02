<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AuditSurveyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tugas_id'                  => ['nullable', 'integer', 'exists:tugas,id'],
            'template_id'               => ['required', 'integer', 'exists:audit_form_templates,id'],
            'sales_id'                  => ['required', 'integer', 'exists:sales,id'],
            'outlet_id'                 => ['required', 'integer', 'exists:outlet,id'],
            'waktu_audit'               => ['nullable', 'date'],
            'foto_bukti'                => ['nullable', 'string'],
            'latitude'                  => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'                 => ['nullable', 'numeric', 'between:-180,180'],
            'catatan'                   => ['nullable', 'string'],
            'answers'                   => ['nullable', 'array'],
            'answers.*.question_id'     => ['required', 'integer', 'exists:audit_questions,id'],
            'answers.*.jawaban_teks'    => ['nullable', 'string'],
            'answers.*.skor_diperoleh'  => ['nullable', 'numeric', 'min:0'],
            'answers.*.foto_jawaban'    => ['nullable', 'string'],
            'answers.*.ukuran_file'     => ['nullable', 'integer'],
            'answers.*.tipe_file'       => ['nullable', 'string', 'max:50'],
            'stock_takes'               => ['nullable', 'array'],
            'stock_takes.*.produk_id'   => ['required', 'integer', 'exists:produk,id'],
            'stock_takes.*.stok_fisik'  => ['required', 'numeric', 'min:0'],
            'stock_takes.*.keterangan'  => ['nullable', 'string'],
        ];
    }
}
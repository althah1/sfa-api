<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class KategoriProspekRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');
        $req = $isUpdate ? 'sometimes' : 'required';

        return [
            'nama_kategori' => [$req, 'string', 'max:100'],
            'prioritas'     => [$req, 'string', 'in:Tinggi,Sedang,Rendah'],
            'deskripsi'     => ['nullable', 'string', 'max:255'],
            'status'        => ['nullable', 'string', 'in:active,inactive'],
        ];
    }
}
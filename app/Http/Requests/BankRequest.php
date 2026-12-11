<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class BankRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }
    public function rules(): array
    {
        $isPatch = $this->isMethod('PATCH');
        $req = $isPatch ? 'sometimes' : 'required';
        $id = $this->route('bank') ?? $this->route('id');

        return [
            'kategori'           => ['nullable', 'string', 'max:50'],
            'nama_bank'          => [$req, 'string', 'max:100'],
            'no_rekening'        => [
                $req,
                'string',
                'max:50',
                Rule::unique('bank', 'no_rekening')
                    ->where(fn ($q) => $q->where('nama_bank', $this->input('nama_bank')))
                    ->ignore($id),
            ],
            'atas_nama_rekening' => [$req, 'string', 'max:150'],
            'is_active'          => ['nullable', 'boolean'],
        ];
    }
    public function messages(): array
    {
        return [
            'no_rekening.unique' => 'Nama Bank atau Nomor Rekening ini sudah terdaftar di sistem.',
        ];
    }
}
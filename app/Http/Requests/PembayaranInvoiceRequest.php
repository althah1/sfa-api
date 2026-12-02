<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PembayaranInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('pembayaran_invoice');

        return [
            'invoice_id'       => ['required', 'integer', 'exists:invoices,id'],
            'nomor_pembayaran' => ['required', 'string', 'max:50', Rule::unique('pembayaran_invoice', 'nomor_pembayaran')->ignore($id)],
            'tanggal_bayar'    => ['required', 'date'],
            'jumlah_bayar'     => ['required', 'numeric', 'min:0.01'],
            'metode_bayar'     => ['required', 'string', 'max:50'],
            'bukti_pembayaran' => ['nullable', 'string'],
            'catatan'          => ['nullable', 'string'],
        ];
    }
}
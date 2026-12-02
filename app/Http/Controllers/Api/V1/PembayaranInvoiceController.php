<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PembayaranInvoiceRequest;
use App\Http\Resources\PembayaranInvoiceResource;
use App\Models\Invoice;
use App\Models\PembayaranInvoice;
use App\Models\RiwayatStatusInvoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class PembayaranInvoiceController extends Controller
{
    public function index()
    {
        $data = PembayaranInvoice::with('invoice')->orderByDesc('id')->get();
        return PembayaranInvoiceResource::collection($data);
    }

    public function store(PembayaranInvoiceRequest $request): JsonResponse
    {
        $pembayaran = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $invoice = Invoice::lockForUpdate()->findOrFail($data['invoice_id']);

            $statusBayarLama = $invoice->status_pembayaran;
            $jumlahBayar = (float) $data['jumlah_bayar'];

            if ($jumlahBayar > (float) $invoice->sisa_tagihan) {
                abort(422, 'Jumlah pembayaran melebihi sisa tagihan invoice.');
            }

            $data['user_id'] = $request->user()?->id;
            $pembayaran = PembayaranInvoice::create($data);

            $sisaBaru = max(0, (float) $invoice->sisa_tagihan - $jumlahBayar);
            $statusBayarBaru = $sisaBaru <= 0 ? 'paid' : 'partial';

            $invoice->update([
                'sisa_tagihan'      => $sisaBaru,
                'status_pembayaran' => $statusBayarBaru,
            ]);

            if ($statusBayarLama !== $statusBayarBaru) {
                RiwayatStatusInvoice::create([
                    'invoice_id'      => $invoice->id,
                    'user_id'         => $request->user()?->id,
                    'status_lama'     => $statusBayarLama,
                    'status_baru'     => $statusBayarBaru,
                    'waktu_perubahan' => now(),
                    'keterangan'      => 'Pembayaran #' . $pembayaran->nomor_pembayaran,
                ]);
            }

            return $pembayaran->load('invoice');
        });

        return (new PembayaranInvoiceResource($pembayaran))
            ->additional(['message' => 'Pembayaran invoice berhasil dicatat'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): PembayaranInvoiceResource
    {
        return new PembayaranInvoiceResource(PembayaranInvoice::with('invoice')->findOrFail($id));
    }

    public function update(PembayaranInvoiceRequest $request, int $id): PembayaranInvoiceResource
    {
        $pembayaran = DB::transaction(function () use ($request, $id) {
            $pembayaran = PembayaranInvoice::lockForUpdate()->findOrFail($id);
            $invoice = Invoice::lockForUpdate()->findOrFail($pembayaran->invoice_id);

            $data = $request->validated();
            $pembayaran->update($data);

            $totalTerbayar = (float) $invoice->pembayaran()->sum('jumlah_bayar');
            $sisaBaru = max(0, (float) $invoice->grand_total - $totalTerbayar);
            $statusBayarBaru = $sisaBaru <= 0 ? 'paid' : ($totalTerbayar > 0 ? 'partial' : 'unpaid');

            $invoice->update([
                'sisa_tagihan'      => $sisaBaru,
                'status_pembayaran' => $statusBayarBaru,
            ]);

            return $pembayaran->load('invoice');
        });

        return (new PembayaranInvoiceResource($pembayaran))
            ->additional(['message' => 'Pembayaran invoice berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        DB::transaction(function () use ($id) {
            $pembayaran = PembayaranInvoice::lockForUpdate()->findOrFail($id);
            $invoice = Invoice::lockForUpdate()->findOrFail($pembayaran->invoice_id);

            $pembayaran->delete();

            $totalTerbayar = (float) $invoice->pembayaran()->sum('jumlah_bayar');
            $sisaBaru = max(0, (float) $invoice->grand_total - $totalTerbayar);
            $statusBayarBaru = $sisaBaru <= 0 ? 'paid' : ($totalTerbayar > 0 ? 'partial' : 'unpaid');

            $invoice->update([
                'sisa_tagihan'      => $sisaBaru,
                'status_pembayaran' => $statusBayarBaru,
            ]);
        });

        return response()->json(['message' => 'Pembayaran invoice berhasil dihapus']);
    }
}
<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PembayaranInvoiceRequest;
use App\Http\Resources\PembayaranInvoiceResource;
use App\Models\Invoice;
use App\Models\PembayaranInvoice;
use App\Models\RiwayatStatusInvoice;
use App\Traits\HasQueryFilters;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PembayaranInvoiceController extends Controller
{
    use HasQueryFilters;

    public function index(Request $request)
    {
        $query = PembayaranInvoice::with('invoice');
        $this->scopePembayaran($query, $request);

        $result = $this->applyQueryFilters(
            query: $query,
            request: $request,
            searchableColumns: ['nomor_pembayaran', 'invoice.nomor_invoice'],
            filterableColumns: [
                'invoice_id'   => 'invoice_id',
                'metode_bayar' => 'metode_bayar',
            ],
            dateColumn: 'tanggal_bayar'
        );

        return PembayaranInvoiceResource::collection($result);
    }

    public function store(PembayaranInvoiceRequest $request): JsonResponse
    {
        $pembayaran = DB::transaction(function () use ($request) {
            $data = $request->validated();

            // Sales hanya boleh membayar invoice miliknya sendiri
            $invoiceQuery = Invoice::lockForUpdate();
            $this->scopeInvoice($invoiceQuery, $request);
            $invoice = $invoiceQuery->findOrFail($data['invoice_id']);

            if (in_array(strtolower((string) $invoice->status_dokumen), ['batal', 'dibatalkan', 'cancelled'], true)) {
                abort(422, 'Invoice yang dibatalkan tidak dapat dibayar.');
            }

            // Sisa dihitung ulang dari total pembayaran, bukan dari kolom sisa_tagihan yang bisa basi
            $sisa = $this->outstanding($invoice);
            $jumlahBayar = round((float) $data['jumlah_bayar'], 2);

            if ($sisa <= 0) {
                abort(422, 'Invoice ini sudah lunas.');
            }
            if ($jumlahBayar > $sisa) {
                abort(422, 'Jumlah pembayaran melebihi sisa tagihan invoice (Rp ' . number_format($sisa, 0, ',', '.') . ').');
            }

            $data['user_id'] = $request->user()?->id;
            $pembayaran = PembayaranInvoice::create($data);

            $this->syncInvoicePayment($invoice, $request, 'Pembayaran #' . $pembayaran->nomor_pembayaran);

            return $pembayaran->load('invoice');
        });

        return (new PembayaranInvoiceResource($pembayaran))
            ->additional(['message' => 'Pembayaran invoice berhasil dicatat'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, int $id): PembayaranInvoiceResource
    {
        $query = PembayaranInvoice::with('invoice');
        $this->scopePembayaran($query, $request);

        return new PembayaranInvoiceResource($query->findOrFail($id));
    }

    public function update(PembayaranInvoiceRequest $request, int $id): PembayaranInvoiceResource
    {
        // Mengubah pembayaran adalah wewenang Finance (hapus baris ini jika FSD mengizinkan Sales)
        abort_if($this->isSales($request), 403, 'Hanya Finance yang dapat mengubah data pembayaran.');

        $pembayaran = DB::transaction(function () use ($request, $id) {
            $pembayaran = PembayaranInvoice::lockForUpdate()->findOrFail($id);
            $invoice = Invoice::lockForUpdate()->findOrFail($pembayaran->invoice_id);

            $data = $request->validated();
            unset($data['invoice_id']); // pembayaran tidak boleh dipindah ke invoice lain

            $pembayaran->update($data);

            $terbayar = round((float) $invoice->pembayaran()->sum('jumlah_bayar'), 2);
            if ($terbayar > round((float) $invoice->grand_total, 2)) {
                abort(422, 'Total pembayaran tidak boleh melebihi total tagihan invoice.');
            }

            $this->syncInvoicePayment($invoice, $request, 'Pembayaran #' . $pembayaran->nomor_pembayaran . ' diperbarui');

            return $pembayaran->load('invoice');
        });

        return (new PembayaranInvoiceResource($pembayaran))
            ->additional(['message' => 'Pembayaran invoice berhasil diperbarui']);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        // Menghapus pembayaran adalah wewenang Finance (hapus baris ini jika FSD mengizinkan Sales)
        abort_if($this->isSales($request), 403, 'Hanya Finance yang dapat menghapus data pembayaran.');

        DB::transaction(function () use ($request, $id) {
            $pembayaran = PembayaranInvoice::lockForUpdate()->findOrFail($id);
            $invoice = Invoice::lockForUpdate()->findOrFail($pembayaran->invoice_id);
            $nomor = $pembayaran->nomor_pembayaran;

            $pembayaran->delete();

            $this->syncInvoicePayment($invoice, $request, 'Pembayaran #' . $nomor . ' dihapus');
        });

        return response()->json(['message' => 'Pembayaran invoice berhasil dihapus']);
    }

    /* ------------------------------------------------------------------ */
    /*  Helper                                                             */
    /* ------------------------------------------------------------------ */

    /** Sisa tagihan = grand_total - total semua pembayaran tercatat. */
    private function outstanding(Invoice $invoice): float
    {
        $terbayar = round((float) $invoice->pembayaran()->sum('jumlah_bayar'), 2);

        return max(0, round((float) $invoice->grand_total - $terbayar, 2));
    }

    /**
     * Hitung ulang sisa_tagihan & status_pembayaran dari data pembayaran,
     * lalu catat riwayat bila status berubah.
     */
    private function syncInvoicePayment(Invoice $invoice, Request $request, string $keterangan): void
    {
        $statusLama = $invoice->status_pembayaran;

        $terbayar = round((float) $invoice->pembayaran()->sum('jumlah_bayar'), 2);
        $sisa = max(0, round((float) $invoice->grand_total - $terbayar, 2));
        $statusBaru = $sisa <= 0 ? 'paid' : ($terbayar > 0 ? 'partial' : 'unpaid');

        $invoice->update([
            'sisa_tagihan'      => $sisa,
            'status_pembayaran' => $statusBaru,
        ]);

        if ($statusLama !== $statusBaru) {
            RiwayatStatusInvoice::create([
                'invoice_id'      => $invoice->id,
                'user_id'         => $request->user()?->id,
                'status_lama'     => $statusLama,
                'status_baru'     => $statusBaru,
                'waktu_perubahan' => now(),
                'keterangan'      => $keterangan,
            ]);
        }
    }

    private function isSales(Request $request): bool
    {
        return strtolower((string) $request->user()?->role) === 'sales';
    }

    private function salesId(Request $request)
    {
        $user = $request->user();

        return $user?->sales?->id ?? $user?->sales_id ?? null;
    }

    /** Pembayaran: sales hanya melihat pembayaran atas invoice miliknya (fail-closed). */
    private function scopePembayaran($query, Request $request)
    {
        if ($this->isSales($request)) {
            $salesId = $this->salesId($request);
            $salesId
                ? $query->whereHas('invoice', fn ($q) => $q->where('sales_id', $salesId))
                : $query->whereRaw('1 = 0');
        }

        return $query;
    }

    /** Invoice: sales hanya mengakses invoice miliknya (fail-closed). */
    private function scopeInvoice($query, Request $request)
    {
        if ($this->isSales($request)) {
            $salesId = $this->salesId($request);
            $salesId ? $query->where('sales_id', $salesId) : $query->whereRaw('1 = 0');
        }

        return $query;
    }
}
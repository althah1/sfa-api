<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\InvoiceRequest;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Models\RiwayatStatusInvoice;
use App\Traits\HasQueryFilters;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InvoiceController extends Controller
{
    use HasQueryFilters;

    public function index(Request $request)
    {
        $query = Invoice::with(['order', 'sales', 'outlet', 'details.produk', 'banks', 'pembayaran']);
        $this->scopeForSalesUser($query, $request);

        // Dukungan parameter ?status= (bisa cocok ke status_dokumen atau status_pembayaran)
        if ($request->filled('status') && $request->input('status') !== 'all') {
            $st = $request->input('status');
            $query->where(function ($sub) use ($st) {
                $sub->where('status_dokumen', $st)->orWhere('status_pembayaran', $st);
            });
        }

        $result = $this->applyQueryFilters(
            query: $query,
            request: $request,
            searchableColumns: ['nomor_invoice', 'outlet.nama_outlet', 'sales.nama'],
            filterableColumns: [
                'status_dokumen'    => 'status_dokumen',
                'status_pembayaran' => 'status_pembayaran',
                'sales_id'          => 'sales_id',
                'outlet_id'         => 'outlet_id',
            ],
            dateColumn: 'tanggal_invoice'
        );

        return InvoiceResource::collection($result);
    }

    public function store(InvoiceRequest $request): JsonResponse
    {
        $invoice = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $details = $data['details'];
            $bankIds = $data['bank_ids'] ?? [];
            unset($data['details'], $data['bank_ids']);

            $grandTotal = 0;
            $preparedDetails = [];

            foreach ($details as $item) {
                $qty = (float) $item['kuantitas'];
                $harga = (float) $item['harga_satuan'];
                $diskon = (float) ($item['diskon'] ?? 0);
                $subtotal = max(0, ($qty * $harga) - $diskon);
                $grandTotal += $subtotal;

                $preparedDetails[] = [
                    'produk_id'    => $item['produk_id'],
                    'kuantitas'    => $qty,
                    'harga_satuan' => $harga,
                    'diskon'       => $diskon,
                    'subtotal'     => $subtotal,
                ];
            }

            $statusDokumen = $data['status_dokumen'] ?? 'draft';
            $data['user_id'] = $request->user()?->id;
            $data['grand_total'] = $grandTotal;
            $data['sisa_tagihan'] = $grandTotal;
            $data['status_dokumen'] = $statusDokumen;
            $data['status_pembayaran'] = 'unpaid';

            if ($statusDokumen === 'issued' || $statusDokumen === 'terbit') {
                $data['tanggal_terbit'] = now();
                $data['diterbitkan_oleh'] = $request->user()?->id;
            }

            $invoice = Invoice::create($data);
            $invoice->details()->createMany($preparedDetails);

            if (!empty($bankIds)) {
                $invoice->banks()->createMany(
                    array_map(fn ($bankId) => ['bank_id' => $bankId], $bankIds)
                );
            }

            RiwayatStatusInvoice::create([
                'invoice_id'      => $invoice->id,
                'user_id'         => $request->user()?->id,
                'status_lama'     => null,
                'status_baru'     => $statusDokumen,
                'waktu_perubahan' => now(),
                'keterangan'      => 'Invoice dibuat',
            ]);

            return $invoice->load(['order', 'sales', 'outlet', 'details.produk', 'banks']);
        });

        return (new InvoiceResource($invoice))
            ->additional(['message' => 'Invoice berhasil dibuat'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): InvoiceResource
    {
        $invoice = Invoice::with([
            'order',
            'sales',
            'outlet',
            'details.produk',
            'banks',
            'pembayaran',
            'riwayatStatus',
        ])->findOrFail($id);

        return new InvoiceResource($invoice);
    }

    public function update(InvoiceRequest $request, int $id): InvoiceResource
    {
        $invoice = DB::transaction(function () use ($request, $id) {
            $invoice = Invoice::lockForUpdate()->findOrFail($id);
            $statusLama = $invoice->status_dokumen;

            $data = $request->validated();
            $details = $data['details'];
            $bankIds = $data['bank_ids'] ?? [];
            unset($data['details'], $data['bank_ids']);

            $grandTotal = 0;
            $preparedDetails = [];

            foreach ($details as $item) {
                $qty = (float) $item['kuantitas'];
                $harga = (float) $item['harga_satuan'];
                $diskon = (float) ($item['diskon'] ?? 0);
                $subtotal = max(0, ($qty * $harga) - $diskon);
                $grandTotal += $subtotal;

                $preparedDetails[] = [
                    'produk_id'    => $item['produk_id'],
                    'kuantitas'    => $qty,
                    'harga_satuan' => $harga,
                    'diskon'       => $diskon,
                    'subtotal'     => $subtotal,
                ];
            }

            $totalTerbayar = (float) $invoice->pembayaran()->sum('jumlah_bayar');
            $sisaTagihan = max(0, $grandTotal - $totalTerbayar);

            $data['grand_total'] = $grandTotal;
            $data['sisa_tagihan'] = $sisaTagihan;
            $data['status_pembayaran'] = $sisaTagihan <= 0 ? 'paid' : ($totalTerbayar > 0 ? 'partial' : 'unpaid');

            if (isset($data['status_dokumen']) && $data['status_dokumen'] !== $statusLama) {
                if (in_array($data['status_dokumen'], ['issued', 'terbit']) && !$invoice->tanggal_terbit) {
                    $data['tanggal_terbit'] = now();
                    $data['diterbitkan_oleh'] = $request->user()?->id;
                }

                RiwayatStatusInvoice::create([
                    'invoice_id'      => $invoice->id,
                    'user_id'         => $request->user()?->id,
                    'status_lama'     => $statusLama,
                    'status_baru'     => $data['status_dokumen'],
                    'waktu_perubahan' => now(),
                    'keterangan'      => 'Perubahan status dokumen invoice',
                ]);
            }

            $invoice->update($data);

            $invoice->details()->delete();
            $invoice->details()->createMany($preparedDetails);

            $invoice->banks()->delete();
            if (!empty($bankIds)) {
                $invoice->banks()->createMany(
                    array_map(fn ($bankId) => ['bank_id' => $bankId], $bankIds)
                );
            }

            return $invoice->load(['order', 'sales', 'outlet', 'details.produk', 'banks', 'pembayaran']);
        });

        return (new InvoiceResource($invoice))
            ->additional(['message' => 'Invoice berhasil diperbarui']);
    }

    public function markDelivered(Request $request, int $id): InvoiceResource
    {
        $invoice = DB::transaction(function () use ($request, $id) {
            $invoice = Invoice::lockForUpdate()->findOrFail($id);
            $actor = $request->input('faktur_delivered_by')
                ?: ($request->user()?->nama ?? $request->user()?->name ?? 'Sales');
            $stamp = $request->input('faktur_delivered_at') ?: now()->format('Y-m-d H:i:s');

            $updates = [];
            if (Schema::hasColumn('invoices', 'faktur_delivered')) {
                $updates['faktur_delivered'] = true;
            }
            if (Schema::hasColumn('invoices', 'faktur_delivered_at')) {
                $updates['faktur_delivered_at'] = $stamp;
            }
            if (Schema::hasColumn('invoices', 'faktur_delivered_by')) {
                $updates['faktur_delivered_by'] = $actor;
            }
            if (Schema::hasColumn('invoices', 'catatan') && empty($invoice->catatan)) {
                $updates['catatan'] = "Faktur diserahkan oleh {$actor} pada {$stamp}";
            }

            if (!empty($updates)) {
                $invoice->forceFill($updates)->save();
            }

            RiwayatStatusInvoice::create([
                'invoice_id'      => $invoice->id,
                'user_id'         => $request->user()?->id,
                'status_lama'     => $invoice->status_dokumen,
                'status_baru'     => $invoice->status_dokumen,
                'waktu_perubahan' => now(),
                'keterangan'      => "Faktur fisik diserahkan ke pelanggan oleh {$actor}",
            ]);

            return $invoice->load(['order', 'sales', 'outlet', 'details.produk', 'banks', 'pembayaran']);
        });

        return (new InvoiceResource($invoice))
            ->additional(['message' => 'Faktur berhasil ditandai telah diserahkan ke pelanggan']);
    }

    public function destroy(int $id): JsonResponse
    {
        DB::transaction(function () use ($id) {
            $invoice = Invoice::findOrFail($id);
            $invoice->details()->delete();
            $invoice->banks()->delete();
            $invoice->pembayaran()->delete();
            $invoice->riwayatStatus()->delete();
            $invoice->delete();
        });

        return response()->json(['message' => 'Invoice berhasil dihapus']);
    }
}
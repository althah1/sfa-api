<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\QuotationRequest;
use App\Http\Resources\QuotationResource;
use App\Models\Quotation;
use App\Traits\HasQueryFilters;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuotationController extends Controller
{
    use HasQueryFilters;

    public function index(Request $request)
    {
        $query = Quotation::with(['sales', 'outlet', 'details.produk']);
        $this->scopeForSalesUser($query, $request);

        $result = $this->applyQueryFilters(
            query: $query,
            request: $request,
            searchableColumns: ['nomor_quotation', 'outlet.nama_outlet', 'sales.nama'],
            filterableColumns: [
                'status'    => 'status',
                'sales_id'  => 'sales_id',
                'outlet_id' => 'outlet_id',
            ],
            dateColumn: 'tanggal_quotation'
        );

        return QuotationResource::collection($result);
    }

    public function store(QuotationRequest $request): JsonResponse
    {
        $quotation = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $details = $data['details'];
            unset($data['details']);

            $grandTotal = 0;
            $preparedDetails = [];

            foreach ($details as $item) {
                $qty = (float) $item['kuantitas'];
                $harga = (float) $item['harga_satuan'];
                $diskon = (float) ($item['diskon'] ?? 0);
                $subtotal = max(0, ($qty * $harga) - $diskon);
                $grandTotal += $subtotal;

                $preparedDetails[] = [
                    'produk_id'      => $item['produk_id'],
                    'satuan_id'      => $item['satuan_id'] ?? null,
                    'satuan'         => $item['satuan'] ?? null,
                    'rasio_konversi' => $item['rasio_konversi'] ?? 1,
                    'kuantitas'      => $qty,
                    'harga_satuan'   => $harga,
                    'diskon'         => $diskon,
                    'subtotal'       => $subtotal,
                ];
            }

            $data['grand_total'] = $grandTotal;
            $data['status'] = $data['status'] ?? 'draft';

            $quotation = Quotation::create($data);
            $quotation->details()->createMany($preparedDetails);

            return $quotation->load(['sales', 'outlet', 'details.produk']);
        });

        return (new QuotationResource($quotation))
            ->additional(['message' => 'Quotation berhasil dibuat'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): QuotationResource
    {
        $quotation = Quotation::with(['sales', 'outlet', 'details.produk'])->findOrFail($id);
        return new QuotationResource($quotation);
    }

    public function update(QuotationRequest $request, int $id): QuotationResource
    {
        $quotation = DB::transaction(function () use ($request, $id) {
            $quotation = Quotation::findOrFail($id);
            $data = $request->validated();
            $details = $data['details'];
            unset($data['details']);

            $grandTotal = 0;
            $preparedDetails = [];

            foreach ($details as $item) {
                $qty = (float) $item['kuantitas'];
                $harga = (float) $item['harga_satuan'];
                $diskon = (float) ($item['diskon'] ?? 0);
                $subtotal = max(0, ($qty * $harga) - $diskon);
                $grandTotal += $subtotal;

                $preparedDetails[] = [
                    'produk_id'      => $item['produk_id'],
                    'satuan_id'      => $item['satuan_id'] ?? null,
                    'satuan'         => $item['satuan'] ?? null,
                    'rasio_konversi' => $item['rasio_konversi'] ?? 1,
                    'kuantitas'      => $qty,
                    'harga_satuan'   => $harga,
                    'diskon'         => $diskon,
                    'subtotal'       => $subtotal,
                ];
            }

            $data['grand_total'] = $grandTotal;
            $quotation->update($data);

            $quotation->details()->delete();
            $quotation->details()->createMany($preparedDetails);

            return $quotation->load(['sales', 'outlet', 'details.produk']);
        });

        return (new QuotationResource($quotation))
            ->additional(['message' => 'Quotation berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        DB::transaction(function () use ($id) {
            $quotation = Quotation::findOrFail($id);
            $quotation->details()->delete();
            $quotation->delete();
        });

        return response()->json(['message' => 'Quotation berhasil dihapus']);
    }
}
<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SupplierRequest;
use App\Http\Resources\SupplierResource;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class SupplierController extends Controller
{
    public function index()
    {
        $data = Supplier::with(['supervisor', 'bank', 'produkItems.produk'])
            ->orderByDesc('id')
            ->get();

        return SupplierResource::collection($data);
    }

    public function store(SupplierRequest $request): JsonResponse
    {
        $supplier = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $produkIds = $data['produk_ids'] ?? [];
            unset($data['produk_ids']);

            $data['created_at'] = now();
            $supplier = Supplier::create($data);

            if (!empty($produkIds)) {
                $supplier->produkItems()->createMany(
                    array_map(fn ($produkId) => ['produk_id' => $produkId], $produkIds)
                );
            }

            return $supplier->load(['supervisor', 'bank', 'produkItems.produk']);
        });

        return (new SupplierResource($supplier))
            ->additional(['message' => 'Data supplier berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): SupplierResource
    {
        $supplier = Supplier::with(['supervisor', 'bank', 'produkItems.produk'])->findOrFail($id);
        return new SupplierResource($supplier);
    }

    public function update(SupplierRequest $request, int $id): SupplierResource
    {
        $supplier = DB::transaction(function () use ($request, $id) {
            $supplier = Supplier::findOrFail($id);
            $data = $request->validated();
            $produkIds = $data['produk_ids'] ?? null;
            unset($data['produk_ids']);

            $supplier->update($data);

            if ($produkIds !== null) {
                $supplier->produkItems()->delete();
                if (!empty($produkIds)) {
                    $supplier->produkItems()->createMany(
                        array_map(fn ($produkId) => ['produk_id' => $produkId], $produkIds)
                    );
                }
            }

            return $supplier->load(['supervisor', 'bank', 'produkItems.produk']);
        });

        return (new SupplierResource($supplier))
            ->additional(['message' => 'Data supplier berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        DB::transaction(function () use ($id) {
            $supplier = Supplier::findOrFail($id);
            $supplier->produkItems()->delete();
            $supplier->delete();
        });

        return response()->json(['message' => 'Data supplier berhasil dihapus']);
    }
}
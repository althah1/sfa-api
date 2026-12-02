<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SatuanProdukRequest;
use App\Http\Resources\SatuanProdukResource;
use App\Models\SatuanProduk;
use Illuminate\Http\JsonResponse;

class SatuanProdukController extends Controller
{
    public function index()
    {
        return SatuanProdukResource::collection(SatuanProduk::orderByDesc('id')->get());
    }

    public function store(SatuanProdukRequest $request): JsonResponse
    {
        $satuan = SatuanProduk::create($request->validated());

        return (new SatuanProdukResource($satuan))
            ->additional(['message' => 'Satuan produk berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): SatuanProdukResource
    {
        return new SatuanProdukResource(SatuanProduk::findOrFail($id));
    }

    public function update(SatuanProdukRequest $request, int $id): SatuanProdukResource
    {
        $satuan = SatuanProduk::findOrFail($id);
        $satuan->update($request->validated());

        return (new SatuanProdukResource($satuan))
            ->additional(['message' => 'Satuan produk berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        SatuanProduk::findOrFail($id)->delete();

        return response()->json(['message' => 'Satuan produk berhasil dihapus']);
    }
}
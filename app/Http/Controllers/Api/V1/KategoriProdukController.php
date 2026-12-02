<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\KategoriProdukRequest;
use App\Http\Resources\KategoriProdukResource;
use App\Models\KategoriProduk;
use Illuminate\Http\JsonResponse;

class KategoriProdukController extends Controller
{
    public function index()
    {
        return KategoriProdukResource::collection(KategoriProduk::orderByDesc('id')->get());
    }

    public function store(KategoriProdukRequest $request): JsonResponse
    {
        $kategori = KategoriProduk::create($request->validated());

        return (new KategoriProdukResource($kategori))
            ->additional(['message' => 'Kategori produk berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): KategoriProdukResource
    {
        return new KategoriProdukResource(KategoriProduk::findOrFail($id));
    }

    public function update(KategoriProdukRequest $request, int $id): KategoriProdukResource
    {
        $kategori = KategoriProduk::findOrFail($id);
        $kategori->update($request->validated());

        return (new KategoriProdukResource($kategori))
            ->additional(['message' => 'Kategori produk berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        KategoriProduk::findOrFail($id)->delete();

        return response()->json(['message' => 'Kategori produk berhasil dihapus']);
    }
}
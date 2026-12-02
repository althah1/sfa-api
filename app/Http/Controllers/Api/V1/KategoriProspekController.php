<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\KategoriProspekRequest;
use App\Http\Resources\KategoriProspekResource;
use App\Models\KategoriProspek;
use Illuminate\Http\JsonResponse;

class KategoriProspekController extends Controller
{
    public function index()
    {
        return KategoriProspekResource::collection(KategoriProspek::orderBy('prioritas')->get());
    }

    public function store(KategoriProspekRequest $request): JsonResponse
    {
        $kategori = KategoriProspek::create($request->validated());

        return (new KategoriProspekResource($kategori))
            ->additional(['message' => 'Kategori prospek berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): KategoriProspekResource
    {
        return new KategoriProspekResource(KategoriProspek::findOrFail($id));
    }

    public function update(KategoriProspekRequest $request, int $id): KategoriProspekResource
    {
        $kategori = KategoriProspek::findOrFail($id);
        $kategori->update($request->validated());

        return (new KategoriProspekResource($kategori))
            ->additional(['message' => 'Kategori prospek berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        KategoriProspek::findOrFail($id)->delete();

        return response()->json(['message' => 'Kategori prospek berhasil dihapus']);
    }
}
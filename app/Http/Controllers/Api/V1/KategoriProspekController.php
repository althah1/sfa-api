<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\KategoriProspekRequest;
use App\Http\Resources\KategoriProspekResource;
use App\Models\KategoriProspek;
use App\Models\Prospek;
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
        $kategori = KategoriProspek::findOrFail($id);
        $usedCount = Prospek::where('kategori_prospek_id', $id)->count();

        if ($usedCount > 0) {
            $kategori->update(['status' => 'inactive']);

            return response()->json([
                'message' => "Kategori masih dipakai {$usedCount} prospek — status diubah ke Nonaktif.",
                'soft_deleted' => true,
            ]);
        }

        $kategori->delete();

        return response()->json(['message' => 'Kategori prospek berhasil dihapus']);
    }
}
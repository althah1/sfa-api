<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProspekRequest;
use App\Http\Resources\ProspekResource;
use App\Models\Prospek;
use Illuminate\Http\JsonResponse;

class ProspekController extends Controller
{
    public function index()
    {
        $data = Prospek::with(['areaKerja', 'sales', 'kategoriProspek'])
            ->orderByDesc('id')
            ->get();

        return ProspekResource::collection($data);
    }

    public function store(ProspekRequest $request): JsonResponse
    {
        $prospek = Prospek::create($request->validated());
        $prospek->load(['areaKerja', 'sales', 'kategoriProspek']);

        return (new ProspekResource($prospek))
            ->additional(['message' => 'Data prospek berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): ProspekResource
    {
        $prospek = Prospek::with(['areaKerja', 'sales', 'kategoriProspek'])->findOrFail($id);
        return new ProspekResource($prospek);
    }

    public function update(ProspekRequest $request, int $id): ProspekResource
    {
        $prospek = Prospek::findOrFail($id);
        $prospek->update($request->validated());
        $prospek->load(['areaKerja', 'sales', 'kategoriProspek']);

        return (new ProspekResource($prospek))
            ->additional(['message' => 'Data prospek berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        Prospek::findOrFail($id)->delete();

        return response()->json(['message' => 'Data prospek berhasil dihapus']);
    }
}
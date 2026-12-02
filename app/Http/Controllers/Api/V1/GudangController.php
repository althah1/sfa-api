<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\GudangRequest;
use App\Http\Resources\GudangResource;
use App\Models\Gudang;
use Illuminate\Http\JsonResponse;

class GudangController extends Controller
{
    public function index()
    {
        return GudangResource::collection(Gudang::orderByDesc('id')->get());
    }

    public function store(GudangRequest $request): JsonResponse
    {
        $gudang = Gudang::create($request->validated());

        return (new GudangResource($gudang))
            ->additional(['message' => 'Data gudang berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): GudangResource
    {
        return new GudangResource(Gudang::findOrFail($id));
    }

    public function update(GudangRequest $request, int $id): GudangResource
    {
        $gudang = Gudang::findOrFail($id);
        $gudang->update($request->validated());

        return (new GudangResource($gudang))
            ->additional(['message' => 'Data gudang berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        Gudang::findOrFail($id)->delete();

        return response()->json(['message' => 'Data gudang berhasil dihapus']);
    }
}
<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AreaKerjaRequest;
use App\Http\Resources\AreaKerjaResource;
use App\Models\AreaKerja;
use Illuminate\Http\JsonResponse;

class AreaKerjaController extends Controller
{
    public function index()
    {
        $data = AreaKerja::orderByDesc('id')->get();
        return AreaKerjaResource::collection($data);
    }

    public function store(AreaKerjaRequest $request): JsonResponse
    {
        $area = AreaKerja::create($request->validated());

        return (new AreaKerjaResource($area))
            ->additional(['message' => 'Area kerja berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): AreaKerjaResource
    {
        $area = AreaKerja::findOrFail($id);
        return new AreaKerjaResource($area);
    }

    public function update(AreaKerjaRequest $request, int $id): AreaKerjaResource
    {
        $area = AreaKerja::findOrFail($id);
        $area->update($request->validated());

        return (new AreaKerjaResource($area))
            ->additional(['message' => 'Area kerja berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        $area = AreaKerja::findOrFail($id);
        $area->delete();

        return response()->json([
            'message' => 'Area kerja berhasil dihapus',
        ]);
    }
}
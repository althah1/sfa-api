<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PerusahaanRequest;
use App\Http\Resources\PerusahaanResource;
use App\Models\Perusahaan;
use Illuminate\Http\JsonResponse;

class PerusahaanController extends Controller
{
    public function index()
    {
        return PerusahaanResource::collection(Perusahaan::orderByDesc('id')->get());
    }

    public function store(PerusahaanRequest $request): JsonResponse
    {
        $perusahaan = Perusahaan::create($request->validated());

        return (new PerusahaanResource($perusahaan))
            ->additional(['message' => 'Data perusahaan berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): PerusahaanResource
    {
        return new PerusahaanResource(Perusahaan::findOrFail($id));
    }

    public function update(PerusahaanRequest $request, int $id): PerusahaanResource
    {
        $perusahaan = Perusahaan::findOrFail($id);
        $perusahaan->update($request->validated());

        return (new PerusahaanResource($perusahaan))
            ->additional(['message' => 'Data perusahaan berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        Perusahaan::findOrFail($id)->delete();

        return response()->json(['message' => 'Data perusahaan berhasil dihapus']);
    }
}
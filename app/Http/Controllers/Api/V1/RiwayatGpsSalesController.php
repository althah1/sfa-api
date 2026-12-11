<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\RiwayatGpsSalesRequest;
use App\Http\Resources\RiwayatGpsSalesResource;
use App\Models\RiwayatGpsSales;
use Illuminate\Http\JsonResponse;

class RiwayatGpsSalesController extends Controller
{
    public function index()
    {
        $data = RiwayatGpsSales::with(['sales.areaKerja'])
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->get();

        return RiwayatGpsSalesResource::collection($data);
    }

    public function store(RiwayatGpsSalesRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['recorded_at'] = $data['recorded_at'] ?? now();
        $gps = RiwayatGpsSales::create($data);
        $gps->load(['sales.areaKerja']);

        return (new RiwayatGpsSalesResource($gps))
            ->additional(['message' => 'Log lokasi GPS berhasil dicatat'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): RiwayatGpsSalesResource
    {
        return new RiwayatGpsSalesResource(
            RiwayatGpsSales::with(['sales.areaKerja'])->findOrFail($id)
        );
    }

    public function update(RiwayatGpsSalesRequest $request, int $id): RiwayatGpsSalesResource
    {
        $gps = RiwayatGpsSales::findOrFail($id);
        $gps->update($request->validated());
        $gps->load(['sales.areaKerja']);

        return (new RiwayatGpsSalesResource($gps))
            ->additional(['message' => 'Log lokasi GPS berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        RiwayatGpsSales::findOrFail($id)->delete();

        return response()->json(['message' => 'Log lokasi GPS berhasil dihapus']);
    }
}
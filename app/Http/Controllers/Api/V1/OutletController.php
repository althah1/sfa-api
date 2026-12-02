<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\OutletRequest;
use App\Http\Resources\OutletResource;
use App\Models\Outlet;
use Illuminate\Http\JsonResponse;

class OutletController extends Controller
{
    public function index()
    {
        $data = Outlet::with(['sales', 'areaKerja'])->orderByDesc('id')->get();
        return OutletResource::collection($data);
    }

    public function store(OutletRequest $request): JsonResponse
    {
        $outlet = Outlet::create($request->validated());
        $outlet->load(['sales', 'areaKerja']);

        return (new OutletResource($outlet))
            ->additional(['message' => 'Data outlet berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): OutletResource
    {
        $outlet = Outlet::with(['sales', 'areaKerja'])->findOrFail($id);
        return new OutletResource($outlet);
    }

    public function update(OutletRequest $request, int $id): OutletResource
    {
        $outlet = Outlet::findOrFail($id);
        $outlet->update($request->validated());
        $outlet->load(['sales', 'areaKerja']);

        return (new OutletResource($outlet))
            ->additional(['message' => 'Data outlet berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        Outlet::findOrFail($id)->delete();

        return response()->json(['message' => 'Data outlet berhasil dihapus']);
    }
}
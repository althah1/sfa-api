<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SalesRequest;
use App\Http\Resources\SalesResource;
use App\Models\Sales;
use Illuminate\Http\JsonResponse;

class SalesController extends Controller
{
    public function index()
    {
        $data = Sales::with(['supervisor', 'areaKerja'])->orderByDesc('id')->get();
        return SalesResource::collection($data);
    }

    public function store(SalesRequest $request): JsonResponse
    {
        $sales = Sales::create($request->validated());
        $sales->load(['supervisor', 'areaKerja']);

        return (new SalesResource($sales))
            ->additional(['message' => 'Data sales berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): SalesResource
    {
        $sales = Sales::with(['supervisor', 'areaKerja'])->findOrFail($id);
        return new SalesResource($sales);
    }

    public function update(SalesRequest $request, int $id): SalesResource
    {
        $sales = Sales::findOrFail($id);
        $sales->update($request->validated());
        $sales->load(['supervisor', 'areaKerja']);

        return (new SalesResource($sales))
            ->additional(['message' => 'Data sales berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        Sales::findOrFail($id)->delete();

        return response()->json(['message' => 'Data sales berhasil dihapus']);
    }
}
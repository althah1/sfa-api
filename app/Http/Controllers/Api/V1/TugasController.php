<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\TugasRequest;
use App\Http\Resources\TugasResource;
use App\Models\Tugas;
use Illuminate\Http\JsonResponse;

class TugasController extends Controller
{
    public function index()
    {
        $data = Tugas::with(['sales', 'outlet', 'prospek', 'jenisTugas'])
            ->orderByDesc('tanggal_tugas')
            ->orderByDesc('id')
            ->get();

        return TugasResource::collection($data);
    }

    public function store(TugasRequest $request): JsonResponse
    {
        $tugas = Tugas::create($request->validated());
        $tugas->load(['sales', 'outlet', 'prospek', 'jenisTugas']);

        return (new TugasResource($tugas))
            ->additional(['message' => 'Tugas berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): TugasResource
    {
        $tugas = Tugas::with(['sales', 'outlet', 'prospek', 'jenisTugas'])->findOrFail($id);
        return new TugasResource($tugas);
    }

    public function update(TugasRequest $request, int $id): TugasResource
    {
        $tugas = Tugas::findOrFail($id);
        $tugas->update($request->validated());
        $tugas->load(['sales', 'outlet', 'prospek', 'jenisTugas']);

        return (new TugasResource($tugas))
            ->additional(['message' => 'Tugas berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        Tugas::findOrFail($id)->delete();

        return response()->json(['message' => 'Tugas berhasil dihapus']);
    }
}
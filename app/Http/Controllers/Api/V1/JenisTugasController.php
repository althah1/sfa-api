<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\JenisTugasRequest;
use App\Http\Resources\JenisTugasResource;
use App\Models\JenisTugas;
use Illuminate\Http\JsonResponse;

class JenisTugasController extends Controller
{
    public function index()
    {
        return JenisTugasResource::collection(JenisTugas::orderByDesc('id')->get());
    }

    public function store(JenisTugasRequest $request): JsonResponse
    {
        $jenis = JenisTugas::create($request->validated());

        return (new JenisTugasResource($jenis))
            ->additional(['message' => 'Jenis tugas berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): JenisTugasResource
    {
        return new JenisTugasResource(JenisTugas::findOrFail($id));
    }

    public function update(JenisTugasRequest $request, int $id): JenisTugasResource
    {
        $jenis = JenisTugas::findOrFail($id);
        $jenis->update($request->validated());

        return (new JenisTugasResource($jenis))
            ->additional(['message' => 'Jenis tugas berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        JenisTugas::findOrFail($id)->delete();

        return response()->json(['message' => 'Jenis tugas berhasil dihapus']);
    }
}
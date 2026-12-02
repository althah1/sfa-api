<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SupervisorRequest;
use App\Http\Resources\SupervisorResource;
use App\Models\Supervisor;
use Illuminate\Http\JsonResponse;

class SupervisorController extends Controller
{
    public function index()
    {
        $data = Supervisor::withCount('sales')->orderByDesc('id')->get();
        return SupervisorResource::collection($data);
    }

    public function store(SupervisorRequest $request): JsonResponse
    {
        $supervisor = Supervisor::create($request->validated());

        return (new SupervisorResource($supervisor))
            ->additional(['message' => 'Data supervisor berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): SupervisorResource
    {
        $supervisor = Supervisor::withCount('sales')->findOrFail($id);
        return new SupervisorResource($supervisor);
    }

    public function update(SupervisorRequest $request, int $id): SupervisorResource
    {
        $supervisor = Supervisor::findOrFail($id);
        $supervisor->update($request->validated());

        return (new SupervisorResource($supervisor))
            ->additional(['message' => 'Data supervisor berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        Supervisor::findOrFail($id)->delete();

        return response()->json(['message' => 'Data supervisor berhasil dihapus']);
    }
}
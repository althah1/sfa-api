<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\RuteKunjunganRequest;
use App\Http\Resources\RuteKunjunganResource;
use App\Models\RuteKunjungan;
use Illuminate\Http\JsonResponse;

class RuteKunjunganController extends Controller
{
    public function index()
    {
        $data = RuteKunjungan::with(['sales', 'outlet'])
            ->orderByDesc('tanggal_rute')
            ->orderBy('urutan_kunjungan')
            ->get();

        return RuteKunjunganResource::collection($data);
    }

    public function store(RuteKunjunganRequest $request): JsonResponse
    {
        $rute = RuteKunjungan::create($request->validated());
        $rute->load(['sales', 'outlet']);

        return (new RuteKunjunganResource($rute))
            ->additional(['message' => 'Rute kunjungan berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): RuteKunjunganResource
    {
        $rute = RuteKunjungan::with(['sales', 'outlet'])->findOrFail($id);
        return new RuteKunjunganResource($rute);
    }

    public function update(RuteKunjunganRequest $request, int $id): RuteKunjunganResource
    {
        $rute = RuteKunjungan::findOrFail($id);
        $rute->update($request->validated());
        $rute->load(['sales', 'outlet']);

        return (new RuteKunjunganResource($rute))
            ->additional(['message' => 'Rute kunjungan berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        RuteKunjungan::findOrFail($id)->delete();

        return response()->json(['message' => 'Rute kunjungan berhasil dihapus']);
    }
}
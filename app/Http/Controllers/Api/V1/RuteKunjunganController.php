<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\RuteKunjunganRequest;
use App\Http\Resources\RuteKunjunganResource;
use App\Models\RuteKunjungan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RuteKunjunganController extends Controller
{
    public function index(Request $request)
    {
        $query = RuteKunjungan::with(['sales', 'outlet'])
            ->orderByDesc('tanggal_rute')
            ->orderBy('urutan_kunjungan');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('sales', fn ($s) => $s->where('nama', 'like', "%{$search}%"))
                  ->orWhereHas('outlet', fn ($o) => $o->where('nama_outlet', 'like', "%{$search}%"));
            });
        }

        if ($salesId = $request->query('sales_id')) {
            if ($salesId !== 'all') {
                $query->where('sales_id', $salesId);
            }
        }

        if ($tanggal = $request->query('tanggal_rute') ?? $request->query('tanggal')) {
            $query->whereDate('tanggal_rute', $tanggal);
        }

        if ($status = $request->query('status')) {
            if ($status !== 'all') {
                $query->where('status_kunjungan', $status);
            }
        }

        if ($request->boolean('all')) {
            return RuteKunjunganResource::collection($query->get());
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 100);
        return RuteKunjunganResource::collection($query->paginate($perPage));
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
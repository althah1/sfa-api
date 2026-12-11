<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\TugasRequest;
use App\Http\Resources\TugasResource;
use App\Models\Tugas;
use App\Traits\HasQueryFilters;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TugasController extends Controller
{
    use HasQueryFilters;

    public function index(Request $request)
    {
        $query = Tugas::with(['sales.areaKerja', 'outlet.areaKerja', 'prospek.areaKerja', 'jenisTugas']);
        $this->scopeForSalesUser($query, $request);

        // Filter berdasarkan area kerja outlet / prospek terkait jika dikirim ?area_id=
        if ($request->filled('area_id') && $request->input('area_id') !== 'all') {
            $areaId = $request->input('area_id');
            $query->where(function ($sub) use ($areaId) {
                $sub->whereHas('outlet', fn ($o) => $o->where('area_kerja_id', $areaId))
                    ->orWhereHas('prospek', fn ($p) => $p->where('area_kerja_id', $areaId));
            });
        }

        $result = $this->applyQueryFilters(
            query: $query,
            request: $request,
            searchableColumns: ['outlet.nama_outlet', 'prospek.nama_prospek', 'sales.nama', 'jenisTugas.nama'],
            filterableColumns: [
                'status'         => 'status_tugas',
                'status_tugas'   => 'status_tugas',
                'sales_id'       => 'sales_id',
                'outlet_id'      => 'outlet_id',
                'prospek_id'     => 'prospek_id',
                'jenis_tugas_id' => 'jenis_tugas_id',
            ],
            dateColumn: 'tanggal_tugas',
            defaultSort: 'tanggal_tugas',
            defaultDir: 'desc'
        );

        return TugasResource::collection($result);
    }

    public function store(TugasRequest $request): JsonResponse
    {
        if (strtolower((string) ($request->user()?->role ?? '')) !== 'supervisor') {
            return response()->json([
                'message' => 'Hanya Supervisor yang berhak membuat jadwal otomatisasi tugas.',
            ], 403);
        }

        $tugas = Tugas::create($request->validated());
        $tugas->load(['sales.areaKerja', 'outlet.areaKerja', 'prospek.areaKerja', 'jenisTugas']);

        return (new TugasResource($tugas))
            ->additional(['message' => 'Tugas berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): TugasResource
    {
        $tugas = Tugas::with(['sales.areaKerja', 'outlet.areaKerja', 'prospek.areaKerja', 'jenisTugas'])->findOrFail($id);
        return new TugasResource($tugas);
    }

    public function update(TugasRequest $request, int $id): TugasResource|JsonResponse
    {
        $user = $request->user();
        $role = strtolower((string) ($user?->role ?? ''));
        $tugas = Tugas::findOrFail($id);

        if ($role === 'sales') {
            $salesId = $user?->sales?->id ?? $user?->sales_id;
            if (!$salesId || (int) $tugas->sales_id !== (int) $salesId) {
                return response()->json([
                    'message' => 'Anda tidak berhak mengubah tugas sales lain.',
                ], 403);
            }
        } elseif ($role !== 'supervisor') {
            return response()->json([
                'message' => 'Hanya Supervisor yang berhak mengubah jadwal tugas.',
            ], 403);
        }

        $tugas->update($request->validated());
        $tugas->load(['sales.areaKerja', 'outlet.areaKerja', 'prospek.areaKerja', 'jenisTugas']);

        return (new TugasResource($tugas))
            ->additional(['message' => 'Tugas berhasil diperbarui']);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        if (strtolower((string) ($request->user()?->role ?? '')) !== 'supervisor') {
            return response()->json([
                'message' => 'Hanya Supervisor yang berhak menghapus jadwal tugas.',
            ], 403);
        }

        Tugas::findOrFail($id)->delete();

        return response()->json(['message' => 'Tugas berhasil dihapus']);
    }
}
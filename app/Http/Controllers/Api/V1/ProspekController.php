<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProspekRequest;
use App\Http\Resources\ProspekResource;
use App\Models\Prospek;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProspekController extends Controller
{
    private function baseQuery()
    {
        return Prospek::with(['areaKerja', 'sales', 'kategoriProspek'])
            ->select('prospek.*')
            ->selectSub(
                DB::table('tugas')->selectRaw('COUNT(*)')->whereColumn('tugas.prospek_id', 'prospek.id'),
                'tugas_count'
            );
    }

    public function index(Request $request)
    {
        $query = $this->baseQuery()->orderByDesc('prospek.id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_toko', 'like', "%{$search}%")
                  ->orWhere('nama_pemilik', 'like', "%{$search}%")
                  ->orWhere('kontak', 'like', "%{$search}%")
                  ->orWhere('alamat', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            if ($status !== 'all') {
                $query->where('status', $status);
            }
        }

        if ($areaId = $request->query('area_kerja_id') ?? $request->query('area_id')) {
            if ($areaId !== 'all') {
                $query->where('area_kerja_id', $areaId);
            }
        }

        if ($salesId = $request->query('sales_id') ?? $request->query('penanggung_jawab_sales_id')) {
            if ($salesId !== 'all') {
                $query->where('penanggung_jawab_sales_id', $salesId);
            }
        }

        if ($kategoriId = $request->query('kategori_prospek_id') ?? $request->query('kategori_id')) {
            if ($kategoriId !== 'all') {
                $query->where('kategori_prospek_id', $kategoriId);
            }
        }

        if ($request->boolean('all')) {
            return ProspekResource::collection($query->get());
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 100);
        return ProspekResource::collection($query->paginate($perPage));
    }

    public function store(ProspekRequest $request): JsonResponse
    {
        $prospek = Prospek::create($request->validated());

        return (new ProspekResource($this->baseQuery()->findOrFail($prospek->id)))
            ->additional(['message' => 'Data prospek berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): ProspekResource
    {
        return new ProspekResource($this->baseQuery()->findOrFail($id));
    }

    public function update(ProspekRequest $request, int $id): ProspekResource
    {
        $prospek = Prospek::findOrFail($id);
        $prospek->update($request->validated());

        return (new ProspekResource($this->baseQuery()->findOrFail($id)))
            ->additional(['message' => 'Data prospek berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        $prospek = $this->baseQuery()->findOrFail($id);
        if ((int) ($prospek->tugas_count ?? 0) > 0) {
            return response()->json([
                'message' => 'Prospek tidak dapat dihapus karena sudah terikat riwayat tugas. Silakan nonaktifkan statusnya.',
            ], 422);
        }

        try {
            $prospek->delete();
            return response()->json(['message' => 'Data prospek berhasil dihapus']);
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000') {
                return response()->json([
                    'message' => 'Prospek tidak dapat dihapus karena sudah terikat riwayat aktivitas/tugas. Silakan nonaktifkan statusnya.',
                ], 422);
            }
            throw $e;
        }
    }
}
<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AreaKerjaRequest;
use App\Http\Resources\AreaKerjaResource;
use App\Models\AreaKerja;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AreaKerjaController extends Controller
{
    private function baseQuery()
    {
        return AreaKerja::query()
            ->select('area_kerja.*')
            ->selectSub(DB::table('sales')->selectRaw('COUNT(*)')->whereColumn('sales.area_kerja_id', 'area_kerja.id'), 'sales_count')
            ->selectSub(DB::table('outlet')->selectRaw('COUNT(*)')->whereColumn('outlet.area_kerja_id', 'area_kerja.id'), 'outlet_count')
            ->selectSub(DB::table('prospek')->selectRaw('COUNT(*)')->whereColumn('prospek.area_kerja_id', 'area_kerja.id'), 'prospek_count');
    }

    public function index(Request $request)
    {
        $query = $this->baseQuery()->orderByDesc('area_kerja.id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('kode_area', 'like', "%{$search}%")
                  ->orWhere('nama_wilayah', 'like', "%{$search}%")
                  ->orWhere('kategori_area', 'like', "%{$search}%")
                  ->orWhere('deskripsi_area', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            if ($status !== 'all') {
                $query->where('status', $status);
            }
        }

        if ($request->boolean('all')) {
            return AreaKerjaResource::collection($query->get());
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 100);
        return AreaKerjaResource::collection($query->paginate($perPage));
    }

    public function store(AreaKerjaRequest $request): JsonResponse
    {
        $area = AreaKerja::create($request->validated());

        return (new AreaKerjaResource($this->baseQuery()->findOrFail($area->id)))
            ->additional(['message' => 'Area kerja berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): AreaKerjaResource
    {
        return new AreaKerjaResource($this->baseQuery()->findOrFail($id));
    }

    public function update(AreaKerjaRequest $request, int $id): AreaKerjaResource
    {
        $area = AreaKerja::findOrFail($id);
        $area->update($request->validated());

        return (new AreaKerjaResource($this->baseQuery()->findOrFail($id)))
            ->additional(['message' => 'Area kerja berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        $area = $this->baseQuery()->findOrFail($id);
        $totalUsed = (int) ($area->sales_count ?? 0)
            + (int) ($area->outlet_count ?? 0)
            + (int) ($area->prospek_count ?? 0);

        if ($totalUsed > 0) {
            return response()->json([
                'message' => 'Area kerja tidak dapat dihapus karena masih digunakan oleh data Sales, Outlet, atau Prospek. Silakan nonaktifkan statusnya.',
            ], 422);
        }

        try {
            $area->delete();

            return response()->json([
                'message' => 'Area kerja berhasil dihapus',
            ]);
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000') {
                return response()->json([
                    'message' => 'Area kerja tidak dapat dihapus karena masih digunakan oleh data Sales atau Outlet. Silakan nonaktifkan statusnya.',
                ], 422);
            }

            throw $e;
        }
    }
}
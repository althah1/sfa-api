<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\KategoriProspekRequest;
use App\Http\Resources\KategoriProspekResource;
use App\Models\KategoriProspek;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KategoriProspekController extends Controller
{
    private function baseQuery()
    {
        return KategoriProspek::query()
            ->select('kategori_prospek.*')
            ->selectSub(
                DB::table('prospek')->selectRaw('COUNT(*)')->whereColumn('prospek.kategori_prospek_id', 'kategori_prospek.id'),
                'prospek_count'
            );
    }

    public function index(Request $request)
    {
        $query = $this->baseQuery()->orderBy('prioritas')->orderByDesc('kategori_prospek.id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_kategori', 'like', "%{$search}%")
                  ->orWhere('prioritas', 'like', "%{$search}%")
                  ->orWhere('deskripsi', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            if ($status !== 'all') {
                $query->where('status', $status);
            }
        }

        if ($request->boolean('all')) {
            return KategoriProspekResource::collection($query->get());
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 100);
        return KategoriProspekResource::collection($query->paginate($perPage));
    }

    public function store(KategoriProspekRequest $request): JsonResponse
    {
        $kategori = KategoriProspek::create($request->validated());

        return (new KategoriProspekResource($this->baseQuery()->findOrFail($kategori->id)))
            ->additional(['message' => 'Kategori prospek berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): KategoriProspekResource
    {
        return new KategoriProspekResource($this->baseQuery()->findOrFail($id));
    }

    public function update(KategoriProspekRequest $request, int $id): KategoriProspekResource
    {
        $kategori = KategoriProspek::findOrFail($id);
        $kategori->update($request->validated());

        return (new KategoriProspekResource($this->baseQuery()->findOrFail($id)))
            ->additional(['message' => 'Kategori prospek berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        $kategori = $this->baseQuery()->findOrFail($id);
        $usedCount = (int) ($kategori->prospek_count ?? 0);

        if ($usedCount > 0) {
            $kategori->update(['status' => 'inactive']);

            return response()->json([
                'message' => "Kategori masih dipakai {$usedCount} prospek — status diubah ke Nonaktif.",
                'soft_deleted' => true,
            ]);
        }

        $kategori->delete();

        return response()->json(['message' => 'Kategori prospek berhasil dihapus']);
    }
}
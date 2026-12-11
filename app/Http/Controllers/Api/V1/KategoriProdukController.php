<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\KategoriProdukRequest;
use App\Http\Resources\KategoriProdukResource;
use App\Models\KategoriProduk;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KategoriProdukController extends Controller
{
    private function baseQuery()
    {
        return KategoriProduk::query()
            ->select('kategori_produk.*')
            ->selectSub(
                DB::table('produk')->selectRaw('COUNT(*)')->whereColumn('produk.kategori_id', 'kategori_produk.id'),
                'produk_count'
            );
    }

    public function index(Request $request)
    {
        $query = $this->baseQuery()->orderByDesc('kategori_produk.id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('kode_kategori', 'like', "%{$search}%")
                  ->orWhere('nama_kategori', 'like', "%{$search}%")
                  ->orWhere('deskripsi', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        if ($request->boolean('all')) {
            return KategoriProdukResource::collection($query->get());
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 100);
        return KategoriProdukResource::collection($query->paginate($perPage));
    }

    public function store(KategoriProdukRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['is_active'] = $data['is_active'] ?? true;
        $kategori = KategoriProduk::create($data);

        return (new KategoriProdukResource($this->baseQuery()->findOrFail($kategori->id)))
            ->additional(['message' => 'Kategori produk berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): KategoriProdukResource
    {
        return new KategoriProdukResource($this->baseQuery()->findOrFail($id));
    }

    public function update(KategoriProdukRequest $request, int $id): KategoriProdukResource
    {
        $kategori = KategoriProduk::findOrFail($id);
        $kategori->update($request->validated());

        return (new KategoriProdukResource($this->baseQuery()->findOrFail($id)))
            ->additional(['message' => 'Kategori produk berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        $kategori = $this->baseQuery()->findOrFail($id);
        if ((int) ($kategori->produk_count ?? 0) > 0) {
            return response()->json([
                'message' => 'Kategori tidak dapat dihapus karena masih digunakan oleh data Produk. Silakan nonaktifkan statusnya.',
            ], 422);
        }

        try {
            $kategori->delete();
            return response()->json(['message' => 'Kategori produk berhasil dihapus']);
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000') {
                return response()->json([
                    'message' => 'Kategori tidak dapat dihapus karena masih digunakan oleh data Produk. Silakan nonaktifkan statusnya.',
                ], 422);
            }
            throw $e;
        }
    }
}
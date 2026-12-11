<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SatuanProdukRequest;
use App\Http\Resources\SatuanProdukResource;
use App\Models\SatuanProduk;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SatuanProdukController extends Controller
{
    private function baseQuery()
    {
        return SatuanProduk::query()
            ->select('satuan_produk.*')
            ->selectSub(DB::table('produk')->selectRaw('COUNT(*)')->whereColumn('produk.satuan_dasar_id', 'satuan_produk.id'), 'produk_count')
            ->selectSub(DB::table('produk_satuan')->selectRaw('COUNT(*)')->whereColumn('produk_satuan.satuan_id', 'satuan_produk.id'), 'produk_satuan_count')
            ->selectSub(DB::table('quotation_details')->selectRaw('COUNT(*)')->whereColumn('quotation_details.satuan_id', 'satuan_produk.id'), 'quotation_count')
            ->selectSub(DB::table('order_details')->selectRaw('COUNT(*)')->whereColumn('order_details.satuan_id', 'satuan_produk.id'), 'order_count');
    }

    public function index(Request $request)
    {
        $query = $this->baseQuery()->orderByDesc('satuan_produk.id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('kode_satuan', 'like', "%{$search}%")
                  ->orWhere('nama_satuan', 'like', "%{$search}%");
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
            return SatuanProdukResource::collection($query->get());
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 100);
        return SatuanProdukResource::collection($query->paginate($perPage));
    }

    public function store(SatuanProdukRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['is_active'] = $data['is_active'] ?? true;
        $satuan = SatuanProduk::create($data);

        return (new SatuanProdukResource($this->baseQuery()->findOrFail($satuan->id)))
            ->additional(['message' => 'Satuan produk berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): SatuanProdukResource
    {
        return new SatuanProdukResource($this->baseQuery()->findOrFail($id));
    }

    public function update(SatuanProdukRequest $request, int $id): SatuanProdukResource
    {
        $satuan = SatuanProduk::findOrFail($id);
        $satuan->update($request->validated());

        return (new SatuanProdukResource($this->baseQuery()->findOrFail($id)))
            ->additional(['message' => 'Satuan produk berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        $satuan = $this->baseQuery()->findOrFail($id);
        $totalUsed = (int) ($satuan->produk_count ?? 0)
            + (int) ($satuan->produk_satuan_count ?? 0)
            + (int) ($satuan->quotation_count ?? 0)
            + (int) ($satuan->order_count ?? 0);

        if ($totalUsed > 0) {
            return response()->json([
                'message' => 'Satuan tidak dapat dihapus karena masih digunakan oleh data Produk atau transaksi. Silakan nonaktifkan statusnya.',
            ], 422);
        }

        try {
            $satuan->delete();
            return response()->json(['message' => 'Satuan produk berhasil dihapus']);
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000') {
                return response()->json([
                    'message' => 'Satuan tidak dapat dihapus karena masih digunakan oleh data Produk. Silakan nonaktifkan statusnya.',
                ], 422);
            }
            throw $e;
        }
    }
}
<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\GudangRequest;
use App\Http\Resources\GudangResource;
use App\Models\Gudang;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GudangController extends Controller
{
    private function baseQuery()
    {
        return Gudang::query()
            ->select('gudang.*')
            ->selectSub(DB::table('produk_gudang')->selectRaw('COUNT(*)')->whereColumn('produk_gudang.gudang_id', 'gudang.id'), 'produk_count')
            ->selectSub(DB::table('orders')->selectRaw('COUNT(*)')->whereColumn('orders.gudang_id', 'gudang.id'), 'order_count')
            ->selectSub(DB::table('riwayat_mutasi_stok')->selectRaw('COUNT(*)')->whereColumn('riwayat_mutasi_stok.gudang_id', 'gudang.id'), 'mutasi_count');
    }

    public function index(Request $request)
    {
        $query = $this->baseQuery()->orderByDesc('gudang.id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('kode_gudang', 'like', "%{$search}%")
                  ->orWhere('nama_gudang', 'like', "%{$search}%")
                  ->orWhere('alamat', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            if ($status !== 'all') {
                $query->where('status', $status);
            }
        }

        if ($request->boolean('all')) {
            return GudangResource::collection($query->get());
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 100);
        return GudangResource::collection($query->paginate($perPage));
    }

    public function store(GudangRequest $request): JsonResponse
    {
        $gudang = Gudang::create($request->validated());

        return (new GudangResource($this->baseQuery()->findOrFail($gudang->id)))
            ->additional(['message' => 'Data gudang berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): GudangResource
    {
        return new GudangResource($this->baseQuery()->findOrFail($id));
    }

    public function update(GudangRequest $request, int $id): GudangResource
    {
        $gudang = Gudang::findOrFail($id);
        $gudang->update($request->validated());

        return (new GudangResource($this->baseQuery()->findOrFail($id)))
            ->additional(['message' => 'Data gudang berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        $gudang = $this->baseQuery()->findOrFail($id);
        $totalUsed = (int) ($gudang->produk_count ?? 0)
            + (int) ($gudang->order_count ?? 0)
            + (int) ($gudang->mutasi_count ?? 0);

        if ($totalUsed > 0) {
            return response()->json([
                'message' => 'Gudang tidak dapat dihapus karena masih memiliki stok produk atau riwayat transaksi. Silakan nonaktifkan statusnya.',
            ], 422);
        }

        try {
            $gudang->delete();
            return response()->json(['message' => 'Data gudang berhasil dihapus']);
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000') {
                return response()->json([
                    'message' => 'Gudang tidak dapat dihapus karena masih memiliki riwayat stok atau transaksi. Silakan nonaktifkan statusnya.',
                ], 422);
            }
            throw $e;
        }
    }
}
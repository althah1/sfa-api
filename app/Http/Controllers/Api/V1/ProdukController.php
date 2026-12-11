<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProdukRequest;
use App\Http\Resources\ProdukResource;
use App\Models\Produk;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProdukController extends Controller
{
    private function baseQuery()
    {
        return Produk::with(['kategori', 'satuanDasar', 'stokGudang'])
            ->select('produk.*')
            ->selectSub(DB::table('produk_gudang')->selectRaw('COUNT(*)')->whereColumn('produk_gudang.produk_id', 'produk.id'), 'gudang_count')
            ->selectSub(DB::table('supplier_produk')->selectRaw('COUNT(*)')->whereColumn('supplier_produk.produk_id', 'produk.id'), 'supplier_count')
            ->selectSub(DB::table('quotation_details')->selectRaw('COUNT(*)')->whereColumn('quotation_details.produk_id', 'produk.id'), 'quotation_count')
            ->selectSub(DB::table('order_details')->selectRaw('COUNT(*)')->whereColumn('order_details.produk_id', 'produk.id'), 'order_count')
            ->selectSub(DB::table('invoice_details')->selectRaw('COUNT(*)')->whereColumn('invoice_details.produk_id', 'produk.id'), 'invoice_count')
            ->selectSub(DB::table('audit_stock_take')->selectRaw('COUNT(*)')->whereColumn('audit_stock_take.produk_id', 'produk.id'), 'stock_take_count');
    }

    public function index(Request $request)
    {
        $query = $this->baseQuery()->orderByDesc('produk.id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('kode_produk', 'like', "%{$search}%")
                  ->orWhere('nama_produk', 'like', "%{$search}%")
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

        if ($kategoriId = $request->query('kategori_id')) {
            if ($kategoriId !== 'all') {
                $query->where('kategori_id', $kategoriId);
            }
        }

        if ($request->boolean('all')) {
            return ProdukResource::collection($query->get());
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 100);
        return ProdukResource::collection($query->paginate($perPage));
    }

    public function store(ProdukRequest $request): JsonResponse
    {
        $produk = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $multiSatuan = $data['multi_satuan'] ?? [];
            $stokGudang = $data['stok_gudang'] ?? [];
            unset($data['multi_satuan'], $data['stok_gudang']);

            $data['is_active'] = $data['is_active'] ?? true;
            $produk = Produk::create($data);

            if (!empty($multiSatuan)) {
                $produk->multiSatuan()->createMany($multiSatuan);
            }
            if (!empty($stokGudang)) {
                $produk->stokGudang()->createMany($stokGudang);
            }

            return $produk;
        });

        return (new ProdukResource($this->baseQuery()->with(['multiSatuan', 'hargaLogs'])->findOrFail($produk->id)))
            ->additional(['message' => 'Data produk berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): ProdukResource
    {
        $produk = $this->baseQuery()->with(['multiSatuan', 'hargaLogs'])->findOrFail($id);
        return new ProdukResource($produk);
    }

    public function update(ProdukRequest $request, int $id): ProdukResource
    {
        DB::transaction(function () use ($request, $id) {
            $produk = Produk::findOrFail($id);
            $data = $request->validated();
            $multiSatuan = $data['multi_satuan'] ?? null;
            $stokGudang = $data['stok_gudang'] ?? null;
            unset($data['multi_satuan'], $data['stok_gudang']);

            $produk->update($data);

            if ($multiSatuan !== null) {
                $produk->multiSatuan()->delete();
                if (!empty($multiSatuan)) {
                    $produk->multiSatuan()->createMany($multiSatuan);
                }
            }

            if ($stokGudang !== null) {
                $produk->stokGudang()->delete();
                if (!empty($stokGudang)) {
                    $produk->stokGudang()->createMany($stokGudang);
                }
            }
        });

        return (new ProdukResource($this->baseQuery()->with(['multiSatuan', 'hargaLogs'])->findOrFail($id)))
            ->additional(['message' => 'Data produk berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        $produk = $this->baseQuery()->findOrFail($id);
        $totalUsed = (int) ($produk->gudang_count ?? 0)
            + (int) ($produk->supplier_count ?? 0)
            + (int) ($produk->quotation_count ?? 0)
            + (int) ($produk->order_count ?? 0)
            + (int) ($produk->invoice_count ?? 0)
            + (int) ($produk->stock_take_count ?? 0);

        if ($totalUsed > 0) {
            return response()->json([
                'message' => 'Produk tidak dapat dihapus karena masih terikat stok gudang, supplier, atau transaksi. Silakan nonaktifkan statusnya.',
            ], 422);
        }

        try {
            DB::transaction(function () use ($produk) {
                $produk->multiSatuan()->delete();
                $produk->stokGudang()->delete();
                $produk->delete();
            });

            return response()->json(['message' => 'Data produk berhasil dihapus']);
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000') {
                return response()->json([
                    'message' => 'Produk tidak dapat dihapus karena masih digunakan oleh transaksi. Silakan nonaktifkan statusnya.',
                ], 422);
            }
            throw $e;
        }
    }
}
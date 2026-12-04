<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProdukRequest;
use App\Http\Resources\ProdukResource;
use App\Models\Produk;
use App\Models\ProdukHargaLog;
use App\Traits\HasQueryFilters;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProdukController extends Controller
{
    use HasQueryFilters;

    public function index(Request $request)
    {
        $query = Produk::with(['kategori', 'satuanDasar', 'stokGudang']);

        // Dukungan filter ?status=active/inactive maupun ?is_active=1/0
        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('is_active', $request->input('status') === 'active');
        } elseif ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        // Filter gudang (gudang_id=none untuk belum ditempatkan, atau ID gudang)
        if ($request->filled('gudang_id') && $request->input('gudang_id') !== 'all') {
            $gudangId = $request->input('gudang_id');
            if ($gudangId === 'none') {
                $query->whereDoesntHave('stokGudang');
            } else {
                $query->whereHas('stokGudang', fn ($q) => $q->where('gudang_id', $gudangId));
            }
        }

        $result = $this->applyQueryFilters(
            query: $query,
            request: $request,
            searchableColumns: ['kode_produk', 'nama_produk', 'deskripsi', 'kategori.nama_kategori'],
            filterableColumns: [
                'kategori_id' => 'kategori_id',
            ],
            dateColumn: 'created_at'
        );

        return ProdukResource::collection($result);
    }

    public function store(ProdukRequest $request): JsonResponse
    {
        $produk = Produk::create($request->validated());
        $produk->load(['kategori', 'satuanDasar']);

        return (new ProdukResource($produk))
            ->additional(['message' => 'Produk berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): ProdukResource
    {
        $produk = Produk::with(['kategori', 'satuanDasar', 'multiSatuan.satuan', 'stokGudang', 'hargaLogs'])
            ->findOrFail($id);

        return new ProdukResource($produk);
    }

    public function update(ProdukRequest $request, int $id): ProdukResource
    {
        $produk = Produk::findOrFail($id);
        $data = $request->validated();

        $hargaBeliLama = (float) $produk->harga_beli;
        $hargaJualLama = (float) $produk->harga_jual;
        $hargaBeliBaru = (float) $data['harga_beli'];
        $hargaJualBaru = (float) $data['harga_jual'];

        if ($hargaBeliLama !== $hargaBeliBaru || $hargaJualLama !== $hargaJualBaru) {
            ProdukHargaLog::create([
                'produk_id'       => $produk->id,
                'harga_beli_lama' => $hargaBeliLama,
                'harga_beli_baru' => $hargaBeliBaru,
                'harga_jual_lama' => $hargaJualLama,
                'harga_jual_baru' => $hargaJualBaru,
                'user_id'         => $request->user()?->id,
                'created_at'      => now(),
            ]);
        }

        $produk->update($data);
        $produk->load(['kategori', 'satuanDasar']);

        return (new ProdukResource($produk))
            ->additional(['message' => 'Produk berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        Produk::findOrFail($id)->delete();

        return response()->json(['message' => 'Produk berhasil dihapus']);
    }
}
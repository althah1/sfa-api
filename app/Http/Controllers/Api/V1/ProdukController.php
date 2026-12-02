<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProdukRequest;
use App\Http\Resources\ProdukResource;
use App\Models\Produk;
use App\Models\ProdukHargaLog;
use Illuminate\Http\JsonResponse;

class ProdukController extends Controller
{
    public function index()
    {
        $produk = Produk::with(['kategori', 'satuanDasar', 'stokGudang'])
            ->orderByDesc('id')
            ->get();

        return ProdukResource::collection($produk);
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

        // Catat log perubahan harga secara otomatis jika harga beli/jual berubah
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
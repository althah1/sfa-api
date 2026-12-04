<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\ProdukGudang;
use App\Models\RiwayatMutasiStok;
use App\Traits\HasQueryFilters;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    use HasQueryFilters;

    public function index(Request $request)
    {
        $query = Order::with(['sales', 'outlet', 'gudang', 'details.produk']);
        $this->scopeForSalesUser($query, $request);

        $result = $this->applyQueryFilters(
            query: $query,
            request: $request,
            searchableColumns: ['nomor_order', 'outlet.nama_outlet', 'sales.nama'],
            filterableColumns: [
                'status'       => 'status_order',
                'status_order' => 'status_order',
                'sales_id'     => 'sales_id',
                'outlet_id'    => 'outlet_id',
                'gudang_id'    => 'gudang_id',
            ],
            dateColumn: 'tanggal_order'
        );

        return OrderResource::collection($result);
    }

    public function store(OrderRequest $request): JsonResponse
    {
        $order = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $details = $data['details'];
            unset($data['details']);

            $persenPpn = (float) ($data['persentase_ppn'] ?? 11);
            $diskonTambahan = (float) ($data['diskon_tambahan'] ?? 0);
            $subtotalOrder = 0;

            foreach ($details as $item) {
                $qty = (float) $item['kuantitas'];
                $harga = (float) $item['harga_satuan'];
                $diskon = (float) ($item['diskon'] ?? 0);
                $subtotalOrder += max(0, ($qty * $harga) - $diskon);
            }

            $totalDpp = max(0, $subtotalOrder - $diskonTambahan);
            $nominalPpn = round($totalDpp * ($persenPpn / 100), 2);
            $grandTotal = $totalDpp + $nominalPpn;

            $data['subtotal'] = $subtotalOrder;
            $data['diskon_tambahan'] = $diskonTambahan;
            $data['total_dpp'] = $totalDpp;
            $data['persentase_ppn'] = $persenPpn;
            $data['nominal_ppn'] = $nominalPpn;
            $data['grand_total'] = $grandTotal;
            $data['status_order'] = $data['status_order'] ?? 'pending';

            $order = Order::create($data);

            $preparedDetails = [];
            foreach ($details as $item) {
                $qty = (float) $item['kuantitas'];
                $rasio = (float) ($item['rasio_konversi'] ?? 1);
                $jumlahDasar = $qty * $rasio;
                $harga = (float) $item['harga_satuan'];
                $diskon = (float) ($item['diskon'] ?? 0);
                $subItem = max(0, ($qty * $harga) - $diskon);
                $ppnItem = round($subItem * ($persenPpn / 100), 2);

                $preparedDetails[] = [
                    'produk_id'      => $item['produk_id'],
                    'kuantitas'      => $qty,
                    'satuan_id'      => $item['satuan_id'] ?? null,
                    'satuan'         => $item['satuan'] ?? null,
                    'rasio_konversi' => $rasio,
                    'jumlah_dasar'   => $jumlahDasar,
                    'harga_satuan'   => $harga,
                    'diskon'         => $diskon,
                    'subtotal'       => $subItem,
                    'dpp_item'       => $subItem,
                    'ppn_item'       => $ppnItem,
                    'total_item'     => $subItem + $ppnItem,
                ];

                if (in_array(strtolower($data['status_order']), ['approved', 'disetujui'])) {
                    $stokGudang = ProdukGudang::where('produk_id', $item['produk_id'])
                        ->where('gudang_id', $data['gudang_id'])
                        ->lockForUpdate()
                        ->first();

                    if ($stokGudang) {
                        $stokSebelum = (float) $stokGudang->stok;
                        $stokSesudah = max(0, $stokSebelum - $jumlahDasar);
                        $stokGudang->update(['stok' => $stokSesudah]);

                        RiwayatMutasiStok::create([
                            'produk_id'    => $item['produk_id'],
                            'gudang_id'    => $data['gudang_id'],
                            'tipe_mutasi'  => 'keluar',
                            'jumlah'       => $jumlahDasar,
                            'stok_sebelum' => $stokSebelum,
                            'stok_sesudah' => $stokSesudah,
                            'referensi_id' => $order->id,
                            'keterangan'   => 'Order #' . $order->nomor_order,
                            'created_by'   => $request->user()?->id,
                            'created_at'   => now(),
                        ]);
                    }
                }
            }

            $order->details()->createMany($preparedDetails);

            return $order->load(['sales', 'outlet', 'gudang', 'details.produk']);
        });

        return (new OrderResource($order))
            ->additional(['message' => 'Sales order berhasil dibuat'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): OrderResource
    {
        $order = Order::with(['sales', 'outlet', 'gudang', 'details.produk'])->findOrFail($id);
        return new OrderResource($order);
    }

    public function update(OrderRequest $request, int $id): OrderResource
    {
        $order = DB::transaction(function () use ($request, $id) {
            $order = Order::lockForUpdate()->findOrFail($id);
            $statusLama = strtolower((string) $order->status_order);

            $data = $request->validated();
            $details = $data['details'];
            unset($data['details']);

            $persenPpn = (float) ($data['persentase_ppn'] ?? $order->persentase_ppn ?? 11);
            $diskonTambahan = (float) ($data['diskon_tambahan'] ?? 0);
            $subtotalOrder = 0;

            foreach ($details as $item) {
                $qty = (float) $item['kuantitas'];
                $harga = (float) $item['harga_satuan'];
                $diskon = (float) ($item['diskon'] ?? 0);
                $subtotalOrder += max(0, ($qty * $harga) - $diskon);
            }

            $totalDpp = max(0, $subtotalOrder - $diskonTambahan);
            $nominalPpn = round($totalDpp * ($persenPpn / 100), 2);
            $grandTotal = $totalDpp + $nominalPpn;

            $data['subtotal'] = $subtotalOrder;
            $data['diskon_tambahan'] = $diskonTambahan;
            $data['total_dpp'] = $totalDpp;
            $data['persentase_ppn'] = $persenPpn;
            $data['nominal_ppn'] = $nominalPpn;
            $data['grand_total'] = $grandTotal;

            $order->update($data);

            $statusBaru = strtolower((string) $order->status_order);
            $baruDisetujui = !in_array($statusLama, ['approved', 'disetujui'])
                && in_array($statusBaru, ['approved', 'disetujui']);

            $preparedDetails = [];
            foreach ($details as $item) {
                $qty = (float) $item['kuantitas'];
                $rasio = (float) ($item['rasio_konversi'] ?? 1);
                $jumlahDasar = $qty * $rasio;
                $harga = (float) $item['harga_satuan'];
                $diskon = (float) ($item['diskon'] ?? 0);
                $subItem = max(0, ($qty * $harga) - $diskon);
                $ppnItem = round($subItem * ($persenPpn / 100), 2);

                $preparedDetails[] = [
                    'produk_id'      => $item['produk_id'],
                    'kuantitas'      => $qty,
                    'satuan_id'      => $item['satuan_id'] ?? null,
                    'satuan'         => $item['satuan'] ?? null,
                    'rasio_konversi' => $rasio,
                    'jumlah_dasar'   => $jumlahDasar,
                    'harga_satuan'   => $harga,
                    'diskon'         => $diskon,
                    'subtotal'       => $subItem,
                    'dpp_item'       => $subItem,
                    'ppn_item'       => $ppnItem,
                    'total_item'     => $subItem + $ppnItem,
                ];

                if ($baruDisetujui) {
                    $stokGudang = ProdukGudang::where('produk_id', $item['produk_id'])
                        ->where('gudang_id', $order->gudang_id)
                        ->lockForUpdate()
                        ->first();

                    if ($stokGudang) {
                        $stokSebelum = (float) $stokGudang->stok;
                        $stokSesudah = max(0, $stokSebelum - $jumlahDasar);
                        $stokGudang->update(['stok' => $stokSesudah]);

                        RiwayatMutasiStok::create([
                            'produk_id'    => $item['produk_id'],
                            'gudang_id'    => $order->gudang_id,
                            'tipe_mutasi'  => 'keluar',
                            'jumlah'       => $jumlahDasar,
                            'stok_sebelum' => $stokSebelum,
                            'stok_sesudah' => $stokSesudah,
                            'referensi_id' => $order->id,
                            'keterangan'   => 'Approve Order #' . $order->nomor_order,
                            'created_by'   => $request->user()?->id,
                            'created_at'   => now(),
                        ]);
                    }
                }
            }

            $order->details()->delete();
            $order->details()->createMany($preparedDetails);

            return $order->load(['sales', 'outlet', 'gudang', 'details.produk']);
        });

        return (new OrderResource($order))
            ->additional(['message' => 'Sales order berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        DB::transaction(function () use ($id) {
            $order = Order::findOrFail($id);
            $order->details()->delete();
            $order->delete();
        });

        return response()->json(['message' => 'Sales order berhasil dihapus']);
    }
}
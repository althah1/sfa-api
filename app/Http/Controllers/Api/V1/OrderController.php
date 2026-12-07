<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\ProdukGudang;
use App\Models\RiwayatMutasiStok;
use App\Models\RiwayatStatusInvoice;
use App\Traits\HasQueryFilters;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OrderController extends Controller
{
    use HasQueryFilters;

    public function index(Request $request)
    {
        $relations = ['sales', 'outlet', 'gudang', 'details.produk'];
        if (method_exists(Order::class, 'invoice')) {
            $relations[] = 'invoice';
        }

        $query = Order::with($relations);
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
            }

            $order->details()->createMany($preparedDetails);

            if (in_array(strtolower($data['status_order']), ['approved', 'disetujui'], true)) {
                $order->load('details');
                $this->deductStockForOrder($order, $request->user()?->id, 'Order #' . $order->nomor_order);
                $this->createInvoiceForApprovedOrder($order, $request->user()?->id);
            }

            return $this->loadOrderRelations($order);
        });

        return (new OrderResource($order))
            ->additional(['message' => 'Sales order berhasil dibuat'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): OrderResource
    {
        $order = Order::findOrFail($id);
        return new OrderResource($this->loadOrderRelations($order));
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
            }

            $order->details()->delete();
            $order->details()->createMany($preparedDetails);

            $statusBaru = strtolower((string) $order->status_order);
            $baruDisetujui = !in_array($statusLama, ['approved', 'disetujui'], true)
                && in_array($statusBaru, ['approved', 'disetujui'], true);

            if ($baruDisetujui) {
                $order->load('details');
                $this->deductStockForOrder($order, $request->user()?->id, 'Approve Order #' . $order->nomor_order);
                $this->createInvoiceForApprovedOrder($order, $request->user()?->id);
            }

            return $this->loadOrderRelations($order);
        });

        return (new OrderResource($order))
            ->additional(['message' => 'Sales order berhasil diperbarui']);
    }

    public function approve(Request $request, int $id): OrderResource
    {
        $role = strtolower((string) $request->user()?->role);
        abort_unless(in_array($role, ['admin', 'supervisor'], true), 403, 'Hanya Supervisor atau Admin yang dapat menyetujui order.');

        $order = DB::transaction(function () use ($request, $id) {
            $order = Order::with('details')->lockForUpdate()->findOrFail($id);
            $statusLama = strtolower((string) $order->status_order);

            abort_if(
                in_array($statusLama, ['rejected', 'cancelled', 'batal', 'dibatalkan'], true),
                422,
                'Order yang sudah ditolak atau dibatalkan tidak dapat disetujui.'
            );

            if (!in_array($statusLama, ['approved', 'disetujui', 'processing', 'shipped', 'completed'], true)) {
                $updates = ['status_order' => 'approved'];
                if (Schema::hasColumn('orders', 'approved_by')) {
                    $updates['approved_by'] = $request->user()?->id;
                }
                if (Schema::hasColumn('orders', 'approved_at')) {
                    $updates['approved_at'] = now();
                }
                $order->forceFill($updates)->save();

                $this->deductStockForOrder($order, $request->user()?->id, 'Approve Order #' . $order->nomor_order);
            }

            $this->createInvoiceForApprovedOrder($order, $request->user()?->id);

            return $this->loadOrderRelations($order);
        });

        return (new OrderResource($order))
            ->additional(['message' => 'Order disetujui — Invoice otomatis diterbitkan.']);
    }

    public function reject(Request $request, int $id): OrderResource
    {
        $role = strtolower((string) $request->user()?->role);
        abort_unless(in_array($role, ['admin', 'supervisor'], true), 403, 'Hanya Supervisor atau Admin yang dapat menolak order.');

        $alasan = trim((string) ($request->input('alasan_penolakan') ?? $request->input('alasan_tolak') ?? $request->input('catatan') ?? ''));
        if (mb_strlen($alasan) < 5) {
            abort(422, 'Alasan penolakan minimal 5 karakter.');
        }

        $order = DB::transaction(function () use ($id, $alasan) {
            $order = Order::lockForUpdate()->findOrFail($id);
            $statusLama = strtolower((string) $order->status_order);

            abort_unless(
                in_array($statusLama, ['pending', 'submitted', 'diajukan'], true),
                422,
                'Hanya order dengan status Diajukan yang dapat ditolak.'
            );

            $updates = ['status_order' => 'rejected'];
            if (Schema::hasColumn('orders', 'alasan_penolakan')) {
                $updates['alasan_penolakan'] = $alasan;
            }
            $order->forceFill($updates)->save();

            return $this->loadOrderRelations($order);
        });

        return (new OrderResource($order))
            ->additional(['message' => 'Order berhasil ditolak.']);
    }

    public function updateStatus(Request $request, int $id): OrderResource
    {
        $role = strtolower((string) $request->user()?->role);
        abort_unless(in_array($role, ['admin', 'supervisor'], true), 403, 'Hanya Supervisor atau Admin yang dapat mengubah status order.');

        $validated = $request->validate([
            'status_order' => ['required', 'string', 'in:processing,shipped,completed'],
        ]);

        $order = DB::transaction(function () use ($id, $validated) {
            $order = Order::lockForUpdate()->findOrFail($id);
            $order->forceFill(['status_order' => $validated['status_order']])->save();

            return $this->loadOrderRelations($order);
        });

        return (new OrderResource($order))
            ->additional(['message' => 'Status order berhasil diperbarui.']);
    }

    public function cancel(Request $request, int $id): OrderResource
    {
        $role = strtolower((string) $request->user()?->role);
        abort_unless(in_array($role, ['admin', 'supervisor'], true), 403, 'Hanya Supervisor atau Admin yang dapat membatalkan order.');

        $order = DB::transaction(function () use ($request, $id) {
            $order = Order::with('details')->lockForUpdate()->findOrFail($id);
            $statusLama = strtolower((string) $order->status_order);

            abort_unless(
                in_array($statusLama, ['pending', 'submitted', 'diajukan', 'approved', 'disetujui'], true),
                422,
                'Order hanya dapat dibatalkan saat status Diajukan atau Disetujui.'
            );

            // Kembalikan stok gudang bila order sebelumnya sudah disetujui
            if (in_array($statusLama, ['approved', 'disetujui'], true)) {
                foreach ($order->details as $item) {
                    $jumlahDasar = (float) ($item->jumlah_dasar ?? ((float) $item->kuantitas * (float) ($item->rasio_konversi ?? 1)));
                    $stokGudang = ProdukGudang::where('produk_id', $item->produk_id)
                        ->where('gudang_id', $order->gudang_id)
                        ->lockForUpdate()
                        ->first();

                    if ($stokGudang) {
                        $stokSebelum = (float) $stokGudang->stok;
                        $stokSesudah = $stokSebelum + $jumlahDasar;
                        $stokGudang->update(['stok' => $stokSesudah]);

                        RiwayatMutasiStok::create([
                            'produk_id'    => $item->produk_id,
                            'gudang_id'    => $order->gudang_id,
                            'tipe_mutasi'  => 'masuk',
                            'jumlah'       => $jumlahDasar,
                            'stok_sebelum' => $stokSebelum,
                            'stok_sesudah' => $stokSesudah,
                            'referensi_id' => $order->id,
                            'keterangan'   => 'Batal Order #' . $order->nomor_order,
                            'created_by'   => $request->user()?->id,
                            'created_at'   => now(),
                        ]);
                    }
                }
            }

            $order->forceFill(['status_order' => 'cancelled'])->save();

            // Tandai invoice terkait ikut dibatalkan jika belum ada pembayaran
            $invoice = Invoice::where('order_id', $order->id)->first();
            if ($invoice && (float) $invoice->pembayaran()->sum('jumlah_bayar') <= 0) {
                $invoice->forceFill(['status_dokumen' => 'cancelled'])->save();
            }

            return $this->loadOrderRelations($order);
        });

        return (new OrderResource($order))
            ->additional(['message' => 'Order berhasil dibatalkan.']);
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

    /* ------------------------------------------------------------------ */
    /*  Helper                                                             */
    /* ------------------------------------------------------------------ */

    private function loadOrderRelations(Order $order): Order
    {
        $relations = ['sales', 'outlet', 'gudang', 'details.produk'];
        if (method_exists(Order::class, 'invoice')) {
            $relations[] = 'invoice';
        }
        return $order->load($relations);
    }

    private function deductStockForOrder(Order $order, ?int $userId, string $keterangan): void
    {
        foreach ($order->details as $item) {
            $jumlahDasar = (float) ($item->jumlah_dasar ?? ((float) $item->kuantitas * (float) ($item->rasio_konversi ?? 1)));
            $stokGudang = ProdukGudang::where('produk_id', $item->produk_id)
                ->where('gudang_id', $order->gudang_id)
                ->lockForUpdate()
                ->first();

            if ($stokGudang) {
                $stokSebelum = (float) $stokGudang->stok;
                $stokSesudah = max(0, $stokSebelum - $jumlahDasar);
                $stokGudang->update(['stok' => $stokSesudah]);

                RiwayatMutasiStok::create([
                    'produk_id'    => $item->produk_id,
                    'gudang_id'    => $order->gudang_id,
                    'tipe_mutasi'  => 'keluar',
                    'jumlah'       => $jumlahDasar,
                    'stok_sebelum' => $stokSebelum,
                    'stok_sesudah' => $stokSesudah,
                    'referensi_id' => $order->id,
                    'keterangan'   => $keterangan,
                    'created_by'   => $userId,
                    'created_at'   => now(),
                ]);
            }
        }
    }

    private function createInvoiceForApprovedOrder(Order $order, ?int $userId): Invoice
    {
        $existing = Invoice::where('order_id', $order->id)->first();
        if ($existing) {
            return $existing;
        }

        $todayStr = now()->format('Ymd');
        $prefix = "INV-{$todayStr}-";
        $seq = Invoice::where('nomor_invoice', 'like', "{$prefix}%")->count() + 1;
        $nomorInvoice = $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
        while (Invoice::where('nomor_invoice', $nomorInvoice)->exists()) {
            $seq++;
            $nomorInvoice = $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
        }

        $metode = strtolower((string) ($order->metode_pembayaran ?? 'tunai'));
        $jatuhTempo = $metode === 'termin'
            ? now()->addDays(14)->toDateString()
            : now()->toDateString();

        $grandTotal = (float) ($order->grand_total ?? 0);

        $invoiceData = [
            'nomor_invoice'     => $nomorInvoice,
            'order_id'          => $order->id,
            'user_id'           => $userId ?? $order->user_id ?? null,
            'sales_id'          => $order->sales_id,
            'outlet_id'         => $order->outlet_id,
            'metode_pembayaran' => $order->metode_pembayaran ?? 'tunai',
            'tanggal_invoice'   => now()->toDateString(),
            'jatuh_tempo'       => $jatuhTempo,
            'grand_total'       => $grandTotal,
            'sisa_tagihan'      => $grandTotal,
            'status_dokumen'    => 'terbit',
            'status_pembayaran' => 'unpaid',
            'tanggal_terbit'    => now(),
            'diterbitkan_oleh'  => $userId,
        ];

        if (Schema::hasColumn('invoices', 'perusahaan_id')) {
            $invoiceData['perusahaan_id'] = $order->perusahaan_id ?? DB::table('perusahaan')->value('id') ?? 1;
        }

        $invoice = Invoice::create($invoiceData);

        $invDetails = [];
        foreach ($order->details as $d) {
            $qty = (float) $d->kuantitas;
            $harga = (float) $d->harga_satuan;
            $diskon = (float) ($d->diskon ?? 0);
            $subtotal = (float) ($d->total_item ?? $d->subtotal ?? max(0, ($qty * $harga) - $diskon));

            $invDetails[] = [
                'produk_id'    => $d->produk_id,
                'kuantitas'    => $qty,
                'harga_satuan' => $harga,
                'diskon'       => $diskon,
                'subtotal'     => $subtotal,
            ];
        }

        if (!empty($invDetails)) {
            $invoice->details()->createMany($invDetails);
        }

        if (!empty($order->bank_id)) {
            $invoice->banks()->create([
                'bank_id' => $order->bank_id,
            ]);
        }

        RiwayatStatusInvoice::create([
            'invoice_id'      => $invoice->id,
            'user_id'         => $userId,
            'status_lama'     => null,
            'status_baru'     => 'terbit',
            'waktu_perubahan' => now(),
            'keterangan'      => 'Invoice otomatis diterbitkan dari persetujuan Order #' . $order->nomor_order,
        ]);

        return $invoice;
    }
}
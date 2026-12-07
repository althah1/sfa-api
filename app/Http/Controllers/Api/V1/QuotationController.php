<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\QuotationRequest;
use App\Http\Resources\OrderResource;
use App\Http\Resources\QuotationResource;
use App\Models\Order;
use App\Models\Quotation;
use App\Traits\HasQueryFilters;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class QuotationController extends Controller
{
    use HasQueryFilters;

    public function index(Request $request)
    {
        $query = Quotation::with(['sales', 'outlet', 'details.produk']);
        $this->scopeForSalesUser($query, $request);

        $result = $this->applyQueryFilters(
            query: $query,
            request: $request,
            searchableColumns: ['nomor_quotation', 'outlet.nama_outlet', 'sales.nama'],
            filterableColumns: [
                'status'    => 'status',
                'sales_id'  => 'sales_id',
                'outlet_id' => 'outlet_id',
            ],
            dateColumn: 'tanggal_quotation'
        );

        return QuotationResource::collection($result);
    }

    public function store(QuotationRequest $request): JsonResponse
    {
        $quotation = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $details = $data['details'];
            unset($data['details']);

            $grandTotal = 0;
            $preparedDetails = [];

            foreach ($details as $item) {
                $qty = (float) $item['kuantitas'];
                $harga = (float) $item['harga_satuan'];
                $diskon = (float) ($item['diskon'] ?? 0);
                $subtotal = max(0, ($qty * $harga) - $diskon);
                $grandTotal += $subtotal;

                $preparedDetails[] = [
                    'produk_id'      => $item['produk_id'],
                    'satuan_id'      => $item['satuan_id'] ?? null,
                    'satuan'         => $item['satuan'] ?? null,
                    'rasio_konversi' => $item['rasio_konversi'] ?? 1,
                    'kuantitas'      => $qty,
                    'harga_satuan'   => $harga,
                    'diskon'         => $diskon,
                    'subtotal'       => $subtotal,
                ];
            }

            $data['grand_total'] = $grandTotal;
            $data['status'] = $data['status'] ?? 'draft';

            $quotation = Quotation::create($data);
            $quotation->details()->createMany($preparedDetails);

            return $quotation->load(['sales', 'outlet', 'details.produk']);
        });

        return (new QuotationResource($quotation))
            ->additional(['message' => 'Quotation berhasil dibuat'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): QuotationResource
    {
        $quotation = Quotation::with(['sales', 'outlet', 'details.produk'])->findOrFail($id);
        return new QuotationResource($quotation);
    }

    public function update(QuotationRequest $request, int $id): QuotationResource
    {
        $quotation = DB::transaction(function () use ($request, $id) {
            $quotation = Quotation::findOrFail($id);
            $data = $request->validated();
            $details = $data['details'];
            unset($data['details']);

            $grandTotal = 0;
            $preparedDetails = [];

            foreach ($details as $item) {
                $qty = (float) $item['kuantitas'];
                $harga = (float) $item['harga_satuan'];
                $diskon = (float) ($item['diskon'] ?? 0);
                $subtotal = max(0, ($qty * $harga) - $diskon);
                $grandTotal += $subtotal;

                $preparedDetails[] = [
                    'produk_id'      => $item['produk_id'],
                    'satuan_id'      => $item['satuan_id'] ?? null,
                    'satuan'         => $item['satuan'] ?? null,
                    'rasio_konversi' => $item['rasio_konversi'] ?? 1,
                    'kuantitas'      => $qty,
                    'harga_satuan'   => $harga,
                    'diskon'         => $diskon,
                    'subtotal'       => $subtotal,
                ];
            }

            $data['grand_total'] = $grandTotal;
            $quotation->update($data);

            $quotation->details()->delete();
            $quotation->details()->createMany($preparedDetails);

            return $quotation->load(['sales', 'outlet', 'details.produk']);
        });

        return (new QuotationResource($quotation))
            ->additional(['message' => 'Quotation berhasil diperbarui']);
    }

    public function decideApproval(Request $request, int $id): QuotationResource
    {
        $role = strtolower((string) $request->user()?->role);
        abort_unless(in_array($role, ['admin', 'supervisor'], true), 403, 'Hanya Supervisor atau Admin yang dapat menyetujui/menolak quotation.');

        $validated = $request->validate([
            'status'            => ['required', 'string', 'in:approved,rejected'],
            'catatan_penolakan' => ['nullable', 'string', 'required_if:status,rejected', 'min:5'],
        ]);

        $quotation = DB::transaction(function () use ($request, $id, $validated) {
            $quotation = Quotation::lockForUpdate()->findOrFail($id);

            $updates = [
                'status' => $validated['status'],
            ];

            if ($validated['status'] === 'approved') {
                if (Schema::hasColumn('quotations', 'approved_by')) {
                    $updates['approved_by'] = $request->user()?->id;
                }
                if (Schema::hasColumn('quotations', 'approved_at')) {
                    $updates['approved_at'] = now();
                }
                if (Schema::hasColumn('quotations', 'catatan_penolakan')) {
                    $updates['catatan_penolakan'] = null;
                }
            } else {
                if (Schema::hasColumn('quotations', 'catatan_penolakan')) {
                    $updates['catatan_penolakan'] = trim((string) ($validated['catatan_penolakan'] ?? ''));
                }
            }

            $quotation->forceFill($updates)->save();

            return $quotation->load(['sales', 'outlet', 'details.produk']);
        });

        $msg = $validated['status'] === 'approved'
            ? 'Quotation berhasil disetujui oleh Supervisor.'
            : 'Quotation berhasil ditolak.';

        return (new QuotationResource($quotation))
            ->additional(['message' => $msg]);
    }

    public function updateStatus(Request $request, int $id): QuotationResource
    {
        $validated = $request->validate([
            'status'            => ['required', 'string', 'in:pending_approval,approved,sent,accepted,rejected'],
            'catatan_penolakan' => ['nullable', 'string'],
        ]);

        $quotation = DB::transaction(function () use ($id, $validated) {
            $quotation = Quotation::lockForUpdate()->findOrFail($id);

            $updates = [
                'status' => $validated['status'],
            ];

            if ($validated['status'] === 'rejected' && !empty($validated['catatan_penolakan'])) {
                if (Schema::hasColumn('quotations', 'catatan_penolakan')) {
                    $updates['catatan_penolakan'] = trim((string) $validated['catatan_penolakan']);
                }
            }

            $quotation->forceFill($updates)->save();

            return $quotation->load(['sales', 'outlet', 'details.produk']);
        });

        $messages = [
            'pending_approval' => 'Quotation berhasil diajukan ke Supervisor.',
            'approved'         => 'Quotation berhasil disetujui.',
            'sent'             => 'Quotation berhasil dikirim ke pelanggan.',
            'accepted'         => 'Quotation ditandai disetujui oleh outlet.',
            'rejected'         => 'Quotation ditandai ditolak.',
        ];

        return (new QuotationResource($quotation))
            ->additional(['message' => $messages[$validated['status']] ?? 'Status quotation diperbarui.']);
    }

    public function convertOrder(Request $request, int $id): JsonResponse
    {
        $result = DB::transaction(function () use ($request, $id) {
            $quotation = Quotation::with('details')->lockForUpdate()->findOrFail($id);

            abort_if(empty($quotation->outlet_id), 422, 'Quotation prospek belum memiliki outlet terdaftar untuk dikonversi menjadi order.');
            abort_if(strtolower((string) $quotation->status) === 'converted', 422, 'Quotation ini sudah pernah dikonversi menjadi order.');

            $existingOrder = Order::where('quotation_id', $quotation->id)->first();
            if ($existingOrder) {
                $quotation->forceFill(['status' => 'converted'])->save();
                return ['quotation' => $quotation->load(['sales', 'outlet', 'details.produk']), 'order' => $existingOrder];
            }

            $todayStr = now()->format('Ymd');
            $kodeSales = $quotation->sales_id ? 'SAL-' . str_pad((string) $quotation->sales_id, 3, '0', STR_PAD_LEFT) : 'SFA';
            $prefix = "ORD-{$todayStr}-{$kodeSales}-";
            $seq = Order::where('nomor_order', 'like', "{$prefix}%")->count() + 1;
            $nomorOrder = $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
            while (Order::where('nomor_order', $nomorOrder)->exists()) {
                $seq++;
                $nomorOrder = $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
            }

            $gudangId = $request->user()?->gudang_id
                ?? DB::table('gudang')->value('id')
                ?? 1;

            $persenPpn = 11.0;
            $subtotalOrder = 0.0;
            foreach ($quotation->details as $item) {
                $qty = (float) $item->kuantitas;
                $harga = (float) $item->harga_satuan;
                $diskon = (float) ($item->diskon ?? 0);
                $subtotalOrder += max(0, ($qty * $harga) - $diskon);
            }

            $totalDpp = $subtotalOrder;
            $nominalPpn = round($totalDpp * ($persenPpn / 100), 2);
            $grandTotal = $totalDpp + $nominalPpn;

            $order = Order::create([
                'quotation_id'      => $quotation->id,
                'nomor_order'       => $nomorOrder,
                'sales_id'          => $quotation->sales_id,
                'outlet_id'         => $quotation->outlet_id,
                'gudang_id'         => $gudangId,
                'metode_pembayaran' => $quotation->metode_pembayaran ?? 'tunai',
                'bank_id'           => $quotation->bank_id,
                'tanggal_order'     => now()->toDateString(),
                'subtotal'          => $subtotalOrder,
                'diskon_tambahan'   => 0,
                'total_dpp'         => $totalDpp,
                'persentase_ppn'    => $persenPpn,
                'nominal_ppn'       => $nominalPpn,
                'grand_total'       => $grandTotal,
                'status_order'      => 'submitted',
                'catatan_pesanan'   => 'Konversi dari Quotation #' . $quotation->nomor_quotation,
            ]);

            $preparedDetails = [];
            foreach ($quotation->details as $item) {
                $qty = (float) $item->kuantitas;
                $rasio = (float) ($item->rasio_konversi ?? 1);
                $jumlahDasar = $qty * $rasio;
                $harga = (float) $item->harga_satuan;
                $diskon = (float) ($item->diskon ?? 0);
                $subItem = max(0, ($qty * $harga) - $diskon);
                $ppnItem = round($subItem * ($persenPpn / 100), 2);

                $preparedDetails[] = [
                    'produk_id'      => $item->produk_id,
                    'kuantitas'      => $qty,
                    'satuan_id'      => $item->satuan_id,
                    'satuan'         => $item->satuan,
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

            $quotation->forceFill(['status' => 'converted'])->save();

            return [
                'quotation' => $quotation->load(['sales', 'outlet', 'details.produk']),
                'order'     => $order->load(['sales', 'outlet', 'gudang', 'details.produk']),
            ];
        });

        return response()->json([
            'message' => 'Quotation berhasil dikonversi menjadi Order #' . $result['order']->nomor_order,
            'data'    => new QuotationResource($result['quotation']),
            'order'   => new OrderResource($result['order']),
        ], 201);
    }

    public function destroy(int $id): JsonResponse
    {
        DB::transaction(function () use ($id) {
            $quotation = Quotation::findOrFail($id);
            $quotation->details()->delete();
            $quotation->delete();
        });

        return response()->json(['message' => 'Quotation berhasil dihapus']);
    }
}
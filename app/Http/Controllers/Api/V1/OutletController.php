<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\OutletRequest;
use App\Http\Resources\OutletResource;
use App\Models\Outlet;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OutletController extends Controller
{
    private function baseQuery()
    {
        return Outlet::with(['sales', 'areaKerja'])
            ->select('outlet.*')
            ->selectSub(DB::table('quotations')->selectRaw('COUNT(*)')->whereColumn('quotations.outlet_id', 'outlet.id'), 'quotation_count')
            ->selectSub(DB::table('orders')->selectRaw('COUNT(*)')->whereColumn('orders.outlet_id', 'outlet.id'), 'order_count')
            ->selectSub(DB::table('invoices')->selectRaw('COUNT(*)')->whereColumn('invoices.outlet_id', 'outlet.id'), 'invoice_count')
            ->selectSub(DB::table('tugas')->selectRaw('COUNT(*)')->whereColumn('tugas.outlet_id', 'outlet.id'), 'tugas_count')
            ->selectSub(DB::table('rute_kunjungan')->selectRaw('COUNT(*)')->whereColumn('rute_kunjungan.outlet_id', 'outlet.id'), 'rute_count')
            ->selectSub(DB::table('audit_survey')->selectRaw('COUNT(*)')->whereColumn('audit_survey.outlet_id', 'outlet.id'), 'audit_count');
    }

    public function index(Request $request)
    {
        $query = $this->baseQuery()->orderByDesc('outlet.id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('kode_outlet', 'like', "%{$search}%")
                  ->orWhere('nama_outlet', 'like', "%{$search}%")
                  ->orWhere('nama_pemilik', 'like', "%{$search}%")
                  ->orWhere('kategori_outlet', 'like', "%{$search}%")
                  ->orWhere('alamat', 'like', "%{$search}%")
                  ->orWhere('kontak', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            if ($status !== 'all') {
                $query->where('status', $status);
            }
        }

        if ($areaId = $request->query('area_kerja_id') ?? $request->query('area_id')) {
            if ($areaId !== 'all') {
                $query->where('area_kerja_id', $areaId);
            }
        }

        if ($salesId = $request->query('sales_id') ?? $request->query('penanggung_jawab_sales_id')) {
            if ($salesId !== 'all') {
                $query->where('penanggung_jawab_sales_id', $salesId);
            }
        }

        if ($request->boolean('all')) {
            return OutletResource::collection($query->get());
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 100);
        return OutletResource::collection($query->paginate($perPage));
    }

    public function store(OutletRequest $request): JsonResponse
    {
        $outlet = Outlet::create($request->validated());

        return (new OutletResource($this->baseQuery()->findOrFail($outlet->id)))
            ->additional(['message' => 'Data outlet berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): OutletResource
    {
        return new OutletResource($this->baseQuery()->findOrFail($id));
    }

    public function update(OutletRequest $request, int $id): OutletResource
    {
        $outlet = Outlet::findOrFail($id);
        $outlet->update($request->validated());

        return (new OutletResource($this->baseQuery()->findOrFail($id)))
            ->additional(['message' => 'Data outlet berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        $outlet = $this->baseQuery()->findOrFail($id);
        $totalUsed = (int) ($outlet->quotation_count ?? 0)
            + (int) ($outlet->order_count ?? 0)
            + (int) ($outlet->invoice_count ?? 0)
            + (int) ($outlet->tugas_count ?? 0)
            + (int) ($outlet->rute_count ?? 0)
            + (int) ($outlet->audit_count ?? 0);

        if ($totalUsed > 0) {
            return response()->json([
                'message' => 'Outlet tidak dapat dihapus karena sudah memiliki riwayat Order, Invoice, Rute, atau Kunjungan. Silakan nonaktifkan statusnya.',
            ], 422);
        }

        try {
            $outlet->delete();
            return response()->json(['message' => 'Data outlet berhasil dihapus']);
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000') {
                return response()->json([
                    'message' => 'Outlet tidak dapat dihapus karena sudah memiliki riwayat Order, Invoice, atau Kunjungan. Silakan nonaktifkan statusnya.',
                ], 422);
            }
            throw $e;
        }
    }
}
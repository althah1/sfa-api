<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SalesRequest;
use App\Http\Resources\SalesResource;
use App\Models\Sales;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesController extends Controller
{
    private function baseQuery()
    {
        return Sales::with(['supervisor', 'areaKerja'])
            ->select('sales.*')
            ->selectSub(DB::table('outlet')->selectRaw('COUNT(*)')->whereColumn('outlet.penanggung_jawab_sales_id', 'sales.id'), 'outlet_count')
            ->selectSub(DB::table('prospek')->selectRaw('COUNT(*)')->whereColumn('prospek.penanggung_jawab_sales_id', 'sales.id'), 'prospek_count')
            ->selectSub(DB::table('tugas')->selectRaw('COUNT(*)')->whereColumn('tugas.sales_id', 'sales.id'), 'tugas_count')
            ->selectSub(DB::table('rute_kunjungan')->selectRaw('COUNT(*)')->whereColumn('rute_kunjungan.sales_id', 'sales.id'), 'rute_count')
            ->selectSub(DB::table('quotations')->selectRaw('COUNT(*)')->whereColumn('quotations.sales_id', 'sales.id'), 'quotation_count')
            ->selectSub(DB::table('orders')->selectRaw('COUNT(*)')->whereColumn('orders.sales_id', 'sales.id'), 'order_count')
            ->selectSub(DB::table('invoices')->selectRaw('COUNT(*)')->whereColumn('invoices.sales_id', 'sales.id'), 'invoice_count')
            ->selectSub(DB::table('audit_survey')->selectRaw('COUNT(*)')->whereColumn('audit_survey.sales_id', 'sales.id'), 'audit_count');
    }

    public function index(Request $request)
    {
        $query = $this->baseQuery()->orderByDesc('sales.id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('nik', 'like', "%{$search}%")
                  ->orWhere('nama', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('kontak', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            if ($status !== 'all') {
                $query->where('status', $status);
            }
        }

        if ($supervisorId = $request->query('supervisor_id')) {
            if ($supervisorId !== 'all') {
                $query->where('supervisor_id', $supervisorId);
            }
        }

        if ($areaId = $request->query('area_kerja_id') ?? $request->query('area_id')) {
            if ($areaId !== 'all') {
                $query->where('area_kerja_id', $areaId);
            }
        }

        if ($request->boolean('all')) {
            return SalesResource::collection($query->get());
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 100);
        return SalesResource::collection($query->paginate($perPage));
    }

    public function store(SalesRequest $request): JsonResponse
    {
        $sales = Sales::create($request->validated());

        return (new SalesResource($this->baseQuery()->findOrFail($sales->id)))
            ->additional(['message' => 'Data sales berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): SalesResource
    {
        return new SalesResource($this->baseQuery()->findOrFail($id));
    }

    public function update(SalesRequest $request, int $id): SalesResource
    {
        $sales = Sales::findOrFail($id);
        $sales->update($request->validated());

        return (new SalesResource($this->baseQuery()->findOrFail($id)))
            ->additional(['message' => 'Data sales berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        $sales = $this->baseQuery()->findOrFail($id);
        $totalUsed = (int) ($sales->outlet_count ?? 0)
            + (int) ($sales->prospek_count ?? 0)
            + (int) ($sales->tugas_count ?? 0)
            + (int) ($sales->rute_count ?? 0)
            + (int) ($sales->quotation_count ?? 0)
            + (int) ($sales->order_count ?? 0)
            + (int) ($sales->invoice_count ?? 0)
            + (int) ($sales->audit_count ?? 0);

        if ($totalUsed > 0) {
            return response()->json([
                'message' => 'Sales tidak dapat dihapus karena masih membawahi outlet/prospek atau memiliki riwayat transaksi. Ubah statusnya menjadi Nonaktif.',
            ], 422);
        }

        try {
            $sales->delete();

            return response()->json([
                'message' => 'Data sales berhasil dihapus.',
            ]);
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000' || ($e->errorInfo[1] ?? null) === 1451) {
                return response()->json([
                    'message' => 'Sales tidak dapat dihapus karena sudah memiliki riwayat transaksi/audit. Ubah statusnya menjadi Nonaktif.',
                ], 422);
            }

            throw $e;
        }
    }
}
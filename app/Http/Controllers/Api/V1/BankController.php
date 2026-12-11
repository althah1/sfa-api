<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\BankRequest;
use App\Http\Resources\BankResource;
use App\Models\Bank;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BankController extends Controller
{
    private function baseQuery()
    {
        $query = Bank::query()->select('bank.*');

        if (Schema::hasTable('quotations') && Schema::hasColumn('quotations', 'bank_id')) {
            $query->selectSub(
                DB::table('quotations')->selectRaw('COUNT(*)')->whereColumn('quotations.bank_id', 'bank.id'),
                'quotations_count'
            );
        }

        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'bank_id')) {
            $query->selectSub(
                DB::table('orders')->selectRaw('COUNT(*)')->whereColumn('orders.bank_id', 'bank.id'),
                'orders_count'
            );
        }

        if (Schema::hasTable('invoice_bank') && Schema::hasColumn('invoice_bank', 'bank_id')) {
            $query->selectSub(
                DB::table('invoice_bank')->selectRaw('COUNT(*)')->whereColumn('invoice_bank.bank_id', 'bank.id'),
                'invoices_count'
            );
        } elseif (Schema::hasTable('invoices') && Schema::hasColumn('invoices', 'bank_id')) {
            $query->selectSub(
                DB::table('invoices')->selectRaw('COUNT(*)')->whereColumn('invoices.bank_id', 'bank.id'),
                'invoices_count'
            );
        }

        if (Schema::hasTable('supplier') && Schema::hasColumn('supplier', 'bank_id')) {
            $query->selectSub(
                DB::table('supplier')->selectRaw('COUNT(*)')->whereColumn('supplier.bank_id', 'bank.id'),
                'suppliers_count'
            );
        }

        return $query;
    }

    public function index(Request $request)
    {
        $query = $this->baseQuery()->orderByDesc('bank.id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_bank', 'like', "%{$search}%")
                  ->orWhere('no_rekening', 'like', "%{$search}%")
                  ->orWhere('atas_nama_rekening', 'like', "%{$search}%")
                  ->orWhere('kategori', 'like', "%{$search}%");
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
            return BankResource::collection($query->get());
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 100);

        return BankResource::collection($query->paginate($perPage));
    }

    public function store(BankRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['is_active'] = $data['is_active'] ?? true;
        $data['created_at'] = now();
        $bank = Bank::create($data);

        return (new BankResource($this->baseQuery()->findOrFail($bank->id)))
            ->additional(['message' => 'Data bank berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): BankResource
    {
        return new BankResource($this->baseQuery()->findOrFail($id));
    }

    public function update(BankRequest $request, int $id): BankResource
    {
        $bank = Bank::findOrFail($id);
        $bank->update($request->validated());

        return (new BankResource($this->baseQuery()->findOrFail($id)))
            ->additional(['message' => 'Data bank berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        $bank = $this->baseQuery()->findOrFail($id);
        $totalUsed = (int) ($bank->quotations_count ?? 0)
            + (int) ($bank->orders_count ?? 0)
            + (int) ($bank->invoices_count ?? 0)
            + (int) ($bank->suppliers_count ?? 0);

        if ($totalUsed > 0) {
            return response()->json([
                'message' => 'Rekening bank tidak dapat dihapus karena sudah terikat data transaksi atau supplier. Silakan nonaktifkan statusnya.',
            ], 422);
        }

        try {
            $bank->delete();

            return response()->json(['message' => 'Data bank berhasil dihapus']);
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000') {
                return response()->json([
                    'message' => 'Rekening bank tidak dapat dihapus karena sudah terikat data Supplier, Order, atau Invoice. Silakan nonaktifkan statusnya.',
                ], 422);
            }

            throw $e;
        }
    }
}
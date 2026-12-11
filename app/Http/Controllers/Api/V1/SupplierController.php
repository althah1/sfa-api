<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SupplierRequest;
use App\Http\Resources\SupplierResource;
use App\Models\Supplier;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupplierController extends Controller
{
    private function baseQuery()
    {
        return Supplier::with(['supervisor', 'bank', 'produkItems.produk'])
            ->select('supplier.*')
            ->selectSub(
                DB::table('supplier_produk')->selectRaw('COUNT(*)')->whereColumn('supplier_produk.supplier_id', 'supplier.id'),
                'produk_count'
            );
    }

    public function index(Request $request)
    {
        $query = $this->baseQuery()->orderByDesc('supplier.id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('kode_supplier', 'like', "%{$search}%")
                  ->orWhere('nama', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('kontak', 'like', "%{$search}%")
                  ->orWhereHas('supervisor', fn ($s) => $s->where('nama', 'like', "%{$search}%"));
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

        if ($request->boolean('all')) {
            return SupplierResource::collection($query->get());
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 100);
        return SupplierResource::collection($query->paginate($perPage));
    }

    public function store(SupplierRequest $request): JsonResponse
    {
        $supplier = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $produkIds = $data['produk_ids'] ?? [];
            unset($data['produk_ids']);

            $data['created_at'] = now();
            $supplier = Supplier::create($data);

            if (!empty($produkIds)) {
                $supplier->produkItems()->createMany(
                    array_map(fn ($produkId) => ['produk_id' => $produkId], $produkIds)
                );
            }

            return $supplier;
        });

        return (new SupplierResource($this->baseQuery()->findOrFail($supplier->id)))
            ->additional(['message' => 'Data supplier berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): SupplierResource
    {
        return new SupplierResource($this->baseQuery()->findOrFail($id));
    }

    public function update(SupplierRequest $request, int $id)
    {
        try {
            DB::transaction(function () use ($request, $id) {
                $supplier = Supplier::findOrFail($id);
                $data = $request->validated();
                $produkIds = $data['produk_ids'] ?? null;
                unset($data['produk_ids']);

                if (array_key_exists('supervisor_id', $data) && empty($data['supervisor_id'])) {
                    unset($data['supervisor_id']);
                }

                $supplier->update($data);

                if ($produkIds !== null) {
                    $supplier->produkItems()->delete();
                    if (!empty($produkIds)) {
                        $supplier->produkItems()->createMany(
                            array_map(fn ($produkId) => ['produk_id' => $produkId], $produkIds)
                        );
                    }
                }
            });

            return (new SupplierResource($this->baseQuery()->findOrFail($id)))
                ->additional(['message' => 'Data supplier berhasil diperbarui']);
        } catch (QueryException $e) {
            return response()->json([
                'message' => 'Gagal memperbarui data supplier. Pastikan Supervisor (PIC) dan minimal 1 produk dipasok sudah terisi.',
            ], 422);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        $supplier = $this->baseQuery()->findOrFail($id);
        if ((int) ($supplier->produk_count ?? 0) > 0) {
            return response()->json([
                'message' => 'Supplier tidak dapat dihapus karena masih terikat produk yang dipasok. Silakan gunakan tombol Nonaktifkan.',
            ], 422);
        }

        try {
            DB::transaction(function () use ($supplier) {
                $supplier->produkItems()->delete();
                $supplier->delete();
            });

            return response()->json(['message' => 'Data supplier berhasil dihapus']);
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000') {
                return response()->json([
                    'message' => 'Supplier tidak dapat dihapus karena sudah terikat data transaksi. Silakan gunakan tombol Nonaktifkan.',
                ], 422);
            }
            throw $e;
        }
    }
}
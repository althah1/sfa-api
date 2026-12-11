<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SupervisorRequest;
use App\Http\Resources\SupervisorResource;
use App\Models\Supervisor;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupervisorController extends Controller
{
    private function baseQuery()
    {
        return Supervisor::withCount('sales')
            ->select('supervisors.*')
            ->selectSub(
                DB::table('supplier')->selectRaw('COUNT(*)')->whereColumn('supplier.supervisor_id', 'supervisors.id'),
                'supplier_count'
            );
    }

    public function index(Request $request)
    {
        $query = $this->baseQuery()->orderByDesc('supervisors.id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('nik', 'like', "%{$search}%")
                  ->orWhere('nama', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('kontak', 'like', "%{$search}%")
                  ->orWhere('penanggung_jawab_area', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            if ($status !== 'all') {
                $query->where('status', $status);
            }
        }

        if ($request->boolean('all')) {
            return SupervisorResource::collection($query->get());
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 100);
        return SupervisorResource::collection($query->paginate($perPage));
    }

    public function store(SupervisorRequest $request): JsonResponse
    {
        $supervisor = Supervisor::create($request->validated());

        return (new SupervisorResource($this->baseQuery()->findOrFail($supervisor->id)))
            ->additional(['message' => 'Data supervisor berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): SupervisorResource
    {
        return new SupervisorResource($this->baseQuery()->findOrFail($id));
    }

    public function update(SupervisorRequest $request, int $id): SupervisorResource
    {
        $supervisor = Supervisor::findOrFail($id);
        $supervisor->update($request->validated());

        return (new SupervisorResource($this->baseQuery()->findOrFail($id)))
            ->additional(['message' => 'Data supervisor berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        $supervisor = $this->baseQuery()->findOrFail($id);
        $totalUsed = (int) ($supervisor->sales_count ?? 0)
            + (int) ($supervisor->supplier_count ?? 0);

        if ($totalUsed > 0) {
            return response()->json([
                'message' => 'Supervisor tidak dapat dihapus karena masih membawahi data Sales atau Supplier. Silakan nonaktifkan statusnya.',
            ], 422);
        }

        try {
            $supervisor->delete();
            return response()->json(['message' => 'Data supervisor berhasil dihapus']);
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000') {
                return response()->json([
                    'message' => 'Supervisor tidak dapat dihapus karena masih membawahi data Sales atau Supplier. Silakan nonaktifkan statusnya.',
                ], 422);
            }
            throw $e;
        }
    }
}
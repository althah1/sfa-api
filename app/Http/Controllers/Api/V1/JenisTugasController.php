<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\JenisTugasRequest;
use App\Http\Resources\JenisTugasResource;
use App\Models\JenisTugas;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JenisTugasController extends Controller
{
    private function baseQuery()
    {
        return JenisTugas::query()
            ->select('jenis_tugas.*')
            ->selectSub(
                DB::table('tugas')->selectRaw('COUNT(*)')->whereColumn('tugas.jenis_tugas_id', 'jenis_tugas.id'),
                'tugas_count'
            );
    }

    public function index(Request $request)
    {
        $query = $this->baseQuery()->orderByDesc('jenis_tugas.id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_tugas', 'like', "%{$search}%")
                  ->orWhere('tipe_aktivitas', 'like', "%{$search}%")
                  ->orWhere('deskripsi', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            if ($status !== 'all') {
                $query->where('status', $status);
            }
        }

        if ($request->boolean('all')) {
            return JenisTugasResource::collection($query->get());
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 100);
        return JenisTugasResource::collection($query->paginate($perPage));
    }

    public function store(JenisTugasRequest $request): JsonResponse
    {
        $jenis = JenisTugas::create($request->validated());

        return (new JenisTugasResource($this->baseQuery()->findOrFail($jenis->id)))
            ->additional(['message' => 'Jenis tugas berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): JenisTugasResource
    {
        return new JenisTugasResource($this->baseQuery()->findOrFail($id));
    }

    public function update(JenisTugasRequest $request, int $id): JenisTugasResource
    {
        $jenis = JenisTugas::findOrFail($id);
        $jenis->update($request->validated());

        return (new JenisTugasResource($this->baseQuery()->findOrFail($id)))
            ->additional(['message' => 'Jenis tugas berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        $jenis = $this->baseQuery()->findOrFail($id);
        if ((int) ($jenis->tugas_count ?? 0) > 0) {
            return response()->json([
                'message' => 'Jenis tugas tidak dapat dihapus karena sudah digunakan pada penugasan Sales. Silakan nonaktifkan statusnya.',
            ], 422);
        }

        try {
            $jenis->delete();
            return response()->json(['message' => 'Jenis tugas berhasil dihapus']);
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000') {
                return response()->json([
                    'message' => 'Jenis tugas tidak dapat dihapus karena sudah digunakan pada penugasan Sales. Silakan nonaktifkan statusnya.',
                ], 422);
            }
            throw $e;
        }
    }
}
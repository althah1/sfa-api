<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\KategoriProdukResource;
use App\Models\KategoriProduk;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KategoriProdukController extends Controller
{
    private function baseQuery()
    {
        return KategoriProduk::query()
            ->select('kategori_produk.*')
            ->selectSub(
                DB::table('produk')->selectRaw('COUNT(*)')->whereColumn('produk.kategori_id', 'kategori_produk.id'),
                'produk_count'
            );
    }

    private function generateKodeKategori(): string
    {
        $nextNumber = ((int) KategoriProduk::max('id')) + 1;
        do {
            $candidate = 'KAT-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
            $exists = KategoriProduk::where('kode_kategori', $candidate)->exists();
            $nextNumber++;
        } while ($exists);

        return $candidate;
    }

    private function normalizeStatus(array &$validated, Request $request): void
    {
        if (array_key_exists('status', $validated)) {
            $validated['is_active'] = in_array($validated['status'], ['active', 'aktif', true, 1, '1'], true);
            unset($validated['status']);
        } elseif ($request->has('is_active')) {
            $validated['is_active'] = $request->boolean('is_active');
        }
    }

    public function index(Request $request)
    {
        $query = $this->baseQuery()->orderByDesc('kategori_produk.id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('kode_kategori', 'like', "%{$search}%")
                  ->orWhere('nama_kategori', 'like', "%{$search}%")
                  ->orWhere('deskripsi', 'like', "%{$search}%");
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
            return KategoriProdukResource::collection($query->get());
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 100);
        return KategoriProdukResource::collection($query->paginate($perPage));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kode_kategori' => ['nullable', 'string', 'max:30', Rule::unique('kategori_produk', 'kode_kategori')],
            'nama_kategori' => ['required', 'string', 'max:50', Rule::unique('kategori_produk', 'nama_kategori')],
            'deskripsi'     => ['nullable', 'string', 'max:255'],
            'is_active'     => ['nullable', 'boolean'],
            'status'        => ['nullable', 'string', Rule::in(['active', 'inactive', 'aktif', 'nonaktif'])],
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.max'      => 'Nama kategori maksimal 50 karakter.',
            'nama_kategori.unique'   => 'Nama kategori sudah terdaftar.',
        ]);

        $this->normalizeStatus($validated, $request);
        $validated['is_active'] = $validated['is_active'] ?? true;
        $validated['kode_kategori'] = !empty($validated['kode_kategori'])
            ? trim($validated['kode_kategori'])
            : $this->generateKodeKategori();
        $validated['nama_kategori'] = trim($validated['nama_kategori']);

        $kategori = KategoriProduk::create($validated);

        return (new KategoriProdukResource($this->baseQuery()->findOrFail($kategori->id)))
            ->additional(['message' => 'Kategori produk berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): KategoriProdukResource
    {
        return new KategoriProdukResource($this->baseQuery()->findOrFail($id));
    }

    public function update(Request $request, int $id): KategoriProdukResource
    {
        $kategori = KategoriProduk::findOrFail($id);
        $isPatch = $request->isMethod('patch');

        $validated = $request->validate([
            'kode_kategori' => ['sometimes', 'nullable', 'string', 'max:30', Rule::unique('kategori_produk', 'kode_kategori')->ignore($id)],
            'nama_kategori' => [$isPatch ? 'sometimes' : 'required', 'string', 'max:50', Rule::unique('kategori_produk', 'nama_kategori')->ignore($id)],
            'deskripsi'     => ['nullable', 'string', 'max:255'],
            'is_active'     => ['nullable', 'boolean'],
            'status'        => ['nullable', 'string', Rule::in(['active', 'inactive', 'aktif', 'nonaktif'])],
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.max'      => 'Nama kategori maksimal 50 karakter.',
            'nama_kategori.unique'   => 'Nama kategori sudah terdaftar.',
        ]);

        $this->normalizeStatus($validated, $request);
        if (isset($validated['nama_kategori'])) {
            $validated['nama_kategori'] = trim($validated['nama_kategori']);
        }

        $kategori->update($validated);

        return (new KategoriProdukResource($this->baseQuery()->findOrFail($id)))
            ->additional(['message' => 'Kategori produk berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        $kategori = $this->baseQuery()->findOrFail($id);
        if ((int) ($kategori->produk_count ?? 0) > 0) {
            return response()->json([
                'message' => 'Kategori tidak dapat dihapus karena masih digunakan oleh data Produk. Silakan nonaktifkan statusnya.',
            ], 422);
        }

        try {
            $kategori->delete();
            return response()->json(['message' => 'Kategori produk berhasil dihapus']);
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000') {
                return response()->json([
                    'message' => 'Kategori tidak dapat dihapus karena masih digunakan oleh data Produk. Silakan nonaktifkan statusnya.',
                ], 422);
            }
            throw $e;
        }
    }
}
<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

trait HasQueryFilters
{
    protected function applyQueryFilters(
        Builder $query,
        Request $request,
        array $searchableColumns = [],
        array $filterableColumns = [],
        string $dateColumn = 'created_at',
        string $defaultSort = 'id',
        string $defaultDir = 'desc'
    ) {
        // 1. Search multi-kolom (mendukung 'kolom' maupun 'relasi.kolom')
        $search = trim((string) ($request->input('search') ?? $request->input('q') ?? ''));
        if ($search !== '' && !empty($searchableColumns)) {
            $query->where(function (Builder $sub) use ($search, $searchableColumns) {
                foreach ($searchableColumns as $col) {
                    if (str_contains($col, '.')) {
                        [$relation, $relCol] = explode('.', $col, 2);
                        $sub->orWhereHas($relation, function (Builder $rq) use ($relCol, $search) {
                            $rq->where($relCol, 'like', "%{$search}%");
                        });
                    } else {
                        $sub->orWhere($col, 'like', "%{$search}%");
                    }
                }
            });
        }

        // 2. Exact Filter (mendukung alias parameter, mis. ['status' => 'status_order'])
        foreach ($filterableColumns as $param => $dbCol) {
            $queryKey = is_int($param) ? $dbCol : $param;
            $val = $request->input($queryKey);

            if ($val !== null && $val !== '' && $val !== 'all') {
                $query->where($dbCol, $val);
            }
        }

        // 3. Filter Rentang Tanggal (mendukung tanggal_dari/date_from & tanggal_sampai/date_to)
        $dateFrom = $request->input('tanggal_dari') ?? $request->input('date_from');
        $dateTo = $request->input('tanggal_sampai') ?? $request->input('date_to');

        if (!empty($dateFrom)) {
            $query->whereDate($dateColumn, '>=', $dateFrom);
        }
        if (!empty($dateTo)) {
            $query->whereDate($dateColumn, '<=', $dateTo);
        }

        // 4. Sorting aman
        $sortBy = $request->input('sort_by', $defaultSort);
        $sortDir = strtolower((string) $request->input('sort_dir', $defaultDir)) === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortBy, $sortDir);

        // 5. Kompatibilitas ?all=1 untuk DbContext lama, selain itu wajib paginate()
        if ($request->boolean('all')) {
            return $query->get();
        }

        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);
        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Batasi query secara otomatis jika user yang login memiliki role 'sales'.
     */
    protected function scopeForSalesUser(Builder $query, Request $request, string $column = 'sales_id'): void
    {
        $user = $request->user();
        if ($user && strtolower((string) $user->role) === 'sales') {
            $salesId = $user->sales?->id ?? $user->sales_id ?? null;
            if ($salesId) {
                $query->where($column, $salesId);
            }
        }
    }
}
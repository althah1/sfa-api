<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AuditSurveyRequest;
use App\Http\Resources\AuditSurveyResource;
use App\Models\AuditSurvey;
use App\Traits\HasQueryFilters;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuditSurveyController extends Controller
{
    use HasQueryFilters;

    public function index(Request $request)
    {
        $query = AuditSurvey::with(['template', 'sales', 'outlet', 'answers.question', 'stockTakes.produk']);
        $this->scopeForSalesUser($query, $request);

        $result = $this->applyQueryFilters(
            query: $query,
            request: $request,
            searchableColumns: ['catatan', 'outlet.nama_outlet', 'sales.nama', 'template.judul_form'],
            filterableColumns: [
                'template_id' => 'template_id',
                'sales_id'    => 'sales_id',
                'outlet_id'   => 'outlet_id',
            ],
            dateColumn: 'waktu_audit'
        );

        return AuditSurveyResource::collection($result);
    }

    public function store(AuditSurveyRequest $request): JsonResponse
    {
        $survey = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $answers = $data['answers'] ?? [];
            $stockTakes = $data['stock_takes'] ?? [];
            unset($data['answers'], $data['stock_takes']);

            $totalSkor = collect($answers)->sum(fn ($a) => (float) ($a['skor_diperoleh'] ?? 0));
            $data['waktu_audit'] = $data['waktu_audit'] ?? now();
            $data['total_skor'] = $totalSkor;

            $survey = AuditSurvey::create($data);

            if (!empty($answers)) {
                $survey->answers()->createMany($answers);
            }

            if (!empty($stockTakes)) {
                $survey->stockTakes()->createMany($stockTakes);
            }

            return $survey->load(['template', 'sales', 'outlet', 'answers.question', 'stockTakes.produk']);
        });

        return (new AuditSurveyResource($survey))
            ->additional(['message' => 'Hasil audit & survey berhasil disimpan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): AuditSurveyResource
    {
        $survey = AuditSurvey::with(['template', 'sales', 'outlet', 'answers.question', 'stockTakes.produk'])
            ->findOrFail($id);

        return new AuditSurveyResource($survey);
    }

    public function update(AuditSurveyRequest $request, int $id): AuditSurveyResource
    {
        $survey = DB::transaction(function () use ($request, $id) {
            $survey = AuditSurvey::findOrFail($id);
            $data = $request->validated();
            $answers = $data['answers'] ?? null;
            $stockTakes = $data['stock_takes'] ?? null;
            unset($data['answers'], $data['stock_takes']);

            if ($answers !== null) {
                $data['total_skor'] = collect($answers)->sum(fn ($a) => (float) ($a['skor_diperoleh'] ?? 0));
            }

            $survey->update($data);

            if ($answers !== null) {
                $survey->answers()->delete();
                if (!empty($answers)) {
                    $survey->answers()->createMany($answers);
                }
            }

            if ($stockTakes !== null) {
                $survey->stockTakes()->delete();
                if (!empty($stockTakes)) {
                    $survey->stockTakes()->createMany($stockTakes);
                }
            }

            return $survey->load(['template', 'sales', 'outlet', 'answers.question', 'stockTakes.produk']);
        });

        return (new AuditSurveyResource($survey))
            ->additional(['message' => 'Hasil audit & survey berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        DB::transaction(function () use ($id) {
            $survey = AuditSurvey::findOrFail($id);
            $survey->answers()->delete();
            $survey->stockTakes()->delete();
            $survey->delete();
        });

        return response()->json(['message' => 'Hasil audit & survey berhasil dihapus']);
    }
}
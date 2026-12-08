<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AuditSurveyRequest;
use App\Http\Resources\AuditSurveyResource;
use App\Models\AuditQuestion;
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

    /**
     * Hitung skor_diperoleh & total_skor (0..100) secara akurat berdasarkan bobot_nilai di DB.
     */
    private function calculateWeightedScores(array $answers): array
    {
        if (empty($answers)) {
            return ['answers' => [], 'total_skor' => 0];
        }

        $questionIds = collect($answers)->pluck('question_id')->filter()->unique()->all();
        $questions = AuditQuestion::whereIn('id', $questionIds)->get()->keyBy('id');

        $rows = [];
        $totalMaxWeighted = 0.0;
        $totalEarnedWeighted = 0.0;

        foreach ($answers as $ans) {
            $qid = (int) ($ans['question_id'] ?? 0);
            $q = $questions->get($qid);
            $type = strtolower((string) ($q?->tipe_jawaban ?? 'scale_3'));
            $bobot = max(1, (int) ($q?->bobot_nilai ?? 1));
            $jawabanTeks = trim((string) ($ans['jawaban_teks'] ?? ''));

            if (in_array($type, ['text', 'teks', 'isian', 'essay'], true)) {
                $rows[] = [
                    'question_id'    => $qid,
                    'jawaban_teks'   => $jawabanTeks,
                    'skor_diperoleh' => 0,
                    'weighted'       => 0.0,
                ];
                continue;
            }

            $maxRaw = 3.0;
            $rawScore = 0.0;

            if (in_array($type, ['scale_5', 'skala_5', 'rating'], true)) {
                $maxRaw = 5.0;
                $val = (float) preg_replace('/[^0-9.]/', '', explode('/', $jawabanTeks)[0]);
                $rawScore = min(5.0, max(0.0, $val));
            } elseif (in_array($type, ['yes_no', 'ya_tidak'], true)) {
                $maxRaw = 3.0;
                $low = strtolower($jawabanTeks);
                if ($jawabanTeks === '') {
                    $rawScore = 0.0;
                } elseif (in_array($low, ['ya', 'yes', '1', 'true', '3'], true)) {
                    $rawScore = 3.0;
                } else {
                    $rawScore = 1.0;
                }
            } else {
                // scale_3 (Baik = 3, Cukup = 2, Kurang = 1)
                $maxRaw = 3.0;
                $low = strtolower($jawabanTeks);
                if ($low === 'baik' || $low === '3') {
                    $rawScore = 3.0;
                } elseif ($low === 'cukup' || $low === '2') {
                    $rawScore = 2.0;
                } elseif ($low === 'kurang' || $low === '1') {
                    $rawScore = 1.0;
                } else {
                    $rawScore = min(3.0, max(0.0, (float) ($ans['skor_diperoleh'] ?? 0)));
                }
            }

            $ratio = $maxRaw > 0 ? ($rawScore / $maxRaw) : 0.0;
            $earnedWeighted = $ratio * $bobot;

            $totalEarnedWeighted += $earnedWeighted;
            $totalMaxWeighted += $bobot;

            $rows[] = [
                'question_id'    => $qid,
                'jawaban_teks'   => $jawabanTeks,
                'skor_diperoleh' => (int) round($rawScore * $bobot),
                'weighted'       => $earnedWeighted,
            ];
        }

        $totalSkor = $totalMaxWeighted > 0
            ? round(($totalEarnedWeighted / $totalMaxWeighted) * 100, 2)
            : 0.0;

        $cleanAnswers = array_map(fn ($r) => [
            'question_id'    => $r['question_id'],
            'jawaban_teks'   => $r['jawaban_teks'],
            'skor_diperoleh' => $r['skor_diperoleh'],
        ], $rows);

        return [
            'answers'    => $cleanAnswers,
            'total_skor' => $totalSkor,
        ];
    }

    public function store(AuditSurveyRequest $request): JsonResponse
    {
        $survey = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $rawAnswers = $data['answers'] ?? [];
            $stockTakes = $data['stock_takes'] ?? [];
            unset($data['answers'], $data['stock_takes']);

            $scored = $this->calculateWeightedScores($rawAnswers);
            $data['waktu_audit'] = $data['waktu_audit'] ?? now();
            $data['total_skor'] = $scored['total_skor'];

            $survey = AuditSurvey::create($data);

            if (!empty($scored['answers'])) {
                $survey->answers()->createMany($scored['answers']);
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
            $rawAnswers = $data['answers'] ?? null;
            $stockTakes = $data['stock_takes'] ?? null;
            unset($data['answers'], $data['stock_takes']);

            if ($rawAnswers !== null) {
                $scored = $this->calculateWeightedScores($rawAnswers);
                $data['total_skor'] = $scored['total_skor'];
                $survey->update($data);

                $survey->answers()->delete();
                if (!empty($scored['answers'])) {
                    $survey->answers()->createMany($scored['answers']);
                }
            } else {
                $survey->update($data);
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
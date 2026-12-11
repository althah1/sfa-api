<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AuditFormTemplateRequest;
use App\Http\Resources\AuditFormTemplateResource;
use App\Models\AuditFormTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuditFormTemplateController extends Controller
{
    public function index(Request $request)
    {
        $query = AuditFormTemplate::with('questions')
            ->orderByDesc('is_active')
            ->orderByDesc('id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('judul_form', 'like', "%{$search}%")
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
            return AuditFormTemplateResource::collection($query->get());
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 100);
        return AuditFormTemplateResource::collection($query->paginate($perPage));
    }

    public function store(AuditFormTemplateRequest $request): JsonResponse
    {
        $template = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $questions = $data['questions'] ?? [];
            unset($data['questions']);

            $isActive = $data['is_active'] ?? true;
            if ($isActive) {
                AuditFormTemplate::where('is_active', true)->update(['is_active' => false]);
            }

            $data['is_active'] = $isActive;
            $data['created_at'] = now();
            $template = AuditFormTemplate::create($data);

            foreach ($questions as $q) {
                unset($q['id']);
                $q['bobot_nilai'] = max(1, (int) ($q['bobot_nilai'] ?? 1));
                $template->questions()->create($q);
            }

            return $template->load('questions');
        });

        return (new AuditFormTemplateResource($template))
            ->additional(['message' => 'Template audit berhasil dibuat'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): AuditFormTemplateResource
    {
        return new AuditFormTemplateResource(AuditFormTemplate::with('questions')->findOrFail($id));
    }

    public function update(AuditFormTemplateRequest $request, int $id): AuditFormTemplateResource
    {
        $template = DB::transaction(function () use ($request, $id) {
            $template = AuditFormTemplate::findOrFail($id);
            $data = $request->validated();
            $questions = $data['questions'] ?? null;
            unset($data['questions']);

            if (!empty($data['is_active'])) {
                AuditFormTemplate::where('id', '!=', $template->id)
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
            }

            $template->update($data);

            if ($questions !== null) {
                $keptIds = [];

                foreach ($questions as $q) {
                    $qId = $q['id'] ?? null;
                    unset($q['id']);
                    $q['is_active'] = true;
                    $q['bobot_nilai'] = max(1, (int) ($q['bobot_nilai'] ?? 1));

                    if ($qId) {
                        $existing = $template->questions()->where('id', $qId)->first();
                        if ($existing) {
                            $existing->update($q);
                            $keptIds[] = $existing->id;
                            continue;
                        }
                    }

                    $created = $template->questions()->create($q);
                    $keptIds[] = $created->id;
                }

                $removed = $template->questions()->whereNotIn('id', $keptIds)->get();
                foreach ($removed as $oldQuestion) {
                    $hasAnswers = DB::table('audit_answers')
                        ->where('question_id', $oldQuestion->id)
                        ->exists();

                    if ($hasAnswers) {
                        $oldQuestion->update(['is_active' => false]);
                    } else {
                        $oldQuestion->delete();
                    }
                }
            }

            return $template->load('questions');
        });

        return (new AuditFormTemplateResource($template))
            ->additional(['message' => 'Template audit berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        $template = AuditFormTemplate::findOrFail($id);
        $hasSurveys = DB::table('audit_survey')->where('template_id', $template->id)->exists();

        if ($hasSurveys) {
            $template->update(['is_active' => false]);
            return response()->json(['message' => 'Template sudah pernah digunakan, status diubah menjadi nonaktif']);
        }

        DB::transaction(function () use ($template) {
            $template->questions()->delete();
            $template->delete();
        });

        return response()->json(['message' => 'Template audit berhasil dihapus']);
    }
}
<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AuditFormTemplateRequest;
use App\Http\Resources\AuditFormTemplateResource;
use App\Models\AuditFormTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AuditFormTemplateController extends Controller
{
    public function index()
    {
        $data = AuditFormTemplate::with('questions')->orderByDesc('id')->get();
        return AuditFormTemplateResource::collection($data);
    }

    public function store(AuditFormTemplateRequest $request): JsonResponse
    {
        $template = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $questions = $data['questions'] ?? [];
            unset($data['questions']);

            $data['created_at'] = now();
            $template = AuditFormTemplate::create($data);

            if (!empty($questions)) {
                $template->questions()->createMany($questions);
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

            $template->update($data);

            if ($questions !== null) {
                $template->questions()->delete();
                if (!empty($questions)) {
                    $template->questions()->createMany($questions);
                }
            }

            return $template->load('questions');
        });

        return (new AuditFormTemplateResource($template))
            ->additional(['message' => 'Template audit berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        DB::transaction(function () use ($id) {
            $template = AuditFormTemplate::findOrFail($id);
            $template->questions()->delete();
            $template->delete();
        });

        return response()->json(['message' => 'Template audit berhasil dihapus']);
    }
}
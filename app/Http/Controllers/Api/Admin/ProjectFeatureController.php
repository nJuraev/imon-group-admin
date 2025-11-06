<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Domain\Construction\Models\Project;
use App\Domain\Construction\Models\ProjectFeature;
use App\Http\Requests\StoreProjectFeatureRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class ProjectFeatureController extends Controller
{
    public function index(Project $project): JsonResponse
    {
        $items = $project->features()
            ->orderBy(ProjectFeature::FIELD_SORT_ORDER)
            ->orderBy(ProjectFeature::FIELD_ID)
            ->get()
            ->map(function (ProjectFeature $item) {
                return [
                    'id' => $item->getKey(),
                    'name' => $item->getAttribute(ProjectFeature::FIELD_NAME),
                    'description' => $item->getAttribute(ProjectFeature::FIELD_DESCRIPTION),
                    'icon' => $item->getAttribute(ProjectFeature::FIELD_ICON),
                    // Frontend uses "category"; backend stores in feature_type
                    'category' => $item->getAttribute(ProjectFeature::FIELD_FEATURE_TYPE),
                    'is_featured' => (bool) $item->getAttribute(ProjectFeature::FIELD_IS_FEATURED),
                    'sort_order' => (int) $item->getAttribute(ProjectFeature::FIELD_SORT_ORDER),
                    'created_at' => $item->getAttribute(ProjectFeature::FIELD_CREATED_AT)?->format('Y-m-d H:i:s'),
                    'updated_at' => $item->getAttribute(ProjectFeature::FIELD_UPDATED_AT)?->format('Y-m-d H:i:s'),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    public function store(StoreProjectFeatureRequest $request, Project $project): JsonResponse
    {
        $data = $request->validated();

        $payload = [
            ProjectFeature::FIELD_PROJECT_ID => $project->getKey(),
            ProjectFeature::FIELD_FEATURE_TYPE => $data['category'] ?? ($data['feature_type'] ?? ''),
            ProjectFeature::FIELD_NAME => $data['name'],
            ProjectFeature::FIELD_ICON => $data['icon'] ?? null,
            ProjectFeature::FIELD_DESCRIPTION => $data['description'] ?? null,
            ProjectFeature::FIELD_IS_FEATURED => (bool) ($data['is_featured'] ?? false),
            // keep internal order defaulting to max+1, not exposed in UI
            ProjectFeature::FIELD_SORT_ORDER => ((int) $project->features()->max(ProjectFeature::FIELD_SORT_ORDER) + 1),
            ProjectFeature::FIELD_IS_ACTIVE => $data['is_active'] ?? true,
        ];

        $item = ProjectFeature::query()->create($payload);

        Log::info(__METHOD__ . ' - Project feature created', [
            'project_id' => $project->getKey(),
            'feature_id' => $item->getKey(),
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $item->getKey(),
            ],
        ], 201);
    }

    public function destroy(Project $project, ProjectFeature $feature): JsonResponse
    {
        if ($feature->getAttribute(ProjectFeature::FIELD_PROJECT_ID) !== $project->getKey()) {
            return response()->json(['error' => 'Feature not found for this project'], 404);
        }

        $feature->delete();

        Log::info(__METHOD__ . ' - Project feature deleted', [
            'project_id' => $project->getKey(),
            'feature_id' => $feature->getKey(),
        ]);

        return response()->json([
            'success' => true,
        ]);
    }
}



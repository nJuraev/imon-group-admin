<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Domain\Construction\Models\Project;
use App\Domain\Construction\Models\ProjectInfrastructure;
use App\Http\Requests\StoreProjectInfrastructureRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class ProjectInfrastructureController extends Controller
{
    public function index(Project $project): JsonResponse
    {
        $items = $project->infrastructure()
            ->orderBy('id', 'desc')
            ->get()
            ->map(function (ProjectInfrastructure $item) {
                $coords = $item->getAttribute(ProjectInfrastructure::FIELD_COORDINATES) ?? [];
                return [
                    'id' => $item->getKey(),
                    'type' => $item->getAttribute(ProjectInfrastructure::FIELD_TYPE),
                    'name' => $item->getAttribute(ProjectInfrastructure::FIELD_NAME),
                    'address' => $item->getAttribute(ProjectInfrastructure::FIELD_ADDRESS),
                    'lat' => $coords['lat'] ?? null,
                    'lng' => $coords['lng'] ?? null,
                    'distance_meters' => $item->getAttribute(ProjectInfrastructure::FIELD_DISTANCE_METERS),
                    'icon' => $item->getAttribute(ProjectInfrastructure::FIELD_ICON),
                    'description' => $item->getAttribute(ProjectInfrastructure::FIELD_DESCRIPTION),
                    'website_url' => $item->getAttribute(ProjectInfrastructure::FIELD_WEBSITE_URL),
                    'phone' => $item->getAttribute(ProjectInfrastructure::FIELD_PHONE),
                    'working_hours' => $item->getAttribute(ProjectInfrastructure::FIELD_WORKING_HOURS),
                    'rating' => $item->getAttribute(ProjectInfrastructure::FIELD_RATING),
                    'is_featured' => (bool) $item->getAttribute(ProjectInfrastructure::FIELD_IS_FEATURED),
                    'created_at' => $item->getAttribute(ProjectInfrastructure::FIELD_CREATED_AT)?->format('Y-m-d H:i:s'),
                    'updated_at' => $item->getAttribute(ProjectInfrastructure::FIELD_UPDATED_AT)?->format('Y-m-d H:i:s'),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    public function store(StoreProjectInfrastructureRequest $request, Project $project): JsonResponse
    {
        $data = $request->validated();

        $payload = [
            ProjectInfrastructure::FIELD_PROJECT_ID => $project->getKey(),
            ProjectInfrastructure::FIELD_TYPE => $data['type'] ?? ProjectInfrastructure::TYPE_OTHER,
            ProjectInfrastructure::FIELD_NAME => $data['name'],
            ProjectInfrastructure::FIELD_ADDRESS => $data['address'] ?? null,
            ProjectInfrastructure::FIELD_COORDINATES => (isset($data['lat']) || isset($data['lng'])) ? [
                'lat' => isset($data['lat']) ? (float) $data['lat'] : null,
                'lng' => isset($data['lng']) ? (float) $data['lng'] : null,
            ] : null,
            ProjectInfrastructure::FIELD_DISTANCE_METERS => $data['distance_meters'],
            ProjectInfrastructure::FIELD_ICON => $data['icon'] ?? null,
            ProjectInfrastructure::FIELD_DESCRIPTION => $data['description'] ?? null,
            ProjectInfrastructure::FIELD_WEBSITE_URL => $data['website_url'] ?? null,
            ProjectInfrastructure::FIELD_PHONE => $data['phone'] ?? null,
            ProjectInfrastructure::FIELD_WORKING_HOURS => $data['working_hours'] ?? null,
            ProjectInfrastructure::FIELD_RATING => $data['rating'] ?? null,
            ProjectInfrastructure::FIELD_IS_FEATURED => (bool) ($data['is_featured'] ?? false),
        ];

        $item = ProjectInfrastructure::query()->create($payload);

        Log::info(__METHOD__ . ' - Infrastructure created', [
            'project_id' => $project->getKey(),
            'infrastructure_id' => $item->getKey(),
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $item->getKey(),
            ],
        ], 201);
    }


    public function destroy(Project $project, ProjectInfrastructure $infrastructure): JsonResponse
    {
        if ((int) $infrastructure->getAttribute(ProjectInfrastructure::FIELD_PROJECT_ID) !== (int) $project->getKey()) {
            return response()->json([
                'success' => false,
                'message' => 'Infrastructure item does not belong to the project',
            ], 404);
        }

        $infrastructure->delete();

        Log::info(__METHOD__ . ' - Infrastructure deleted', [
            'project_id' => $project->getKey(),
            'infrastructure_id' => $infrastructure->getKey(),
        ]);

        return response()->json([
            'success' => true,
        ]);
    }

    public function update(StoreProjectInfrastructureRequest $request, Project $project, ProjectInfrastructure $infrastructure): JsonResponse
    {
        if ((int) $infrastructure->getAttribute(ProjectInfrastructure::FIELD_PROJECT_ID) !== (int) $project->getKey()) {
            return response()->json([
                'success' => false,
                'message' => 'Infrastructure item does not belong to the project',
            ], 404);
        }

        $data = $request->validated();

        $payload = [
            ProjectInfrastructure::FIELD_TYPE => $data['type'] ?? $infrastructure->getAttribute(ProjectInfrastructure::FIELD_TYPE),
            ProjectInfrastructure::FIELD_NAME => $data['name'],
            ProjectInfrastructure::FIELD_ADDRESS => $data['address'] ?? null,
            ProjectInfrastructure::FIELD_COORDINATES => (isset($data['lat']) || isset($data['lng'])) ? [
                'lat' => isset($data['lat']) ? (float) $data['lat'] : null,
                'lng' => isset($data['lng']) ? (float) $data['lng'] : null,
            ] : null,
            ProjectInfrastructure::FIELD_DISTANCE_METERS => $data['distance_meters'],
            ProjectInfrastructure::FIELD_ICON => $data['icon'] ?? null,
            ProjectInfrastructure::FIELD_DESCRIPTION => $data['description'] ?? null,
            ProjectInfrastructure::FIELD_WEBSITE_URL => $data['website_url'] ?? null,
            ProjectInfrastructure::FIELD_PHONE => $data['phone'] ?? null,
            ProjectInfrastructure::FIELD_WORKING_HOURS => $data['working_hours'] ?? null,
            ProjectInfrastructure::FIELD_RATING => $data['rating'] ?? null,
            ProjectInfrastructure::FIELD_IS_FEATURED => (bool) ($data['is_featured'] ?? false),
        ];

        $infrastructure->update($payload);

        Log::info(__METHOD__ . ' - Infrastructure updated', [
            'project_id' => $project->getKey(),
            'infrastructure_id' => $infrastructure->getKey(),
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $infrastructure->getKey(),
            ],
        ]);
    }
}



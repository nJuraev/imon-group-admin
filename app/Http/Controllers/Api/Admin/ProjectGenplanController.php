<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Domain\Construction\Models\Project;
use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ProjectGenplanController extends Controller
{
    /**
     * Get genplan for project
     */
    public function show(int $projectId): JsonResponse
    {
        try {
            $project = Project::findOrFail($projectId);

            $genplan2d = $project->getFirstMedia(Project::MEDIA_COLLECTION_GENPLAN_2D);
            $genplan3d = $project->getFirstMedia(Project::MEDIA_COLLECTION_GENPLAN_3D);

            return response()->json([
                'success' => true,
                'data' => [
                    'genplan_2d' => $genplan2d ? new MediaResource($genplan2d) : null,
                    'genplan_3d' => $genplan3d ? new MediaResource($genplan3d) : null,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to fetch genplan', [
                'project_id' => $projectId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch genplan',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Upload 2D genplan
     */
    public function upload2d(Request $request, int $projectId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'genplan_2d' => 'required|image|mimes:jpeg,jpg,png,svg|max:20480', // 20MB
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $project = Project::findOrFail($projectId);

            // Remove old genplan if exists
            $project->clearMediaCollection(Project::MEDIA_COLLECTION_GENPLAN_2D);

            // Add new genplan
            $mediaItem = $project
                ->addMedia($request->file('genplan_2d'))
                ->toMediaCollection(Project::MEDIA_COLLECTION_GENPLAN_2D);

            Log::info(__METHOD__ . ' - 2D genplan uploaded', [
                'project_id' => $projectId,
                'media_id' => $mediaItem->id,
            ]);

            return response()->json([
                'success' => true,
                'message' => '2D genplan uploaded successfully',
                'data' => new MediaResource($mediaItem),
            ], 201);
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - 2D genplan upload failed', [
                'project_id' => $projectId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to upload 2D genplan',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Upload 3D genplan
     */
    public function upload3d(Request $request, int $projectId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'genplan_3d' => 'required|image|mimes:jpeg,jpg,png,svg|max:20480', // 20MB
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $project = Project::findOrFail($projectId);

            // Remove old genplan if exists
            $project->clearMediaCollection(Project::MEDIA_COLLECTION_GENPLAN_3D);

            // Add new genplan
            $mediaItem = $project
                ->addMedia($request->file('genplan_3d'))
                ->toMediaCollection(Project::MEDIA_COLLECTION_GENPLAN_3D);

            Log::info(__METHOD__ . ' - 3D genplan uploaded', [
                'project_id' => $projectId,
                'media_id' => $mediaItem->id,
            ]);

            return response()->json([
                'success' => true,
                'message' => '3D genplan uploaded successfully',
                'data' => new MediaResource($mediaItem),
            ], 201);
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - 3D genplan upload failed', [
                'project_id' => $projectId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to upload 3D genplan',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete 2D genplan
     */
    public function delete2d(int $projectId): JsonResponse
    {
        try {
            $project = Project::findOrFail($projectId);
            $project->clearMediaCollection(Project::MEDIA_COLLECTION_GENPLAN_2D);

            Log::info(__METHOD__ . ' - 2D genplan deleted', [
                'project_id' => $projectId,
            ]);

            return response()->json([
                'success' => true,
                'message' => '2D genplan deleted successfully',
            ]);
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - 2D genplan deletion failed', [
                'project_id' => $projectId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete 2D genplan',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete 3D genplan
     */
    public function delete3d(int $projectId): JsonResponse
    {
        try {
            $project = Project::findOrFail($projectId);
            $project->clearMediaCollection(Project::MEDIA_COLLECTION_GENPLAN_3D);

            Log::info(__METHOD__ . ' - 3D genplan deleted', [
                'project_id' => $projectId,
            ]);

            return response()->json([
                'success' => true,
                'message' => '3D genplan deleted successfully',
            ]);
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - 3D genplan deletion failed', [
                'project_id' => $projectId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete 3D genplan',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}

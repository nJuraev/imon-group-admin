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
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class ProjectPhotoController extends Controller
{
    /**
     * Upload a photo to project gallery
     */
    public function store(Request $request, int $projectId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'photo' => 'required|image|mimes:jpeg,jpg,png,gif,webp|max:51200', // 50MB
            'alt' => 'nullable|string|max:255',
            'order' => 'nullable|integer|min:0',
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

            // Add main photo
            $mediaItem = $project
                ->addMedia($request->file('photo'))
                ->usingName($request->input('alt', ''))
                ->withCustomProperties([
                    'alt' => $request->input('alt', ''),
                ])
                ->toMediaCollection(Project::MEDIA_COLLECTION_PHOTOS);

            // Set order if provided
            if ($request->has('order')) {
                $mediaItem->order_column = $request->input('order');
                $mediaItem->save();
            }

            // Return photo data with URLs
            return response()->json([
                'success' => true,
                'message' => 'Photo uploaded successfully',
                'data' => new MediaResource($mediaItem),
            ], 201);
        } catch (\Exception $e) {
            Log::error('Photo upload failed', [
                'project_id' => $projectId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to upload photo',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update photo metadata (alt text, etc.)
     */
    public function update(Request $request, int $projectId, int $photoId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'alt' => 'nullable|string|max:255',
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
            $mediaItem = $project->media()->where('id', $photoId)->firstOrFail();

            // Update custom properties
            if ($request->has('alt')) {
                $mediaItem->setCustomProperty('alt', $request->input('alt'));
                $mediaItem->name = $request->input('alt', '');
            }

            $mediaItem->save();

            return response()->json([
                'success' => true,
                'message' => 'Photo updated successfully',
                'data' => [
                    'id' => $mediaItem->id,
                    'alt' => $mediaItem->getCustomProperty('alt', ''),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Photo update failed', [
                'project_id' => $projectId,
                'photo_id' => $photoId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update photo',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete a photo
     */
    public function destroy(int $projectId, int $photoId): JsonResponse
    {
        try {
            $project = Project::findOrFail($projectId);
            $mediaItem = $project->media()->where('id', $photoId)->firstOrFail();

            $mediaItem->delete();

            return response()->json([
                'success' => true,
                'message' => 'Photo deleted successfully',
            ]);
        } catch (\Exception $e) {
            Log::error('Photo deletion failed', [
                'project_id' => $projectId,
                'photo_id' => $photoId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete photo',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Reorder photos in gallery
     */
    public function reorder(Request $request, int $projectId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'photos' => 'required|array|min:1',
            'photos.*.id' => 'required|integer|exists:media,id',
            'photos.*.order' => 'required|integer|min:0',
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
            $photos = $request->input('photos');

            foreach ($photos as $photoData) {
                $mediaItem = $project->media()
                    ->where('id', $photoData['id'])
                    ->first();

                if ($mediaItem) {
                    $mediaItem->order_column = $photoData['order'];
                    $mediaItem->save();
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Photos reordered successfully',
            ]);
        } catch (\Exception $e) {
            Log::error('Photo reordering failed', [
                'project_id' => $projectId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to reorder photos',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all photos for a project
     */
    public function index(int $projectId): JsonResponse
    {
        try {
            $project = Project::findOrFail($projectId);
            $photos = $project->getMedia(Project::MEDIA_COLLECTION_PHOTOS);

            return response()->json([
                'success' => true,
                'data' => MediaResource::collection($photos),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to fetch photos', [
                'project_id' => $projectId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch photos',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}


<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Domain\Construction\Models\Project;
use App\Domain\Construction\Services\ProjectPropertiesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class ProjectPropertiesController extends Controller
{
    public function __construct(
        private readonly ProjectPropertiesService $propertiesService,
    ) {
    }

    /**
     * Get properties grouped by blocks and floors
     */
    public function index(Project $project, Request $request): JsonResponse
    {
        try {
            $blockId = $request->get('block_id');
            
            $result = $this->propertiesService->getPropertiesByBlocksAndFloors(
                $project->id,
                $blockId ? (int) $blockId : null
            );
            
            if (!$result['success']) {
                return response()->json($result, Response::HTTP_NOT_FOUND);
            }
            
            return response()->json([
                'success' => true,
                'data' => $result['data'],
            ]);
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error fetching properties', [
                'project_id' => $project->id,
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error fetching properties',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get list of available blocks for a project
     */
    public function blocks(Project $project): JsonResponse
    {
        try {
            $result = $this->propertiesService->getProjectBlocks($project->id);
            
            return response()->json($result);
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error fetching blocks', [
                'project_id' => $project->id,
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error fetching blocks',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get property details
     */
    public function show(Project $project, int $propertyId): JsonResponse
    {
        try {
            $property = $this->propertiesService->getPropertyDetails($propertyId);
            
            if (!$property) {
                return response()->json([
                    'success' => false,
                    'message' => 'Property not found',
                ], Response::HTTP_NOT_FOUND);
            }
            
            return response()->json([
                'success' => true,
                'data' => $property,
            ]);
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error fetching property', [
                'project_id' => $project->id,
                'property_id' => $propertyId,
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error fetching property',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Update property details
     */
    public function update(Project $project, int $propertyId, Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'area' => 'required|numeric|min:0',
                'floor' => 'nullable|integer|min:1',
                'price_per_sqm' => 'required|numeric|min:0',
                'status' => 'required|string|in:available,reserved,sold',
                'room_count' => 'required|integer|min:1',
                'apartment_number' => 'nullable|string|max:50',
                'has_balcony' => 'boolean',
                'view_type' => 'nullable|string',
                'finishing_status' => 'nullable|string',
                'entrance_number' => 'nullable|integer',
                'ceiling_height' => 'nullable|numeric',
            ]);

            $result = $this->propertiesService->updateProperty($propertyId, $validated);

            if (!$result['success']) {
                return response()->json($result, Response::HTTP_BAD_REQUEST);
            }

            return response()->json([
                'success' => true,
                'message' => 'Property updated successfully',
            ]);
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error updating property', [
                'project_id' => $project->id,
                'property_id' => $propertyId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error updating property',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get property media files
     */
    public function getMedia(Project $project, int $propertyId): JsonResponse
    {
        try {
            $result = $this->propertiesService->getPropertyMedia($propertyId);

            return response()->json([
                'success' => true,
                'data' => $result,
            ]);
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error fetching property media', [
                'project_id' => $project->id,
                'property_id' => $propertyId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error fetching property media',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Upload property media files
     */
    public function uploadMedia(Project $project, int $propertyId, Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'layout' => 'required_without:interior_photos|file|mimes:jpeg,png,jpg,webp|max:10240',
                'interior_photos.*' => 'file|mimes:jpeg,png,jpg,webp|max:10240',
                'collection' => [
                    'required',
                    'string',
                    'in:' . \App\Domain\Construction\Models\Property::MEDIA_COLLECTION_LAYOUT . ',' . \App\Domain\Construction\Models\Property::MEDIA_COLLECTION_INTERIOR_PHOTO,
                ],
            ]);

            $result = $this->propertiesService->uploadPropertyMedia(
                $propertyId,
                $request,
                $validated['collection']
            );

            if (!$result['success']) {
                return response()->json($result, Response::HTTP_BAD_REQUEST);
            }

            return response()->json([
                'success' => true,
                'message' => 'Media uploaded successfully',
            ]);
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error uploading property media', [
                'project_id' => $project->id,
                'property_id' => $propertyId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error uploading property media',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Delete property media file
     */
    public function deleteMedia(Project $project, int $propertyId, int $mediaId): JsonResponse
    {
        try {
            $result = $this->propertiesService->deletePropertyMedia($propertyId, $mediaId);

            if (!$result['success']) {
                return response()->json($result, Response::HTTP_NOT_FOUND);
            }

            return response()->json([
                'success' => true,
                'message' => 'Media deleted successfully',
            ]);
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error deleting property media', [
                'project_id' => $project->id,
                'property_id' => $propertyId,
                'media_id' => $mediaId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error deleting property media',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}




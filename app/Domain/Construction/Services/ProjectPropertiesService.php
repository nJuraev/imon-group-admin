<?php

declare(strict_types=1);

namespace App\Domain\Construction\Services;

use App\Domain\Construction\Models\Project;
use App\Domain\Construction\Models\Block;
use App\Domain\Construction\Models\Property;
use App\Domain\Construction\Enums\PropertyStatus;
use Illuminate\Support\Facades\Log;
use App\Domain\Construction\Models\ApartmentDetail;
use Illuminate\Http\Request;

class ProjectPropertiesService
{
    /**
     * Get properties grouped by blocks and floors
     */
    public function getPropertiesByBlocksAndFloors(int $projectId, ?int $blockId = null): array
    {
        try {
            $project = Project::findOrFail($projectId);
            
            // Get blocks for the project
            $blocksQuery = $project->blocks()->orderBy('identifier', 'asc');
            
            if ($blockId) {
                $blocksQuery->where('id', $blockId);
            }
            
            $blocks = $blocksQuery->get();
            
            if ($blocks->isEmpty()) {
                return [
                    'success' => false,
                    'data' => [],
                    'message' => 'No blocks found for this project',
                ];
            }
            
            $formattedBlocks = [];
            
            foreach ($blocks as $block) {
                $formattedBlocks[] = $this->formatBlockWithProperties($block);
            }
            
            return [
                'success' => true,
                'data' => $formattedBlocks,
            ];
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error getting properties', [
                'project_id' => $projectId,
                'block_id' => $blockId,
                'error' => $e->getMessage(),
            ]);
            
            throw $e;
        }
    }
    
    /**
     * Format block with all its properties grouped by floor
     */
    private function formatBlockWithProperties(Block $block): array
    {
        $properties = $block->properties()
            ->with('propertyable')
            ->orderBy('floor', 'desc')
            ->orderBy('id', 'asc')
            ->get();
        
        // Group properties by floor
        $floorGroups = $properties->groupBy('floor')->sortKeysDesc();
        
        $floors = [];
        foreach ($floorGroups as $floor => $floorProperties) {
            $floors[] = [
                'floor' => $floor,
                'apartments' => $floorProperties->map(function ($property) {
                    return $this->formatProperty($property);
                })->values()->toArray(),
            ];
        }
        
        // Calculate statistics
        $stats = [
            'available' => $properties->where('status', PropertyStatus::AVAILABLE)->count(),
            'reserved' => $properties->where('status', PropertyStatus::RESERVED)->count(),
            'sold' => $properties->where('status', PropertyStatus::SOLD)->count(),
            'total' => $properties->count(),
        ];
        
        return [
            'id' => $block->id,
            'name' => $block->name,
            'identifier' => $block->identifier,
            'floors' => $floors,
            'statistics' => $stats,
        ];
    }
    
    /**
     * Format a single property for display
     */
    private function formatProperty($property): array
    {
        // Get apartment details if this is an apartment
        $apartmentDetail = null;
        if ($property->propertyable_type === ApartmentDetail::OBJECT_TYPE) {
            $apartmentDetail = $property->propertyable;
        }
        
        return [
            'id' => $property->id,
            'externalId' => $property->external_id,
            'floor' => $property->floor,
            'area' => (float) $property->area,
            'price' => (float) $property->total_price,
            'pricePerSqm' => (float) $property->price_per_sqm,
            'status' => $property->status->value,
            'statusLabel' => $property->status->label(),
            'statusColor' => $property->status->color(),
            'propertyType' => $property->property_type->value,
            'roomCount' => $apartmentDetail?->room_count,
            'roomCountLabel' => $apartmentDetail?->getRoomCountLabel(),
            'apartmentNumber' => $apartmentDetail?->apartment_number,
            'hasBalcony' => $apartmentDetail?->has_balcony,
            'viewType' => $apartmentDetail?->view_type?->value,
            'finishingStatus' => $apartmentDetail?->finishing_status?->value,
            'ceilingHeight' => $apartmentDetail?->ceiling_height,
        ];
    }
    
    /**
     * Get property details by ID
     */
    public function getPropertyDetails(int $propertyId): ?array
    {
        try {
            $property = \App\Domain\Construction\Models\Property::with('propertyable', 'block', 'project')->find($propertyId);
            
            if (!$property) {
                return null;
            }
            
            // Get apartment details if this is an apartment
            $apartmentDetail = null;
            if ($property->propertyable_type === ApartmentDetail::OBJECT_TYPE) {
                $apartmentDetail = $property->propertyable;
            }
            
            // Get media files
            $layout = $property->getLayout();
            $layoutUrl = $layout ? $layout->getUrl() : null;
            $layoutThumb = $layout && $layout->hasGeneratedConversion('thumb') ? $layout->getUrl('thumb') : $layoutUrl;
            
            return [
                'id' => $property->id,
                'externalId' => $property->external_id,
                'projectId' => $property->project_id,
                'projectName' => $property->project?->title,
                'blockId' => $property->block_id,
                'blockName' => $property->block?->name,
                'blockIdentifier' => $property->block?->identifier,
                'floor' => $property->floor,
                'area' => (float) $property->area,
                'price' => (float) $property->total_price,
                'pricePerSqm' => (float) $property->price_per_sqm,
                'status' => $property->status->value,
                'statusLabel' => $property->status->label(),
                'propertyType' => $property->property_type->value,
                'roomCount' => $apartmentDetail?->room_count,
                'roomCountLabel' => $apartmentDetail?->getRoomCountLabel(),
                'apartmentNumber' => $apartmentDetail?->apartment_number,
                'hasBalcony' => $apartmentDetail?->has_balcony,
                'viewType' => $apartmentDetail?->view_type?->value,
                'finishingStatus' => $apartmentDetail?->finishing_status?->value,
                'ceilingHeight' => $apartmentDetail?->ceiling_height,
                'layoutUrl' => $layoutUrl,
                'layoutThumb' => $layoutThumb,
                'createdAt' => $property->created_at?->format('Y-m-d H:i:s'),
                'updatedAt' => $property->updated_at?->format('Y-m-d H:i:s'),
            ];
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error getting property details', [
                'property_id' => $propertyId,
                'error' => $e->getMessage(),
            ]);
            
            throw $e;
        }
    }
    
    /**
     * Get list of available blocks for a project
     */
    public function getProjectBlocks(int $projectId): array
    {
        try {
            $project = Project::findOrFail($projectId);
            
            $blocks = $project->blocks()
                ->orderBy('identifier', 'asc')
                ->get()
                ->map(function (Block $block) {
                    return [
                        'id' => $block->id,
                        'name' => $block->name,
                        'identifier' => $block->identifier,
                        'floors' => $block->floors,
                        'apartmentsPerFloor' => $block->apartments_per_floor,
                        'totalApartments' => $block->total_apartments,
                    ];
                });
            
            return [
                'success' => true,
                'data' => $blocks->toArray(),
            ];
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error getting project blocks', [
                'project_id' => $projectId,
                'error' => $e->getMessage(),
            ]);
            
            throw $e;
        }
    }

    /**
     * Update property details
     */
    public function updateProperty(int $propertyId, array $data): array
    {
        try {
            $property = Property::with('propertyable')->findOrFail($propertyId);

            // Update property basic info
            $property->update([
                Property::FIELD_AREA => $data['area'],
                Property::FIELD_FLOOR => $data['floor'],
                Property::FIELD_PRICE_PER_SQM => $data['price_per_sqm'],
                Property::FIELD_STATUS => PropertyStatus::from($data['status']),
            ]);

            // Update apartment details if exists
            if ($property->propertyable instanceof ApartmentDetail) {
                $property->propertyable->update([
                    ApartmentDetail::FIELD_ROOM_COUNT => $data['room_count'],
                    ApartmentDetail::FIELD_APARTMENT_NUMBER => $data['apartment_number'] ?? null,
                    ApartmentDetail::FIELD_HAS_BALCONY => $data['has_balcony'] ?? false,
                    ApartmentDetail::FIELD_VIEW_TYPE => $data['view_type'] ?? null,
                    ApartmentDetail::FIELD_FINISHING_STATUS => $data['finishing_status'] ?? null,
                    ApartmentDetail::FIELD_ENTRANCE_NUMBER => $data['entrance_number'] ?? null,
                    ApartmentDetail::FIELD_CEILING_HEIGHT => $data['ceiling_height'] ?? null,
                ]);
            }

            return [
                'success' => true,
                'message' => 'Property updated successfully',
            ];
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error updating property', [
                'property_id' => $propertyId,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Error updating property: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Get property media files
     */
    public function getPropertyMedia(int $propertyId): array
    {
        try {
            $property = Property::findOrFail($propertyId);

            return [
                'layout' => $property->getMedia(Property::MEDIA_COLLECTION_LAYOUT)->map(fn($media) => [
                    'id' => $media->id,
                    'url' => $media->getUrl(),
                    'thumb' => $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl(),
                ])->toArray(),
                'design' => $property->getMedia(Property::MEDIA_COLLECTION_INTERIOR_PHOTO)->map(fn($media) => [
                    'id' => $media->id,
                    'url' => $media->getUrl(),
                    'thumb' => $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl(),
                ])->toArray(),
            ];
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error getting property media', [
                'property_id' => $propertyId,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Upload property media files
     */
    public function uploadPropertyMedia(int $propertyId, Request $request, string $collection): array
    {
        try {
            $property = Property::findOrFail($propertyId);

            // Upload layout (single file)
            if ($request->hasFile('layout')) {
                $property->addMediaFromRequest('layout')
                    ->toMediaCollection($collection);
            }

            // Upload interior photos (multiple files)
            if ($request->hasFile('interior_photos')) {
                foreach ($request->file('interior_photos') as $file) {
                    $property->addMedia($file)
                        ->toMediaCollection($collection);
                }
            }

            return [
                'success' => true,
                'message' => 'Media uploaded successfully',
            ];
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error uploading property media', [
                'property_id' => $propertyId,
                'collection' => $collection,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Error uploading media: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Delete property media file
     */
    public function deletePropertyMedia(int $propertyId, int $mediaId): array
    {
        try {
            $property = Property::findOrFail($propertyId);
            $media = $property->getMedia()->find($mediaId);

            if (!$media) {
                return [
                    'success' => false,
                    'message' => 'Media not found',
                ];
            }

            $media->delete();

            return [
                'success' => true,
                'message' => 'Media deleted successfully',
            ];
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error deleting property media', [
                'property_id' => $propertyId,
                'media_id' => $mediaId,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Error deleting media: ' . $e->getMessage(),
            ];
        }
    }
}




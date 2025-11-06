<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @mixin Media
 */
class MediaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => $this->getUrl(),
            'thumb_url' => $this->hasGeneratedConversion('thumb')
                ? $this->getUrl('thumb')
                : $this->getUrl(),
            'preview_url' => $this->hasGeneratedConversion('preview')
                ? $this->getUrl('preview')
                : $this->getUrl(),
            'alt' => $this->getCustomProperty('alt', ''),
            'order' => $this->order_column,
            'file_name' => $this->file_name,
            'size' => $this->size,
            'mime_type' => $this->mime_type,
            'collection_name' => $this->collection_name,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}


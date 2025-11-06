<?php

declare(strict_types=1);

namespace App\Domain\Integration\Video\Models;

use App\Domain\Construction\Models\Project;
use App\Domain\Construction\Models\Property;
use App\Domain\Integration\Video\Enums\TourType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $project_id
 * @property int|null $property_id
 * @property string $tour_name
 * @property string $tour_url
 * @property string|null $tour_path
 * @property string|null $preview_image
 * @property TourType $tour_type
 * @property bool $is_featured
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property-read Project $project
 * @property-read Property|null $property
 * @property-read \Illuminate\Database\Eloquent\Collection|TourScene[] $scenes
 */
class VirtualTour extends Model
{
    use HasFactory;

    public const TABLE_NAME = 'virtual_tours';
    public const OBJECT_TYPE = 'virtual_tour';

    public const
        FIELD_ID = 'id',
        FIELD_PROJECT_ID = 'project_id',
        FIELD_PROPERTY_ID = 'property_id',
        FIELD_TOUR_NAME = 'tour_name',
        FIELD_TOUR_URL = 'tour_url',
        FIELD_TOUR_PATH = 'tour_path',
        FIELD_PREVIEW_IMAGE = 'preview_image',
        FIELD_TOUR_TYPE = 'tour_type',
        FIELD_IS_FEATURED = 'is_featured',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at';

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_PROJECT_ID,
        self::FIELD_PROPERTY_ID,
        self::FIELD_TOUR_NAME,
        self::FIELD_TOUR_URL,
        self::FIELD_TOUR_PATH,
        self::FIELD_PREVIEW_IMAGE,
        self::FIELD_TOUR_TYPE,
        self::FIELD_IS_FEATURED,
    ];

    protected $casts = [
        self::FIELD_TOUR_TYPE => TourType::class,
        self::FIELD_IS_FEATURED => 'boolean',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    // Relationships
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, self::FIELD_PROJECT_ID);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class, self::FIELD_PROPERTY_ID);
    }

    public function scenes(): HasMany
    {
        return $this->hasMany(TourScene::class, TourScene::FIELD_TOUR_ID);
    }

    // Business Logic Methods
    public function isFeatured(): bool
    {
        return $this->is_featured;
    }

    public function isInternal(): bool
    {
        return $this->tour_type->isInternal();
    }

    public function getHotspotsCount(): int
    {
        return $this->scenes()->withCount('hotspots')->get()->sum('hotspots_count');
    }

    public function updateHotspotsCount(): void
    {
        // Placeholder for hotspots count update
        // Can be extended to update aggregate data if needed
    }
}


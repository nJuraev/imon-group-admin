<?php

declare(strict_types=1);

namespace App\Domain\Integration\Video\Models;

use App\Domain\Integration\Video\Enums\SceneType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $tour_id
 * @property string $scene_name
 * @property string $panorama_image
 * @property int $scene_order
 * @property array|null $initial_view
 * @property SceneType $scene_type
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property-read VirtualTour $tour
 * @property-read \Illuminate\Database\Eloquent\Collection|TourHotspot[] $hotspots
 */
class TourScene extends Model
{
    use HasFactory;

    public const TABLE_NAME = 'tour_scenes';
    public const OBJECT_TYPE = 'tour_scene';

    public const
        FIELD_ID = 'id',
        FIELD_TOUR_ID = 'tour_id',
        FIELD_SCENE_NAME = 'scene_name',
        FIELD_PANORAMA_IMAGE = 'panorama_image',
        FIELD_SCENE_ORDER = 'scene_order',
        FIELD_INITIAL_VIEW = 'initial_view',
        FIELD_SCENE_TYPE = 'scene_type',
        FIELD_LEVEL_COUNT = 'level_count',
        FIELD_FACE_SIZE = 'face_size',
        FIELD_TILE_SIZE = 'tile_size',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at';

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_TOUR_ID,
        self::FIELD_SCENE_NAME,
        self::FIELD_PANORAMA_IMAGE,
        self::FIELD_SCENE_ORDER,
        self::FIELD_INITIAL_VIEW,
        self::FIELD_SCENE_TYPE,
        self::FIELD_LEVEL_COUNT,
        self::FIELD_FACE_SIZE,
        self::FIELD_TILE_SIZE,
    ];

    protected $casts = [
        self::FIELD_INITIAL_VIEW => 'json',
        self::FIELD_SCENE_TYPE => SceneType::class,
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    // Relationships
    public function tour(): BelongsTo
    {
        return $this->belongsTo(VirtualTour::class, self::FIELD_TOUR_ID);
    }

    public function hotspots(): HasMany
    {
        return $this->hasMany(TourHotspot::class, TourHotspot::FIELD_SCENE_ID);
    }

    // Business Logic Methods
    public function isIndoor(): bool
    {
        return $this->scene_type->isIndoor();
    }

    public function isOutdoor(): bool
    {
        return $this->scene_type->isOutdoor();
    }

    public function updateHotspotsCount(): void
    {
        $this->tour->updateHotspotsCount();
    }
}


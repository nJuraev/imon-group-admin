<?php

declare(strict_types=1);

namespace App\Domain\Integration\Video\Models;

use App\Domain\Integration\Video\Enums\HotspotType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $scene_id
 * @property HotspotType $hotspot_type
 * @property float $position_x
 * @property float $position_y
 * @property string $title
 * @property string|null $description
 * @property int|null $target_scene_id
 * @property string|null $media_url
 * @property string|null $external_link
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property-read TourScene $scene
 * @property-read TourScene|null $targetScene
 */
class TourHotspot extends Model
{
    use HasFactory;

    public const TABLE_NAME = 'tour_hotspots';
    public const OBJECT_TYPE = 'tour_hotspot';

    public const
        FIELD_ID = 'id',
        FIELD_SCENE_ID = 'scene_id',
        FIELD_HOTSPOT_TYPE = 'hotspot_type',
        FIELD_POSITION_X = 'position_x',
        FIELD_POSITION_Y = 'position_y',
        FIELD_TITLE = 'title',
        FIELD_DESCRIPTION = 'description',
        FIELD_TARGET_SCENE_ID = 'target_scene_id',
        FIELD_MEDIA_URL = 'media_url',
        FIELD_EXTERNAL_LINK = 'external_link',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at';

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_SCENE_ID,
        self::FIELD_HOTSPOT_TYPE,
        self::FIELD_POSITION_X,
        self::FIELD_POSITION_Y,
        self::FIELD_TITLE,
        self::FIELD_DESCRIPTION,
        self::FIELD_TARGET_SCENE_ID,
        self::FIELD_MEDIA_URL,
        self::FIELD_EXTERNAL_LINK,
    ];

    protected $casts = [
        self::FIELD_HOTSPOT_TYPE => HotspotType::class,
        self::FIELD_POSITION_X => 'decimal:4',
        self::FIELD_POSITION_Y => 'decimal:4',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    // Relationships
    public function scene(): BelongsTo
    {
        return $this->belongsTo(TourScene::class, self::FIELD_SCENE_ID);
    }

    public function targetScene(): BelongsTo
    {
        return $this->belongsTo(TourScene::class, self::FIELD_TARGET_SCENE_ID);
    }

    // Business Logic Methods
    public function isNavigation(): bool
    {
        return $this->hotspot_type === HotspotType::NAVIGATION;
    }

    public function hasTarget(): bool
    {
        return $this->target_scene_id !== null || $this->external_link !== null;
    }

    public function requiresTarget(): bool
    {
        return $this->hotspot_type->requiresTarget();
    }

    protected static function booted(): void
    {
        static::created(function (TourHotspot $hotspot) {
            $hotspot->scene->updateHotspotsCount();
        });

        static::deleted(function (TourHotspot $hotspot) {
            $hotspot->scene->updateHotspotsCount();
        });
    }
}


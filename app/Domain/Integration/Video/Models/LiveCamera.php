<?php

declare(strict_types=1);

namespace App\Domain\Integration\Video\Models;

use App\Domain\Construction\Models\Project;
use App\Domain\Integration\Video\Enums\CameraPosition;
use App\Domain\Integration\Video\Enums\VideoQuality;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $project_id
 * @property string $camera_name
 * @property string|null $rtmp_url
 * @property string|null $hls_url
 * @property CameraPosition $position
 * @property bool $is_active
 * @property VideoQuality $quality
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property-read Project $project
 */
class LiveCamera extends Model
{
    use HasFactory;

    public const TABLE_NAME = 'live_cameras';
    public const OBJECT_TYPE = 'live_camera';

    public const
        FIELD_ID = 'id',
        FIELD_PROJECT_ID = 'project_id',
        FIELD_CAMERA_NAME = 'camera_name',
        FIELD_RTMP_URL = 'rtmp_url',
        FIELD_HLS_URL = 'hls_url',
        FIELD_POSITION = 'position',
        FIELD_IS_ACTIVE = 'is_active',
        FIELD_QUALITY = 'quality',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at';

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_PROJECT_ID,
        self::FIELD_CAMERA_NAME,
        self::FIELD_RTMP_URL,
        self::FIELD_HLS_URL,
        self::FIELD_POSITION,
        self::FIELD_IS_ACTIVE,
        self::FIELD_QUALITY,
    ];

    protected $casts = [
        self::FIELD_POSITION => CameraPosition::class,
        self::FIELD_QUALITY => VideoQuality::class,
        self::FIELD_IS_ACTIVE => 'boolean',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    // Relationships
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, self::FIELD_PROJECT_ID);
    }

    // Business Logic Methods
    public function isActive(): bool
    {
        return $this->is_active;
    }

    public function isMainView(): bool
    {
        return $this->position->isMainView();
    }

    public function getStreamUrl(): ?string
    {
        return $this->hls_url ?? $this->rtmp_url;
    }
}


<?php

declare(strict_types=1);

namespace App\Domain\Construction\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $project_id
 * @property string $type
 * @property string $name
 * @property string|null $address
 * @property array|null $coordinates
 * @property int|null $distance_meters
 * @property string|null $icon
 * @property string|null $description
 * @property string|null $website_url
 * @property string|null $phone
 * @property array|null $working_hours
 * @property float|null $rating
 * @property bool $is_featured
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property-read Project $project
 */
class ProjectInfrastructure extends Model
{
    use HasFactory;

    public const TABLE_NAME = 'project_infrastructure';
    public const OBJECT_TYPE = 'project_infrastructure';

    public const
        FIELD_ID = 'id',
        FIELD_PROJECT_ID = 'project_id',
        FIELD_TYPE = 'type',
        FIELD_NAME = 'name',
        FIELD_ADDRESS = 'address',
        FIELD_COORDINATES = 'coordinates',
        FIELD_DISTANCE_METERS = 'distance_meters',
        FIELD_ICON = 'icon',
        FIELD_DESCRIPTION = 'description',
        FIELD_WEBSITE_URL = 'website_url',
        FIELD_PHONE = 'phone',
        FIELD_WORKING_HOURS = 'working_hours',
        FIELD_RATING = 'rating',
        FIELD_IS_FEATURED = 'is_featured',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at';

    // Типы инфраструктуры
    public const TYPE_SHOP = 'shop';
    public const TYPE_GYM = 'gym';
    public const TYPE_PARK = 'park';
    public const TYPE_SCHOOL = 'school';
    public const TYPE_HOSPITAL = 'hospital';
    public const TYPE_TRANSPORT = 'transport';
    public const TYPE_RESTAURANT = 'restaurant';
    public const TYPE_ENTERTAINMENT = 'entertainment';
    public const TYPE_OTHER = 'other';

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_PROJECT_ID,
        self::FIELD_TYPE,
        self::FIELD_NAME,
        self::FIELD_ADDRESS,
        self::FIELD_COORDINATES,
        self::FIELD_DISTANCE_METERS,
        self::FIELD_ICON,
        self::FIELD_DESCRIPTION,
        self::FIELD_WEBSITE_URL,
        self::FIELD_PHONE,
        self::FIELD_WORKING_HOURS,
        self::FIELD_RATING,
        self::FIELD_IS_FEATURED,
    ];

    protected $casts = [
        self::FIELD_COORDINATES => 'json',
        self::FIELD_WORKING_HOURS => 'json',
        self::FIELD_RATING => 'decimal:1',
        self::FIELD_IS_FEATURED => 'boolean',
        self::FIELD_DISTANCE_METERS => 'integer',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    // Relationships
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, self::FIELD_PROJECT_ID);
    }

    // Business Logic Methods
    public function isFeatured(): bool
    {
        return $this->is_featured;
    }

    public function getDistanceInKm(): ?float
    {
        return $this->distance_meters ? round($this->distance_meters / 1000, 1) : null;
    }

    public function isNearby(int $maxDistanceMeters = 1000): bool
    {
        return $this->distance_meters ? $this->distance_meters <= $maxDistanceMeters : false;
    }

    public function hasCoordinates(): bool
    {
        return !empty($this->coordinates['lat']) && !empty($this->coordinates['lng']);
    }
}

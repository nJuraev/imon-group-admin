<?php

declare(strict_types=1);

namespace App\Domain\Construction\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * @property int $id
 * @property float|null $terrace_area
 * @property int $room_count
 * @property array|null $amenities
 * @property bool $private_elevator
 * @property bool $rooftop_access
 * @property bool $panoramic_windows
 * @property bool $smart_home
 * @property bool $wine_cellar
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property-read Property $property
 */
class PenthouseDetail extends Model
{
    use HasFactory;

    public const TABLE_NAME = 'penthouse_details';
    public const OBJECT_TYPE = 'penthouse_detail';

    public const
        FIELD_ID = 'id',
        FIELD_TERRACE_AREA = 'terrace_area',
        FIELD_ROOM_COUNT = 'room_count',
        FIELD_AMENITIES = 'amenities',
        FIELD_PRIVATE_ELEVATOR = 'private_elevator',
        FIELD_ROOFTOP_ACCESS = 'rooftop_access',
        FIELD_PANORAMIC_WINDOWS = 'panoramic_windows',
        FIELD_SMART_HOME = 'smart_home',
        FIELD_WINE_CELLAR = 'wine_cellar',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at';

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_TERRACE_AREA,
        self::FIELD_ROOM_COUNT,
        self::FIELD_AMENITIES,
        self::FIELD_PRIVATE_ELEVATOR,
        self::FIELD_ROOFTOP_ACCESS,
        self::FIELD_PANORAMIC_WINDOWS,
        self::FIELD_SMART_HOME,
        self::FIELD_WINE_CELLAR,
    ];

    protected $casts = [
        self::FIELD_TERRACE_AREA => 'decimal:2',
        self::FIELD_AMENITIES => 'json',
        self::FIELD_PRIVATE_ELEVATOR => 'boolean',
        self::FIELD_ROOFTOP_ACCESS => 'boolean',
        self::FIELD_PANORAMIC_WINDOWS => 'boolean',
        self::FIELD_SMART_HOME => 'boolean',
        self::FIELD_WINE_CELLAR => 'boolean',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    // Relationships
    public function property(): MorphOne
    {
        return $this->morphOne(Property::class, 'propertyable');
    }

    // Business Logic Methods
    public function isPremium(): bool
    {
        return $this->smart_home && $this->private_elevator && $this->panoramic_windows;
    }

    public function hasAmenity(string $amenity): bool
    {
        return in_array($amenity, $this->amenities ?? [], true);
    }

    public function getAmenitiesCount(): int
    {
        return count($this->amenities ?? []);
    }

    public function getTotalArea(): float
    {
        $property = $this->property;
        if (!$property) {
            return $this->terrace_area ?? 0;
        }

        return $property->area + ($this->terrace_area ?? 0);
    }
}


<?php

declare(strict_types=1);

namespace App\Domain\Construction\Models;

use App\Domain\Construction\Enums\ParkingLevel;
use App\Domain\Construction\Enums\ParkingType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * @property int $id
 * @property ParkingLevel $level
 * @property string|null $space_number
 * @property ParkingType $parking_type
 * @property array|null $dimensions
 * @property bool $has_charging_station
 * @property bool $access_card_required
 * @property bool $covered
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property-read Property $property
 */
class ParkingDetail extends Model
{
    use HasFactory;

    public const TABLE_NAME = 'parking_details';
    public const OBJECT_TYPE = 'parking_detail';

    public const
        FIELD_ID = 'id',
        FIELD_LEVEL = 'level',
        FIELD_SPACE_NUMBER = 'space_number',
        FIELD_PARKING_TYPE = 'parking_type',
        FIELD_DIMENSIONS = 'dimensions',
        FIELD_HAS_CHARGING_STATION = 'has_charging_station',
        FIELD_ACCESS_CARD_REQUIRED = 'access_card_required',
        FIELD_COVERED = 'covered',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at';

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_LEVEL,
        self::FIELD_SPACE_NUMBER,
        self::FIELD_PARKING_TYPE,
        self::FIELD_DIMENSIONS,
        self::FIELD_HAS_CHARGING_STATION,
        self::FIELD_ACCESS_CARD_REQUIRED,
        self::FIELD_COVERED,
    ];

    protected $casts = [
        self::FIELD_LEVEL => ParkingLevel::class,
        self::FIELD_PARKING_TYPE => ParkingType::class,
        self::FIELD_DIMENSIONS => 'json',
        self::FIELD_HAS_CHARGING_STATION => 'boolean',
        self::FIELD_ACCESS_CARD_REQUIRED => 'boolean',
        self::FIELD_COVERED => 'boolean',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    // Relationships
    public function property(): MorphOne
    {
        return $this->morphOne(Property::class, 'propertyable');
    }

    // Business Logic Methods
    public function isElectric(): bool
    {
        return $this->parking_type === ParkingType::ELECTRIC;
    }

    public function isAccessible(): bool
    {
        return $this->parking_type === ParkingType::DISABLED;
    }

    public function getArea(): ?float
    {
        if (!$this->dimensions) {
            return null;
        }

        $width = $this->dimensions['width'] ?? 0;
        $length = $this->dimensions['length'] ?? 0;

        return round($width * $length, 2);
    }
}


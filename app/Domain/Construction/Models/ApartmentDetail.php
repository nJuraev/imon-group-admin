<?php

declare(strict_types=1);

namespace App\Domain\Construction\Models;

use App\Domain\Construction\Enums\FinishingStatus;
use App\Domain\Construction\Enums\ViewType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * @property int $id
 * @property int $room_count
 * @property string|null $apartment_number
 * @property bool $has_balcony
 * @property ViewType|null $view_type
 * @property FinishingStatus|null $finishing_status
 * @property int|null $entrance_number
 * @property float|null $ceiling_height
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property-read Property $property
 */
class ApartmentDetail extends Model
{
    use HasFactory;

    public const TABLE_NAME = 'apartment_details';
    public const OBJECT_TYPE = 'apartment_detail';

    public const
        FIELD_ID = 'id',
        FIELD_ROOM_COUNT = 'room_count',
        FIELD_APARTMENT_NUMBER = 'apartment_number',
        FIELD_HAS_BALCONY = 'has_balcony',
        FIELD_VIEW_TYPE = 'view_type',
        FIELD_FINISHING_STATUS = 'finishing_status',
        FIELD_ENTRANCE_NUMBER = 'entrance_number',
        FIELD_CEILING_HEIGHT = 'ceiling_height',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at';

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_ROOM_COUNT,
        self::FIELD_APARTMENT_NUMBER,
        self::FIELD_HAS_BALCONY,
        self::FIELD_VIEW_TYPE,
        self::FIELD_FINISHING_STATUS,
        self::FIELD_ENTRANCE_NUMBER,
        self::FIELD_CEILING_HEIGHT,
    ];

    protected $casts = [
        self::FIELD_HAS_BALCONY => 'boolean',
        self::FIELD_VIEW_TYPE => ViewType::class,
        self::FIELD_FINISHING_STATUS => FinishingStatus::class,
        self::FIELD_CEILING_HEIGHT => 'decimal:1',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    // Relationships
    public function property(): MorphOne
    {
        return $this->morphOne(Property::class, 'propertyable');
    }

    // Business Logic Methods
    public function getRoomCountLabel(): string
    {
        return match ($this->room_count) {
            1 => '1-комнатная',
            2 => '2-комнатная',
            3 => '3-комнатная',
            4 => '4-комнатная',
            default => "{$this->room_count}-комнатная",
        };
    }

    public function isStudio(): bool
    {
        return $this->room_count === 1;
    }

    public function hasGoodView(): bool
    {
        return in_array($this->view_type, [ViewType::STREET, ViewType::PARK], true);
    }
}


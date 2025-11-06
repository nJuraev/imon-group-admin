<?php

declare(strict_types=1);

namespace App\Domain\Construction\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $external_id
 * @property int $project_id
 * @property string $name
 * @property string $identifier
 * @property int $floors
 * @property int $apartments_per_floor
 * @property int $total_apartments
 * @property int $sold_apartments
 * @property string $construction_status
 * @property array|null $amenities
 * @property string|null $description
 * @property float|null $ceiling_height
 * @property bool $has_elevator
 * @property bool $has_parking
 * @property \Carbon\Carbon|null $last_sync_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property-read Project $project
 * @property-read \Illuminate\Database\Eloquent\Collection|Property[] $properties
 */
class Block extends Model
{
    use HasFactory;

    public const TABLE_NAME = 'blocks';

    // Статусы строительства
    public const STATUS_PLANNING = 'planning';
    public const STATUS_FOUNDATION = 'foundation';
    public const STATUS_CONSTRUCTION = 'construction';
    public const STATUS_FINISHING = 'finishing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_DELIVERED = 'delivered';

    public const
        FIELD_ID = 'id',
        FIELD_EXTERNAL_ID = 'external_id',
        FIELD_PROJECT_ID = 'project_id',
        FIELD_NAME = 'name',
        FIELD_IDENTIFIER = 'identifier',
        FIELD_FLOORS = 'floors',
        FIELD_APARTMENTS_PER_FLOOR = 'apartments_per_floor',
        FIELD_TOTAL_APARTMENTS = 'total_apartments',
        FIELD_SOLD_APARTMENTS = 'sold_apartments',
        FIELD_CONSTRUCTION_STATUS = 'construction_status',
        FIELD_AMENITIES = 'amenities',
        FIELD_DESCRIPTION = 'description',
        FIELD_CEILING_HEIGHT = 'ceiling_height',
        FIELD_HAS_ELEVATOR = 'has_elevator',
        FIELD_HAS_PARKING = 'has_parking',
        FIELD_LAST_SYNC_AT = 'last_sync_at',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at';

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_EXTERNAL_ID,
        self::FIELD_PROJECT_ID,
        self::FIELD_NAME,
        self::FIELD_IDENTIFIER,
        self::FIELD_FLOORS,
        self::FIELD_APARTMENTS_PER_FLOOR,
        self::FIELD_TOTAL_APARTMENTS,
        self::FIELD_SOLD_APARTMENTS,
        self::FIELD_CONSTRUCTION_STATUS,
        self::FIELD_AMENITIES,
        self::FIELD_DESCRIPTION,
        self::FIELD_CEILING_HEIGHT,
        self::FIELD_HAS_ELEVATOR,
        self::FIELD_HAS_PARKING,
        self::FIELD_LAST_SYNC_AT,
    ];

    protected $casts = [
        self::FIELD_AMENITIES => 'json',
        self::FIELD_CEILING_HEIGHT => 'decimal:1',
        self::FIELD_FLOORS => 'integer',
        self::FIELD_APARTMENTS_PER_FLOOR => 'integer',
        self::FIELD_TOTAL_APARTMENTS => 'integer',
        self::FIELD_SOLD_APARTMENTS => 'integer',
        self::FIELD_HAS_ELEVATOR => 'boolean',
        self::FIELD_HAS_PARKING => 'boolean',
        self::FIELD_LAST_SYNC_AT => 'datetime',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    // Relationships
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, self::FIELD_PROJECT_ID);
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'block_id');
    }

    // Business Logic Methods
    public function isCompleted(): bool
    {
        return $this->construction_status === self::STATUS_COMPLETED;
    }

    public function isDelivered(): bool
    {
        return $this->construction_status === self::STATUS_DELIVERED;
    }

    public function getAvailableApartmentsCount(): int
    {
        return $this->properties()
            ->where('status', 'available')
            ->where('property_type', 'apartment')
            ->count();
    }

    public function getSoldApartmentsCount(): int
    {
        return $this->properties()
            ->where('status', 'sold')
            ->where('property_type', 'apartment')
            ->count();
    }

    public function updateSoldApartments(): void
    {
        $soldCount = $this->getSoldApartmentsCount();
        $this->update([self::FIELD_SOLD_APARTMENTS => $soldCount]);
    }

    public function getSalesProgress(): float
    {
        if ($this->total_apartments === 0) {
            return 0.0;
        }

        return round(($this->sold_apartments / $this->total_apartments) * 100, 2);
    }

    public function getConstructionStatusLabel(): string
    {
        return match ($this->construction_status) {
            self::STATUS_PLANNING => 'Планирование',
            self::STATUS_FOUNDATION => 'Фундамент',
            self::STATUS_CONSTRUCTION => 'Строительство',
            self::STATUS_FINISHING => 'Отделка',
            self::STATUS_COMPLETED => 'Завершен',
            self::STATUS_DELIVERED => 'Сдан',
            default => 'Не определен'
        };
    }

    public function hasAmenity(string $amenity): bool
    {
        return in_array($amenity, $this->amenities ?? [], true);
    }

    public function getAmenitiesList(): array
    {
        return $this->amenities ?? [];
    }

    public static function getAvailableStatuses(): array
    {
        return [
            self::STATUS_PLANNING,
            self::STATUS_FOUNDATION,
            self::STATUS_CONSTRUCTION,
            self::STATUS_FINISHING,
            self::STATUS_COMPLETED,
            self::STATUS_DELIVERED,
        ];
    }

    // Scope методы
    public function scopeByProject($query, int $projectId)
    {
        return $query->where(self::FIELD_PROJECT_ID, $projectId);
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where(self::FIELD_CONSTRUCTION_STATUS, $status);
    }

    public function scopeCompleted($query)
    {
        return $query->where(self::FIELD_CONSTRUCTION_STATUS, self::STATUS_COMPLETED);
    }

    public function scopeInConstruction($query)
    {
        return $query->whereIn(self::FIELD_CONSTRUCTION_STATUS, [
            self::STATUS_FOUNDATION,
            self::STATUS_CONSTRUCTION,
            self::STATUS_FINISHING,
        ]);
    }
}

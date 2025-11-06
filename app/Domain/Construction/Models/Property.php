<?php

declare(strict_types=1);

namespace App\Domain\Construction\Models;

use App\Domain\Construction\Enums\PropertyStatus;
use App\Domain\Construction\Enums\PropertyType;
use App\Domain\Financial\Models\Sale;
use App\Domain\Integration\Video\Models\VirtualTour;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property string $external_id
 * @property int $project_id
 * @property PropertyType $property_type
 * @property int|null $block_id
 * @property float $area
 * @property int|null $floor
 * @property float $price_per_sqm
 * @property PropertyStatus $status
 * @property int $propertyable_id
 * @property string $propertyable_type
 * @property \Carbon\Carbon|null $last_sync_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property-read Project $project
 * @property-read Block|null $block
 * @property-read Model $propertyable
 * @property-read \Illuminate\Database\Eloquent\Collection|Sale[] $sales
 * @property-read \Illuminate\Database\Eloquent\Collection|VirtualTour[] $virtualTours
 * @property-read float $total_price
 * @property-read \Spatie\MediaLibrary\MediaCollections\Models\Collections\MediaCollection $media
 */
class Property extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    public const TABLE_NAME = 'properties';
    public const OBJECT_TYPE = 'property';

    public const
        FIELD_ID = 'id',
        FIELD_EXTERNAL_ID = 'external_id',
        FIELD_PROJECT_ID = 'project_id',
        FIELD_PROPERTY_TYPE = 'property_type',
        FIELD_BLOCK_ID = 'block_id',
        FIELD_AREA = 'area',
        FIELD_FLOOR = 'floor',
        FIELD_PRICE_PER_SQM = 'price_per_sqm',
        FIELD_STATUS = 'status',
        FIELD_PROPERTYABLE_ID = 'propertyable_id',
        FIELD_PROPERTYABLE_TYPE = 'propertyable_type',
        FIELD_LAST_SYNC_AT = 'last_sync_at',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at';

    // Медиа коллекции
    public const MEDIA_COLLECTION_LAYOUT = 'layout';              // План/планировка квартиры (floor plan)
    public const MEDIA_COLLECTION_INTERIOR_PHOTO = 'interior_photo'; // Фото дизайна/интерьера квартиры

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_EXTERNAL_ID,
        self::FIELD_PROJECT_ID,
        self::FIELD_PROPERTY_TYPE,
        self::FIELD_BLOCK_ID,
        self::FIELD_AREA,
        self::FIELD_FLOOR,
        self::FIELD_PRICE_PER_SQM,
        self::FIELD_STATUS,
        self::FIELD_PROPERTYABLE_ID,
        self::FIELD_PROPERTYABLE_TYPE,
        self::FIELD_LAST_SYNC_AT,
    ];

    protected $casts = [
        self::FIELD_PROPERTY_TYPE => PropertyType::class,
        self::FIELD_STATUS => PropertyStatus::class,
        self::FIELD_AREA => 'decimal:2',
        self::FIELD_PRICE_PER_SQM => 'decimal:2',
        self::FIELD_BLOCK_ID => 'integer',
        self::FIELD_LAST_SYNC_AT => 'datetime',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    // Relationships
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, self::FIELD_PROJECT_ID);
    }

    public function block(): BelongsTo
    {
        return $this->belongsTo(Block::class, self::FIELD_BLOCK_ID);
    }

    public function propertyable(): MorphTo
    {
        return $this->morphTo();
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, Sale::FIELD_PROPERTY_ID);
    }

    public function virtualTours(): HasMany
    {
        return $this->hasMany(VirtualTour::class, VirtualTour::FIELD_PROPERTY_ID);
    }

    // Accessors
    public function getTotalPriceAttribute(): float
    {
        return round($this->area * $this->price_per_sqm, 2);
    }

    // Business Logic Methods
    public function isAvailable(): bool
    {
        return $this->status === PropertyStatus::AVAILABLE;
    }

    public function isSold(): bool
    {
        return $this->status === PropertyStatus::SOLD;
    }

    public function markAsSold(): void
    {
        $this->update([self::FIELD_STATUS => PropertyStatus::SOLD]);
    }

    public function reserve(): void
    {
        if (!$this->isAvailable()) {
            throw new \Exception('Property is not available for reservation');
        }

        $this->update([self::FIELD_STATUS => PropertyStatus::RESERVED]);
    }

    public function release(): void
    {
        if ($this->status !== PropertyStatus::RESERVED) {
            throw new \Exception('Property is not reserved');
        }

        $this->update([self::FIELD_STATUS => PropertyStatus::AVAILABLE]);
    }

    // Media Methods
    public function registerMediaCollections(): void
    {
        // Layout - single file (план/планировка квартиры)
        $this->addMediaCollection(self::MEDIA_COLLECTION_LAYOUT)
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/jpg', 'image/webp'])
            ->singleFile()
            ->useDisk('public');

        // Interior photos - multiple files (фото дизайна/интерьера)
        $this->addMediaCollection(self::MEDIA_COLLECTION_INTERIOR_PHOTO)
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/jpg', 'image/webp'])
            ->useDisk('public');
    }

    public function registerMediaConversions(Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(300)
            ->height(300)
            ->format('webp')
            ->quality(85)
            ->sharpen(10)
            ->performOnCollections([
                self::MEDIA_COLLECTION_LAYOUT,
                self::MEDIA_COLLECTION_INTERIOR_PHOTO,
            ]);

        $this->addMediaConversion('large')
            ->width(1200)
            ->height(800)
            ->format('webp')
            ->quality(90)
            ->sharpen(10)
            ->performOnCollections([
                self::MEDIA_COLLECTION_INTERIOR_PHOTO,
            ]);
    }

    public function addLayout($file): Media
    {
        return $this->addMediaFromRequest($file)
            ->toMediaCollection(self::MEDIA_COLLECTION_LAYOUT);
    }

    public function addInteriorPhoto($file): Media
    {
        return $this->addMediaFromRequest($file)
            ->toMediaCollection(self::MEDIA_COLLECTION_INTERIOR_PHOTO);
    }

    public function getLayout(): ?Media
    {
        return $this->getFirstMedia(self::MEDIA_COLLECTION_LAYOUT);
    }

    public function getInteriorPhotos()
    {
        return $this->getMedia(self::MEDIA_COLLECTION_INTERIOR_PHOTO);
    }

    public function getAllPropertyMedia()
    {
        return $this->getMedia();
    }

    public function hasPropertyMedia(string $collectionName): bool
    {
        return $this->getMedia($collectionName)->isNotEmpty();
    }

    public function getMediaCount(string $collectionName): int
    {
        return $this->getMedia($collectionName)->count();
    }

    // Block-related methods
    public function getBlockName(): ?string
    {
        return $this->block?->name;
    }

    public function getBlockIdentifier(): ?string
    {
        return $this->block?->identifier;
    }

    public function hasBlock(): bool
    {
        return $this->block_id !== null;
    }

    public function isInBlock(string $blockIdentifier): bool
    {
        return $this->block?->identifier === $blockIdentifier;
    }
}


<?php

declare(strict_types=1);

namespace App\Domain\Construction\Models;

use App\Domain\Client\Models\Client;
use App\Domain\Construction\Enums\ProjectStatus;
use App\Domain\Integration\Video\Models\VirtualTour;
use App\Domain\Shared\Models\City;
use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property ProjectStatus $status
 * @property string|null $address
 * @property int $apartments_count
 * @property float|null $price_from
 * @property string|null $delivery_quarter
 * @property string|null $class_type
 * @property string $building_type
 * @property float|null $ceiling_height
 * @property array|null $location_coordinates
 * @property float|null $budget
 * @property \Carbon\Carbon|null $start_date
 * @property \Carbon\Carbon|null $planned_end_date
 * @property \Carbon\Carbon|null $actual_end_date
 * @property int $completion_percentage
 * @property string|null $external_id
 * @property \Carbon\Carbon|null $last_sync_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 * 
 * @property-read City|null $city
 * @property-read \Illuminate\Database\Eloquent\Collection|ProjectFeature[] $features
 * @property-read \Illuminate\Database\Eloquent\Collection|ProjectInfrastructure[] $infrastructure
 * @property-read \Illuminate\Database\Eloquent\Collection|Property[] $properties
 * @property-read \Illuminate\Database\Eloquent\Collection|Block[] $blocks
 * @property-read \Illuminate\Database\Eloquent\Collection|VirtualTour[] $virtualTours
 * @property-read \Illuminate\Database\Eloquent\Collection|Media[] $media
 */
class Project extends Model implements HasMedia
{
    use HasFactory, SoftDeletes, InteractsWithMedia;

    public const TABLE_NAME = 'projects';
    public const OBJECT_TYPE = 'project';

    // Классы недвижимости
    public const CLASS_ECONOMY = 'economy';
    public const CLASS_COMFORT = 'comfort';
    public const CLASS_COMFORT_PLUS = 'comfort_plus';
    public const CLASS_BUSINESS = 'business';
    public const CLASS_PREMIUM = 'premium';

    // Типы зданий
    public const BUILDING_TYPE_PANEL = 'panel';
    public const BUILDING_TYPE_BRICK = 'brick';
    public const BUILDING_TYPE_MONOLITH = 'monolith';
    public const BUILDING_TYPE_FRAME = 'frame';

    public const
        FIELD_ID = 'id',
        FIELD_EXTERNAL_ID = 'external_id',
        FIELD_TITLE = 'title',
        FIELD_DESCRIPTION = 'description',
        FIELD_SOLD = 'sold',
        FIELD_RESERVED = 'reserved',
        FIELD_FREE = 'free',
        FIELD_CITY_ID = 'city_id',
        FIELD_STATUS = 'status',
        FIELD_ADDRESS = 'address',
        FIELD_APARTMENTS_COUNT = 'apartments_count',
        FIELD_PRICE_FROM = 'price_from',
        FIELD_DELIVERY_QUARTER = 'delivery_quarter',
        FIELD_CLASS_TYPE = 'class_type',
        FIELD_BUILDING_TYPE = 'building_type',
        FIELD_CEILING_HEIGHT = 'ceiling_height',
        FIELD_LOCATION_COORDINATES = 'location_coordinates',
        FIELD_BUDGET = 'budget',
        FIELD_START_DATE = 'start_date',
        FIELD_PLANNED_END_DATE = 'planned_end_date',
        FIELD_ACTUAL_END_DATE = 'actual_end_date',
        FIELD_COMPLETION_PERCENTAGE = 'completion_percentage',
        FIELD_LAST_SYNC_AT = 'last_sync_at',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at',
        FIELD_DELETED_AT = 'deleted_at';

    // Медиа коллекции
    public const MEDIA_COLLECTION_BLUEPRINTS = 'blueprints';
    public const MEDIA_COLLECTION_DOCUMENTS = 'documents';
    public const MEDIA_COLLECTION_PHOTOS = 'photos';
    public const MEDIA_COLLECTION_LOGO = 'logo';
    public const MEDIA_COLLECTION_360_TOUR = '360_tour';
    public const MEDIA_COLLECTION_GENPLAN_2D = 'genplan_2d';
    public const MEDIA_COLLECTION_GENPLAN_3D = 'genplan_3d';

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_EXTERNAL_ID,
        self::FIELD_TITLE,
        self::FIELD_DESCRIPTION,
        self::FIELD_SOLD,
        self::FIELD_RESERVED,
        self::FIELD_FREE,
        self::FIELD_CITY_ID,
        self::FIELD_STATUS,
        self::FIELD_ADDRESS,
        self::FIELD_APARTMENTS_COUNT,
        self::FIELD_PRICE_FROM,
        self::FIELD_DELIVERY_QUARTER,
        self::FIELD_CLASS_TYPE,
        self::FIELD_BUILDING_TYPE,
        self::FIELD_CEILING_HEIGHT,
        self::FIELD_LOCATION_COORDINATES,
        self::FIELD_BUDGET,
        self::FIELD_START_DATE,
        self::FIELD_PLANNED_END_DATE,
        self::FIELD_ACTUAL_END_DATE,
        self::FIELD_COMPLETION_PERCENTAGE,
        self::FIELD_LAST_SYNC_AT,
    ];

    protected $casts = [
        self::FIELD_STATUS => ProjectStatus::class,
        self::FIELD_SOLD => 'integer',
        self::FIELD_RESERVED => 'integer',
        self::FIELD_FREE => 'integer',
        self::FIELD_LOCATION_COORDINATES => 'json',
        self::FIELD_PRICE_FROM => 'decimal:2',
        self::FIELD_CEILING_HEIGHT => 'decimal:1',
        self::FIELD_BUDGET => 'decimal:2',
        self::FIELD_START_DATE => 'date',
        self::FIELD_PLANNED_END_DATE => 'date',
        self::FIELD_ACTUAL_END_DATE => 'date',
        self::FIELD_COMPLETION_PERCENTAGE => 'integer',
        self::FIELD_LAST_SYNC_AT => 'datetime',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
        self::FIELD_DELETED_AT => 'datetime',
    ];

    // Relationships

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, self::FIELD_CITY_ID);
    }

    public function features(): HasMany
    {
        return $this->hasMany(ProjectFeature::class, ProjectFeature::FIELD_PROJECT_ID);
    }

    public function infrastructure(): HasMany
    {
        return $this->hasMany(ProjectInfrastructure::class, ProjectInfrastructure::FIELD_PROJECT_ID);
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, Property::FIELD_PROJECT_ID);
    }

    public function virtualTours(): HasMany
    {
        return $this->hasMany(VirtualTour::class, 'project_id');
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(Block::class, Block::FIELD_PROJECT_ID);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(\App\Domain\Financial\Models\Sale::class, 'project_id');
    }

    public function installmentPlans(): HasMany
    {
        return $this->hasMany(\App\Domain\Financial\Models\ProjectInstallmentPlan::class, 'project_id');
    }

    /*public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, Task::FIELD_PROJECT_ID);
    }

    public function cameras(): HasMany
    {
        return $this->hasMany(Camera::class, Camera::FIELD_PROJECT_ID);
    }*/

    // Media Collections
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::MEDIA_COLLECTION_BLUEPRINTS)
            ->acceptsMimeTypes(['application/pdf', 'image/jpeg', 'image/png'])
            ->useDisk('public');

        $this->addMediaCollection(self::MEDIA_COLLECTION_DOCUMENTS)
            ->acceptsMimeTypes(['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])
            ->useDisk('public');

        $this->addMediaCollection(self::MEDIA_COLLECTION_PHOTOS)
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/gif', 'image/webp'])
            ->useDisk('public');

        $this->addMediaCollection(self::MEDIA_COLLECTION_LOGO)
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/svg+xml'])
            ->singleFile()
            ->useDisk('public');


        $this->addMediaCollection(self::MEDIA_COLLECTION_360_TOUR)
            ->acceptsMimeTypes(['application/zip', 'text/html', 'application/octet-stream'])
            ->useDisk('public');

        $this->addMediaCollection(self::MEDIA_COLLECTION_GENPLAN_2D)
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/svg+xml'])
            ->singleFile()
            ->useDisk('public');

        $this->addMediaCollection(self::MEDIA_COLLECTION_GENPLAN_3D)
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/svg+xml'])
            ->singleFile()
            ->useDisk('public');
    }

    public function registerMediaConversions(Media $media = null): void
    {
        // Photo conversions - optimized for web display
        $this->addMediaConversion('thumb')
            ->width(300)
            ->height(300)
            ->format('webp')
            ->quality(85)
            ->sharpen(10)
            ->performOnCollections(self::MEDIA_COLLECTION_PHOTOS);

        $this->addMediaConversion('preview')
            ->width(800)
            ->height(600)
            ->format('webp')
            ->quality(90)
            ->sharpen(10)
            ->performOnCollections(self::MEDIA_COLLECTION_PHOTOS, self::MEDIA_COLLECTION_BLUEPRINTS);

        // Logo conversions
        $this->addMediaConversion('logo_small')
            ->width(200)
            ->height(200)
            ->format('webp')
            ->quality(90)
            ->sharpen(10)
            ->performOnCollections(self::MEDIA_COLLECTION_LOGO);

        $this->addMediaConversion('logo_medium')
            ->width(400)
            ->height(400)
            ->format('webp')
            ->quality(90)
            ->sharpen(10)
            ->performOnCollections(self::MEDIA_COLLECTION_LOGO);
    }

    // Business Logic Methods
    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    public function isCompleted(): bool
    {
        return $this->status === ProjectStatus::COMPLETED;
    }

    public function updateCompletion(): void
    {
        // TODO: Implement task-based completion when Task model is created
        // For now, calculate based on properties sold vs total
        $totalProperties = $this->properties()->count();
        
        if ($totalProperties === 0) {
            $this->update([self::FIELD_COMPLETION_PERCENTAGE => 0]);
            return;
        }

        $soldProperties = $this->properties()
            ->where('status', 'sold')
            ->count();

        $percentage = (int) round(($soldProperties / $totalProperties) * 100);
        
        $this->update([self::FIELD_COMPLETION_PERCENTAGE => $percentage]);

        // Автоматически завершить проект если все объекты проданы
        if ($percentage === 100 && $this->status !== ProjectStatus::COMPLETED) {
            $this->update([
                self::FIELD_STATUS => ProjectStatus::COMPLETED,
                self::FIELD_ACTUAL_END_DATE => now(),
            ]);
        }
    }

    public function isOverdue(): bool
    {
        return $this->planned_end_date && 
               $this->planned_end_date->isPast() && 
               !$this->isCompleted();
    }

    public function getDaysUntilDeadline(): ?int
    {
        if (!$this->planned_end_date || $this->isCompleted()) {
            return null;
        }

        return (int) now()->diffInDays($this->planned_end_date, false);
    }

    // Real Estate specific methods
    public function hasCoordinates(): bool
    {
        return !empty($this->location_coordinates['lat']) && !empty($this->location_coordinates['lng']);
    }

    public function getCoordinates(): ?array
    {
        return $this->hasCoordinates() ? $this->location_coordinates : null;
    }


    public function getFeaturedFeatures(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->features()->where('is_featured', true)->orderBy('sort_order')->get();
    }

    public function getNearbyInfrastructure(int $maxDistanceMeters = 1000): \Illuminate\Database\Eloquent\Collection
    {
        return $this->infrastructure()
            ->where('distance_meters', '<=', $maxDistanceMeters)
            ->orderBy('distance_meters')
            ->get();
    }

    public function getAvailableApartmentsCount(): int
    {
        return $this->properties()
            ->where('status', 'available')
            ->where('property_type', 'apartment')
            ->count();
    }

    public function getPriceRange(): array
    {
        $minPrice = $this->properties()
            ->where('status', 'available')
            ->min('price_per_sqm');
        
        $maxPrice = $this->properties()
            ->where('status', 'available')
            ->max('price_per_sqm');

        return [
            'min' => $minPrice,
            'max' => $maxPrice,
            'from' => $this->price_from
        ];
    }

    public function getBlocksCount(): int
    {
        return $this->blocks()->count();
    }

    public function getCompletedBlocksCount(): int
    {
        return $this->blocks()->completed()->count();
    }

    public function getBlocksProgress(): float
    {
        $totalBlocks = $this->getBlocksCount();
        
        if ($totalBlocks === 0) {
            return 0.0;
        }

        $completedBlocks = $this->getCompletedBlocksCount();
        
        return round(($completedBlocks / $totalBlocks) * 100, 2);
    }

    public function isLuxuryClass(): bool
    {
        return in_array($this->class_type, [self::CLASS_BUSINESS, self::CLASS_PREMIUM], true);
    }

    public function getClassLabel(): string
    {
        return match ($this->class_type) {
            self::CLASS_ECONOMY => 'Эконом',
            self::CLASS_COMFORT => 'Комфорт',
            self::CLASS_COMFORT_PLUS => 'Комфорт+',
            self::CLASS_BUSINESS => 'Бизнес',
            self::CLASS_PREMIUM => 'Премиум',
            default => 'Не указан'
        };
    }

    public function getBuildingTypeLabel(): string
    {
        return match ($this->building_type) {
            self::BUILDING_TYPE_PANEL => 'Панельный',
            self::BUILDING_TYPE_BRICK => 'Кирпичный',
            self::BUILDING_TYPE_MONOLITH => 'Монолитный',
            self::BUILDING_TYPE_FRAME => 'Каркасный',
            default => 'Не указан'
        };
    }
}

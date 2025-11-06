<?php

declare(strict_types=1);

namespace App\Domain\News\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Модель новостей компании
 * 
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string $content
 * @property string|null $excerpt
 * @property string $category
 * @property bool $is_featured
 * @property bool $is_active
 * @property int $views_count
 * @property \Carbon\Carbon|null $published_at
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 */
class News extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    public const TABLE_NAME = 'news';
    public const OBJECT_TYPE = 'news';

    public const MEDIA_COLLECTION_FEATURED_IMAGE = 'featured_image';

    protected $table = self::TABLE_NAME;
    protected const FIELD_ID = 'id';
    protected const FIELD_TITLE = 'title';
    protected const FIELD_SLUG = 'slug';
    protected const FIELD_CONTENT = 'content';
    protected const FIELD_EXCERPT = 'excerpt';
    protected const FIELD_CATEGORY = 'category';
    protected const FIELD_IS_FEATURED = 'is_featured';
    protected const FIELD_IS_ACTIVE = 'is_active';
    protected const FIELD_VIEWS_COUNT = 'views_count';
    protected const FIELD_PUBLISHED_AT = 'published_at';
    protected const FIELD_CREATED_AT = 'created_at';
    protected const FIELD_UPDATED_AT = 'updated_at';

    protected $fillable = [
        self::FIELD_ID,
        self::FIELD_TITLE,
        self::FIELD_SLUG,
        self::FIELD_CONTENT,
        self::FIELD_EXCERPT,
        self::FIELD_CATEGORY,
        self::FIELD_IS_FEATURED,
        self::FIELD_IS_ACTIVE,
        self::FIELD_VIEWS_COUNT,
        self::FIELD_PUBLISHED_AT,
        self::FIELD_CREATED_AT,
        self::FIELD_UPDATED_AT,
    ];

    protected $casts = [
        self::FIELD_IS_FEATURED => 'boolean',
        self::FIELD_IS_ACTIVE => 'boolean',
        self::FIELD_VIEWS_COUNT => 'integer',
        self::FIELD_PUBLISHED_AT => 'datetime'
    ];

    /**
     * Категории новостей
     */
    public const CATEGORIES = [
        'company_news' => 'Новости компании',
        'promotions' => 'Акции',
        'events' => 'События'
    ];

    /**
     * Boot модели
     */
    protected static function boot()
    {
        parent::boot();

        // Автоматическое создание slug при создании
        static::creating(function ($news) {
            if (empty($news->slug)) {
                $news->slug = Str::slug($news->title);
            }
        });

        // Автоматическое создание excerpt если не задано
        static::creating(function ($news) {
            if (empty($news->excerpt) && !empty($news->content)) {
                $news->excerpt = Str::limit(strip_tags($news->content), 150);
            }
        });
    }

    /**
     * Scope: только активные новости
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where(self::FIELD_IS_ACTIVE, true);
    }

    /**
     * Scope: только опубликованные новости
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull(self::FIELD_PUBLISHED_AT)
                    ->where(self::FIELD_PUBLISHED_AT, '<=', now());
    }

    /**
     * Scope: рекомендуемые новости
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where(self::FIELD_IS_FEATURED, true);
    }

    /**
     * Scope: по категории
     */
    public function scopeCategory(Builder $query, string $category): Builder
    {
        return $query->where(self::FIELD_CATEGORY, $category);
    }

    /**
     * Scope: последние новости
     */
    public function scopeLatest(Builder $query): Builder
    {
        return $query->orderBy(self::FIELD_PUBLISHED_AT, 'desc');
    }

    /**
     * Получить название категории
     */
    public function getCategoryNameAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    /**
     * Получить отформатированную дату публикации
     */
    public function getFormattedPublishedDateAttribute(): string
    {
        return $this->published_at ? $this->published_at->format('d.m.Y') : '';
    }

    /**
     * Получить краткое содержание для карточки
     */
    public function getCardExcerptAttribute(): string
    {
        return $this->excerpt ?: Str::limit(strip_tags($this->content), 120);
    }

    /**
     * Увеличить счетчик просмотров
     */
    public function incrementViews(): void
    {
        $this->increment(self::FIELD_VIEWS_COUNT);
    }

    /**
     * Проверить, опубликована ли новость
     */
    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at <= now();
    }

    /**
     * Проверить, активна ли новость
     */
    public function isActive(): bool
    {
        return $this->is_active === true;
    }

    // Media Collections
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::MEDIA_COLLECTION_FEATURED_IMAGE)
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/jpg', 'image/webp'])
            ->singleFile()
            ->useDisk('public');
    }

    public function registerMediaConversions(Media $media = null): void
    {
        // Thumbnail conversion - for list views
        $this->addMediaConversion('thumb')
            ->width(300)
            ->height(300)
            ->format('jpg') // Use JPG instead of WebP for compatibility
            ->quality(85)
            ->sharpen(10)
            ->nonQueued() // Generate immediately without queue
            ->performOnCollections(self::MEDIA_COLLECTION_FEATURED_IMAGE);

        // Preview conversion - for detail views
        $this->addMediaConversion('preview')
            ->width(800)
            ->height(600)
            ->format('jpg') // Use JPG instead of WebP for compatibility
            ->quality(90)
            ->sharpen(10)
            ->nonQueued() // Generate immediately without queue
            ->performOnCollections(self::MEDIA_COLLECTION_FEATURED_IMAGE);

        // Large conversion - for full size display
        $this->addMediaConversion('large')
            ->width(1200)
            ->height(800)
            ->format('jpg') // Use JPG instead of WebP for compatibility
            ->quality(90)
            ->sharpen(10)
            ->nonQueued() // Generate immediately without queue
            ->performOnCollections(self::MEDIA_COLLECTION_FEATURED_IMAGE);
    }

    /**
     * Get featured image
     */
    public function getFeaturedImage(): ?Media
    {
        return $this->getFirstMedia(self::MEDIA_COLLECTION_FEATURED_IMAGE);
    }

    /**
     * Get featured image URL
     */
    public function getFeaturedImageUrl(?string $conversion = null): ?string
    {
        $media = $this->getFeaturedImage();
        
        if (!$media) {
            return null;
        }

        // If no conversion requested, return original
        if (!$conversion) {
            return $media->getUrl();
        }

        // Check if conversion exists, fallback to original if not
        try {
            return $media->hasGeneratedConversion($conversion) 
                ? $media->getUrl($conversion) 
                : $media->getUrl();
        } catch (\Exception $e) {
            // If conversion fails, return original
            return $media->getUrl();
        }
    }
}


<?php

declare(strict_types=1);

namespace App\Domain\Construction\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $project_id
 * @property string $feature_type
 * @property string $name
 * @property string|null $icon
 * @property string|null $description
 * @property bool $is_featured
 * @property int $sort_order
 * @property bool $is_active
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property-read Project $project
 */
class ProjectFeature extends Model
{
    use HasFactory;

    public const TABLE_NAME = 'project_features';
    public const OBJECT_TYPE = 'project_feature';

    public const
        FIELD_ID = 'id',
        FIELD_PROJECT_ID = 'project_id',
        FIELD_FEATURE_TYPE = 'feature_type',
        FIELD_NAME = 'name',
        FIELD_ICON = 'icon',
        FIELD_DESCRIPTION = 'description',
        FIELD_IS_FEATURED = 'is_featured',
        FIELD_SORT_ORDER = 'sort_order',
        FIELD_IS_ACTIVE = 'is_active',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at';

    // Типы особенностей
    public const TYPE_COMMERCIAL = 'commercial';
    public const TYPE_AMENITY = 'amenity';
    public const TYPE_SECURITY = 'security';
    public const TYPE_INFRASTRUCTURE = 'infrastructure';
    public const TYPE_TRANSPORT = 'transport';
    public const TYPE_UTILITIES = 'utilities';

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_PROJECT_ID,
        self::FIELD_FEATURE_TYPE,
        self::FIELD_NAME,
        self::FIELD_ICON,
        self::FIELD_DESCRIPTION,
        self::FIELD_IS_FEATURED,
        self::FIELD_SORT_ORDER,
        self::FIELD_IS_ACTIVE,
    ];

    protected $casts = [
        self::FIELD_IS_FEATURED => 'boolean',
        self::FIELD_IS_ACTIVE => 'boolean',
        self::FIELD_SORT_ORDER => 'integer',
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

    public function isFeatured(): bool
    {
        return $this->is_featured;
    }
}

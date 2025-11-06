<?php

declare(strict_types=1);

namespace App\Domain\Shared\Models;

use App\Domain\Client\Models\Client;
use App\Domain\Construction\Models\Project;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string|null $region
 * @property bool $is_active
 * @property int $sort_order
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property-read \Illuminate\Database\Eloquent\Collection|Client[] $clients
 * @property-read \Illuminate\Database\Eloquent\Collection|Project[] $projects
 */
class City extends Model
{
    use HasFactory;

    public const TABLE_NAME = 'cities';
    public const OBJECT_TYPE = 'city';

    public const
        FIELD_ID = 'id',
        FIELD_NAME = 'name',
        FIELD_REGION = 'region',
        FIELD_IS_ACTIVE = 'is_active',
        FIELD_SORT_ORDER = 'sort_order',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at';

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_NAME,
        self::FIELD_REGION,
        self::FIELD_IS_ACTIVE,
        self::FIELD_SORT_ORDER,
    ];

    protected $casts = [
        self::FIELD_IS_ACTIVE => 'boolean',
        self::FIELD_SORT_ORDER => 'integer',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    // Relationships
    public function clients(): HasMany
    {
        return $this->hasMany(Client::class, Client::FIELD_CITY_ID);
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class, Project::FIELD_CITY_ID);
    }

    // Business Logic Methods
    public function isActive(): bool
    {
        return $this->is_active;
    }

    public function getFullLocationAttribute(): string
    {
        return $this->region ? "{$this->name}, {$this->region}" : $this->name;
    }
}


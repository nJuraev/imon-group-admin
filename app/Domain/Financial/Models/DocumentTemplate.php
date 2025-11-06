<?php

declare(strict_types=1);

namespace App\Domain\Financial\Models;

use App\Domain\Financial\Enums\DocumentType;
use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property DocumentType $document_type
 * @property string $template_path
 * @property array $variables
 * @property string|null $description
 * @property bool $is_active
 * @property string $version
 * @property int $created_by
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property-read User $createdBy
 * @property-read \Illuminate\Database\Eloquent\Collection|Document[] $documents
 */
class DocumentTemplate extends Model
{
    use HasFactory;

    public const TABLE_NAME = 'document_templates';
    public const OBJECT_TYPE = 'document_template';

    public const
        FIELD_ID = 'id',
        FIELD_NAME = 'name',
        FIELD_DOCUMENT_TYPE = 'document_type',
        FIELD_TEMPLATE_PATH = 'template_path',
        FIELD_VARIABLES = 'variables',
        FIELD_DESCRIPTION = 'description',
        FIELD_IS_ACTIVE = 'is_active',
        FIELD_VERSION = 'version',
        FIELD_CREATED_BY = 'created_by',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at';

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_NAME,
        self::FIELD_DOCUMENT_TYPE,
        self::FIELD_TEMPLATE_PATH,
        self::FIELD_VARIABLES,
        self::FIELD_DESCRIPTION,
        self::FIELD_IS_ACTIVE,
        self::FIELD_VERSION,
        self::FIELD_CREATED_BY,
    ];

    protected $casts = [
        self::FIELD_DOCUMENT_TYPE => DocumentType::class,
        self::FIELD_VARIABLES => 'json',
        self::FIELD_IS_ACTIVE => 'boolean',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    // Relationships
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, self::FIELD_CREATED_BY);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, Document::FIELD_TEMPLATE_ID);
    }

    // Business Logic Methods
    public function isActive(): bool
    {
        return $this->is_active;
    }

    public function hasVariable(string $variable): bool
    {
        return in_array($variable, $this->variables, true);
    }

    public function getRequiredVariables(): array
    {
        return $this->variables;
    }
}

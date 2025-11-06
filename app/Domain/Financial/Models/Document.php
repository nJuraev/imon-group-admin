<?php

declare(strict_types=1);

namespace App\Domain\Financial\Models;

use App\Domain\Financial\Enums\DocumentStatus;
use App\Domain\Financial\Enums\DocumentType;
use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property int $id
 * @property int $documentable_id
 * @property string $documentable_type
 * @property DocumentType $document_type
 * @property string|null $document_number
 * @property string $title
 * @property string|null $file_path
 * @property int|null $file_size
 * @property string|null $mime_type
 * @property int|null $template_id
 * @property \Carbon\Carbon|null $generated_at
 * @property \Carbon\Carbon|null $signed_at
 * @property DocumentStatus $status
 * @property int $version
 * @property array|null $metadata
 * @property int $created_by
 * @property int|null $approved_by
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property-read Model $documentable
 * @property-read DocumentTemplate|null $template
 * @property-read User $createdBy
 * @property-read User|null $approvedBy
 */
class Document extends Model
{
    use HasFactory;

    public const TABLE_NAME = 'documents';
    public const OBJECT_TYPE = 'document';

    public const
        FIELD_ID = 'id',
        FIELD_DOCUMENTABLE_ID = 'documentable_id',
        FIELD_DOCUMENTABLE_TYPE = 'documentable_type',
        FIELD_DOCUMENT_TYPE = 'document_type',
        FIELD_DOCUMENT_NUMBER = 'document_number',
        FIELD_TITLE = 'title',
        FIELD_FILE_PATH = 'file_path',
        FIELD_FILE_SIZE = 'file_size',
        FIELD_MIME_TYPE = 'mime_type',
        FIELD_TEMPLATE_ID = 'template_id',
        FIELD_GENERATED_AT = 'generated_at',
        FIELD_SIGNED_AT = 'signed_at',
        FIELD_STATUS = 'status',
        FIELD_VERSION = 'version',
        FIELD_METADATA = 'metadata',
        FIELD_CREATED_BY = 'created_by',
        FIELD_APPROVED_BY = 'approved_by',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at';

    // Business constants
    public const DEFAULT_VERSION = 1;
    public const MAX_FILE_SIZE_MB = 50;

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_DOCUMENTABLE_ID,
        self::FIELD_DOCUMENTABLE_TYPE,
        self::FIELD_DOCUMENT_TYPE,
        self::FIELD_DOCUMENT_NUMBER,
        self::FIELD_TITLE,
        self::FIELD_FILE_PATH,
        self::FIELD_FILE_SIZE,
        self::FIELD_MIME_TYPE,
        self::FIELD_TEMPLATE_ID,
        self::FIELD_GENERATED_AT,
        self::FIELD_SIGNED_AT,
        self::FIELD_STATUS,
        self::FIELD_VERSION,
        self::FIELD_METADATA,
        self::FIELD_CREATED_BY,
        self::FIELD_APPROVED_BY,
    ];

    protected $casts = [
        self::FIELD_DOCUMENT_TYPE => DocumentType::class,
        self::FIELD_STATUS => DocumentStatus::class,
        self::FIELD_FILE_SIZE => 'integer',
        self::FIELD_VERSION => 'integer',
        self::FIELD_METADATA => 'json',
        self::FIELD_GENERATED_AT => 'datetime',
        self::FIELD_SIGNED_AT => 'datetime',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    // Relationships
    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(DocumentTemplate::class, self::FIELD_TEMPLATE_ID);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, self::FIELD_CREATED_BY);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, self::FIELD_APPROVED_BY);
    }

    // Scopes
    public function scopeByType(Builder $query, DocumentType $type): Builder
    {
        return $query->where(self::FIELD_DOCUMENT_TYPE, $type);
    }

    public function scopeByStatus(Builder $query, DocumentStatus $status): Builder
    {
        return $query->where(self::FIELD_STATUS, $status);
    }

    public function scopeSigned(Builder $query): Builder
    {
        return $query->where(self::FIELD_STATUS, DocumentStatus::SIGNED);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn(self::FIELD_STATUS, [
            DocumentStatus::DRAFT,
            DocumentStatus::GENERATED,
            DocumentStatus::SIGNED,
        ]);
    }

    public function scopeWithFile(Builder $query): Builder
    {
        return $query->whereNotNull(self::FIELD_FILE_PATH);
    }

    // Business Logic Methods
    public function isEditable(): bool
    {
        return $this->status->isEditable();
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    public function isSigned(): bool
    {
        return $this->status === DocumentStatus::SIGNED;
    }

    public function hasFile(): bool
    {
        return !empty($this->file_path) && $this->file_size > 0;
    }

    public function canBeGenerated(): bool
    {
        return $this->status === DocumentStatus::DRAFT && $this->template !== null;
    }

    public function canBeSigned(): bool
    {
        return $this->status === DocumentStatus::GENERATED && 
               $this->document_type->requiresSignature() &&
               $this->hasFile();
    }

    public function generate(): void
    {
        if (!$this->canBeGenerated()) {
            throw new \Exception('Document cannot be generated');
        }

        $this->update([
            self::FIELD_STATUS => DocumentStatus::GENERATED,
            self::FIELD_GENERATED_AT => now(),
        ]);
    }

    public function sign(User $user): void
    {
        if (!$this->canBeSigned()) {
            throw new \Exception('Document cannot be signed');
        }

        $this->update([
            self::FIELD_STATUS => DocumentStatus::SIGNED,
            self::FIELD_SIGNED_AT => now(),
            self::FIELD_APPROVED_BY => $user->id,
        ]);
    }

    public function archive(): void
    {
        if (!$this->isSigned()) {
            throw new \Exception('Only signed documents can be archived');
        }

        $this->update([
            self::FIELD_STATUS => DocumentStatus::ARCHIVED,
        ]);
    }

    public function cancel(): void
    {
        if ($this->isSigned()) {
            throw new \Exception('Signed documents cannot be cancelled');
        }

        $this->update([
            self::FIELD_STATUS => DocumentStatus::CANCELLED,
        ]);
    }

    public function createNewVersion(): Document
    {
        $newDocument = $this->replicate([
            self::FIELD_ID,
            self::FIELD_GENERATED_AT,
            self::FIELD_SIGNED_AT,
            self::FIELD_APPROVED_BY,
            self::FIELD_CREATED_AT,
            self::FIELD_UPDATED_AT,
        ]);

        $newDocument->forceFill([
            self::FIELD_STATUS => DocumentStatus::DRAFT,
            self::FIELD_VERSION => $this->version + 1,
            self::FIELD_FILE_PATH => null,
            self::FIELD_FILE_SIZE => null,
            self::FIELD_MIME_TYPE => null,
        ]);

        $newDocument->save();

        return $newDocument;
    }

    public function getFileSizeInMB(): float
    {
        return $this->file_size ? round($this->file_size / 1024 / 1024, 2) : 0;
    }

    public function getFileExtension(): ?string
    {
        if (!$this->file_path) {
            return null;
        }

        return pathinfo($this->file_path, PATHINFO_EXTENSION);
    }

    public function isContract(): bool
    {
        return $this->document_type === DocumentType::CONTRACT;
    }

    public function isCertificate(): bool
    {
        return $this->document_type === DocumentType::CERTIFICATE;
    }

    public function isInvoice(): bool
    {
        return $this->document_type === DocumentType::INVOICE;
    }
}

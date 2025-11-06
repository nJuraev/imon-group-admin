<?php

declare(strict_types=1);

namespace App\Domain\Client\Models;

use App\Domain\Client\Enums\InterestType;
use App\Domain\Client\Enums\LeadSource;
use App\Domain\Client\Enums\LeadStatus;
use App\Domain\Construction\Models\Project;
use App\Domain\Construction\Models\Property;
use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string|null $external_id
 * @property string $name
 * @property string $phone
 * @property string|null $email
 * @property InterestType $interest_type
 * @property int|null $project_id
 * @property int|null $property_id
 * @property array|null $budget_range
 * @property string|null $message
 * @property LeadSource $source
 * @property LeadStatus $status
 * @property int|null $manager_id
 * @property int|null $client_id
 * @property \Carbon\Carbon|null $follow_up_date
 * @property \Carbon\Carbon|null $contacted_at
 * @property \Carbon\Carbon|null $converted_at
 * @property string|null $notes
 * @property \Carbon\Carbon|null $last_sync_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property-read Project|null $project
 * @property-read Property|null $property
 * @property-read User|null $manager
 * @property-read Client|null $client
 * @property-read string $formatted_budget
 * @property-read int $days_since_created
 * @property-read bool $is_overdue
 */
class LeadForm extends Model
{
    use HasFactory;

    public const TABLE_NAME = 'lead_forms';
    public const OBJECT_TYPE = 'lead_form';

    public const
        FIELD_ID = 'id',
        FIELD_EXTERNAL_ID = 'external_id',
        FIELD_NAME = 'name',
        FIELD_PHONE = 'phone',
        FIELD_EMAIL = 'email',
        FIELD_INTEREST_TYPE = 'interest_type',
        FIELD_PROJECT_ID = 'project_id',
        FIELD_PROPERTY_ID = 'property_id',
        FIELD_BUDGET_RANGE = 'budget_range',
        FIELD_MESSAGE = 'message',
        FIELD_SOURCE = 'source',
        FIELD_STATUS = 'status',
        FIELD_MANAGER_ID = 'manager_id',
        FIELD_CLIENT_ID = 'client_id',
        FIELD_FOLLOW_UP_DATE = 'follow_up_date',
        FIELD_CONTACTED_AT = 'contacted_at',
        FIELD_CONVERTED_AT = 'converted_at',
        FIELD_NOTES = 'notes',
        FIELD_LAST_SYNC_AT = 'last_sync_at',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at';

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_EXTERNAL_ID,
        self::FIELD_NAME,
        self::FIELD_PHONE,
        self::FIELD_EMAIL,
        self::FIELD_INTEREST_TYPE,
        self::FIELD_PROJECT_ID,
        self::FIELD_PROPERTY_ID,
        self::FIELD_BUDGET_RANGE,
        self::FIELD_MESSAGE,
        self::FIELD_SOURCE,
        self::FIELD_STATUS,
        self::FIELD_MANAGER_ID,
        self::FIELD_CLIENT_ID,
        self::FIELD_FOLLOW_UP_DATE,
        self::FIELD_CONTACTED_AT,
        self::FIELD_CONVERTED_AT,
        self::FIELD_NOTES,
        self::FIELD_LAST_SYNC_AT,
    ];

    protected $casts = [
        self::FIELD_INTEREST_TYPE => InterestType::class,
        self::FIELD_SOURCE => LeadSource::class,
        self::FIELD_STATUS => LeadStatus::class,
        self::FIELD_BUDGET_RANGE => 'array',
        self::FIELD_FOLLOW_UP_DATE => 'datetime',
        self::FIELD_CONTACTED_AT => 'datetime',
        self::FIELD_CONVERTED_AT => 'datetime',
        self::FIELD_LAST_SYNC_AT => 'datetime',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    // Relationships
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, self::FIELD_PROJECT_ID);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class, self::FIELD_PROPERTY_ID);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, self::FIELD_MANAGER_ID);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, self::FIELD_CLIENT_ID);
    }

    // Accessors
    public function getFormattedBudgetAttribute(): string
    {
        if (!$this->budget_range || !is_array($this->budget_range)) {
            return 'Не указан';
        }

        $min = $this->budget_range['min'] ?? null;
        $max = $this->budget_range['max'] ?? null;

        if ($min && $max) {
            return sprintf('%s - %s сомони', number_format($min, 0, '.', ' '), number_format($max, 0, '.', ' '));
        }

        if ($min) {
            return sprintf('От %s сомони', number_format($min, 0, '.', ' '));
        }

        if ($max) {
            return sprintf('До %s сомони', number_format($max, 0, '.', ' '));
        }

        return 'Не указан';
    }

    public function getDaysSinceCreatedAttribute(): int
    {
        return (int) $this->created_at->diffInDays(now());
    }

    public function getIsOverdueAttribute(): bool
    {
        if (!$this->follow_up_date) {
            return false;
        }

        return $this->follow_up_date->isPast() && $this->status->isActive();
    }

    // Business Logic Methods
    public function isNew(): bool
    {
        return $this->status === LeadStatus::NEW;
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    public function isFinal(): bool
    {
        return $this->status->isFinal();
    }

    public function canBeContacted(): bool
    {
        return $this->status->canBeContacted();
    }

    public function canBeSold(): bool
    {
        return $this->status->canBeSold();
    }

    public function isSold(): bool
    {
        return $this->status === LeadStatus::SOLD;
    }

    public function isQualified(): bool
    {
        return $this->status === LeadStatus::QUALIFIED;
    }

    public function hasManager(): bool
    {
        return $this->manager_id !== null;
    }

    public function hasClient(): bool
    {
        return $this->client_id !== null;
    }

    public function needsFollowUp(): bool
    {
        if (!$this->follow_up_date) {
            return false;
        }

        return $this->follow_up_date->isToday() || $this->follow_up_date->isPast();
    }

    public function markAsQualified(): void
    {
        $this->update([
            self::FIELD_STATUS => LeadStatus::QUALIFIED,
        ]);
    }

    public function markAsSold(Client $client): void
    {
        $this->update([
            self::FIELD_STATUS => LeadStatus::SOLD,
            self::FIELD_CLIENT_ID => $client->id,
            self::FIELD_CONVERTED_AT => now(),
        ]);
    }

    public function assignToManager(User $manager): void
    {
        $this->update([
            self::FIELD_MANAGER_ID => $manager->id,
            self::FIELD_STATUS => LeadStatus::IN_PROGRESS,
        ]);
    }

    public function takeInWork(User $manager): void
    {
        $this->update([
            self::FIELD_MANAGER_ID => $manager->id,
            self::FIELD_STATUS => LeadStatus::IN_PROGRESS,
        ]);
    }

    public function putOnHold(): void
    {
        $this->update([
            self::FIELD_STATUS => LeadStatus::ON_HOLD,
        ]);
    }

    public function canBeTakenInWork(): bool
    {
        return $this->status === LeadStatus::NEW && $this->manager_id === null;
    }

    public function isOnHold(): bool
    {
        return $this->status === LeadStatus::ON_HOLD;
    }

    public function setFollowUpDate(\Carbon\Carbon $date): void
    {
        $this->update([
            self::FIELD_FOLLOW_UP_DATE => $date,
        ]);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->whereIn(self::FIELD_STATUS, [
            LeadStatus::NEW->value,
            LeadStatus::IN_PROGRESS->value,
            LeadStatus::ON_HOLD->value,
            LeadStatus::QUALIFIED->value,
        ]);
    }

    public function scopeNew($query)
    {
        return $query->where(self::FIELD_STATUS, LeadStatus::NEW->value);
    }

    public function scopeOverdue($query)
    {
        return $query->where(self::FIELD_FOLLOW_UP_DATE, '<', now())
            ->whereIn(self::FIELD_STATUS, [
                LeadStatus::NEW->value,
                LeadStatus::IN_PROGRESS->value,
                LeadStatus::ON_HOLD->value,
                LeadStatus::QUALIFIED->value,
            ]);
    }

    public function scopeUnassigned($query)
    {
        return $query->whereNull(self::FIELD_MANAGER_ID);
    }

    public function scopeByManager($query, int $managerId)
    {
        return $query->where(self::FIELD_MANAGER_ID, $managerId);
    }

    public function scopeBySource($query, LeadSource $source)
    {
        return $query->where(self::FIELD_SOURCE, $source->value);
    }

    public function scopeByInterestType($query, InterestType $interestType)
    {
        return $query->where(self::FIELD_INTEREST_TYPE, $interestType->value);
    }

    public function scopeByProject($query, int $projectId)
    {
        return $query->where(self::FIELD_PROJECT_ID, $projectId);
    }

    public function scopeSold($query)
    {
        return $query->where(self::FIELD_STATUS, LeadStatus::SOLD->value);
    }

    public function scopeQualified($query)
    {
        return $query->where(self::FIELD_STATUS, LeadStatus::QUALIFIED->value);
    }

    public function scopeOnHold($query)
    {
        return $query->where(self::FIELD_STATUS, LeadStatus::ON_HOLD->value);
    }

    public function scopeAvailableForTaking($query)
    {
        return $query->where(self::FIELD_STATUS, LeadStatus::NEW->value)
            ->whereNull(self::FIELD_MANAGER_ID);
    }

    public function scopeCreatedBetween($query, \Carbon\Carbon $from, \Carbon\Carbon $to)
    {
        return $query->whereBetween(self::FIELD_CREATED_AT, [$from, $to]);
    }
}


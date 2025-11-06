<?php

declare(strict_types=1);

namespace App\Domain\Client\Models;

use App\Domain\Client\Enums\ClientStatus;
use App\Domain\Client\Enums\Gender;
use App\Domain\Financial\Models\Sale;
use App\Domain\Shared\Models\City;
use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property string|null $external_id
 * @property int|null $user_id
 * @property string $first_name
 * @property string $last_name
 * @property string|null $middle_name
 * @property string $phone
 * @property string|null $email
 * @property int|null $city_id
 * @property string|null $passport_series
 * @property string|null $passport_authority
 * @property \Carbon\Carbon|null $passport_issued_date
 * @property string|null $tax_id
 * @property Gender|null $gender
 * @property \Carbon\Carbon|null $birth_date
 * @property string|null $notes
 * @property bool $sms_notifications_enabled
 * @property ClientStatus $status
 * @property string|null $source
 * @property \Carbon\Carbon|null $last_sync_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property-read User|null $user
 * @property-read City|null $city
 * @property-read \Illuminate\Database\Eloquent\Collection|Sale[] $sales
 * @property-read \Illuminate\Database\Eloquent\Collection|LeadForm[] $leadForms
 * @property-read \Illuminate\Database\Eloquent\Collection|Media[] $media
 * @property-read string $full_name
 */
class Client extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    public const TABLE_NAME = 'clients';
    public const OBJECT_TYPE = 'client';

    public const
        FIELD_ID = 'id',
        FIELD_EXTERNAL_ID = 'external_id',
        FIELD_USER_ID = 'user_id',
        FIELD_FIRST_NAME = 'first_name',
        FIELD_LAST_NAME = 'last_name',
        FIELD_MIDDLE_NAME = 'middle_name',
        FIELD_PHONE = 'phone',
        FIELD_EMAIL = 'email',
        FIELD_CITY_ID = 'city_id',
        FIELD_PASSPORT_SERIES = 'passport_series',
        FIELD_PASSPORT_AUTHORITY = 'passport_authority',
        FIELD_PASSPORT_ISSUED_DATE = 'passport_issued_date',
        FIELD_TAX_ID = 'tax_id',
        FIELD_GENDER = 'gender',
        FIELD_BIRTH_DATE = 'birth_date',
        FIELD_NOTES = 'notes',
        FIELD_SMS_NOTIFICATIONS_ENABLED = 'sms_notifications_enabled',
        FIELD_STATUS = 'status',
        FIELD_SOURCE = 'source',
        FIELD_LAST_SYNC_AT = 'last_sync_at',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at';

    // Медиа коллекции
    public const MEDIA_COLLECTION_PASSPORT = 'passport_documents';
    public const MEDIA_COLLECTION_CERTIFICATES = 'certificates';
    public const MEDIA_COLLECTION_OTHER = 'other_documents';

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_EXTERNAL_ID,
        self::FIELD_USER_ID,
        self::FIELD_FIRST_NAME,
        self::FIELD_LAST_NAME,
        self::FIELD_MIDDLE_NAME,
        self::FIELD_PHONE,
        self::FIELD_EMAIL,
        self::FIELD_CITY_ID,
        self::FIELD_PASSPORT_SERIES,
        self::FIELD_PASSPORT_AUTHORITY,
        self::FIELD_PASSPORT_ISSUED_DATE,
        self::FIELD_TAX_ID,
        self::FIELD_GENDER,
        self::FIELD_BIRTH_DATE,
        self::FIELD_NOTES,
        self::FIELD_SMS_NOTIFICATIONS_ENABLED,
        self::FIELD_STATUS,
        self::FIELD_SOURCE,
        self::FIELD_LAST_SYNC_AT,
    ];

    protected $casts = [
        self::FIELD_GENDER => Gender::class,
        self::FIELD_STATUS => ClientStatus::class,
        self::FIELD_PASSPORT_ISSUED_DATE => 'date',
        self::FIELD_BIRTH_DATE => 'date',
        self::FIELD_SMS_NOTIFICATIONS_ENABLED => 'boolean',
        self::FIELD_LAST_SYNC_AT => 'datetime',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, self::FIELD_USER_ID);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, self::FIELD_CITY_ID);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, Sale::FIELD_CLIENT_ID);
    }

    public function leadForms(): HasMany
    {
        return $this->hasMany(LeadForm::class, LeadForm::FIELD_CLIENT_ID);
    }

    // Media Collections
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::MEDIA_COLLECTION_PASSPORT)
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'application/pdf'])
            ->useDisk('private');

        $this->addMediaCollection(self::MEDIA_COLLECTION_CERTIFICATES)
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'application/pdf'])
            ->useDisk('private');

        $this->addMediaCollection(self::MEDIA_COLLECTION_OTHER)
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'application/pdf', 'application/msword'])
            ->useDisk('private');
    }

    // Accessors
    public function getFullNameAttribute(): string
    {
        $parts = array_filter([
            $this->last_name,
            $this->first_name,
            $this->middle_name,
        ]);

        return implode(' ', $parts);
    }

    // Business Logic Methods
    public function isActive(): bool
    {
        return $this->status === ClientStatus::ACTIVE;
    }

    public function canLogin(): bool
    {
        return $this->status->canLogin() && $this->user_id !== null;
    }

    public function getAge(): ?int
    {
        if (!$this->birth_date) {
            return null;
        }

        return $this->birth_date->age;
    }
}


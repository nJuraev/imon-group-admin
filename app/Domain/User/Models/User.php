<?php

declare(strict_types=1);

namespace App\Domain\User\Models;

use App\Domain\User\Enums\UserRole;
use App\Domain\User\Enums\UserStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Laravel\Sanctum\HasApiTokens;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string|null $position
 * @property string|null $department
 * @property UserRole $role
 * @property UserStatus $status
 * @property bool $is_active
 * @property \Carbon\Carbon|null $email_verified_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property-read \Illuminate\Database\Eloquent\Collection|\Spatie\Permission\Models\Permission[] $permissions
 * @property-read \Illuminate\Database\Eloquent\Collection|\Spatie\Permission\Models\Role[] $roles
 * @property-read \Illuminate\Database\Eloquent\Collection|Media[] $media
 * @property-read Media|null $avatar
 */
class User extends Authenticatable implements HasMedia
{
    use HasFactory, Notifiable, HasRoles, HasApiTokens, InteractsWithMedia;

    protected $guard_name = 'sanctum';

    public const TABLE_NAME = 'users';
    public const OBJECT_TYPE = 'user';

    public const
        FIELD_ID = 'id',
        FIELD_NAME = 'name',
        FIELD_EMAIL = 'email',
        FIELD_PHONE = 'phone',
        FIELD_POSITION = 'position',
        FIELD_DEPARTMENT = 'department',
        FIELD_ROLE = 'role',
        FIELD_STATUS = 'status',
        FIELD_IS_ACTIVE = 'is_active',
        FIELD_EMAIL_VERIFIED_AT = 'email_verified_at',
        FIELD_PASSWORD = 'password',
        FIELD_REMEMBER_TOKEN = 'remember_token',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at';

    // Медиа коллекции
    public const MEDIA_COLLECTION_AVATAR = 'avatar';

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_NAME,
        self::FIELD_EMAIL,
        self::FIELD_PHONE,
        self::FIELD_POSITION,
        self::FIELD_DEPARTMENT,
        self::FIELD_ROLE,
        self::FIELD_STATUS,
        self::FIELD_IS_ACTIVE,
        self::FIELD_PASSWORD,
    ];

    protected $hidden = [
        self::FIELD_PASSWORD,
        self::FIELD_REMEMBER_TOKEN,
    ];

    protected $casts = [
        self::FIELD_EMAIL_VERIFIED_AT => 'datetime',
        self::FIELD_PASSWORD => 'hashed',
        self::FIELD_ROLE => UserRole::class,
        self::FIELD_STATUS => UserStatus::class,
        self::FIELD_IS_ACTIVE => 'boolean',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::MEDIA_COLLECTION_AVATAR)
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/gif'])
            ->useDisk('public');
    }

    public function registerMediaConversions(Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(150)
            ->height(150)
            ->sharpen(10)
            ->performOnCollections(self::MEDIA_COLLECTION_AVATAR);

        $this->addMediaConversion('medium')
            ->width(300)
            ->height(300)
            ->sharpen(10)
            ->performOnCollections(self::MEDIA_COLLECTION_AVATAR);
    }

    // Accessors
    public function getAvatarAttribute(): ?Media
    {
        return $this->getFirstMedia(self::MEDIA_COLLECTION_AVATAR);
    }


    public function getFullNameAttribute(): string
    {
        return $this->name;
    }

    public function getInitialsAttribute(): string
    {
        $words = explode(' ', $this->name);
        $initials = '';
        
        foreach ($words as $word) {
            if (!empty($word)) {
                $initials .= mb_strtoupper(mb_substr($word, 0, 1));
            }
        }
        
        return mb_substr($initials, 0, 2);
    }

    // Business Logic Methods
    public function canAccessAdmin(): bool
    {
        info("can access" . $this->role->canAccessAdmin());
        info("info can login ". $this->status->canLogin());
        return $this->role->canAccessAdmin() && $this->status->canLogin();
    }

    public function hasUserRole(UserRole $role): bool
    {
        return $this->role === $role;
    }

    public function activate(): void
    {
        $this->update([
            self::FIELD_STATUS => UserStatus::ACTIVE,
            self::FIELD_IS_ACTIVE => true,
        ]);
    }

    public function deactivate(): void
    {
        $this->update([
            self::FIELD_STATUS => UserStatus::INACTIVE,
            self::FIELD_IS_ACTIVE => false,
        ]);
    }

    public function suspend(): void
    {
        $this->update([
            self::FIELD_STATUS => UserStatus::SUSPENDED,
            self::FIELD_IS_ACTIVE => false,
        ]);
    }
}

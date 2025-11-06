<?php

declare(strict_types=1);

namespace App\Domain\Financial\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $address
 * @property string|null $phone
 * @property string|null $email
 * @property array|null $working_hours
 * @property array|null $coordinates
 * @property bool $is_main
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property-read \Illuminate\Database\Eloquent\Collection|CashOrder[] $cashOrders
 */
class SalesOffice extends Model
{
    use HasFactory;

    public const TABLE_NAME = 'sales_offices';
    public const OBJECT_TYPE = 'sales_office';

    public const
        FIELD_ID = 'id',
        FIELD_NAME = 'name',
        FIELD_ADDRESS = 'address',
        FIELD_PHONE = 'phone',
        FIELD_EMAIL = 'email',
        FIELD_WORKING_HOURS = 'working_hours',
        FIELD_COORDINATES = 'coordinates',
        FIELD_IS_MAIN = 'is_main',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at';

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_NAME,
        self::FIELD_ADDRESS,
        self::FIELD_PHONE,
        self::FIELD_EMAIL,
        self::FIELD_WORKING_HOURS,
        self::FIELD_COORDINATES,
        self::FIELD_IS_MAIN,
    ];

    protected $casts = [
        self::FIELD_WORKING_HOURS => 'json',
        self::FIELD_COORDINATES => 'json',
        self::FIELD_IS_MAIN => 'boolean',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    // Relationships
    public function cashOrders(): HasMany
    {
        return $this->hasMany(CashOrder::class, CashOrder::FIELD_SALES_OFFICE_ID);
    }

    // Business Logic Methods
    public function isMain(): bool
    {
        return $this->is_main;
    }

    public function supportsLanguage(string $language): bool
    {
        return in_array($language, $this->languages ?? [], true);
    }

    public function isOpenNow(): bool
    {
        if (!$this->working_hours) {
            return false;
        }

        $now = now();
        $dayOfWeek = strtolower($now->format('D'));
        
        $todayHours = $this->working_hours[$dayOfWeek] ?? null;
        if (!$todayHours) {
            return false;
        }

        [$start, $end] = explode('-', $todayHours);
        $currentTime = $now->format('H:i');

        return $currentTime >= $start && $currentTime <= $end;
    }
}


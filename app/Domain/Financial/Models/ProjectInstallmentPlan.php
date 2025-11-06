<?php

declare(strict_types=1);

namespace App\Domain\Financial\Models;

use App\Domain\Construction\Models\Project;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string|null $external_id
 * @property int $project_id
 * @property string $name
 * @property float $down_payment_percent
 * @property float $price_per_sqm
 * @property int $duration_months
 * @property bool $is_active
 * @property float|null $min_area
 * @property string|null $description
 * @property int $sort_order
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property \Carbon\Carbon|null $last_sync_at
 * 
 * @property-read Project $project
 * @property-read \Illuminate\Database\Eloquent\Collection|Sale[] $sales
 */
class ProjectInstallmentPlan extends Model
{
    use HasFactory;

    public const TABLE_NAME = 'project_installment_plans';
    public const OBJECT_TYPE = 'project_installment_plan';

    public const
        FIELD_ID = 'id',
        FIELD_EXTERNAL_ID = 'external_id',
        FIELD_PROJECT_ID = 'project_id',
        FIELD_NAME = 'name',
        FIELD_DOWN_PAYMENT_PERCENT = 'down_payment_percent',
        FIELD_PRICE_PER_SQM = 'price_per_sqm',
        FIELD_DURATION_MONTHS = 'duration_months',
        FIELD_IS_ACTIVE = 'is_active',
        FIELD_MIN_AREA = 'min_area',
        FIELD_DESCRIPTION = 'description',
        FIELD_SORT_ORDER = 'sort_order',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at',
        FIELD_LAST_SYNC_AT = 'last_sync_at';

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_EXTERNAL_ID,
        self::FIELD_PROJECT_ID,
        self::FIELD_NAME,
        self::FIELD_DOWN_PAYMENT_PERCENT,
        self::FIELD_PRICE_PER_SQM,
        self::FIELD_DURATION_MONTHS,
        self::FIELD_IS_ACTIVE,
        self::FIELD_MIN_AREA,
        self::FIELD_DESCRIPTION,
        self::FIELD_SORT_ORDER,
        self::FIELD_LAST_SYNC_AT,
    ];

    protected $casts = [
        self::FIELD_DOWN_PAYMENT_PERCENT => 'decimal:2',
        self::FIELD_PRICE_PER_SQM => 'decimal:2',
        self::FIELD_DURATION_MONTHS => 'integer',
        self::FIELD_IS_ACTIVE => 'boolean',
        self::FIELD_MIN_AREA => 'decimal:2',
        self::FIELD_SORT_ORDER => 'integer',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
        self::FIELD_LAST_SYNC_AT => 'datetime',
    ];

    // Relationships
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, self::FIELD_PROJECT_ID);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, Sale::FIELD_PROJECT_INSTALLMENT_PLAN_ID);
    }

    // Business Logic Methods
    public function isActive(): bool
    {
        return $this->is_active;
    }

    public function calculateTotalPrice(float $area): float
    {
        return round($area * $this->price_per_sqm, 2);
    }

    public function isApplicableForArea(float $area): bool
    {
        if ($this->min_area === null) {
            return true;
        }

        return $area >= $this->min_area;
    }

    public function calculateDownPayment(float $area): float
    {
        $totalPrice = $this->calculateTotalPrice($area);
        return round($totalPrice * ($this->down_payment_percent / 100), 2);
    }

    public function calculateMonthlyPayment(float $area): float
    {
        if ($this->duration_months <= 0) {
            return 0;
        }

        $totalPrice = $this->calculateTotalPrice($area);
        $downPayment = $this->calculateDownPayment($area);
        $remainingAmount = $totalPrice - $downPayment;

        return round($remainingAmount / $this->duration_months, 2);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where(self::FIELD_IS_ACTIVE, true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy(self::FIELD_SORT_ORDER);
    }
}


<?php

declare(strict_types=1);

namespace App\Domain\Financial\Models;

use App\Domain\Client\Models\Client;
use App\Domain\Construction\Models\Project;
use App\Domain\Construction\Models\Property;
use App\Domain\Financial\Enums\SaleStatus;
use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * @property int $id
 * @property string|null $external_id
 * @property int $project_id
 * @property int $property_id
 * @property int $client_id
 * @property int $manager_id
 * @property int $contract_number
 * @property float $price_per_sqm
 * @property float $total_price
 * @property float|null $discount_amount
 * @property float $final_price
 * @property \Carbon\Carbon $sale_date
 * @property float $remaining_balance
 * @property SaleStatus $status
 * @property float|null $commission_rate
 * @property float|null $commission_amount
 * @property bool $commission_paid
 * @property \Carbon\Carbon|null $expected_completion_date
 * @property \Carbon\Carbon|null $contract_signed_at
 * @property string|null $notes
 * @property \Carbon\Carbon|null $last_sync_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property-read Project $project
 * @property-read Property $property
 * @property-read Client $client
 * @property-read User $manager
 * @property-read PaymentPlan|null $paymentPlan
 * @property-read \Illuminate\Database\Eloquent\Collection|PaymentSchedule[] $paymentSchedules
 * @property-read \Illuminate\Database\Eloquent\Collection|Payment[] $payments
 * @property-read \Illuminate\Database\Eloquent\Collection|Document[] $documents
 */
class Sale extends Model
{
    use HasFactory;

    public const TABLE_NAME = 'sales';
    public const OBJECT_TYPE = 'sale';

    public const
        FIELD_ID = 'id',
        FIELD_EXTERNAL_ID = 'external_id',
        FIELD_PROJECT_ID = 'project_id',
        FIELD_PROPERTY_ID = 'property_id',
        FIELD_CLIENT_ID = 'client_id',
        FIELD_MANAGER_ID = 'manager_id',
        FIELD_CONTRACT_NUMBER = 'contract_number',
        FIELD_PRICE_PER_SQM = 'price_per_sqm',
        FIELD_TOTAL_PRICE = 'total_price',
        FIELD_DISCOUNT_AMOUNT = 'discount_amount',
        FIELD_FINAL_PRICE = 'final_price',
        FIELD_SALE_DATE = 'sale_date',
        FIELD_REMAINING_BALANCE = 'remaining_balance',
        FIELD_STATUS = 'status',
        FIELD_EXPECTED_COMPLETION_DATE = 'expected_completion_date',
        FIELD_CONTRACT_SIGNED_AT = 'contract_signed_at',
        FIELD_NOTES = 'notes',
        FIELD_LAST_SYNC_AT = 'last_sync_at',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at';

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_EXTERNAL_ID,
        self::FIELD_PROJECT_ID,
        self::FIELD_PROPERTY_ID,
        self::FIELD_CLIENT_ID,
        self::FIELD_MANAGER_ID,
        self::FIELD_CONTRACT_NUMBER,
        self::FIELD_PRICE_PER_SQM,
        self::FIELD_TOTAL_PRICE,
        self::FIELD_DISCOUNT_AMOUNT,
        self::FIELD_FINAL_PRICE,
        self::FIELD_SALE_DATE,
        self::FIELD_REMAINING_BALANCE,
        self::FIELD_STATUS,
        self::FIELD_EXPECTED_COMPLETION_DATE,
        self::FIELD_CONTRACT_SIGNED_AT,
        self::FIELD_NOTES,
        self::FIELD_LAST_SYNC_AT,
    ];

    protected $casts = [
        self::FIELD_STATUS => SaleStatus::class,
        self::FIELD_PRICE_PER_SQM => 'decimal:2',
        self::FIELD_TOTAL_PRICE => 'decimal:2',
        self::FIELD_DISCOUNT_AMOUNT => 'decimal:2',
        self::FIELD_FINAL_PRICE => 'decimal:2',
        self::FIELD_REMAINING_BALANCE => 'decimal:2',
        self::FIELD_SALE_DATE => 'date',
        self::FIELD_EXPECTED_COMPLETION_DATE => 'date',
        self::FIELD_CONTRACT_SIGNED_AT => 'datetime',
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

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, self::FIELD_CLIENT_ID);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, self::FIELD_MANAGER_ID);
    }

    public function paymentPlan(): HasOne
    {
        return $this->hasOne(PaymentPlan::class, PaymentPlan::FIELD_SALE_ID);
    }

    public function paymentSchedules(): HasManyThrough
    {
        return $this->hasManyThrough(
            PaymentSchedule::class,
            PaymentPlan::class,
            PaymentPlan::FIELD_SALE_ID, // Foreign key on payment_plans table
            PaymentSchedule::FIELD_PAYMENT_PLAN_ID, // Foreign key on payment_schedules table
            self::FIELD_ID, // Local key on sales table
            PaymentPlan::FIELD_ID // Local key on payment_plans table
        );
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, Payment::FIELD_SALE_ID);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    // Business Logic Methods
    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    public function canAcceptPayments(): bool
    {
        return $this->status->canAcceptPayments();
    }

    public function calculateRemainingBalance(): float
    {
        $totalPaid = $this->payments()->sum(Payment::FIELD_AMOUNT);
        return max(0, $this->final_price - $totalPaid);
    }

    public function updateRemainingBalance(): void
    {
        $remaining = $this->calculateRemainingBalance();
        $this->update([self::FIELD_REMAINING_BALANCE => $remaining]);

        if ($remaining <= 0 && $this->status !== SaleStatus::COMPLETED) {
            $this->update([self::FIELD_STATUS => SaleStatus::COMPLETED]);
        }
    }
}


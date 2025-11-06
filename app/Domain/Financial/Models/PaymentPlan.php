<?php

declare(strict_types=1);

namespace App\Domain\Financial\Models;

use App\Domain\Client\Models\Client;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string|null $external_id
 * @property int $project_installment_plan_id
 * @property int $sale_id
 * @property int $client_id
 * @property float $price_per_sqm
 * @property int $duration_months
 * @property float $down_payment_percent
 * @property float $monthly_payment_amount
 * @property \Carbon\Carbon $start_date
 * @property \Carbon\Carbon $expected_end_date
 * @property \Carbon\Carbon|null $last_sync_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property-read ProjectInstallmentPlan $projectInstallmentPlan
 * @property-read Sale $sale
 * @property-read Client $client
 * @property-read \Illuminate\Database\Eloquent\Collection|PaymentSchedule[] $paymentSchedules
 * @property-read \Illuminate\Database\Eloquent\Collection|Payment[] $payments
 */
class PaymentPlan extends Model
{
    use HasFactory;

    public const TABLE_NAME = 'payment_plans';
    public const OBJECT_TYPE = 'payment_plan';

    public const
        FIELD_ID = 'id',
        FIELD_EXTERNAL_ID = 'external_id',
        FIELD_PROJECT_INSTALLMENT_PLAN_ID = 'project_installment_plan_id',
        FIELD_SALE_ID = 'sale_id',
        FIELD_CLIENT_ID = 'client_id',
        FIELD_PRICE_PER_SQM = 'price_per_sqm',
        FIELD_DURATION_MONTHS = 'duration_months',
        FIELD_DOWN_PAYMENT_PERCENT = 'down_payment_percent',
        FIELD_MONTHLY_PAYMENT_AMOUNT = 'monthly_payment_amount',
        FIELD_START_DATE = 'start_date',
        FIELD_EXPECTED_END_DATE = 'expected_end_date',
        FIELD_LAST_SYNC_AT = 'last_sync_at',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at';

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_EXTERNAL_ID,
        self::FIELD_PROJECT_INSTALLMENT_PLAN_ID,
        self::FIELD_SALE_ID,
        self::FIELD_CLIENT_ID,
        self::FIELD_PRICE_PER_SQM,
        self::FIELD_DURATION_MONTHS,
        self::FIELD_DOWN_PAYMENT_PERCENT,
        self::FIELD_MONTHLY_PAYMENT_AMOUNT,
        self::FIELD_START_DATE,
        self::FIELD_EXPECTED_END_DATE,
        self::FIELD_LAST_SYNC_AT,
    ];

    protected $casts = [
        self::FIELD_PRICE_PER_SQM => 'decimal:2',
        self::FIELD_DURATION_MONTHS => 'integer',
        self::FIELD_DOWN_PAYMENT_PERCENT => 'decimal:2',
        self::FIELD_MONTHLY_PAYMENT_AMOUNT => 'decimal:2',
        self::FIELD_START_DATE => 'date',
        self::FIELD_EXPECTED_END_DATE => 'date',
        self::FIELD_LAST_SYNC_AT => 'datetime',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    // Relationships
    public function projectInstallmentPlan(): BelongsTo
    {
        return $this->belongsTo(ProjectInstallmentPlan::class, self::FIELD_PROJECT_INSTALLMENT_PLAN_ID);
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, self::FIELD_SALE_ID);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, self::FIELD_CLIENT_ID);
    }

    public function paymentSchedules(): HasMany
    {
        return $this->hasMany(PaymentSchedule::class, PaymentSchedule::FIELD_PAYMENT_PLAN_ID);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, Payment::FIELD_SALE_ID, self::FIELD_SALE_ID);
    }

    // Business Logic Methods
    public function calculateTotalPaid(): float
    {
        return $this->payments()->sum(Payment::FIELD_AMOUNT);
    }

    public function calculateRemainingBalance(): float
    {
        $totalPaid = $this->calculateTotalPaid();
        return max(0, $this->sale->final_price - $totalPaid);
    }

    public function isFullyPaid(): bool
    {
        return $this->calculateRemainingBalance() <= 0;
    }

    public function calculateDownPaymentAmount(): float
    {
        return round($this->sale->final_price * ($this->down_payment_percent / 100), 2);
    }

    public function calculateFinancedAmount(): float
    {
        return $this->sale->final_price - $this->calculateDownPaymentAmount();
    }

    public function getNextPaymentSchedule(): ?PaymentSchedule
    {
        return $this->paymentSchedules()
            ->where(PaymentSchedule::FIELD_STATUS, '!=', 'paid')
            ->where(PaymentSchedule::FIELD_STATUS, '!=', 'cancelled')
            ->orderBy(PaymentSchedule::FIELD_SCHEDULED_DATE)
            ->first();
    }

    public function hasOverduePayments(): bool
    {
        return $this->paymentSchedules()
            ->where(PaymentSchedule::FIELD_STATUS, 'overdue')
            ->exists();
    }

    public function calculateTotalPenalties(): float
    {
        return $this->paymentSchedules()
            ->where(PaymentSchedule::FIELD_STATUS, 'overdue')
            ->get()
            ->sum(fn($schedule) => $schedule->calculatePenalty());
    }

    // Scopes
    public function scopeForClient($query, int $clientId)
    {
        return $query->where(self::FIELD_CLIENT_ID, $clientId);
    }

    public function scopeActive($query)
    {
        return $query->whereHas('sale', function ($q) {
            $q->where(Sale::FIELD_STATUS, '!=', 'cancelled')
              ->where(Sale::FIELD_STATUS, '!=', 'completed');
        });
    }
}


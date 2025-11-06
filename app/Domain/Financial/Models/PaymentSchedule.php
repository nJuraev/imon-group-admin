<?php

declare(strict_types=1);

namespace App\Domain\Financial\Models;

use App\Domain\Financial\Enums\PaymentScheduleStatus;
use App\Domain\Financial\Enums\PaymentType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

/**
 * @property int $id
 * @property int $payment_plan_id
 * @property int $payment_number
 * @property \Carbon\Carbon $scheduled_date
 * @property float $scheduled_amount
 * @property string $description
 * @property PaymentType $payment_type
 * @property \Carbon\Carbon $due_date
 * @property float $penalty_rate
 * @property PaymentScheduleStatus $status
 * @property float $paid_amount
 * @property float $remaining_amount
 * @property int $overdue_days
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property-read PaymentPlan $paymentPlan
 * @property-read Sale $sale
 * @property-read \Illuminate\Database\Eloquent\Collection|Payment[] $payments
 */
class PaymentSchedule extends Model
{
    use HasFactory;

    public const TABLE_NAME = 'payment_schedules';
    public const OBJECT_TYPE = 'payment_schedule';

    public const
        FIELD_ID = 'id',
        FIELD_PAYMENT_PLAN_ID = 'payment_plan_id',
        FIELD_PAYMENT_NUMBER = 'payment_number',
        FIELD_SCHEDULED_DATE = 'scheduled_date',
        FIELD_SCHEDULED_AMOUNT = 'scheduled_amount',
        FIELD_DESCRIPTION = 'description',
        FIELD_PAYMENT_TYPE = 'payment_type',
        FIELD_DUE_DATE = 'due_date',
        FIELD_PENALTY_RATE = 'penalty_rate',
        FIELD_STATUS = 'status',
        FIELD_PAID_AMOUNT = 'paid_amount',
        FIELD_REMAINING_AMOUNT = 'remaining_amount',
        FIELD_OVERDUE_DAYS = 'overdue_days',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at';

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_PAYMENT_PLAN_ID,
        self::FIELD_PAYMENT_NUMBER,
        self::FIELD_SCHEDULED_DATE,
        self::FIELD_SCHEDULED_AMOUNT,
        self::FIELD_DESCRIPTION,
        self::FIELD_PAYMENT_TYPE,
        self::FIELD_DUE_DATE,
        self::FIELD_PENALTY_RATE,
        self::FIELD_STATUS,
        self::FIELD_PAID_AMOUNT,
        self::FIELD_REMAINING_AMOUNT,
        self::FIELD_OVERDUE_DAYS,
    ];

    protected $casts = [
        self::FIELD_PAYMENT_TYPE => PaymentType::class,
        self::FIELD_STATUS => PaymentScheduleStatus::class,
        self::FIELD_SCHEDULED_DATE => 'date',
        self::FIELD_DUE_DATE => 'date',
        self::FIELD_SCHEDULED_AMOUNT => 'decimal:2',
        self::FIELD_PENALTY_RATE => 'decimal:2',
        self::FIELD_PAID_AMOUNT => 'decimal:2',
        self::FIELD_REMAINING_AMOUNT => 'decimal:2',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    // Relationships
    public function paymentPlan(): BelongsTo
    {
        return $this->belongsTo(PaymentPlan::class, self::FIELD_PAYMENT_PLAN_ID);
    }

    public function sale(): HasOneThrough
    {
        return $this->hasOneThrough(
            Sale::class,
            PaymentPlan::class,
            self::FIELD_PAYMENT_PLAN_ID, // Foreign key on payment_plans table
            Sale::FIELD_ID, // Foreign key on sales table
            self::FIELD_ID, // Local key on payment_schedules table
            PaymentPlan::FIELD_SALE_ID // Local key on payment_plans table
        );
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, Payment::FIELD_PAYMENT_SCHEDULE_ID);
    }

    // Business Logic Methods
    public function isOverdue(): bool
    {
        return $this->due_date->isPast() && $this->status->requiresAction();
    }

    public function calculatePenalty(): float
    {
        if (!$this->isOverdue()) {
            return 0;
        }

        $daysPast = $this->due_date->diffInDays(now());
        return round($this->remaining_amount * ($this->penalty_rate / 100) * $daysPast, 2);
    }

    public function updateOverdueDays(): void
    {
        $days = $this->isOverdue() ? $this->due_date->diffInDays(now()) : 0;
        $this->update([self::FIELD_OVERDUE_DAYS => $days]);

        if ($this->isOverdue() && $this->status !== PaymentScheduleStatus::OVERDUE) {
            $this->update([self::FIELD_STATUS => PaymentScheduleStatus::OVERDUE]);
        }
    }

    public function markAsPaid(float $amount): void
    {
        $this->paid_amount += $amount;
        $this->remaining_amount = max(0, $this->scheduled_amount - $this->paid_amount);

        if ($this->remaining_amount <= 0) {
            $this->status = PaymentScheduleStatus::PAID;
        } elseif ($this->paid_amount > 0) {
            $this->status = PaymentScheduleStatus::PARTIAL;
        }

        $this->save();
    }
}


<?php

declare(strict_types=1);

namespace App\Domain\Financial\Models;

use App\Domain\Financial\Enums\PaymentMethod;
use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property string|null $external_id
 * @property int $sale_id
 * @property int|null $payment_schedule_id
 * @property int|null $cash_order_id
 * @property \Carbon\Carbon $payment_date
 * @property float $amount
 * @property PaymentMethod $payment_method
 * @property string|null $transaction_reference
 * @property string|null $bank_name
 * @property string|null $account_number
 * @property int $received_by
 * @property string $currency
 * @property float|null $exchange_rate
 * @property float $amount_in_base_currency
 * @property float $penalty_amount
 * @property bool $is_penalty_payment
 * @property string|null $receipt_number
 * @property string|null $notes
 * @property \Carbon\Carbon|null $last_sync_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property-read Sale $sale
 * @property-read PaymentSchedule|null $paymentSchedule
 * @property-read CashOrder|null $cashOrder
 * @property-read User $receivedBy
 * @property-read \Illuminate\Database\Eloquent\Collection|CashOrder[] $cashOrders
 */
class Payment extends Model
{
    use HasFactory;

    public const TABLE_NAME = 'payments';
    public const OBJECT_TYPE = 'payment';

    public const
        FIELD_ID = 'id',
        FIELD_EXTERNAL_ID = 'external_id',
        FIELD_SALE_ID = 'sale_id',
        FIELD_PAYMENT_SCHEDULE_ID = 'payment_schedule_id',
        FIELD_CASH_ORDER_ID = 'cash_order_id',
        FIELD_PAYMENT_DATE = 'payment_date',
        FIELD_AMOUNT = 'amount',
        FIELD_PAYMENT_METHOD = 'payment_method',
        FIELD_TRANSACTION_REFERENCE = 'transaction_reference',
        FIELD_BANK_NAME = 'bank_name',
        FIELD_ACCOUNT_NUMBER = 'account_number',
        FIELD_RECEIVED_BY = 'received_by',
        FIELD_CURRENCY = 'currency',
        FIELD_EXCHANGE_RATE = 'exchange_rate',
        FIELD_AMOUNT_IN_BASE_CURRENCY = 'amount_in_base_currency',
        FIELD_PENALTY_AMOUNT = 'penalty_amount',
        FIELD_IS_PENALTY_PAYMENT = 'is_penalty_payment',
        FIELD_RECEIPT_NUMBER = 'receipt_number',
        FIELD_NOTES = 'notes',
        FIELD_LAST_SYNC_AT = 'last_sync_at',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at';

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_EXTERNAL_ID,
        self::FIELD_SALE_ID,
        self::FIELD_PAYMENT_SCHEDULE_ID,
        self::FIELD_CASH_ORDER_ID,
        self::FIELD_PAYMENT_DATE,
        self::FIELD_AMOUNT,
        self::FIELD_PAYMENT_METHOD,
        self::FIELD_TRANSACTION_REFERENCE,
        self::FIELD_BANK_NAME,
        self::FIELD_ACCOUNT_NUMBER,
        self::FIELD_RECEIVED_BY,
        self::FIELD_CURRENCY,
        self::FIELD_EXCHANGE_RATE,
        self::FIELD_AMOUNT_IN_BASE_CURRENCY,
        self::FIELD_PENALTY_AMOUNT,
        self::FIELD_IS_PENALTY_PAYMENT,
        self::FIELD_RECEIPT_NUMBER,
        self::FIELD_NOTES,
        self::FIELD_LAST_SYNC_AT,
    ];

    protected $casts = [
        self::FIELD_PAYMENT_METHOD => PaymentMethod::class,
        self::FIELD_PAYMENT_DATE => 'date',
        self::FIELD_AMOUNT => 'decimal:2',
        self::FIELD_EXCHANGE_RATE => 'decimal:4',
        self::FIELD_AMOUNT_IN_BASE_CURRENCY => 'decimal:2',
        self::FIELD_PENALTY_AMOUNT => 'decimal:2',
        self::FIELD_IS_PENALTY_PAYMENT => 'boolean',
        self::FIELD_LAST_SYNC_AT => 'datetime',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    // Relationships
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, self::FIELD_SALE_ID);
    }

    public function paymentSchedule(): BelongsTo
    {
        return $this->belongsTo(PaymentSchedule::class, self::FIELD_PAYMENT_SCHEDULE_ID);
    }

    public function cashOrder(): BelongsTo
    {
        return $this->belongsTo(CashOrder::class, self::FIELD_CASH_ORDER_ID);
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, self::FIELD_RECEIVED_BY);
    }

    public function cashOrders(): BelongsToMany
    {
        return $this->belongsToMany(CashOrder::class, 'cash_order_payments')
            ->withPivot('amount')
            ->withTimestamps();
    }

    // Business Logic Methods
    public function isCash(): bool
    {
        return $this->payment_method === PaymentMethod::CASH;
    }

    public function requiresVerification(): bool
    {
        return $this->payment_method->requiresVerification();
    }

    public function convertToBaseCurrency(): float
    {
        if (!$this->exchange_rate) {
            return $this->amount;
        }

        return round($this->amount * $this->exchange_rate, 2);
    }
}


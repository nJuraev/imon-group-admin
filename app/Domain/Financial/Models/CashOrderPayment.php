<?php

declare(strict_types=1);

namespace App\Domain\Financial\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $cash_order_id
 * @property int $payment_id
 * @property float $amount
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property-read CashOrder $cashOrder
 * @property-read Payment $payment
 */
class CashOrderPayment extends Model
{
    use HasFactory;

    public const TABLE_NAME = 'cash_order_payments';
    public const OBJECT_TYPE = 'cash_order_payment';

    public const
        FIELD_ID = 'id',
        FIELD_CASH_ORDER_ID = 'cash_order_id',
        FIELD_PAYMENT_ID = 'payment_id',
        FIELD_AMOUNT = 'amount',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at';

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_CASH_ORDER_ID,
        self::FIELD_PAYMENT_ID,
        self::FIELD_AMOUNT,
    ];

    protected $casts = [
        self::FIELD_AMOUNT => 'decimal:2',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    // Relationships
    public function cashOrder(): BelongsTo
    {
        return $this->belongsTo(CashOrder::class, self::FIELD_CASH_ORDER_ID);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, self::FIELD_PAYMENT_ID);
    }
}


<?php

declare(strict_types=1);

namespace App\Domain\Financial\Models;

use App\Domain\Financial\Enums\CashOrderStatus;
use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string|null $external_id
 * @property string $pko_number
 * @property \Carbon\Carbon $issue_date
 * @property float $total_amount
 * @property string $currency
 * @property string $payer_name
 * @property string|null $payer_passport
 * @property string $purpose
 * @property int $cashier_id
 * @property int|null $approved_by
 * @property int|null $sales_office_id
 * @property CashOrderStatus $status
 * @property string|null $file_path
 * @property bool $is_correction
 * @property int|null $corrects_pko_id
 * @property string|null $fiscal_receipt_number
 * @property string|null $notes
 * @property \Carbon\Carbon|null $last_sync_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property-read User $cashier
 * @property-read User|null $approvedBy
 * @property-read SalesOffice|null $salesOffice
 * @property-read CashOrder|null $correctsPko
 * @property-read \Illuminate\Database\Eloquent\Collection|CashOrder[] $corrections
 * @property-read \Illuminate\Database\Eloquent\Collection|Payment[] $payments
 */
class CashOrder extends Model
{
    use HasFactory;

    public const TABLE_NAME = 'cash_orders';
    public const OBJECT_TYPE = 'cash_order';

    public const
        FIELD_ID = 'id',
        FIELD_EXTERNAL_ID = 'external_id',
        FIELD_PKO_NUMBER = 'pko_number',
        FIELD_ISSUE_DATE = 'issue_date',
        FIELD_TOTAL_AMOUNT = 'total_amount',
        FIELD_CURRENCY = 'currency',
        FIELD_PAYER_NAME = 'payer_name',
        FIELD_PAYER_PASSPORT = 'payer_passport',
        FIELD_PURPOSE = 'purpose',
        FIELD_CASHIER_ID = 'cashier_id',
        FIELD_APPROVED_BY = 'approved_by',
        FIELD_SALES_OFFICE_ID = 'sales_office_id',
        FIELD_STATUS = 'status',
        FIELD_FILE_PATH = 'file_path',
        FIELD_IS_CORRECTION = 'is_correction',
        FIELD_CORRECTS_PKO_ID = 'corrects_pko_id',
        FIELD_FISCAL_RECEIPT_NUMBER = 'fiscal_receipt_number',
        FIELD_NOTES = 'notes',
        FIELD_LAST_SYNC_AT = 'last_sync_at',
        FIELD_CREATED_AT = 'created_at',
        FIELD_UPDATED_AT = 'updated_at';

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::FIELD_EXTERNAL_ID,
        self::FIELD_PKO_NUMBER,
        self::FIELD_ISSUE_DATE,
        self::FIELD_TOTAL_AMOUNT,
        self::FIELD_CURRENCY,
        self::FIELD_PAYER_NAME,
        self::FIELD_PAYER_PASSPORT,
        self::FIELD_PURPOSE,
        self::FIELD_CASHIER_ID,
        self::FIELD_APPROVED_BY,
        self::FIELD_SALES_OFFICE_ID,
        self::FIELD_STATUS,
        self::FIELD_FILE_PATH,
        self::FIELD_IS_CORRECTION,
        self::FIELD_CORRECTS_PKO_ID,
        self::FIELD_FISCAL_RECEIPT_NUMBER,
        self::FIELD_NOTES,
        self::FIELD_LAST_SYNC_AT,
    ];

    protected $casts = [
        self::FIELD_STATUS => CashOrderStatus::class,
        self::FIELD_ISSUE_DATE => 'date',
        self::FIELD_TOTAL_AMOUNT => 'decimal:2',
        self::FIELD_IS_CORRECTION => 'boolean',
        self::FIELD_LAST_SYNC_AT => 'datetime',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    // Relationships
    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, self::FIELD_CASHIER_ID);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, self::FIELD_APPROVED_BY);
    }

    public function salesOffice(): BelongsTo
    {
        return $this->belongsTo(SalesOffice::class, self::FIELD_SALES_OFFICE_ID);
    }

    public function correctsPko(): BelongsTo
    {
        return $this->belongsTo(CashOrder::class, self::FIELD_CORRECTS_PKO_ID);
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(CashOrder::class, self::FIELD_CORRECTS_PKO_ID);
    }

    public function payments(): BelongsToMany
    {
        return $this->belongsToMany(Payment::class, 'cash_order_payments')
            ->withPivot('amount')
            ->withTimestamps();
    }

    // Business Logic Methods
    public function isEditable(): bool
    {
        return $this->status->isEditable();
    }

    public function isCorrection(): bool
    {
        return $this->is_correction;
    }

    public function canBeIssued(): bool
    {
        return $this->status === CashOrderStatus::DRAFT && $this->total_amount > 0;
    }

    public function issue(): void
    {
        if (!$this->canBeIssued()) {
            throw new \Exception('Cash order cannot be issued');
        }

        $this->update([
            self::FIELD_STATUS => CashOrderStatus::ISSUED,
            self::FIELD_ISSUE_DATE => now(),
        ]);
    }
}


<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Payment extends Model
{
    use HasFactory;

    public const STATUS_REQUIRES_PAYMENT_METHOD = 'requires_payment_method';

    public const STATUS_REQUIRES_CONFIRMATION = 'requires_confirmation';

    public const STATUS_REQUIRES_ACTION = 'requires_action';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_SUCCEEDED = 'succeeded';

    public const STATUS_CANCELED = 'canceled';

    /**
     * 支払いが終わっておらず、続きから再開できる状態。
     *
     * @var array<int, string>
     */
    public const OPEN_STATUSES = [
        self::STATUS_REQUIRES_PAYMENT_METHOD,
        self::STATUS_REQUIRES_CONFIRMATION,
        self::STATUS_REQUIRES_ACTION,
        self::STATUS_PROCESSING,
    ];

    /**
     * 一括代入を許可するカラムです。
     *
     * user_idはリクエストから直接受け取らず、
     * ログインユーザーのpaymentsリレーション経由で設定します。
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'project_id',
        'invoice_id',
        'stripe_payment_intent_id',
        'idempotency_key',
        'amount',
        'currency',
        'status',
        'description',
        'failure_message',
        'paid_at',
        'canceled_at',
        'metadata',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'amount' => 'integer',
        'paid_at' => 'datetime',
        'canceled_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function isSucceeded(): bool
    {
        return $this->status === self::STATUS_SUCCEEDED;
    }

    public function isCanceled(): bool
    {
        return $this->status === self::STATUS_CANCELED;
    }

    public function matchesInvoice(Invoice $invoice): bool
    {
        return (int) $this->invoice_id === (int) $invoice->getKey()
            && (int) $this->user_id === (int) $invoice->user_id
            && ($this->project_id === null || (int) $this->project_id === (int) $invoice->project_id)
            && $invoice->matchesAmount((int) $this->amount, (string) $this->currency);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}

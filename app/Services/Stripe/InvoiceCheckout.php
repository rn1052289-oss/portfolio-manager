<?php

declare(strict_types=1);

namespace App\Services\Stripe;

use App\Models\Payment;

/**
 * 公開請求書ページに表示する、オンライン決済の状態。
 */
final class InvoiceCheckout
{
    private function __construct(
        public readonly ?Payment $payment = null,
        public readonly ?string $stripeStatus = null,
        public readonly ?string $clientSecret = null,
        public readonly ?string $publicKey = null,
        public readonly ?string $error = null,
    ) {}

    public static function notStarted(): self
    {
        return new self;
    }

    public static function ready(Payment $payment, string $stripeStatus, string $clientSecret, string $publicKey): self
    {
        return new self($payment, $stripeStatus, $clientSecret, $publicKey);
    }

    public static function waiting(Payment $payment, string $stripeStatus): self
    {
        return new self($payment, $stripeStatus);
    }

    public static function failed(Payment $payment, string $error): self
    {
        return new self($payment, error: $error);
    }

    public function canPay(): bool
    {
        return $this->clientSecret !== null;
    }

    public function statusLabel(): ?string
    {
        return match ($this->stripeStatus) {
            null => null,
            Payment::STATUS_REQUIRES_PAYMENT_METHOD => '支払い情報の入力待ち',
            Payment::STATUS_REQUIRES_CONFIRMATION => '決済確定待ち',
            Payment::STATUS_REQUIRES_ACTION => '本人認証待ち',
            Payment::STATUS_PROCESSING => '決済処理中',
            Payment::STATUS_SUCCEEDED => '入金状況を確認中',
            Payment::STATUS_CANCELED => 'キャンセル済み',
            default => '決済状況を確認中',
        };
    }
}

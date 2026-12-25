<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class InvoicePaymentInProgressException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('オンライン決済が進行中のため、請求書の状態を変更できません。');
    }
}

<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class InvoiceAlreadySendingException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('この請求書は送信処理中です。完了してからもう一度お試しください。');
    }
}

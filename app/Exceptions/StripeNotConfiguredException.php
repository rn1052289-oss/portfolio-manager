<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class StripeNotConfiguredException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Stripeのシークレットキーが設定されていません。');
    }
}

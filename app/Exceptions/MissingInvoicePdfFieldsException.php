<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class MissingInvoicePdfFieldsException extends RuntimeException
{
    /**
     * @param  array<int, string>  $missingFields
     */
    public function __construct(
        public readonly array $missingFields,
    ) {
        parent::__construct('請求書PDFの必須情報が不足しています。');
    }
}

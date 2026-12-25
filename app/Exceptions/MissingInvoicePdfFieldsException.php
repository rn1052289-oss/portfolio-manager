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
        parent::__construct(sprintf(
            'PDFの作成に必要な情報が不足しています（%s）。'
            .'発行者の情報はプロフィールで登録し、この請求書を編集画面で保存し直すと反映されます。',
            implode('、', $missingFields)
        ));
    }
}

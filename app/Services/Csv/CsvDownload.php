<?php

declare(strict_types=1);

namespace App\Services\Csv;

use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class CsvDownload
{
    /** Excelで開いたときに日本語が文字化けしないように付ける。 */
    private const UTF8_BOM = "\xEF\xBB\xBF";

    /**
     * @param  array<int, string>  $header
     * @param  iterable<array<int, string|int|null>>  $rows
     */
    public static function make(string $fileName, array $header, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                throw new RuntimeException('CSV出力ストリームを開けませんでした。');
            }

            try {
                fwrite($handle, self::UTF8_BOM);
                self::write($handle, $header);

                foreach ($rows as $row) {
                    self::write($handle, array_map(self::sanitize(...), $row));
                }
            } finally {
                fclose($handle);
            }
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store, no-cache',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * 表計算ソフトに数式として実行されうる値を、文字列として扱わせる。
     */
    public static function sanitize(string|int|null $value): string
    {
        $value = str_replace(["\r\n", "\r"], "\n", (string) $value);

        return preg_match('/^\s*[=+\-@]/u', $value) === 1
            ? "'".$value
            : $value;
    }

    /**
     * @param  resource  $handle
     * @param  array<int, string>  $fields
     */
    private static function write($handle, array $fields): void
    {
        if (fputcsv($handle, $fields, ',', '"', '', "\r\n") === false) {
            throw new RuntimeException('CSVデータを書き込めませんでした。');
        }
    }
}

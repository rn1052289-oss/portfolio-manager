<?php

namespace Tests\Unit\Services;

use App\Services\Concerns\SanitizesCsvValues;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SanitizesCsvValuesTest extends TestCase
{
    /**
     * @return array<string, array{0: mixed, 1: string}>
     */
    public static function valueProvider(): array
    {
        return [
            'null は空文字' => [null, ''],
            '通常の文字列はそのまま' => ['山田商事', '山田商事'],
            '数値は文字列にする' => [12000, '12000'],
            '= で始まる値' => ['=SUM(A1:A2)', "'=SUM(A1:A2)"],
            '+ で始まる値' => ['+81', "'+81"],
            '- で始まる値' => ['-1', "'-1"],
            '@ で始まる値' => ['@cmd', "'@cmd"],
            '前に空白がある式' => ['  =1+1', "'  =1+1"],
            '前に改行がある式' => ["\r\n=1+1", "'\n=1+1"],
            '改行コードは LF にそろえる' => ["1行目\r\n2行目\r3行目", "1行目\n2行目\n3行目"],
        ];
    }

    #[DataProvider('valueProvider')]
    public function test_sanitize_csv_value(mixed $value, string $expected): void
    {
        $sanitizer = new class
        {
            use SanitizesCsvValues;

            public function sanitize(mixed $value): string
            {
                return $this->sanitizeCsvValue($value);
            }
        };

        $this->assertSame($expected, $sanitizer->sanitize($value));
    }
}

<?php

namespace App\Services\Concerns;

/**
 * CSV出力時に、表計算ソフトで数式として実行される値を無害化する。
 *
 * 先頭（前方の空白・改行を除く）が = + - @ の値の前に ' を付ける。
 * 顧客・案件・タスクのCSV出力で共通して使う。
 */
trait SanitizesCsvValues
{
    protected function sanitizeCsvValue(
        mixed $value
    ): string {
        if ($value === null) {
            return '';
        }

        $value = (string) $value;

        if ($value === '') {
            return '';
        }

        /*
         * Windows・macOSなどで異なる改行コードを
         * LFへ統一します。
         *
         * セル内改行はfputcsv()が適切に処理します。
         */
        $value = str_replace(
            ["\r\n", "\r"],
            "\n",
            $value
        );

        /*
         * 空白や改行の後ろに数式記号がある場合も
         * 検出できるようにします。
         */
        $trimmedValue = ltrim($value);

        if ($trimmedValue === '') {
            return $value;
        }

        $firstCharacter = mb_substr(
            $trimmedValue,
            0,
            1
        );

        if (
            in_array(
                $firstCharacter,
                ['=', '+', '-', '@'],
                true
            )
        ) {
            return "'".$value;
        }

        return $value;
    }
}

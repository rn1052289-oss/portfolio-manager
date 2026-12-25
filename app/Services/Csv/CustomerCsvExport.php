<?php

declare(strict_types=1);

namespace App\Services\Csv;

use App\Models\Customer;
use App\Models\User;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class CustomerCsvExport
{
    private const HEADER = [
        '顧客ID', '顧客コード', '顧客名', '担当者', 'メールアドレス', '電話番号',
        '郵便番号', '住所', '案件数', 'メモ', '登録日時', '更新日時',
    ];

    public function download(User $user): StreamedResponse
    {
        $customers = $user->customers()
            ->withCount('projects')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->lazy(500);

        return CsvDownload::make(
            'customers_'.now()->format('Y-m-d').'.csv',
            self::HEADER,
            $customers->map($this->row(...)),
        );
    }

    /**
     * @return array<int, string|int|null>
     */
    private function row(Customer $customer): array
    {
        return [
            $customer->id,
            sprintf('CUS-%04d', $customer->id),
            $customer->name,
            $customer->contact_name,
            $customer->email,
            $customer->phone,
            $customer->postal_code,
            $customer->address,
            (int) $customer->projects_count,
            $customer->memo,
            $customer->created_at?->format('Y/m/d H:i'),
            $customer->updated_at?->format('Y/m/d H:i'),
        ];
    }
}

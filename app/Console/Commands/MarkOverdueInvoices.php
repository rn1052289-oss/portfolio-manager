<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Invoice;
use Illuminate\Console\Command;

final class MarkOverdueInvoices extends Command
{
    protected $signature = 'invoices:mark-overdue';

    protected $description = '支払期限を過ぎた送信済みの請求書を期限超過にします';

    public function handle(): int
    {
        // 1回のUPDATEで済ませ、直前に入金済みになった請求書を上書きしない。
        $count = Invoice::query()
            ->where('status', Invoice::STATUS_SENT)
            ->where('due_date', '<', today()->toDateString())
            ->update(['status' => Invoice::STATUS_OVERDUE]);

        $this->info("{$count}件の請求書を期限超過にしました。");

        return self::SUCCESS;
    }
}

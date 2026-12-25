<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Invoice;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class MarkOverdueInvoicesCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_sent_invoices_past_due_become_overdue(): void
    {
        $this->travelTo('2026-08-10 00:05:00');

        $pastDue = Invoice::factory()->sent()->create(['due_date' => '2026-08-09']);
        $unchanged = [
            Invoice::factory()->sent()->create(['due_date' => '2026-08-10']),
            Invoice::factory()->create(['due_date' => '2026-08-01']),
            Invoice::factory()->paid()->create(['due_date' => '2026-08-01']),
            Invoice::factory()->canceled()->create(['due_date' => '2026-08-01']),
        ];

        $this->artisan('invoices:mark-overdue')->assertSuccessful();

        $this->assertTrue($pastDue->refresh()->isOverdue());

        foreach ($unchanged as $invoice) {
            $this->assertSame($invoice->status, $invoice->refresh()->status);
        }
    }

    public function test_overdue_command_is_scheduled_daily(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event): bool => str_contains((string) $event->command, 'invoices:mark-overdue'));

        $this->assertSame('5 0 * * *', $event?->expression);
    }
}

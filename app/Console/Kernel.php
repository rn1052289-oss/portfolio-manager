<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        $schedule
            ->command('invoices:mark-overdue')
            ->dailyAt('00:05')
            ->timezone(config('app.timezone'))
            ->withoutOverlapping(60);

        $schedule
            ->command('tasks:send-due-notifications')
            ->name('tasks:send-due-notifications-daily')
            ->dailyAt('09:00')
            ->timezone(
                config('app.timezone', 'Asia/Tokyo')
            )
            ->withoutOverlapping(60);
    }

    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}

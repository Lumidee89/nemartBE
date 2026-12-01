<?php

use App\Models\IdempotencyKey;
use Illuminate\Support\Facades\Schedule;

/*
| Run the scheduler every minute on the server:
|   * * * * * cd /path/to/backend && php artisan schedule:run >> /dev/null 2>&1
*/
Schedule::command('nemart:expire-unpaid-orders')->everyMinute()->withoutOverlapping();
Schedule::command('nemart:expire-compliance')->dailyAt('00:15');
Schedule::command('nemart:expire-quotations')->dailyAt('00:20');
Schedule::command('nemart:backup')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('queue:prune-failed --hours=168')->daily();
Schedule::command('sanctum:prune-expired --hours=24')->daily();

// Stored idempotency responses are only needed for 24 hours.
Schedule::command('model:prune', ['--model' => [IdempotencyKey::class]])->daily()->at('03:30');

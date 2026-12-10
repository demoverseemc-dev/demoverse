<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('demoverse:prune-uploads')->daily()->withoutOverlapping();
Schedule::command('demoverse:premium-maintain')->hourly()->withoutOverlapping();

// Hosting without a permanent queue worker: a short-lived worker each minute (see config/demoverse.php).
if (config('demoverse.queue.work_via_scheduler')) {
    Schedule::command('queue:work', [
        '--stop-when-empty' => true,
        '--max-time' => config('demoverse.queue.max_seconds'),
        '--tries' => 3,
    ])->everyMinute()->withoutOverlapping()->runInBackground();
}

<?php

use App\Jobs\PublishScheduledPostsJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Batch 3.5-C1 - the job existed since the blog's foundation batch but was
// never actually scheduled anywhere (confirmed by grep before this batch:
// zero references in this file or bootstrap/app.php), so PostStatus::
// Scheduled posts never actually flipped to Published on their own.
// withoutOverlapping() matters because chunkById(100) inside the job can
// take longer than a minute on a large posts table - a second run must not
// start mid-chunk. Requires `php artisan schedule:work` running locally
// (documented in CLAUDE.md §14) - Laravel's scheduler itself has no
// Windows-specific dependency (unlike Horizon), but nothing invokes
// schedule:run on a timer without it.
Schedule::job(new PublishScheduledPostsJob)->everyMinute()->withoutOverlapping();

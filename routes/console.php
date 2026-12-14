<?php

use App\Jobs\DispatchTenantScheduledChecksJob;
use App\Jobs\ProcessSubscriptionExpiryJob;
use App\Jobs\SendSubscriptionExpiryRemindersJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new ProcessSubscriptionExpiryJob())->daily();
Schedule::job(new SendSubscriptionExpiryRemindersJob())->daily();
Schedule::job(new DispatchTenantScheduledChecksJob())->daily();

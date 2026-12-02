<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| QcomOS scheduler
|--------------------------------------------------------------------------
*/

// Pull campaign state from Blinkit for every connected tenant.
Schedule::command('qcomos:sync-blinkit')->everyFifteenMinutes()->withoutOverlapping();

// Pull yesterday's (IST) MTD report into daily metrics.
Schedule::command('qcomos:sync-blinkit-metrics')->dailyAt('05:30')->withoutOverlapping();

// Evaluate due automation rules across tenants.
Schedule::command('qcomos:run-automation')->everyFiveMinutes()->withoutOverlapping();

// Trial expiry, past_due and suspension transitions.
Schedule::command('qcomos:billing-lifecycle')->dailyAt('06:30');

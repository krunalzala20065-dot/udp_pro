<?php

use App\Services\AutomationEngineService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bizpilot:automate', function (AutomationEngineService $engine) {
    $logs = $engine->runAllActive();
    $this->info('Executed '.count($logs).' active BizPilot automation rule(s).');
    foreach ($logs as $log) {
        $this->line("- {$log->rule?->name}: {$log->summary}");
    }
})->purpose('Execute all active BizPilot business automation tasks');

Schedule::command('bizpilot:automate')->dailyAt('08:00');

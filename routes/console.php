<?php

use App\Jobs\SyncOneCProjectsJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Планировщик задач
Schedule::job(SyncOneCProjectsJob::class)
    ->hourly()
    ->name('sync-onec-projects')
    ->description('Синхронизация данных проектов из 1С каждый час')
    ->emailOutputOnFailure(config('mail.admin_email'))
    ->onFailure(function () {
        // Дополнительные действия при ошибке
        logger()->error('OneC sync job failed - check logs for details');
    });

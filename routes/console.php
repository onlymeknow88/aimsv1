<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// ── Otomasi Sinkronisasi Employee DB Jam 01:00 ──
Schedule::command('empdb:sync')
    ->dailyAt('01:00')
    ->when(fn () => setting('sync_empdb_cron_enabled') === 'true')
    ->appendOutputTo(storage_path('logs/cron-empdb.log'));

// ── Broadcast Notifikasi Dokumen Terbaru & Terupdate (All Site User Group) Seminggu 2x (Selasa & Jumat 08:00) ──
Schedule::command('documents:notify-all-site')
    ->days([2, 5]) // 2: Selasa, 5: Jumat
    ->at('08:00')
    ->appendOutputTo(storage_path('logs/cron-documents-allsite.log'));

// ── Auto Refresh Token Office 365 Setiap 30 Menit ──
Schedule::command('office365:refresh-token --config=3')
    ->everyThirtyMinutes()
    ->appendOutputTo(storage_path('logs/cron-office365.log'));

// ── Pengecekan Dokumen & JSA Kedaluwarsa (Expired) Setiap Hari Jam 00:30 ──
Schedule::call(function () {
    dispatch_sync(new \Modules\DocumentSystem\Jobs\CheckExpireDocumentJob());
    dispatch_sync(new \Modules\DocumentSystem\Jobs\CheckExpireJsaDocumentJob());
})->dailyAt('00:30')->appendOutputTo(storage_path('logs/cron-expire-documents.log'));

// ── Field Leadership Batch Digest Notification (09:00, 12:00, 15:00, 17:00) ──
Schedule::command('fl:notify-batch --batch=09:00')
    ->dailyAt('09:00')
    ->appendOutputTo(storage_path('logs/cron-fl-batch.log'));

Schedule::command('fl:notify-batch --batch=12:00')
    ->dailyAt('12:00')
    ->appendOutputTo(storage_path('logs/cron-fl-batch.log'));

Schedule::command('fl:notify-batch --batch=15:00')
    ->dailyAt('15:00')
    ->appendOutputTo(storage_path('logs/cron-fl-batch.log'));

Schedule::command('fl:notify-batch --batch=17:00')
    ->dailyAt('17:00')
    ->appendOutputTo(storage_path('logs/cron-fl-batch.log'));

// ── PICA Batch Digest Notification (09:00, 12:00, 15:00, 17:00) ──
Schedule::command('pica:notify-batch --batch=09:00')
    ->dailyAt('09:00')
    ->appendOutputTo(storage_path('logs/cron-pica-batch.log'));

Schedule::command('pica:notify-batch --batch=12:00')
    ->dailyAt('12:00')
    ->appendOutputTo(storage_path('logs/cron-pica-batch.log'));

Schedule::command('pica:notify-batch --batch=15:00')
    ->dailyAt('15:00')
    ->appendOutputTo(storage_path('logs/cron-pica-batch.log'));

Schedule::command('pica:notify-batch --batch=17:00')
    ->dailyAt('17:00')
    ->appendOutputTo(storage_path('logs/cron-pica-batch.log'));



<?php

use App\Jobs\SyncApiCatalogJob;
use App\Jobs\SyncApiStockJob;
use App\Models\ApiSource;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('obrava:sync-catalog', function (): void {
    ApiSource::query()->where('is_active', true)->each(function (ApiSource $source): void {
        SyncApiCatalogJob::dispatch($source->id);
        $this->info("Sincronización de catálogo encolada para: {$source->name}");
    });
})->purpose('Encola la sincronización completa de catálogo para todas las fuentes API activas.');

Artisan::command('obrava:sync-stock', function (): void {
    ApiSource::query()->where('is_active', true)->each(function (ApiSource $source): void {
        SyncApiStockJob::dispatch($source->id);
        $this->info("Sincronización de stock y precios encolada para: {$source->name}");
    });
})->purpose('Encola la sincronización incremental de stock y precios.');

Schedule::command('obrava:sync-catalog')->dailyAt('03:00');
Schedule::command('obrava:sync-stock')->everyFifteenMinutes();
Schedule::command('obrava:generate-seo')->dailyAt('04:00');
Schedule::command('obrava:prune-whatsapp')->dailyAt('04:30');
Schedule::command('obrava:send-campaigns')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('obrava:send-quote-followups')->hourly()->withoutOverlapping();
Schedule::command('obrava:sync-inbox')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->when(fn (): bool => app(\App\Services\Mail\InboxSync::class)->isConfigured());

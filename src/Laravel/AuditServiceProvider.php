<?php

namespace Kabinet\Audit\Laravel;

use Illuminate\Support\ServiceProvider;
use Kabinet\Audit\Store;

/** `kabinet/audit` on Laravel (auto-discovered): its events in this app's database. */
final class AuditServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Store::class, AuditStore::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
    }
}

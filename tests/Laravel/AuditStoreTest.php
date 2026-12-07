<?php

namespace Kabinet\Audit\Tests\Laravel;

use DateTimeImmutable;
use Illuminate\Support\Facades\Schema;
use Kabinet\Audit\Event;
use Kabinet\Audit\Laravel\AuditServiceProvider;
use Kabinet\Audit\Laravel\AuditStore;
use Kabinet\Audit\Store;
use Kabinet\Change;
use Kabinet\Laravel\Tests\TestCase;

/** `kabinet/audit` on Laravel, in `kabinet/laravel`'s test app: the provider's binding and table, and the store. */
final class AuditStoreTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app->register(AuditServiceProvider::class);
    }

    public function test_the_provider_binds_the_store_and_brings_its_table(): void
    {
        $this->assertInstanceOf(AuditStore::class, $this->app->make(Store::class));
        $this->assertTrue(Schema::hasTable('kabinet_audit_events'));
    }

    public function test_a_record_keeps_its_newest_events_newest_first(): void
    {
        $store = $this->app->make(Store::class);
        foreach ([1, 2, 3] as $n) {
            $store->append($this->event('7', ['title' => ['from' => $n - 1, 'to' => $n]]), keep: 2);
        }
        $store->append($this->event('8', []), keep: 2);

        $events = $store->events('posts', '7');
        $this->assertSame([3, 2], array_map(fn (Event $event) => $event->changes['title']['to'], $events));
        $this->assertSame('2026-12-03T10:15:30+00:00', $events[0]->at->format(DATE_ATOM));
        $this->assertCount(1, $store->events('posts', '8'));
    }

    private function event(string $key, array $changes): Event
    {
        return new Event(
            resource: 'posts',
            key: $key,
            type: Change::Updated,
            action: null,
            userId: '1',
            userName: 'Ann',
            at: new DateTimeImmutable('2026-12-03T12:15:30+02:00'),
            changes: $changes,
        );
    }
}

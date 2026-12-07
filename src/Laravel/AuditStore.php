<?php

namespace Kabinet\Audit\Laravel;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Kabinet\Audit\Event;
use Kabinet\Audit\Store;
use Kabinet\Change;
use stdClass;

/** `kabinet/audit`'s events in the `kabinet_audit_events` table (`database/migrations`), through the query builder. */
final class AuditStore implements Store
{
    private const TABLE = 'kabinet_audit_events';

    public function append(Event $event, int $keep): void
    {
        DB::table(self::TABLE)->insert([
            'resource' => $event->resource,
            'record_key' => $event->key,
            'type' => $event->type->value,
            'action' => $event->action,
            'user_id' => $event->userId,
            'user_name' => $event->userName,
            'at' => $event->at->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
            'changes' => json_encode((object) $event->changes, JSON_PRESERVE_ZERO_FRACTION),
        ]);
        $oldest = $this->record($event->resource, $event->key)->orderByDesc('id')->skip($keep)->value('id');
        if ($oldest !== null) {
            $this->record($event->resource, $event->key)->where('id', '<=', $oldest)->delete();
        }
    }

    public function events(string $resource, string $key): array
    {
        $rows = $this->record($resource, $key)->orderByDesc('id')->get();

        return $rows->map(fn (stdClass $row) => new Event(
            resource: $row->resource,
            key: $row->record_key,
            type: Change::from($row->type),
            action: $row->action,
            userId: $row->user_id,
            userName: $row->user_name,
            // Written in UTC; the column keeps no zone.
            at: new DateTimeImmutable($row->at, new DateTimeZone('UTC')),
            changes: json_decode($row->changes, true),
            id: (string) $row->id,
        ))->all();
    }

    private function record(string $resource, string $key): Builder
    {
        return DB::table(self::TABLE)->where(['resource' => $resource, 'record_key' => $key]);
    }
}

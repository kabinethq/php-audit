<?php

namespace Kabinet\Audit;

/** Where the audit keeps its events: the framework adapter's database, one table of `Event`s. */
interface Store
{
    /** Inside the change's transaction: `event` added, and the record's events beyond its newest `keep` gone. */
    public function append(Event $event, int $keep): void;

    /** @return list<Event> a record's events, newest first */
    public function events(string $resource, string $key): array;
}

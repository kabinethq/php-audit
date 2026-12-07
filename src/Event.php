<?php

namespace Kabinet\Audit;

use DateTimeImmutable;
use Kabinet\Change;

/** One change of a record, as the audit stores it. */
final readonly class Event
{
    /**
     * @param  string  $key  the record's key as the protocol has it: an opaque string
     * @param  ?string  $userId  who it was when they made the change, with their name then: a rename or a
     *                           deletion later doesn't rewrite history
     * @param  array<string, array{from: mixed, to: mixed}>  $changes
     * @param  ?string  $id  the store's, once stored
     */
    public function __construct(
        public string $resource,
        public string $key,
        public Change $type,
        public ?string $action,
        public ?string $userId,
        public ?string $userName,
        public DateTimeImmutable $at,
        public array $changes,
        public ?string $id = null,
    ) {}
}

<?php

namespace Kabinet\Audit;

use DateTimeImmutable;
use DateTimeZone;
use Kabinet\Backend;
use Kabinet\Change;
use Kabinet\Form\Field;
use Kabinet\Http\HttpError;
use Kabinet\Http\Request;
use Kabinet\Http\Response;
use Kabinet\Kabinet;
use Kabinet\RecordChanged;
use Kabinet\Resource;

/**
 * A plugin on the panel's public hooks only: it writes each change of an audited resource's record
 * (`RecordChanged`) with who, when and what changed, keeps a record's last N, and serves them at
 * `GET …/resources/{resource}/records/{id}/audit`.
 */
final class Audit
{
    /** @param  array<string, int>  $limits  events kept per record, by resource name */
    private function __construct(private readonly Kabinet $kabinet, private readonly Store $store, private readonly array $limits) {}

    /** @param  array<string, int>  $limits  the resources to audit, by name, and how many events a record keeps */
    public static function enable(Kabinet $kabinet, Store $store, array $limits): void
    {
        $audit = new self($kabinet, $store, $limits);
        $kabinet->listen($audit->write(...))
            ->recordRoute('audit', $audit->history(...))
            ->extendSchema(fn (Resource $resource) => isset($limits[$resource::NAME]) ? ['audit' => true] : []);
    }

    /** In the change's transaction: an event, and the record's oldest beyond its limit gone. */
    public function write(RecordChanged $change): void
    {
        $keep = $this->limits[$change->resource] ?? null;
        if ($keep === null) {
            return;
        }
        $this->store->append(new Event(
            resource: $change->resource,
            key: $change->key,
            type: $change->type,
            action: $change->action,
            userId: Backend::access()->id($change->user),
            userName: $change->user->name,
            at: new DateTimeImmutable('now', new DateTimeZone('UTC')),
            changes: self::changes($change),
        ), $keep);
    }

    /**
     * `id`'s events, newest first, as the user may see them: the record by its resource's rules (one in
     * the trash too), changes only to the form fields they see. An update or action left with no
     * change is left out.
     */
    public function history(Request $request, string $name, string $id): Response
    {
        $user = $request->user;
        isset($this->limits[$name]) || throw new HttpError(404);
        $resource = $this->kabinet->get($name, $user);
        $resource->find($user, $id) ?? throw new HttpError(404);
        $visible = array_map(fn (Field $field) => $field->key, $resource->extendedForm()->for($user)->fields());

        $events = array_map(fn (Event $event) => self::shown($event, $visible), $this->store->events($name, $id));

        return Response::json(['data' => array_values(array_filter($events))]);
    }

    /** `{ field: { from, to } }`: a creation's filled fields, an update's or action's changed ones. */
    private static function changes(RecordChanged $change): array
    {
        return match ($change->type) {
            Change::Created => array_map(fn ($to) => ['from' => null, 'to' => $to], array_filter($change->after, fn ($to) => $to !== null)),
            Change::Updated, Change::Action => self::diff($change->before, $change->after),
            Change::Deleted, Change::Restored => [],
        };
    }

    private static function diff(array $before, array $after): array
    {
        $changes = [];
        foreach ($after as $key => $to) {
            $from = $before[$key] ?? null;
            if ($from !== $to) {
                $changes[$key] = ['from' => $from, 'to' => $to];
            }
        }

        return $changes;
    }

    /** @param  list<string>  $visible */
    private static function shown(Event $event, array $visible): ?array
    {
        $changes = array_intersect_key($event->changes, array_flip($visible));
        if ($changes === [] && in_array($event->type, [Change::Updated, Change::Action], true)) {
            return null;
        }

        return [
            'id' => $event->id,
            'type' => $event->type->value,
            ...($event->action === null ? [] : ['action' => $event->action]),
            'user' => $event->userId === null ? null : ['id' => $event->userId, 'name' => $event->userName],
            'at' => $event->at->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'),
            // An object even when empty: an empty PHP array goes out as a JSON list.
            'changes' => (object) $changes,
        ];
    }
}

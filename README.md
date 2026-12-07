# kabinet/audit

An audit log for [kabinet](https://kabinethq.com) panels: who changed which record, when and what, shown on the
record's page as History.

## Requirements

- PHP 8.3+
- `kabinet/core` 0.1
- An adapter that stores the events: `kabinet/audit-laravel` (Laravel 9.52 – 13) or `kabinet/audit-doctrine`
  (Doctrine ORM; `kabinet/symfony` wires it). Composer asks for one (`kabinet/audit-adapter`).

## Install

Install the adapter for your framework; it brings `kabinet/audit` with it:

```sh
composer require kabinet/audit-laravel
php artisan migrate        # kabinet_audit_events
```

On Symfony, `composer require kabinet/audit-doctrine` and generate a migration for the `AuditEvent` entity.

## Quick start

Enable it where you build the panel, with the resources to audit and how many events each record keeps:

```php
use Kabinet\Audit\Audit;
use Kabinet\Audit\Store;

$kabinet = (new Kabinet)->resource(ProductResource::class);
Audit::enable($kabinet, app(Store::class), [ProductResource::NAME => 20]);

return $kabinet->validate();
```

Every create, update, delete, restore and action on an audited record is stored in the change's own
transaction: the user, the time and the changed fields as `{ from, to }`. Older events beyond the limit are
deleted in the same transaction. The history is served newest first at
`GET /kabinet/resources/{resource}/records/{id}/audit`, cut to the fields the user may see.

The plugin uses only the core's public hooks (`listen`, `recordRoute`, `extendSchema`). Outside Laravel, give it
any `Kabinet\Audit\Store`.

## Learn more

- Plugins and hooks: https://kabinethq.com/backends/laravel-php/plugins

## License

MIT. See [LICENSE](LICENSE).

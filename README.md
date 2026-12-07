# kabinet/audit

An audit log for [kabinet](https://kabinethq.com) panels: who changed which record, when and what, shown on the
record's page as History. Part of kabinet Pro, licensed separately.

## Requirements

- PHP 8.3+
- `kabinet/core` 0.1; for the Laravel layer, `kabinet/laravel` 0.1 (Laravel 9.52 – 13)

## Install

With access to the kabinet Pro packages:

```sh
composer require kabinet/audit
php artisan migrate        # kabinet_audit_events
```

On Laravel its service provider is auto-discovered and binds `Kabinet\Audit\Store` to a store in the app's
database.

## Quick start

Enable it where you build the panel, with the resources to audit and how many events each record keeps:

```php
use Kabinet\Audit\Audit;
use Kabinet\Audit\Store;

$panel = (new Panel)->resource(ProductResource::class);
Audit::enable($panel, app(Store::class), [ProductResource::NAME => 20]);

return $panel->validate();
```

Every create, update, delete, restore and action on an audited record is stored in the change's own
transaction: the user, the time and the changed fields as `{ from, to }`. Older events beyond the limit are
deleted in the same transaction. The history is served newest first at
`GET /kabinet/resources/{resource}/records/{id}/audit`, cut to the fields the user may see.

The plugin uses only the core's public hooks (`listen`, `recordRoute`, `extendSchema`). Outside Laravel, give it
any `Kabinet\Audit\Store`; on Symfony, `kabinet/symfony` binds the Doctrine one.

## Learn more

- Plugins and hooks: https://kabinethq.com/backends/laravel-php/plugins

## License

kabinet Pro — commercial licence.

# Audit log

The audit plugin, `kabinet/audit`, records who changed what and when, and shows it on the record's page as
History.

## Installation

Install the adapter for your framework; it brings `kabinet/audit` with it:

```sh
composer require kabinet/audit-laravel
php artisan migrate
```

On Symfony, install `kabinet/audit-doctrine` instead and add the `AuditEvent` entity's table to your migrations.

Enable it where you build the panel, with the resources to audit and how many events to keep per record:

```php
use Kabinet\Audit\Audit;
use Kabinet\Audit\Store;

$kabinet = (new Kabinet)->resource(ProductResource::class);
Audit::enable($kabinet, app(Store::class), [ProductResource::NAME => 20]);

return $kabinet->validate();
```

The plugin is built on the panel's [plugin hooks](./plugins) alone. On Laravel its service provider is
auto-discovered: it binds `Kabinet\Audit\Store` to a query-builder store and adds the `kabinet_audit_events`
migration. Only the listed resources are audited, and a record keeps its newest 20 events here; older ones are deleted in the same transaction.

Each event stores the change type, the action's name if any, the user, the time, and the fields that
changed as `{ from, to }`. A create stores its filled fields; a delete or restore stores none.

The events are served newest first:

```http
GET /kabinet/resources/products/records/42/audit
```

```json
{
    "data": [
        {
            "id": "17",
            "type": "action",
            "action": "restock",
            "user": { "id": "3", "name": "Ann" },
            "at": "2026-12-03T10:15:30Z",
            "changes": { "quantity": { "from": 0, "to": 12 } }
        }
    ]
}
```

The route follows the resource's rules: the user must be able to see the record (one in the trash too), and
the changes are cut to the form fields that user may see. An update left with no visible change is left out.
A resource that isn't audited answers `404`.

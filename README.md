# kabinet/audit

Audit log for kabinet, built on the core's public hooks only (`Panel::listen`, `recordRoute`, `extendSchema`):
each change of an audited record (who, when, what changed), the last N per record, served at
`GET /kabinet/resources/{resource}/records/{id}/audit`.

Its core depends on `kabinet/core` alone; where the events live is a `Kabinet\Audit\Store`. On Laravel this package
brings one, `Kabinet\Audit\Laravel` (needs `kabinet/laravel`; its service provider is auto-discovered): the query
builder and a `kabinet_audit_events` migration. On Symfony `kabinet/symfony` binds `kabinet/doctrine`'s Doctrine store. Which resources
are audited is the app's call, where it builds its panel:

```php
Audit::enable($panel, $store, ['orders' => 20]); // the adapter's `Store`; resource name => events kept per record
```

Docs: [Audit log](docs/audit.md) (published with the Laravel · PHP docs). License: TBD.

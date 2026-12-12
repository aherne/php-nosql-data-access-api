# Lucinda NoSQL Data Access

Lucinda NoSQL Data Access provides a small key-value contract for Redis, Valkey,
Memcached and APCu. Applications select a backend, connect when needed, and use
the same entry operations through `Driver`.

Its goals are to:

- separate backend settings from key-value operations;
- offer consistent entry, counter and expiration methods;
- expose missing keys and backend failures through named exceptions.

## Basic input and output

![Backend settings select a driver; key-value operations return values and
counter results, or a named storage exception.](docs/diagrams/readme-flow.svg)

The application supplies connection settings and keys. A `Driver` performs
operations on the selected store. Expiration, durability and sharing still
depend on that store.

## Installation

```sh
composer require lucinda/nosql-data-access
```

Requires PHP 8.1 or newer, SimpleXML and the backend extension:

| Backend | Extension | Scope |
| --- | --- | --- |
| Redis / Valkey | `redis` | Server-backed store |
| Memcached | `memcached` | Volatile server-backed cache |
| APCu | `apcu` | Shared cache within its PHP cache domain |

APCu does not coordinate different application servers. CLI and web processes
may use different cache domains; CLI caching must be enabled explicitly.

## Configuration and ownership

The optional `Wrapper` consumes a complete document containing `nosql/server`
directly:

```xml
<application>
    <nosql>
        <server driver="redis" host="127.0.0.1" port="6379" />
    </nosql>
</application>
```

Use `valkey`, `memcached` or `apcu` for the other drivers. Server-backed drivers
read their supported host/port settings from the server element. Memcached can
use comma-separated hosts. Do not assume password, TLS or database-selection
attributes are supported; see the backend data-source implementations in
[drivers](drivers).

For explicit ownership, construct a data source and its driver:

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use Lucinda\NoSQL\Vendor\Redis\DataSource;

$settings = new SimpleXMLElement(
    '<server driver="redis" host="127.0.0.1" port="6379" />'
);
$dataSource = new DataSource($settings);
$driver = $dataSource->getDriver();
$driver->connect($dataSource);

$driver->set('example:greeting', 'Hello', 60);
$value = $driver->get('example:greeting');
$driver->disconnect();
```

`Wrapper($xml)` supports the existing `ConnectionFactory::getInstance($name)`
lookup API. It takes one argument: environment selection belongs to the caller.
A single server uses the empty lookup name; multiple servers need `name`
attributes.

The framework engine's `NoSqlDriverProvider` offers instance-owned driver and
atomic-adapter lookup without changing this package's contract.

## Entry operations

| Method | Result |
| --- | --- |
| `set($key, $value, $expiration = 0)` | Store a value; duration in seconds |
| `contains($key)` | Whether the key exists |
| `get($key)` | Stored value; throws when absent |
| `increment($key, $offset = 1)` | Updated integer counter |
| `decrement($key, $offset = 1)` | Updated integer counter |
| `delete($key)` | Delete an entry; missing-key behavior is explicit |
| `flush()` | Clear the selected backend's store |

Initialize counters with an integer before changing them. Backend expiration
limits still apply; a zero expiration requests no automatic expiration.
`flush()` is store-wide, so tests must use an isolated backend rather than a
shared application cache.

`Server` adds `connect(DataSource)` and `disconnect()` for server-backed
drivers. Concrete Redis and Memcached drivers also expose their native driver;
project persistence should use the framework executor boundary instead.

## Atomic framework integration

This package's `Driver` contract does not define versioned conditional
replacement. Single-use security state, session leases and throttling require
the [framework engine's atomic adapters](../framework-engine/README.md). Those
adapters own backend-specific operations; read/modify/write through `get()` and
`set()` is not an atomic substitute.

## Exceptions

All package exceptions live under `Lucinda\NoSQL\Exceptions`.

| Exception | Meaning |
| --- | --- |
| `ConfigurationException` | Missing settings, extension or unsupported backend |
| `ConnectionException` | Driver lookup or connection failed |
| `KeyNotFoundException` | A required key does not exist |
| `OperationFailedException` | The backend rejected an operation |

## Development

Install Composer dependencies and run the complete driver suite with CLI APCu:

```sh
composer install
php -d apc.enable_cli=1 test.php
```

With no endpoint settings, the runner starts disposable Redis and Memcached
instances on private loopback ports. This requires `redis-server` and `memcached`
on `PATH`, plus PHP's process functions. The runner verifies each child server's
identity, restores its temporary XML changes and stops its servers on success or
failure. Generated files stay in the ignored `tests_support/runtime/` folder.

To use existing disposable instances instead, supply both host and port for
each backend. For example:

```sh
PERSISTENCE_TEST_REDIS_HOST=127.0.0.1 \
PERSISTENCE_TEST_REDIS_PORT=16379 \
PERSISTENCE_TEST_MEMCACHED_HOST=127.0.0.1 \
PERSISTENCE_TEST_MEMCACHED_PORT=11212 \
php -d apc.enable_cli=1 test.php
```

Explicit endpoints must be disposable because driver scenarios flush their
stores. A backend with neither setting gets an automatic server; supplying only
its host or port is rejected. Redis also runs the Valkey compatibility scenarios.

Test classes mirror `src/` in `tests/`; documented helpers use
`Test\Lucinda\NoSQL\Support` in `tests_support/`. Static configuration and
fixtures belong to `tests_config/`, including
[tests_config/unit-tests.xml](tests_config/unit-tests.xml).

## License

MIT.

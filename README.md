# PUXT Config

A PHP 8.3+ configuration container with nested property and array access. No runtime dependencies beyond PHP.

## Install from GitHub

Run these commands in the consuming application.

```sh
composer config repositories.puxt-config vcs https://github.com/mathsgod/puxt-config
composer require mathsgod/puxt-config:dev-main
```

## Usage

```php
use PUXT\Config;

$config = new Config([
    'app' => ['name' => 'Demo', 'debug' => false],
    'plugins' => ['core'],
]);

$config->merge(['app' => ['debug' => true], 'plugins' => ['search']]);

echo $config->app->name;                  // Demo
var_dump($config['app']['debug']);        // true
echo $config->get('timezone', 'UTC');     // UTC
$plugins = $config->plugins->toArray();   // ['core', 'search']
```

Named sections merge recursively. New values replace conflicting scalars. Colliding integer keys append, while unused integer keys keep their index. A stored null is distinct from a missing key when using `get()`.

Direct writes are disabled by default. Use `new Config($values, true)` for mutable settings and `setReadOnly()` to disable direct writes recursively. Explicit `merge()` calls still modify the receiver in either mode, so only merge trusted settings.

## Migrating from Laminas

Use `PUXT\Config` in imports, type declarations and container registrations. The package supports the configuration operations used by PUXT, including iteration, counting, cloning and `toArray()`. It does not provide Laminas file readers, writers or a global class alias.

## Tests

```sh
composer install
composer test
```

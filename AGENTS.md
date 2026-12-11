# AGENTS.md

Guidance for coding agents working in this repository.

## What this is

`kaystrobach/migrations` (extension key `migrations`) is a TYPO3 extension (v13.4 / v14.3, PHP ^8.2) that integrates
`doctrine/migrations` 3.x into TYPO3. It registers the Doctrine migration console commands as `migrations:*` commands
of the TYPO3 CLI (`bin/typo3 migrations:status`, `migrations:migrate`, …). Users should use the TYPO3 CLI, never
`bin/doctrine-migrations` directly.

## Commands

```bash
composer install
composer cs:check              # php-cs-fixer dry run (TYPO3 coding standards)
composer cs:fix                # apply php-cs-fixer fixes
composer php:static            # PHPStan, level 8 (Classes, Configuration, Tests)
composer normalize             # composer.json normalization (checked in CI)
composer test:php:functional   # functional tests (needs a MySQL database, see below)
```

Functional tests use `typo3/testing-framework` and need DB credentials via environment variables:

```bash
export typo3DatabaseName=typo3 typo3DatabaseHost=localhost typo3DatabaseUsername=root typo3DatabasePassword=root
composer test:php:functional
# single test:
vendor/bin/phpunit -c Build/FunctionalTests.xml --filter dataHandlerMigrationRunsDataHandler
```

Test fixture extensions are loaded via `typo3conf/ext/migrations/Tests/...` paths. With the local default PHP
`memory_limit` of 128M the suite can run out of memory; run it with `php -d memory_limit=1G vendor/bin/phpunit ...`.

To switch the local installation between TYPO3 versions, run `composer update --with "typo3/cms-core:^13.4"` (or
`^14.3`); `composer.lock` is not committed.

CI (`.github/workflows/ci.yml`) runs cs:check and php:static on PHP 8.2–8.6, and functional tests on a matrix of
TYPO3 `^13.4`/`^14.3` × PHP 8.2–8.6 × lowest/highest dependencies. Code must therefore work with both TYPO3 v13 and
v14. Both ship doctrine/dbal 4 only, so no DBAL 3 compatibility code is needed. When an API differs between v13 and
v14, prefer one that exists on both (including deprecated v14 aliases) over version switches.

`rector/` contains a standalone Rector setup (own `composer.json`) for PHP/attribute upgrades; it is not part of CI.

## Architecture

**Wiring (`Configuration/Services.yaml`)** — each Doctrine command class
(`Doctrine\Migrations\Tools\Console\Command\*Command`) is registered as a service tagged `console.command` with a
`migrations:*` name, and receives `Typo3DependencyFactory` as constructor argument. New Doctrine commands need to be
added here explicitly.

**`Typo3DependencyFactory::create()`** — builds Doctrine's `DependencyFactory` from TYPO3's default
`ConnectionPool` connection and the `Typo3ConfigurationLoader`. It also replaces doctrine/migrations' (`@internal`)
`EventDispatcher` with one whose event manager carries `PrintMigrationVersionListener` (logs "Executing <version>";
the functional test asserts on this output), because DBAL 4 connections have no event manager to hook into.

**`Typo3ConfigurationLoader`** — discovers migrations across all active TYPO3 packages:
- For each package, it looks at the composer `autoload.psr-4` map for a namespace containing `\Migrations\`.
- Migrations live in a platform subdirectory of that path: `<dir>/<Platform>/` with namespace `<ns><Platform>`, where
  platform is `Mysql`, `Postgresql`, `Sqlite`, … (resolved via `Service\PlatformName`).
- Also registers `var/migrations` (namespace `KayStrobach\Migrations\Persistence\Doctrine\Migrations`) as a migrations
  directory.
- Execution status is stored in the table `doctrine_migrationstatus` (`MIGRATION_TABLE_NAME`, defined in
  `ext_tables.sql`). Versions are stored as fully qualified class names (doctrine/migrations 3 format).

**DataHandler migrations** — `Migration\AbstractDataHandlerMigration` lets migrations write records through the
TYPO3 `DataHandler` by filling `$dataMap` / `$commandMap` (or overriding `preUp()`). `preUp()` initializes backend
authentication and sets the current version on the singleton `Service\DoctrineMigrationCoordinator`; `postUp()`
resets it. `Hooks\DataHandlerVersionAddHook` (registered in `ext_localconf.php`) then stamps newly created records
with `tx_migrations_version` — only for tables whose TCA has that column (currently `pages` and `tt_content`, see
`Configuration/TCA/Overrides/` and `ext_tables.sql`). `DataHandling\DryRunDataHandler` exists but is not yet wired up
to `--dry-run` (see the `@todo` in `getDataHandler()`).

**Upgrade wizard** — `UpgradeWizard\StatusTableUpgradeWizard` (`migration_statustable`) converts legacy
doctrine/migrations 2.x numeric versions in `doctrine_migrationstatus` to FQCNs. It is registered via the
`#[UpgradeWizard]` attribute only. It deliberately uses the `TYPO3\CMS\Install\*` upgrade wizard API: v13 has
nothing else, and v14 provides these as deprecated aliases of `TYPO3\CMS\Core\Upgrades\*`. Switch to the core API
when dropping v13 (the aliases are removed in v15).

**Testing helper** — `Tester\DoctrineCommandRunner` (public service) runs `migrations:migrate` non-interactively; it is
meant for functional tests, including those of extensions depending on this one.

**Extension metadata** — the extension version is declared twice, in `composer.json`
(`extra.typo3/cms.version`) and in `ext_emconf.php`, and must match the release tag; bump both for a release.
`composer.json` also declares `extra.typo3/cms.Package.providesPackages` (empty), which makes TYPO3 v14 use it
instead of the deprecated `ext_emconf.php`. `ext_emconf.php` is still needed for v13 classic mode and TER/Tailor.

## Tests

Functional tests live in `Tests/Functional/`. Each test case loads a small fixture extension (under `Fixtures/`) with
its own `composer.json` declaring a `...\Migrations\` PSR-4 namespace and a `Migrations/Mysql/VersionYYYYMMDDHHMMSS.php`
migration — mirror that layout when adding test scenarios. Fixture `composer.json` files need
`extra.typo3/cms.version` and `extra.typo3/cms.Package.providesPackages` to avoid v14 deprecations. Because
TYPO3 derives extension dependencies from `composer.json`, every test case must load EXT:install via
`$coreExtensionsToLoad = ['install']`.

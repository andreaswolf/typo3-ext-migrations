# Tasks

## 1. Version constraints and dependencies

- [x] 1.1 Set `php` to `^8.2` and `typo3/cms-core` / `typo3/cms-install` to `^13.4 || ^14.3` in `composer.json`;
  verify `composer validate` and `composer normalize --dry-run` pass
- [x] 1.2 Raise dev dependencies only as far as needed to resolve with TYPO3 v14 (PHPStan + extensions,
  `typo3/coding-standards`, PHPUnit, `typo3/testing-framework`), in a commit of its own; verify
  `composer update` succeeds both with `typo3/cms-core:^13.4` and `typo3/cms-core:^14.3`
- [x] 1.3 Declare `constraints.depends` in `ext_emconf.php`: `typo3` => `13.4.0-14.3.99`, `php` => `8.2.0-8.6.99`;
  verify `composer php:static` passes and the ranges match `composer.json`
- [x] 1.4 Verify `composer update --prefer-lowest` resolves with `^14.3`; if doctrine/migrations resolves to a
  version without doctrine/dbal 4 support, raise its lower bound
- [x] 1.5 Add `extra.typo3/cms.version` (`0.14.0`) and an empty `extra.typo3/cms.Package.providesPackages` to
  `composer.json`, set `ext_emconf.php` `version` to `0.14.0`, and add the same keys (version `1.0.0`) to both
  fixture extensions; verify the functional tests on v14 report no deprecation #108345

## 2. Remove doctrine/dbal 3 / TYPO3 v12 code paths

- [x] 2.1 Remove the `getEventManager()` branch in `Typo3DependencyFactory::create()` and reduce the `@todo` to the
  `@internal` `EventDispatcher` usage; verify `MigrateCommandTest` still asserts the "Executing <version>" output
- [x] 2.2 Resolve the platform name in `Typo3ConfigurationLoader` only through `PlatformName::getNameForPlatform()`;
  verify the functional tests still discover the `Mysql` fixture migrations
- [x] 2.3 Remove the redundant second SQLite check in `PlatformName`; verify `composer php:static` passes
- [x] 2.4 Check `Classes/` and `Tests/` for remaining v12/DBAL 3 guards (`method_exists`, `class_exists`,
  v12 comments) and remove them; verify by `grep` that none remain

## 3. Upgrade wizard

- [x] 3.1 Keep `StatusTableUpgradeWizard` on `TYPO3\CMS\Install\*` and add a comment that the switch to
  `TYPO3\CMS\Core\Upgrades\*` happens when v13 support is dropped; verify on v13 and v14 that
  `bin/typo3 upgrade:list --all` lists `migration_statustable`
- [x] 3.2 If PHPStan reports the deprecated `Install\*` classes on v14, ignore exactly those deprecations in
  `phpstan.neon` with a comment referencing this decision; verify `composer php:static` passes

## 4. Static analysis and coding standards

- [x] 4.1 Run `composer php:static` against TYPO3 v14; regenerate `phpstan-baseline.neon` only for findings caused
  by the tooling upgrade, and verify it passes on v13 as well
- [x] 4.2 Run `composer cs:fix` with the updated coding standards in a separate commit; verify `composer cs:check`
  passes

## 5. CI

- [ ] 5.1 Update `.github/workflows/ci.yml`: functional test matrix TYPO3 `^13.4`, `^14.3` × PHP 8.2-8.6 ×
  lowest/highest, code quality jobs PHP 8.2-8.6, remove the v12 `typo3conf/ext` symlink step and the v13/PHP 8.1
  exclude; verify all CI jobs pass on the branch
- [ ] 5.2 Check the PHP 8.6 jobs specifically (lowest and highest, v13 and v14); fix deprecations raised by the
  extension's own code, and for failures in dependencies raise their lower bound or record the gap per design.md;
  verify all PHP 8.6 jobs pass
- [x] 5.3 Verify the functional tests pass locally against TYPO3 v14 (including fixture extensions loaded via
  `typo3conf/ext/migrations/...` paths); if the paths no longer resolve on v14, adjust how fixtures are loaded

## 6. Small fixes and documentation

- [x] 6.1 Remove the trailing comma after `execution_time` in `ext_tables.sql`; verify `bin/typo3 database:updateschema`
  (or the functional test setup) reports no schema changes for `doctrine_migrationstatus`
- [x] 6.2 Update the README compatibility table (0.14.x: TYPO3 13.4, 14.3, PHP 8.2-8.6) and the "Upgrade from"
  heading; verify the table matches the CI matrix
- [x] 6.3 Update AGENTS.md: supported versions, CI matrix, removed DBAL 3 guards, upgrade wizard registration
  (attribute only, no `SC_OPTIONS`), and the decision to stay on `Install\*`; verify no v12 or DBAL 3 references
  remain

## Workflow follow-up

- Tag 0.14.0 after merge.
- Archive the change after review.

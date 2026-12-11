# Design

## Context

See proposal.md - Why. The extension currently supports TYPO3 v12.4 and v13.4 and therefore both doctrine/dbal 3
(v12) and 4 (v13). Version-specific code is guarded with `method_exists` / `class_exists`.

The APIs the extension uses were checked against an installation of TYPO3 14.3.13 (doctrine/dbal 4.4,
doctrine/migrations 3.10, symfony/console 7.4, typo3/testing-framework 9.x):

| API used                                                         | v14 status                                    |
|------------------------------------------------------------------|-----------------------------------------------|
| `TYPO3\CMS\Install\Updates\UpgradeWizardInterface`,              | Deprecated aliases, provided by `cms-core`;   |
| `...\Install\Attribute\UpgradeWizard`,                           | new home `TYPO3\CMS\Core\Upgrades\*` and      |
| `...\Install\Updates\DatabaseUpdatedPrerequisite`                | `TYPO3\CMS\Core\Attribute\UpgradeWizard`.     |
|                                                                  | Removal announced for v15.                    |
| DataHandler `processDatamapClass` hook,                          | Unchanged                                     |
| `processDatamap_postProcessFieldArray`                           |                                               |
| `DataHandler::start()`, `process_datamap()`, `process_cmdmap()`, | Unchanged (`DryRunDataHandler` overrides fit) |
| `$errorLog`                                                      |                                               |
| `Bootstrap::initializeBackendAuthentication()`                   | Unchanged                                     |
| `PackageManager::getActivePackages()`,                           | Unchanged                                     |
| `PackageInterface::getValueFromComposerManifest()`               |                                               |
| `console.command` tag incl. `schedulable`                        | Unchanged                                     |
| TCA `passthrough`, `$GLOBALS['TCA']`                             | Unchanged                                     |

No runtime code needs to change for v14 itself; the code changes in this design are removals enabled by dropping
v12.

## Goals / Non-Goals

**Goals:**
- A single code base without TYPO3 version switches for v13.4 and v14.3.
- Remove every branch whose only purpose was doctrine/dbal 3 / TYPO3 v12.

**Non-Goals:**
- Adopting APIs new in v13/v14 where the old ones still work (change `modernize-v13-v14`).
- Removing the `@internal` `EventDispatcher` usage in `Typo3DependencyFactory`; doctrine/migrations still offers no
  public alternative.
- Making `DryRunDataHandler` reachable via `--dry-run`.

## Decisions

### Keep the upgrade wizard on the `TYPO3\CMS\Install\*` API

`StatusTableUpgradeWizard` keeps implementing `TYPO3\CMS\Install\Updates\UpgradeWizardInterface` with the
`TYPO3\CMS\Install\Attribute\UpgradeWizard` attribute. On v13 these are the real classes; on v14 they are
deprecated subclasses/sub-interfaces of the new core API, autoloaded by `typo3/cms-core`, so autoconfiguration
picks the wizard up on both versions.

Alternatives considered:
- Switch to `TYPO3\CMS\Core\Upgrades\*`: does not exist on v13, so it would break the v13 support this change keeps.
- Version switch via `class_alias` or two wizard classes: works on v15 too, but adds conditional code to support a
  TYPO3 version this release does not target. The switch to the core namespace belongs to the release that drops v13.

`typo3/cms-install` stays a hard requirement, because v13 needs it for these classes.

### Remove doctrine/dbal 3 branches

Both supported TYPO3 versions ship doctrine/dbal 4, so:
- `Typo3DependencyFactory::create()` always registers the migrations `EventDispatcher` with its own `EventManager`
  carrying `PrintMigrationVersionListener`; the `getEventManager()` branch is removed. The `@todo` is reworded to
  only cover the `@internal` usage.
- `Typo3ConfigurationLoader` always resolves the platform name through `PlatformName::getNameForPlatform()`.
- `PlatformName` drops the second, case-variant `SqlitePlatform` check; PHP class names are case-insensitive, so it
  was always identical to the first.

The `doctrine/event-manager` constraint stays as is; it is a doctrine/migrations requirement, not a DBAL 3 one.

### Version constraints

`php: ^8.2`, `typo3/cms-core` and `typo3/cms-install`: `^13.4 || ^14.3`. v14.0-14.2 are excluded deliberately.

`ext_emconf.php` mirrors this for non-Composer installations: `typo3` => `13.4.0-14.3.99` (14.3 is the last v14
minor), `php` => `8.2.0-8.6.99` (the range tested in CI).

### CI matrix

Functional tests: TYPO3 `^13.4`, `^14.3` × PHP 8.2-8.6 × lowest/highest. Code quality jobs: PHP 8.2-8.6. The
`typo3conf/ext` symlink step (v12 only) is removed. Whether the `typo3conf/ext/migrations/...` fixture paths in
`$testExtensionsToLoad` still resolve on v14 is verified by the v14 functional test run.

### Development tooling

Dev dependencies are raised only as far as needed to resolve and run with v14 (candidates: `phpstan/phpstan` 2.x
with matching `saschaegerer/phpstan-typo3` and `phpstan/phpstan-doctrine`, `typo3/coding-standards`, PHPUnit as
required by testing-framework 9). If the PHPStan major changes, the baseline is regenerated rather than the
code being refactored to satisfy new rules.

## Risks / Trade-offs

- [The `Install\*` aliases disappear in v15] → Accepted; the v15 release has to switch to `Core\Upgrades\*`,
  together with dropping v13.
- [PHPStan with deprecation rules could flag the `Install\*` classes on v14] → Ignore those deprecations
  explicitly in `phpstan.neon` with a comment pointing to this decision.
- [Dev tooling major upgrades produce a large unrelated diff] → Keep tooling bumps in their own commit, separate
  from the code changes.
- [PHP 8.6 is new (GA 2026-11-19): TYPO3 13.4/14.3 lowest patch releases, testing-framework, PHPStan or
  php-cs-fixer may not run cleanly on it yet] → Raise the lower bound of the affected dependency where a fixed
  release exists; otherwise document the gap in the change and decide before release whether to keep 8.6 in
  the declared range.
- [Lowest-dependency runs pick a doctrine/migrations version without DBAL 4 support] → Raise the
  `doctrine/migrations` lower bound if the lowest-deps job fails.

## Migration Plan

- Release as a new minor in the 0.x line (0.14.0); 0.13.x stays the line for TYPO3 v12 / PHP 8.1.
- Upgrade path for users: update to 0.14 on v13, then upgrade TYPO3 to v14 without changing the extension version.
- No database or data migration is involved.

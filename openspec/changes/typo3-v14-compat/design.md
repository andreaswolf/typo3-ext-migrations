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

### Extension metadata in `composer.json` (ext_emconf.php deprecation)

TYPO3 14.2 deprecated `ext_emconf.php` (Deprecation #108345); v15 stops evaluating it. Classic-mode installations
of v14 trigger a deprecation unless `composer.json` declares the extension version and `providesPackages`.
`composer.json` therefore gets `extra.typo3/cms.version` and an empty `extra.typo3/cms.Package.providesPackages`
(the extension ships no own Composer packages). `ext_emconf.php` is kept, because v13 classic mode and TER/Tailor
still read it. The version lives in `extra.typo3/cms.version` rather than the top-level `version` field, as
recommended for packages published on Packagist.

Consequence: each release bumps the version in `composer.json` and `ext_emconf.php`, both matching the Git tag.
`ext_emconf.php` previously said `1.0.0`/`alpha`, out of sync with the 0.13.x releases; both are set to `0.14.0`.
The test fixture extensions get the same keys with version `1.0.0` to keep test runs free of the deprecation.
Once `composer.json` carries this metadata, TYPO3 derives extension dependencies from its `require` section, so
`typo3/cms-install` makes EXT:install a hard extension dependency. Functional tests (ours and those of extensions
using `DoctrineCommandRunner`) must load `install` via `$coreExtensionsToLoad`; the README documents this.

Alternatives considered: only fixing the fixtures (installations would still see the deprecation), or deferring
to v15 support (deprecation noise in every v14 test run and installation).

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

## Known gaps (PHP 8.6)

Verified locally with PHP 8.6.0 for TYPO3 v13/v14 x lowest/highest dependencies:

- Functional tests pass in all four combinations. With lowest dependencies, PHP deprecations are raised by
  dependencies only (implicitly nullable parameters in composer/pcre, symfony/stopwatch, symfony/cache-contracts,
  doctrine/event-manager, TYPO3 core); none by the extension's own code.
- PHPStan passes with highest dependencies (the only setup CI uses for static analysis).
- php-cs-fixer (latest 3.95.33) supports PHP syntax only up to 8.5 and aborts on 8.6; there is no fixed release
  to raise the lower bound to. This affects the `cs:check` CI job on PHP 8.6 only, not the declared runtime range.
  Decision: the `cs:check` x PHP 8.6 CI job is excluded until php-cs-fixer supports 8.6.

## Migration Plan

- Release as a new minor in the 0.x line (0.14.0); 0.13.x stays the line for TYPO3 v12 / PHP 8.1.
- Upgrade path for users: update to 0.14 on v13, then upgrade TYPO3 to v14 without changing the extension version.
- No database or data migration is involved.

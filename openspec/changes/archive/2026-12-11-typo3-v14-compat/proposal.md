# Proposal

## Why

TYPO3 v14.3 LTS is the current long-term support release, and the extension cannot be installed on it. Sites
running this extension must be able to move to v14 while keeping the same extension version during the upgrade,
so v13.4 support stays; v12.4 is dropped because it is the only reason doctrine/dbal 3 code paths still exist.

## What Changes

- Support TYPO3 `^13.4 || ^14.3` (`typo3/cms-core`, `typo3/cms-install`). 14.0–14.2 are intentionally not supported.
- **BREAKING**: Drop TYPO3 v12.4 support.
- **BREAKING**: Raise the minimum PHP version from 8.1 to 8.2 (the minimum of both TYPO3 v13 and v14).
- Remove doctrine/dbal 3 code paths that only existed for TYPO3 v12 (connection event manager, platform
  `getName()` fallback, redundant SQLite platform check).
- Keep the legacy status table upgrade wizard working on v13 and v14 using the `TYPO3\CMS\Install\*` API, which
  v14 still provides as deprecated aliases.
- Update the CI matrix to TYPO3 v13/v14 × PHP 8.2–8.6 and remove the v12-only symlink step.
- Update development tooling only as far as needed to install and run on v14.
- Declare `constraints.depends` for `typo3` (`13.4.0-14.3.99`) and `php` (`8.2.0-8.6.99`) in `ext_emconf.php`.
- Update README compatibility table and AGENTS.md (including the stale note about `SC_OPTIONS` upgrade wizard
  registration, removed in an earlier commit), and fix the trailing comma in `ext_tables.sql`.

Out of scope: modernizing code to newer v13/v14 APIs (e.g. TCA schema API); this is tracked separately in the
change `modernize-v13-v14`.

## Capabilities

### New Capabilities
- `platform-compatibility`: Which TYPO3, PHP and database layer versions the extension supports, and which
  extension features are guaranteed to work across them.

### Modified Capabilities

(none - no specs exist yet)

## Impact

- `composer.json`: `php`, `typo3/cms-core`, `typo3/cms-install` constraints; dev dependency versions.
- `Classes/Typo3DependencyFactory.php`, `Classes/Typo3ConfigurationLoader.php`, `Classes/Service/PlatformName.php`.
- `.github/workflows/ci.yml`, `phpstan.neon` / `phpstan-baseline.neon` (if tooling updates require it).
- `README.md`, `AGENTS.md`, `ext_tables.sql`, `ext_emconf.php`.
- Users on TYPO3 v12 or PHP 8.1 must stay on the 0.13.x release line.

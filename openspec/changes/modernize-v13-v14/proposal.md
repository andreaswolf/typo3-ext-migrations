# Proposal

> Stub - to be refined after `typo3-v14-compat` is released.

## Why

After `typo3-v14-compat`, the extension supports TYPO3 v13.4 and v14.3 but still uses APIs that predate v13.
Switching to the APIs available in both versions reduces deprecation exposure and eases the later move to v15.

## What Changes

Candidates (to be evaluated, not yet decided):
- Read TCA through the TCA schema API (`TcaSchemaFactory`) instead of `$GLOBALS['TCA']`
  (`DoctrineMigrationCoordinator`, `DataHandlerVersionAddHook`).
- Review other v13+ APIs touched by the extension (DataHandler hook registration, backend user initialization in
  `AbstractDataHandlerMigration`).

Out of scope: switching the upgrade wizard to `TYPO3\CMS\Core\Upgrades\*` (belongs to the release that drops v13).

## Capabilities

### New Capabilities

(to be determined)

### Modified Capabilities

(to be determined)

## Impact

(to be determined)

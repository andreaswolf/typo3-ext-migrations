# platform-compatibility Specification

## Purpose

Defines which TYPO3, PHP and database layer versions the extension supports, and which extension features are
guaranteed to behave identically on every supported version.

## Requirements

### Requirement: Supported TYPO3 versions
The extension SHALL be installable and operational on TYPO3 13.4 (from 13.4.0) and TYPO3 14.3 (from 14.3.0)
within the same release, and SHALL NOT declare support for TYPO3 12 or for TYPO3 14.0 to 14.2.

#### Scenario: Installing on TYPO3 v13
- **WHEN** the extension is required via Composer in a TYPO3 13.4 project
- **THEN** dependency resolution succeeds and all `migrations:*` commands are available in the TYPO3 CLI

#### Scenario: Installing on TYPO3 v14
- **WHEN** the extension is required via Composer in a TYPO3 14.3 project
- **THEN** dependency resolution succeeds and all `migrations:*` commands are available in the TYPO3 CLI

#### Scenario: Installing on TYPO3 v12
- **WHEN** the extension is required via Composer in a TYPO3 12.4 project
- **THEN** dependency resolution rejects this release

### Requirement: Supported PHP versions
The extension SHALL require PHP 8.2 or newer and SHALL be verified on PHP 8.2 up to 8.6 for each supported TYPO3
version.

#### Scenario: Installing on PHP 8.1
- **WHEN** the extension is required via Composer on PHP 8.1
- **THEN** dependency resolution rejects this release

#### Scenario: Running on PHP 8.2 to 8.6
- **WHEN** the automated test suite runs on any PHP version from 8.2 to 8.6 with TYPO3 13.4 or 14.3
- **THEN** all functional tests pass

### Requirement: Migrations execute on every supported TYPO3 version
Discovering and executing migrations, including migrations that write records through the TYPO3 DataHandler, SHALL
behave identically on every supported TYPO3 version.

#### Scenario: Executing a pending migration
- **WHEN** `migrations:migrate` runs with a pending migration provided by an active package
- **THEN** the migration is executed, recorded as executed by its fully qualified class name, and its execution is
  logged as "Executing <version>"

#### Scenario: DataHandler migration stamps created records
- **WHEN** a DataHandler-based migration creates a page or content element
- **THEN** the record is created and carries the version of the migration that created it

### Requirement: Legacy status table upgrade wizard is available
The upgrade wizard `migration_statustable`, which converts doctrine/migrations 2.x version numbers in the status
table to fully qualified class names, SHALL be available and runnable on every supported TYPO3 version.

#### Scenario: Running the upgrade wizard
- **WHEN** `bin/typo3 upgrade:run migration_statustable` is executed on TYPO3 13.4 or 14.3 with legacy numeric
  versions in the status table
- **THEN** the numeric versions are replaced by the fully qualified class names of the matching migrations

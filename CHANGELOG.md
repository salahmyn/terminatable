# Changelog

All notable changes to `terminatable` will be documented in this file.

## [2.0.1] - 2025-11-16

### Added

- **Comprehensive Test Suite with Pest PHP**
  - 100% code coverage across all classes and methods
  - Feature tests for Terminatable trait (80+ test cases)
  - Unit tests for Exception class
  - Integration tests for ServiceProvider
  - Test models and migrations for realistic testing scenarios
  - Support for both default and custom field names in tests

- **Testing Infrastructure**
  - Pest PHP 3.0 integration
  - PHPUnit 11 configuration with coverage reporting
  - Test coverage scripts in composer.json
  - Comprehensive test documentation in README

## [2.0.0] - 2025-11-16

### Major Rewrite - Breaking Changes

This is a complete rewrite of the package with Laravel 12 and PHP 8.3+ support.

### Added

- **Modern PHP 8.3+ Features**
  - Strict typing with `declare(strict_types=1)`
  - Union types for parameters (e.g., `Carbon|string|null`)
  - Full type hints for all methods and return types
  - Null-safe operators where appropriate

- **New Methods**
  - `getStartingField()` - Get the starting date field name
  - `getEndingField()` - Get the ending date field name
  - `initializeTerminatable()` - Automatic trait initialization
  - `isActive()` - Check if record is currently active
  - `isArchived()` - Check if record is archived
  - `wasActiveAt()` - Check if record was active at specific date
  - `terminateAndCreate()` - Terminate current and create new record in one operation
  - `scopeActiveAt()` - Query records active at specific date/time
  - `scopeWithoutArchived()` - Exclude archived records
  - `scopeOnlyArchived()` - Include only archived records

- **Enhanced Functionality**
  - Automatic date casting for start/end fields
  - Better Carbon/Date integration
  - Configurable field names via config file
  - Support for custom date fields per model
  - Comprehensive PHPDoc documentation

- **Development Tools**
  - Laravel Pint configuration for code formatting
  - PHPUnit 11 configuration
  - Migration stub example
  - Comprehensive README with examples

### Changed

- **Breaking**: Minimum PHP version now 8.3+
- **Breaking**: Minimum Laravel version now 12.0+
- **Breaking**: `scopeArchive()` renamed to `scopeArchived()` and now returns Builder (not Collection)
- **Breaking**: `current()` now returns `?static` instead of model or null without type
- **Breaking**: Removed trait constructor (was buggy) - now uses `initializeTerminatable()`
- **Breaking**: Fixed PSR-4 autoload path (removed duplicate `/Terminatable`)
- Improved query performance with proper null checks (`whereNull` instead of `where(..., null)`)
- Better date handling using Laravel's `Date` facade
- Renamed config file from `translatable.php` to `terminatable.php`

### Fixed

- **Critical**: Fixed trait constructor bug that prevented proper initialization
- **Critical**: Fixed `scopeArchive()` returning Collection instead of Builder
- **Critical**: Fixed `scopeCurrentRecords()` query logic with proper grouping
- **Critical**: Fixed `current()` static method implementation
- **Critical**: Fixed `terminate()` method logic and date handling
- Fixed PSR-4 autoloading namespace path
- Fixed typo in description: "archeving" → "archiving"
- Fixed config file naming
- Fixed all type safety issues with proper type hints

### Removed

- Removed unused `FieldsNotDefinedException` implementation (kept class with enhancements for future use)
- Removed support for PHP < 8.3
- Removed support for Laravel < 12.0

## [1.0.0] - Initial Release

- Initial release with Laravel 5.6 support
- Basic terminatable functionality
- PHP 5.4+ support

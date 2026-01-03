# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

Laravel billing package for the Ratoufa project. Built on PHP 8.4+ with Laravel 11/12 support using Spatie's Laravel Package Tools.

## Commands

```bash
# Run all tests and checks
composer test

# Run specific test suites
composer test:unit          # Pest tests (parallel)
composer test:types         # PHPStan static analysis
composer test:lint          # Pint code style check
composer test:typos         # Peck typo checker
composer test:refactor      # Rector dry-run
composer test:type-coverage # Type coverage (requires 100%)
composer test:unit:coverage # Unit test coverage (requires 100%)

# Run a single test file
./vendor/bin/pest tests/ExampleTest.php

# Run a single test by name
./vendor/bin/pest --filter="test name here"

# Fix code style and run refactoring
composer fix               # Runs PHPStan, Rector, then Pint
composer lint              # Pint auto-fix
composer refactor          # Rector auto-fix
composer analyse           # PHPStan only
```

## Architecture

This is a Laravel package using Spatie's `laravel-package-tools` for service provider configuration:

- `src/BillingServiceProvider.php` - Package configuration (config, views, migrations, commands)
- `src/Billing.php` - Main service class
- `src/Facades/Billing.php` - Facade for the Billing service
- `src/Commands/` - Artisan commands
- `config/billing.php` - Package configuration
- `database/migrations/` - Migration stubs (published with `--tag="laravel-billing-migrations"`)

Tests use Orchestra Testbench with Pest. Base test case in `tests/TestCase.php` configures the package providers and factory resolution.

## Code Style Requirements

Enforced via Pint (`pint.json`):
- `declare(strict_types=1)` required
- Classes should be `final`
- Use `DateTimeImmutable` over `DateTime`
- Use `mb_str_*` functions
- Strict comparisons (`===`, `!==`)
- Specific class element ordering (traits, constants, properties, constructor, then methods by visibility)

Architecture tests (`tests/ArchTest.php`) forbid: `dd`, `dump`, `ray`

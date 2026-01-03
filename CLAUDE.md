# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Commands

```bash
# Install dependencies
composer install

# Run all tests (lint, type coverage, typos, unit tests, static analysis, refactoring checks)
composer test

# Run specific test suites
composer test:unit          # Pest unit tests (parallel)
composer test:types         # PHPStan static analysis
composer test:lint          # Pint code style check
composer test:type-coverage # Type coverage (100% required)
composer test:typos         # Peck typo detection
composer test:refactor      # Rector dry-run

# Run a single test file
./vendor/bin/pest tests/Unit/ExampleTest.php

# Run a single test by name
./vendor/bin/pest --filter="test name here"

# Fix code style and run fixes
composer lint               # Fix code style with Pint
composer refactor           # Apply Rector refactoring
composer fix                # PHPStan + Rector + Pint combined
```

## Architecture

This is a Laravel billing package for West African markets with FedaPay integration supporting Mobile Money payments.

### Core Components

- **BillingManager** (`src/BillingManager.php`) - Extends Laravel's Manager class, provides the main facade for all billing operations. Manages provider drivers and exposes methods like `charge()`, `createPaymentIntent()`, `getCheckoutUrl()`.

- **BillingProvider Contract** (`src/Contracts/BillingProvider.php`) - Interface that all payment providers must implement. Defines methods for customer management, charges, refunds, subscriptions, and webhooks.

- **AbstractProvider** (`src/Providers/AbstractProvider.php`) - Base class for payment providers with shared logic.

- **FedaPayProvider** (`src/Providers/FedaPay/`) - Default implementation for FedaPay with Mobile Money support (MTN, Moov, Togocel).

### Traits for Eloquent Models

- **Billable** (`src/Concerns/Billable.php`) - Add to User model for subscription and payment capabilities: `subscriptions()`, `payments()`, `charge()`, `pay()`, `newSubscription()`.

- **Commissionable** (`src/Concerns/Commissionable.php`) - Add to seller/organization models for marketplace features: commission tracking, payouts, transaction recording.

### Data Transfer Objects

Located in `src/Data/`: `CommissionData`, `CustomerData`, `PayoutData`, `PaymentIntentData`, `CheckoutData`.

### Services

- **SubscriptionBuilderService** - Fluent builder for creating subscriptions with trials, metadata.
- **CommissionCalculator** / **CommissionService** - Calculate and record marketplace commissions.
- **InstantPayoutService** - Process seller payouts.

### Models

- `Plan` - Subscription plans with pricing, intervals.
- `Subscription` - User subscriptions with status, trial dates, grace periods.
- `Payment` - Payment records.
- `Transaction` - Marketplace sale transactions.
- `Payout` - Seller payout records.

### Enums

Located in `src/Enums/`: `PaymentStatusEnum`, `SubscriptionStatusEnum`, `PlanIntervalEnum`, `PayoutStatusEnum`, `PayoutMethodEnum`, `TransactionStatusEnum`.

## Code Style

- PHP 8.4+ with strict types (`declare(strict_types=1)`)
- All classes must be `final` (enforced by Pint)
- PHPStan level 5 with 100% type coverage required
- Laravel Pint with strict rules (see `pint.json`): `final_class`, `strict_comparison`, `date_time_immutable`, `mb_str_functions`
- Class element ordering enforced: traits, constants, properties, constructor, magic methods, public methods, protected methods, private methods

## Adding a New Provider

1. Create provider class extending `AbstractProvider` in `src/Providers/`
2. Implement all methods from `BillingProvider` contract
3. Optionally implement `MobileMoneyProvider` or `PayoutProvider` contracts
4. Register driver in `BillingManager::createXxxDriver()` or via `extend()` in a service provider

<?php

declare(strict_types=1);

use Ratoufa\Billing\Enums\PaymentStatusEnum;
use Ratoufa\Billing\Enums\PayoutMethodEnum;
use Ratoufa\Billing\Enums\PayoutStatusEnum;
use Ratoufa\Billing\Enums\PlanIntervalEnum;
use Ratoufa\Billing\Enums\SubscriptionStatusEnum;
use Ratoufa\Billing\Enums\TransactionStatusEnum;

describe('PaymentStatus', function (): void {
    it('has correct values', function (): void {
        expect(PaymentStatusEnum::Pending->value)->toBe('pending');
        expect(PaymentStatusEnum::Succeeded->value)->toBe('succeeded');
        expect(PaymentStatusEnum::Failed->value)->toBe('failed');
        expect(PaymentStatusEnum::Refunded->value)->toBe('refunded');
    });

    it('can check if final', function (): void {
        expect(PaymentStatusEnum::Pending->isFinal())->toBeFalse();
        expect(PaymentStatusEnum::Succeeded->isFinal())->toBeTrue();
        expect(PaymentStatusEnum::Failed->isFinal())->toBeTrue();
        expect(PaymentStatusEnum::Refunded->isFinal())->toBeTrue();
    });

    it('can check if successful', function (): void {
        expect(PaymentStatusEnum::Pending->isSuccessful())->toBeFalse();
        expect(PaymentStatusEnum::Succeeded->isSuccessful())->toBeTrue();
        expect(PaymentStatusEnum::Refunded->isSuccessful())->toBeFalse();
    });
});

describe('SubscriptionStatus', function (): void {
    it('has correct values', function (): void {
        expect(SubscriptionStatusEnum::Active->value)->toBe('active');
        expect(SubscriptionStatusEnum::Trialing->value)->toBe('trialing');
        expect(SubscriptionStatusEnum::PastDue->value)->toBe('past_due');
        expect(SubscriptionStatusEnum::Cancelled->value)->toBe('cancelled');
        expect(SubscriptionStatusEnum::Paused->value)->toBe('paused');
        expect(SubscriptionStatusEnum::Incomplete->value)->toBe('incomplete');
    });

    it('can check if active', function (): void {
        expect(SubscriptionStatusEnum::Active->isActive())->toBeTrue();
        expect(SubscriptionStatusEnum::Trialing->isActive())->toBeTrue();
        expect(SubscriptionStatusEnum::Cancelled->isActive())->toBeFalse();
    });

    it('can be cancelled', function (): void {
        expect(SubscriptionStatusEnum::Active->canBeCancelled())->toBeTrue();
        expect(SubscriptionStatusEnum::Cancelled->canBeCancelled())->toBeFalse();
    });

    it('can be resumed', function (): void {
        expect(SubscriptionStatusEnum::Cancelled->canBeResumed())->toBeTrue();
        expect(SubscriptionStatusEnum::Paused->canBeResumed())->toBeTrue();
        expect(SubscriptionStatusEnum::Active->canBeResumed())->toBeFalse();
    });

    it('has labels', function (): void {
        expect(SubscriptionStatusEnum::Active->label())->toBeString();
        expect(SubscriptionStatusEnum::Cancelled->label())->toBeString();
    });
});

describe('PlanInterval', function (): void {
    it('has correct values', function (): void {
        expect(PlanIntervalEnum::Day->value)->toBe('day');
        expect(PlanIntervalEnum::Week->value)->toBe('week');
        expect(PlanIntervalEnum::Month->value)->toBe('month');
        expect(PlanIntervalEnum::Year->value)->toBe('year');
    });

    it('has labels', function (): void {
        expect(PlanIntervalEnum::Month->label())->toBeString();
        expect(PlanIntervalEnum::Year->label())->toBeString();
    });

    it('has billing labels', function (): void {
        expect(PlanIntervalEnum::Month->billingLabel(1))->toBeString();
        expect(PlanIntervalEnum::Year->billingLabel(1))->toBeString();
    });
});

describe('PayoutMethod', function (): void {
    it('has correct values', function (): void {
        expect(PayoutMethodEnum::MobileMoney->value)->toBe('mobile_money');
        expect(PayoutMethodEnum::BankTransfer->value)->toBe('bank_transfer');
    });

    it('has labels', function (): void {
        expect(PayoutMethodEnum::MobileMoney->label())->toBeString();
        expect(PayoutMethodEnum::BankTransfer->label())->toBeString();
    });
});

describe('PayoutStatus', function (): void {
    it('has correct values', function (): void {
        expect(PayoutStatusEnum::Pending->value)->toBe('pending');
        expect(PayoutStatusEnum::Processing->value)->toBe('processing');
        expect(PayoutStatusEnum::Completed->value)->toBe('completed');
        expect(PayoutStatusEnum::Failed->value)->toBe('failed');
    });

    it('has labels', function (): void {
        expect(PayoutStatusEnum::Pending->label())->toBeString();
        expect(PayoutStatusEnum::Completed->label())->toBeString();
    });
});

describe('TransactionStatus', function (): void {
    it('has correct values', function (): void {
        expect(TransactionStatusEnum::Pending->value)->toBe('pending');
        expect(TransactionStatusEnum::Completed->value)->toBe('completed');
        expect(TransactionStatusEnum::Failed->value)->toBe('failed');
        expect(TransactionStatusEnum::Refunded->value)->toBe('refunded');
    });
});

<?php

declare(strict_types=1);

use DateTimeImmutable as DTI;
use Ratoufa\Billing\Data\CheckoutData;
use Ratoufa\Billing\Data\CommissionData;
use Ratoufa\Billing\Data\CustomerData;
use Ratoufa\Billing\Data\PaymentIntentData;
use Ratoufa\Billing\Data\PayoutData;
use Ratoufa\Billing\Enums\PayoutMethodEnum;

describe('CommissionData', function (): void {
    it('can be created', function (): void {
        $data = new CommissionData(
            grossAmount: 10000,
            commissionRate: 0.10,
            commissionAmount: 1000,
            netAmount: 9000,
            currency: 'XOF',
        );

        expect($data->grossAmount)->toBe(10000);
        expect($data->commissionRate)->toBe(0.10);
        expect($data->commissionAmount)->toBe(1000);
        expect($data->netAmount)->toBe(9000);
        expect($data->currency)->toBe('XOF');
    });

    it('can calculate from amount and rate', function (): void {
        $data = CommissionData::calculate(10000, 0.10);

        expect($data->grossAmount)->toBe(10000);
        expect($data->commissionRate)->toBe(0.10);
        expect($data->commissionAmount)->toBe(1000);
        expect($data->netAmount)->toBe(9000);
    });

    it('can convert to array', function (): void {
        $data = CommissionData::calculate(10000, 0.10);
        $array = $data->toArray();

        expect($array)->toHaveKeys(['gross_amount', 'commission_rate', 'commission_amount', 'net_amount', 'currency']);
        expect($array['gross_amount'])->toBe(10000);
    });
});

describe('CustomerData', function (): void {
    it('can be created', function (): void {
        $data = new CustomerData(
            email: 'test@example.com',
            firstName: 'John',
            lastName: 'Doe',
            phone: '+22890123456',
        );

        expect($data->email)->toBe('test@example.com');
        expect($data->firstName)->toBe('John');
        expect($data->lastName)->toBe('Doe');
        expect($data->phone)->toBe('+22890123456');
    });

    it('can get full name', function (): void {
        $data = new CustomerData(
            email: 'test@example.com',
            firstName: 'John',
            lastName: 'Doe',
        );

        expect($data->fullName())->toBe('John Doe');
    });

    it('can convert to array', function (): void {
        $data = new CustomerData(
            email: 'test@example.com',
            phone: '+22890123456',
        );

        $array = $data->toArray();

        expect($array)->toHaveKeys(['email', 'phone']);
        expect($array['email'])->toBe('test@example.com');
    });
});

describe('PaymentIntentData', function (): void {
    it('can be created', function (): void {
        $data = new PaymentIntentData(
            transactionId: '123',
            token: 'tok_abc',
            checkoutUrl: 'https://pay.example.com/123',
            status: 'pending',
        );

        expect($data->transactionId)->toBe('123');
        expect($data->token)->toBe('tok_abc');
        expect($data->checkoutUrl)->toBe('https://pay.example.com/123');
        expect($data->status)->toBe('pending');
    });

    it('can convert to array', function (): void {
        $data = new PaymentIntentData(
            transactionId: '123',
            token: 'tok_abc',
            checkoutUrl: 'https://pay.example.com/123',
            status: 'pending',
        );

        $array = $data->toArray();

        expect($array)->toHaveKeys(['transaction_id', 'token', 'checkout_url', 'status']);
    });
});

describe('PayoutData', function (): void {
    it('can be created', function (): void {
        $data = new PayoutData(
            amount: 50000,
            currency: 'XOF',
            method: PayoutMethodEnum::MobileMoney,
            recipientPhone: '+22890123456',
            recipientName: 'John Doe',
        );

        expect($data->amount)->toBe(50000);
        expect($data->currency)->toBe('XOF');
        expect($data->method)->toBe(PayoutMethodEnum::MobileMoney);
        expect($data->recipientPhone)->toBe('+22890123456');
        expect($data->recipientName)->toBe('John Doe');
    });

    it('can have period dates', function (): void {
        $periodStart = new DTI('2024-01-01');
        $periodEnd = new DTI('2024-01-31');

        $data = new PayoutData(
            amount: 50000,
            currency: 'XOF',
            method: PayoutMethodEnum::MobileMoney,
            periodStart: $periodStart,
            periodEnd: $periodEnd,
        );

        expect($data->periodStart)->toBe($periodStart);
        expect($data->periodEnd)->toBe($periodEnd);
    });

    it('can convert to array', function (): void {
        $data = new PayoutData(
            amount: 50000,
            currency: 'XOF',
            method: PayoutMethodEnum::MobileMoney,
            recipientPhone: '+22890123456',
        );

        $array = $data->toArray();

        expect($array)->toHaveKeys(['amount', 'currency', 'method', 'recipient_phone']);
        expect($array['method'])->toBe('mobile_money');
    });
});

describe('CheckoutData', function (): void {
    it('can be created', function (): void {
        $data = new CheckoutData(
            amount: 5000,
            currency: 'XOF',
            description: 'Test payment',
        );

        expect($data->amount)->toBe(5000);
        expect($data->currency)->toBe('XOF');
        expect($data->description)->toBe('Test payment');
    });

    it('can have optional parameters', function (): void {
        $data = new CheckoutData(
            amount: 5000,
            currency: 'XOF',
            description: 'Test payment',
            callbackUrl: 'https://example.com/callback',
            returnUrl: 'https://example.com/return',
            subscriptionId: 1,
        );

        expect($data->callbackUrl)->toBe('https://example.com/callback');
        expect($data->returnUrl)->toBe('https://example.com/return');
        expect($data->subscriptionId)->toBe(1);
    });

    it('can convert to array', function (): void {
        $data = new CheckoutData(
            amount: 5000,
            currency: 'XOF',
            description: 'Test payment',
        );

        $array = $data->toArray();

        expect($array)->toHaveKeys(['amount', 'currency', 'description']);
    });
});

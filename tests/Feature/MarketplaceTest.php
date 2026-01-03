<?php

declare(strict_types=1);

use Ratoufa\Billing\Enums\PayoutStatusEnum;
use Ratoufa\Billing\Enums\TransactionStatusEnum;
use Ratoufa\Billing\Models\Payout;
use Ratoufa\Billing\Models\Transaction;
use Ratoufa\Billing\Tests\Fixtures\Organization;

describe('Transaction Model', function (): void {
    beforeEach(function (): void {
        $this->organization = Organization::create([
            'name' => 'Test Shop',
            'payout_phone' => '+22890123456',
            'payout_name' => 'Test Shop Owner',
        ]);
    });

    it('can be created', function (): void {
        $transaction = Transaction::create([
            'organization_id' => $this->organization->id,
            'gross_amount' => 10000,
            'commission_rate' => 0.10,
            'commission_amount' => 1000,
            'net_amount' => 9000,
            'currency' => 'XOF',
        ]);

        expect($transaction)->toBeInstanceOf(Transaction::class);
        expect($transaction->gross_amount)->toBe(10000);
        expect($transaction->net_amount)->toBe(9000);
    });

    it('has correct defaults', function (): void {
        $transaction = Transaction::create([
            'organization_id' => $this->organization->id,
            'gross_amount' => 10000,
            'net_amount' => 9000,
        ]);

        expect($transaction->status)->toBe('pending');
        expect($transaction->currency)->toBe('XOF');
    });

    it('can check status', function (): void {
        $pending = Transaction::create([
            'organization_id' => $this->organization->id,
            'gross_amount' => 10000,
            'net_amount' => 9000,
            'status' => TransactionStatusEnum::Pending->value,
        ]);

        $completed = Transaction::create([
            'organization_id' => $this->organization->id,
            'gross_amount' => 10000,
            'net_amount' => 9000,
            'status' => TransactionStatusEnum::Completed->value,
        ]);

        expect($pending->isPending())->toBeTrue();
        expect($pending->isCompleted())->toBeFalse();
        expect($completed->isCompleted())->toBeTrue();
    });

    it('can be marked as completed', function (): void {
        $transaction = Transaction::create([
            'organization_id' => $this->organization->id,
            'gross_amount' => 10000,
            'net_amount' => 9000,
        ]);

        $transaction->markAsCompleted();

        expect($transaction->status)->toBe(TransactionStatusEnum::Completed->value);
        expect($transaction->paid_at)->not->toBeNull();
    });

    it('has awaiting payout scope', function (): void {
        Transaction::create([
            'organization_id' => $this->organization->id,
            'gross_amount' => 10000,
            'net_amount' => 9000,
            'status' => TransactionStatusEnum::Completed->value,
            'payout_id' => null,
        ]);

        Transaction::create([
            'organization_id' => $this->organization->id,
            'gross_amount' => 5000,
            'net_amount' => 4500,
            'status' => TransactionStatusEnum::Pending->value,
        ]);

        expect(Transaction::awaitingPayout()->count())->toBe(1);
    });

    it('can format amounts', function (): void {
        $transaction = Transaction::create([
            'organization_id' => $this->organization->id,
            'gross_amount' => 10000,
            'commission_amount' => 1000,
            'net_amount' => 9000,
            'currency' => 'XOF',
        ]);

        expect($transaction->formatted_gross_amount)->toContain('10');
        expect($transaction->formatted_gross_amount)->toContain('XOF');
    });
});

describe('Payout Model', function (): void {
    beforeEach(function (): void {
        $this->organization = Organization::create([
            'name' => 'Test Shop',
            'payout_phone' => '+22890123456',
            'payout_name' => 'Test Shop Owner',
        ]);
    });

    it('can be created', function (): void {
        $payout = Payout::create([
            'organization_id' => $this->organization->id,
            'amount' => 50000,
            'currency' => 'XOF',
            'method' => 'mobile_money',
            'recipient_phone' => '+22890123456',
        ]);

        expect($payout)->toBeInstanceOf(Payout::class);
        expect($payout->amount)->toBe(50000);
    });

    it('has correct defaults', function (): void {
        $payout = Payout::create([
            'organization_id' => $this->organization->id,
            'amount' => 50000,
        ]);

        expect($payout->status)->toBe('pending');
        expect($payout->currency)->toBe('XOF');
        expect($payout->method)->toBe('mobile_money');
    });

    it('can check status', function (): void {
        $pending = Payout::create([
            'organization_id' => $this->organization->id,
            'amount' => 50000,
            'status' => PayoutStatusEnum::Pending->value,
        ]);

        expect($pending->isPending())->toBeTrue();
        expect($pending->isCompleted())->toBeFalse();
    });

    it('can be marked as processing', function (): void {
        $payout = Payout::create([
            'organization_id' => $this->organization->id,
            'amount' => 50000,
        ]);

        $payout->markAsProcessing('payout_123');

        expect($payout->status)->toBe(PayoutStatusEnum::Processing->value);
        expect($payout->provider_payout_id)->toBe('payout_123');
    });

    it('can be marked as completed', function (): void {
        $payout = Payout::create([
            'organization_id' => $this->organization->id,
            'amount' => 50000,
        ]);

        $payout->markAsCompleted();

        expect($payout->status)->toBe(PayoutStatusEnum::Completed->value);
        expect($payout->processed_at)->not->toBeNull();
    });

    it('can be marked as failed', function (): void {
        $payout = Payout::create([
            'organization_id' => $this->organization->id,
            'amount' => 50000,
        ]);

        $payout->markAsFailed('Insufficient balance');

        expect($payout->status)->toBe(PayoutStatusEnum::Failed->value);
        expect($payout->failed_reason)->toBe('Insufficient balance');
    });

    it('has pending scope', function (): void {
        Payout::create([
            'organization_id' => $this->organization->id,
            'amount' => 50000,
            'status' => PayoutStatusEnum::Pending->value,
        ]);

        Payout::create([
            'organization_id' => $this->organization->id,
            'amount' => 30000,
            'status' => PayoutStatusEnum::Completed->value,
        ]);

        expect(Payout::pending()->count())->toBe(1);
    });

    it('can format amount', function (): void {
        $payout = Payout::create([
            'organization_id' => $this->organization->id,
            'amount' => 50000,
            'currency' => 'XOF',
        ]);

        expect($payout->formatted_amount)->toContain('50');
        expect($payout->formatted_amount)->toContain('XOF');
    });
});

describe('Commissionable Trait', function (): void {
    beforeEach(function (): void {
        $this->organization = Organization::create([
            'name' => 'Test Shop',
            'payout_phone' => '+22890123456',
            'payout_name' => 'Test Shop Owner',
            'commission_rate' => 0.10,
        ]);
    });

    it('can get pending payout amount', function (): void {
        Transaction::create([
            'organization_id' => $this->organization->id,
            'gross_amount' => 10000,
            'net_amount' => 9000,
            'status' => TransactionStatusEnum::Completed->value,
        ]);

        Transaction::create([
            'organization_id' => $this->organization->id,
            'gross_amount' => 5000,
            'net_amount' => 4500,
            'status' => TransactionStatusEnum::Completed->value,
        ]);

        expect($this->organization->pendingPayoutAmount())->toBe(13500);
    });

    it('can get total earnings', function (): void {
        Transaction::create([
            'organization_id' => $this->organization->id,
            'gross_amount' => 10000,
            'net_amount' => 9000,
            'status' => TransactionStatusEnum::Completed->value,
        ]);

        expect($this->organization->totalEarnings())->toBe(9000);
    });

    it('can get transactions awaiting payout', function (): void {
        Transaction::create([
            'organization_id' => $this->organization->id,
            'gross_amount' => 10000,
            'net_amount' => 9000,
            'status' => TransactionStatusEnum::Completed->value,
        ]);

        $awaiting = $this->organization->transactionsAwaitingPayout();

        expect($awaiting)->toHaveCount(1);
    });

    it('can create sale transaction', function (): void {
        $transaction = $this->organization->createSale(10000);

        expect($transaction)->toBeInstanceOf(Transaction::class);
        expect($transaction->gross_amount)->toBe(10000);
        expect($transaction->commission_amount)->toBe(1000);
        expect($transaction->net_amount)->toBe(9000);
    });
});

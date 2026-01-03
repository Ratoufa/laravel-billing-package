<?php

declare(strict_types=1);

use Ratoufa\Billing\Services\CommissionCalculator;
use Ratoufa\Billing\Services\PhoneNumberService;

describe('PhoneNumberService', function (): void {
    beforeEach(function (): void {
        $this->service = new PhoneNumberService;
    });

    it('can normalize phone numbers', function (): void {
        expect($this->service->normalize('+228 90 12 34 56'))->toBe('+22890123456');
        expect($this->service->normalize('228-90-123-456'))->toBe('22890123456');
    });

    it('can detect country from phone number', function (): void {
        expect($this->service->detectCountry('+22890123456'))->toBe('tg'); // Togo
        expect($this->service->detectCountry('+22970123456'))->toBe('bj'); // Benin
        expect($this->service->detectCountry('+22170123456'))->toBe('sn'); // Senegal
        expect($this->service->detectCountry('+22570123456'))->toBe('ci'); // Cote d'Ivoire
    });

    it('returns default country for unknown numbers', function (): void {
        expect($this->service->detectCountry('+1234567890'))->toBe('tg');
    });

    it('can set default country', function (): void {
        $this->service->setDefaultCountry('bj');
        expect($this->service->detectCountry('+1234567890'))->toBe('bj');
    });

    it('can ensure phone has + prefix', function (): void {
        expect($this->service->ensurePrefix('22890123456'))->toBe('+22890123456');
        expect($this->service->ensurePrefix('+22890123456'))->toBe('+22890123456');
    });

    it('can format phone number', function (): void {
        $formatted = $this->service->format('+22890123456');

        expect($formatted)->toBeArray();
        expect($formatted['number'])->toBe('+22890123456');
        expect($formatted['country'])->toBe('tg');
    });

    it('returns null for empty phone', function (): void {
        expect($this->service->format(null))->toBeNull();
        expect($this->service->format(''))->toBeNull();
    });

    it('can check if valid west african number', function (): void {
        expect($this->service->isValidWestAfrican('+22890123456'))->toBeTrue();
        expect($this->service->isValidWestAfrican('+1234567890'))->toBeFalse();
    });

    it('can get supported countries', function (): void {
        $countries = $this->service->getSupportedCountries();

        expect($countries)->toBeArray();
        expect($countries)->toHaveCount(8);
    });
});

describe('CommissionCalculator', function (): void {
    beforeEach(function (): void {
        $this->calculator = new CommissionCalculator;
    });

    it('can calculate commission', function (): void {
        $result = $this->calculator->calculate(10000);

        expect($result->grossAmount)->toBe(10000);
        expect($result->commissionRate)->toBe(0.10);
        expect($result->commissionAmount)->toBe(1000);
        expect($result->netAmount)->toBe(9000);
    });

    it('can calculate with custom rate', function (): void {
        $result = $this->calculator->calculate(10000, 0.15);

        expect($result->commissionRate)->toBe(0.15);
        expect($result->commissionAmount)->toBe(1500);
        expect($result->netAmount)->toBe(8500);
    });

    it('can calculate with fixed fee', function (): void {
        $result = $this->calculator->calculateWithFixedFee(10000, 500);

        expect($result->commissionAmount)->toBe(500);
        expect($result->netAmount)->toBe(9500);
    });

    it('fixed fee does not exceed gross amount', function (): void {
        $result = $this->calculator->calculateWithFixedFee(300, 500);

        expect($result->commissionAmount)->toBe(300);
        expect($result->netAmount)->toBe(0);
    });

    it('can calculate with tiers', function (): void {
        $tiers = [
            0 => 0.15,      // 0-4999: 15%
            5000 => 0.10,   // 5000-9999: 10%
            10000 => 0.05,  // 10000+: 5%
        ];

        expect($this->calculator->calculateWithTiers(3000, $tiers)->commissionRate)->toBe(0.15);
        expect($this->calculator->calculateWithTiers(7000, $tiers)->commissionRate)->toBe(0.10);
        expect($this->calculator->calculateWithTiers(15000, $tiers)->commissionRate)->toBe(0.05);
    });

    it('can check minimum payout', function (): void {
        expect($this->calculator->meetsMinimumPayout(500))->toBeFalse();
        expect($this->calculator->meetsMinimumPayout(1000))->toBeTrue();
        expect($this->calculator->meetsMinimumPayout(5000))->toBeTrue();
    });

    it('can get and set default rate', function (): void {
        expect($this->calculator->getDefaultRate())->toBe(0.10);

        $this->calculator->setDefaultRate(0.15);
        expect($this->calculator->getDefaultRate())->toBe(0.15);
    });

    it('can get and set minimum payout amount', function (): void {
        expect($this->calculator->getMinimumPayoutAmount())->toBe(1000);

        $this->calculator->setMinimumPayoutAmount(500);
        expect($this->calculator->getMinimumPayoutAmount())->toBe(500);
    });
});

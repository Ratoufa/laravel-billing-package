<?php

declare(strict_types=1);

use Ratoufa\Billing\Providers\FedaPay\MobileMoneyDetector;
use Ratoufa\Billing\Services\CarrierMapper;
use Ratoufa\Billing\Services\CommissionCalculator;
use Ratoufa\Billing\Services\PhoneNumberService;

describe('PhoneNumberService', function (): void {
    beforeEach(function (): void {
        $this->service = PhoneNumberService::create();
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

    it('can detect carrier from phone number', function (): void {
        // Note: libphonenumber may or may not have carrier data for all numbers
        $carrier = $this->service->detectCarrier('+22890123456');
        expect($carrier)->toBeString()->or->toBeNull();
    });

    it('can validate phone numbers', function (): void {
        expect($this->service->isValid('+22890123456'))->toBeTrue();
        expect($this->service->isValid('invalid'))->toBeFalse();
    });
});

describe('CarrierMapper', function (): void {
    beforeEach(function (): void {
        $this->mapper = new CarrierMapper;
    });

    it('can map MTN Benin carrier to FedaPay mode', function (): void {
        expect($this->mapper->getFedaPayMode('MTN', 'BJ'))->toBe('mtn_open');
        expect($this->mapper->getFedaPayMode('mtn', 'bj'))->toBe('mtn_open');
    });

    it('can map Moov carriers to FedaPay modes', function (): void {
        expect($this->mapper->getFedaPayMode('Moov', 'BJ'))->toBe('moov');
        expect($this->mapper->getFedaPayMode('Moov', 'TG'))->toBe('moov_tg');
    });

    it('can map Togocel to FedaPay mode', function (): void {
        expect($this->mapper->getFedaPayMode('Togocel', 'TG'))->toBe('togocel');
        expect($this->mapper->getFedaPayMode('Mixx', 'TG'))->toBe('togocel');
    });

    it('returns null for unknown carriers', function (): void {
        expect($this->mapper->getFedaPayMode('Unknown Carrier', 'TG'))->toBeNull();
    });

    it('returns null for unsupported countries', function (): void {
        expect($this->mapper->getFedaPayMode('MTN', 'US'))->toBeNull();
    });

    it('can get mode name', function (): void {
        expect($this->mapper->getModeName('mtn_open'))->toBe('MTN Mobile Money (Benin)');
        expect($this->mapper->getModeName('moov_tg'))->toBe('Moov Money (Togo)');
        expect($this->mapper->getModeName('invalid'))->toBeNull();
    });

    it('can validate modes', function (): void {
        expect($this->mapper->isValidMode('mtn_open'))->toBeTrue();
        expect($this->mapper->isValidMode('moov_tg'))->toBeTrue();
        expect($this->mapper->isValidMode('invalid'))->toBeFalse();
    });

    it('can get supported countries', function (): void {
        $countries = $this->mapper->getSupportedCountries();

        expect($countries)->toBeArray();
        expect($countries)->toContain('BJ', 'TG', 'CI', 'NE', 'SN', 'GN');
    });

    it('can get modes for a country', function (): void {
        $modes = $this->mapper->getModesForCountry('TG');

        expect($modes)->toBeArray();
        expect($modes)->toHaveKey('moov_tg');
        expect($modes)->toHaveKey('togocel');
    });

    it('can handle partial carrier name matching', function (): void {
        expect($this->mapper->getFedaPayMode('MTN Benin', 'BJ'))->toBe('mtn_open');
        expect($this->mapper->getFedaPayMode('Moov Africa Togo', 'TG'))->toBe('moov_tg');
    });
});

describe('MobileMoneyDetector', function (): void {
    beforeEach(function (): void {
        $this->detector = MobileMoneyDetector::create();
    });

    it('can detect Togo Moov from phone number', function (): void {
        expect($this->detector->detect('+22896123456'))->toBe('moov_tg');
        expect($this->detector->detect('+22897123456'))->toBe('moov_tg');
    });

    it('can detect Togo Togocel from phone number', function (): void {
        expect($this->detector->detect('+22890123456'))->toBe('togocel');
        expect($this->detector->detect('+22891123456'))->toBe('togocel');
    });

    it('can check if phone supports direct payment', function (): void {
        expect($this->detector->supportsDirectPayment('+22890123456'))->toBeTrue();
        expect($this->detector->supportsDirectPayment('+1234567890'))->toBeFalse();
    });

    it('can get available modes for a country', function (): void {
        $modes = $this->detector->getAvailableModes('tg');

        expect($modes)->toBeArray();
        expect($modes)->toHaveKey('moov_tg');
        expect($modes)->toHaveKey('togocel');
    });

    it('can get Togo modes', function (): void {
        $modes = $this->detector->getTogoModes();

        expect($modes)->toBeArray();
        expect($modes)->toHaveKey('moov_tg');
        expect($modes)->toHaveKey('togocel');
    });

    it('can get mode name', function (): void {
        expect($this->detector->getModeName('moov_tg'))->toContain('Moov');
        expect($this->detector->getModeName('togocel'))->toContain('Togo');
    });

    it('can validate modes', function (): void {
        expect($this->detector->isValidMode('moov_tg'))->toBeTrue();
        expect($this->detector->isValidMode('togocel'))->toBeTrue();
        expect($this->detector->isValidMode('invalid'))->toBeFalse();
    });

    it('returns null for unknown phone numbers', function (): void {
        expect($this->detector->detect('+1234567890'))->toBeNull();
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

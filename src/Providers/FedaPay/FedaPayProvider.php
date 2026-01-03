<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Providers\FedaPay;

use Exception;
use FedaPay\Customer;
use FedaPay\FedaPay;
use FedaPay\Transaction;
use FedaPay\Webhook;
use Illuminate\Database\Eloquent\Model;
use Override;
use Ratoufa\Billing\Contracts\MobileMoneyProvider;
use Ratoufa\Billing\Data\PaymentIntentData;
use Ratoufa\Billing\Enums\PaymentStatusEnum;
use Ratoufa\Billing\Enums\SubscriptionStatusEnum;
use Ratoufa\Billing\Events\PaymentFailed;
use Ratoufa\Billing\Events\PaymentSucceeded;
use Ratoufa\Billing\Exceptions\PaymentFailedException;
use Ratoufa\Billing\Models\Payment;
use Ratoufa\Billing\Models\Subscription;
use Ratoufa\Billing\Providers\AbstractProvider;

final class FedaPayProvider extends AbstractProvider implements MobileMoneyProvider
{
    private readonly MobileMoneyDetector $mobileMoneyDetector;

    private readonly PhoneNumberFormatter $phoneFormatter;

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(array $config)
    {
        parent::__construct($config);

        $this->mobileMoneyDetector = MobileMoneyDetector::create();
        $this->phoneFormatter = PhoneNumberFormatter::create();
    }

    public function name(): string
    {
        return 'fedapay';
    }

    // =========================================================================
    // CUSTOMER MANAGEMENT
    // =========================================================================

    /**
     * @param  array<string, mixed>  $options
     */
    public function createCustomer(Model $billable, array $options = []): string
    {
        /** @var string|null $firstName */
        $firstName = $options['firstname'] ?? $billable->getAttribute('first_name') ?? $billable->getAttribute('name') ?? '';

        /** @var string|null $lastName */
        $lastName = $options['lastname'] ?? $billable->getAttribute('last_name') ?? '';

        /** @var string $email */
        $email = $options['email'] ?? $billable->getAttribute('email') ?? '';

        /** @var string|null $phone */
        $phone = $options['phone'] ?? $billable->getAttribute('phone');

        $customer = Customer::create([
            'firstname' => $firstName,
            'lastname' => $lastName,
            'email' => $email,
            'phone_number' => $this->formatPhoneNumber($phone),
        ]);

        $customerId = (string) $customer->id;

        $billable->update([
            'billing_provider' => $this->name(),
            'billing_provider_id' => $customerId,
        ]);

        return $customerId;
    }

    /**
     * @param  array<string, mixed>  $options
     */
    #[Override]
    public function updateCustomer(Model $billable, array $options = []): void
    {
        /** @var string|null $billingProviderId */
        $billingProviderId = $billable->getAttribute('billing_provider_id');

        if ($billingProviderId === null) {
            return;
        }

        $customer = Customer::retrieve($billingProviderId);

        $updateData = [];

        if (isset($options['firstname'])) {
            $updateData['firstname'] = $options['firstname'];
        }

        if (isset($options['lastname'])) {
            $updateData['lastname'] = $options['lastname'];
        }

        if (isset($options['email'])) {
            $updateData['email'] = $options['email'];
        }

        if (isset($options['phone'])) {
            $updateData['phone_number'] = $this->formatPhoneNumber($options['phone']);
        }

        if ($updateData !== []) {
            $customer->update($updateData);
        }
    }

    // =========================================================================
    // PAYMENT WITH REDIRECT (FedaPay Hosted Page)
    // =========================================================================

    /**
     * @param  array<string, mixed>  $options
     */
    public function charge(Model $billable, int $amount, array $options = []): Payment
    {
        $this->ensureCustomerExists($billable);

        /** @var string|null $billingProviderId */
        $billingProviderId = $billable->getAttribute('billing_provider_id');

        $transaction = Transaction::create([
            'description' => $options['description'] ?? 'Charge',
            'amount' => $amount,
            'currency' => ['iso' => $this->getCurrency()],
            'callback_url' => $options['callback_url'] ?? $this->getWebhookUrl(),
            'customer' => ['id' => (int) $billingProviderId],
            'custom_metadata' => array_merge($options['metadata'] ?? [], [
                'billable_type' => $billable::class,
                'billable_id' => $billable->getKey(),
            ]),
        ]);

        return $this->createPaymentRecord(
            $billable,
            $amount,
            $this->mapTransactionStatus($transaction->status),
            (string) $transaction->id,
            [
                'fedapay_transaction_id' => $transaction->id,
                'description' => $options['description'] ?? 'Charge',
            ]
        );
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array{transaction_id: string, token: string, checkout_url: string, status: string}
     */
    public function createPaymentIntent(Model $billable, int $amount, array $options = []): array
    {
        $this->ensureCustomerExists($billable);

        /** @var string|null $billingProviderId */
        $billingProviderId = $billable->getAttribute('billing_provider_id');

        $transaction = Transaction::create([
            'description' => $options['description'] ?? 'Payment',
            'amount' => $amount,
            'currency' => ['iso' => $this->getCurrency()],
            'callback_url' => $options['callback_url'] ?? $this->getWebhookUrl(),
            'customer' => ['id' => (int) $billingProviderId],
            'custom_metadata' => array_merge($options['metadata'] ?? [], [
                'billable_type' => $billable::class,
                'billable_id' => $billable->getKey(),
                'subscription_id' => $options['subscription_id'] ?? null,
            ]),
        ]);

        $token = $transaction->generateToken();

        return [
            'transaction_id' => (string) $transaction->id,
            'token' => $token->token,
            'checkout_url' => $token->url,
            'status' => $transaction->status,
        ];
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function getCheckoutUrl(Model $billable, int $amount, array $options = []): string
    {
        $intent = $this->createPaymentIntent($billable, $amount, $options);

        return $intent['checkout_url'];
    }

    // =========================================================================
    // PAYMENT WITHOUT REDIRECT (Direct Mobile Money - USSD Push)
    // =========================================================================

    /**
     * @param  array<string, mixed>  $options
     */
    public function chargeWithoutRedirect(
        Model $billable,
        int $amount,
        string $phoneNumber,
        ?string $mode = null,
        array $options = []
    ): PaymentIntentData {
        $this->ensureCustomerExists($billable);

        // Auto-detect the payment mode if not specified
        $mode ??= $this->detectMobileMoneyMode($phoneNumber);

        if ($mode === null) {
            throw new PaymentFailedException(
                'Unable to detect mobile money provider for this phone number. '.
                'Please specify the mode manually (moov_tg, togocel, mtn_open, etc.)'
            );
        }

        if (! $this->mobileMoneyDetector->isValidMode($mode)) {
            throw new PaymentFailedException(
                sprintf('Invalid mobile money mode: %s. ', $mode).
                'Supported modes: '.implode(', ', array_keys(MobileMoneyDetector::MODES))
            );
        }

        /** @var string|null $billingProviderId */
        $billingProviderId = $billable->getAttribute('billing_provider_id');

        $formattedPhone = $this->phoneFormatter->format($phoneNumber);

        $transaction = Transaction::create([
            'description' => $options['description'] ?? 'Mobile Money Payment',
            'amount' => $amount,
            'currency' => ['iso' => $this->getCurrency()],
            'callback_url' => $options['callback_url'] ?? $this->getWebhookUrl(),
            'customer' => [
                'id' => (int) $billingProviderId,
                'phone_number' => $formattedPhone,
            ],
            'custom_metadata' => array_merge($options['metadata'] ?? [], [
                'billable_type' => $billable::class,
                'billable_id' => $billable->getKey(),
                'payment_mode' => $mode,
                'phone_number' => $phoneNumber,
            ]),
        ]);

        $tokenObject = $transaction->generateToken();

        // Send the payment immediately (USSD Push)
        $transaction->sendNowWithToken($mode, $tokenObject->token);

        $payment = $this->createPaymentRecord(
            $billable,
            $amount,
            PaymentStatusEnum::Pending->value,
            (string) $transaction->id,
            [
                'fedapay_transaction_id' => $transaction->id,
                'payment_mode' => $mode,
                'phone_number' => $phoneNumber,
                'description' => $options['description'] ?? 'Mobile Money Payment',
            ]
        );

        $modeName = $this->mobileMoneyDetector->getModeName($mode);

        return new PaymentIntentData(
            transactionId: (string) $transaction->id,
            token: $tokenObject->token,
            checkoutUrl: $tokenObject->url,
            status: 'pending',
            paymentId: $payment->id,
            mode: $mode,
            modeName: $modeName,
            message: sprintf('Une demande de paiement a été envoyée au %s. ', $phoneNumber).
                     'Veuillez confirmer en entrant votre code PIN.',
        );
    }

    public function detectMobileMoneyMode(string $phoneNumber): ?string
    {
        return $this->mobileMoneyDetector->detect($phoneNumber);
    }

    public function supportsDirectPayment(string $phoneNumber): bool
    {
        return $this->mobileMoneyDetector->supportsDirectPayment($phoneNumber);
    }

    /**
     * @return array<string, string>
     */
    public function getAvailableModes(?string $country = null): array
    {
        return $this->mobileMoneyDetector->getAvailableModes($country);
    }

    public function supportsDirectMobileMoney(): bool
    {
        return true;
    }

    // =========================================================================
    // PAYMENT STATUS & CONFIRMATION
    // =========================================================================

    /**
     * @param  array<string, mixed>  $options
     */
    public function confirmPayment(string $paymentIntentId, array $options = []): Payment
    {
        $transaction = Transaction::retrieve($paymentIntentId);

        $billableType = $transaction->custom_metadata['billable_type'] ?? null;
        $billableId = $transaction->custom_metadata['billable_id'] ?? null;

        if ($billableType === null || $billableId === null) {
            throw new PaymentFailedException('Invalid transaction metadata');
        }

        /** @var Model $billable */
        $billable = $billableType::findOrFail($billableId);

        /** @var class-string<Payment> $paymentModel */
        $paymentModel = config('billing.models.payment', Payment::class);

        /** @var Payment|null $payment */
        $payment = $paymentModel::where('provider_payment_id', $paymentIntentId)->first();

        if ($payment !== null) {
            $payment->update([
                'status' => $this->mapTransactionStatus($transaction->status),
            ]);

            /** @var Payment */
            return $payment->fresh();
        }

        return $this->createPaymentRecord(
            $billable,
            (int) $transaction->amount,
            $this->mapTransactionStatus($transaction->status),
            (string) $transaction->id
        );
    }

    public function refund(Payment $payment, ?int $amount = null): Payment
    {
        throw new PaymentFailedException(
            'FedaPay does not support automatic refunds. Please process manually via dashboard.'
        );
    }

    /**
     * Check the status of a transaction.
     *
     * @return array{transaction_id: int|string, status: string, mapped_status: string, amount: int, created_at: mixed, updated_at: mixed}
     */
    public function checkTransactionStatus(string $transactionId): array
    {
        $transaction = Transaction::retrieve($transactionId);

        return [
            'transaction_id' => $transaction->id,
            'status' => $transaction->status,
            'mapped_status' => $this->mapTransactionStatus($transaction->status),
            'amount' => (int) $transaction->amount,
            'created_at' => $transaction->created_at,
            'updated_at' => $transaction->updated_at,
        ];
    }

    // =========================================================================
    // WEBHOOKS
    // =========================================================================

    /**
     * @param  array<string, mixed>  $payload
     */
    public function handleWebhook(array $payload, ?string $signature = null): void
    {
        $event = $payload['event'] ?? null;
        $entity = $payload['entity'] ?? [];

        match ($event) {
            'transaction.approved' => $this->handleTransactionApproved($entity),
            'transaction.declined', 'transaction.canceled' => $this->handleTransactionFailed($entity),
            default => null,
        };
    }

    #[Override]
    public function validateWebhookSignature(string $payload, string $signature): bool
    {
        /** @var string|null $secret */
        $secret = $this->getConfig('webhook_secret');

        if ($secret === null || $secret === '') {
            return true;
        }

        try {
            Webhook::constructEvent($payload, $signature, $secret);

            return true;
        } catch (Exception) {
            return false;
        }
    }

    // =========================================================================
    // CAPABILITIES
    // =========================================================================

    #[Override]
    public function supportsRecurringPayments(): bool
    {
        return false;
    }

    #[Override]
    public function supportsPaymentMethods(): bool
    {
        return false;
    }

    /**
     * @return array<int, string>
     */
    public function getSupportedCurrencies(): array
    {
        return ['XOF', 'XAF', 'GNF', 'USD', 'EUR'];
    }

    // =========================================================================
    // PROTECTED METHODS
    // =========================================================================

    #[Override]
    protected function boot(): void
    {
        /** @var string|null $secretKey */
        $secretKey = $this->getConfig('secret_key');

        /** @var string $environment */
        $environment = $this->getConfig('environment', 'sandbox');

        if ($secretKey !== null) {
            FedaPay::setApiKey($secretKey);
        }

        FedaPay::setEnvironment($environment);
    }

    /**
     * @param  array<string, mixed>  $entity
     */
    private function handleTransactionApproved(array $entity): void
    {
        $transactionId = (string) ($entity['id'] ?? '');

        /** @var class-string<Payment> $paymentModel */
        $paymentModel = config('billing.models.payment', Payment::class);

        /** @var Payment|null $payment */
        $payment = $paymentModel::where('provider_payment_id', $transactionId)->first();

        if ($payment === null) {
            return;
        }

        $payment->update(['status' => PaymentStatusEnum::Succeeded->value]);

        $subscriptionId = $entity['custom_metadata']['subscription_id'] ?? null;

        if ($subscriptionId !== null) {
            /** @var class-string<Subscription> $subscriptionModel */
            $subscriptionModel = config('billing.models.subscription', Subscription::class);

            /** @var Subscription|null $subscription */
            $subscription = $subscriptionModel::find($subscriptionId);

            if ($subscription !== null) {
                $subscription->recordPayment($payment);
                $subscription->extendBillingCycle();
            }
        }

        event(new PaymentSucceeded($payment));
    }

    /**
     * @param  array<string, mixed>  $entity
     */
    private function handleTransactionFailed(array $entity): void
    {
        $transactionId = (string) ($entity['id'] ?? '');

        /** @var class-string<Payment> $paymentModel */
        $paymentModel = config('billing.models.payment', Payment::class);

        /** @var Payment|null $payment */
        $payment = $paymentModel::where('provider_payment_id', $transactionId)->first();

        if ($payment === null) {
            return;
        }

        $payment->update(['status' => PaymentStatusEnum::Failed->value]);

        $subscriptionId = $entity['custom_metadata']['subscription_id'] ?? null;

        if ($subscriptionId !== null) {
            /** @var class-string<Subscription> $subscriptionModel */
            $subscriptionModel = config('billing.models.subscription', Subscription::class);

            /** @var Subscription|null $subscription */
            $subscription = $subscriptionModel::find($subscriptionId);

            $subscription?->update(['status' => SubscriptionStatusEnum::PastDue->value]);
        }

        event(new PaymentFailed($payment));
    }

    // =========================================================================
    // PRIVATE HELPERS
    // =========================================================================

    private function mapTransactionStatus(string $status): string
    {
        return match ($status) {
            'approved' => PaymentStatusEnum::Succeeded->value,
            'pending' => PaymentStatusEnum::Pending->value,
            'declined', 'canceled', 'refunded' => PaymentStatusEnum::Failed->value,
            default => PaymentStatusEnum::Pending->value,
        };
    }

    private function ensureCustomerExists(Model $billable): void
    {
        /** @var string|null $billingProviderId */
        $billingProviderId = $billable->getAttribute('billing_provider_id');

        /** @var string|null $billingProvider */
        $billingProvider = $billable->getAttribute('billing_provider');

        if ($billingProviderId === null || $billingProvider !== $this->name()) {
            $this->createCustomer($billable);
        }
    }

    /**
     * @return array{number: string, country: string}|null
     */
    private function formatPhoneNumber(?string $phone): ?array
    {
        return $this->phoneFormatter->format($phone);
    }

    private function getWebhookUrl(): string
    {
        try {
            return route('billing.webhook', ['provider' => $this->name()]);
        } catch (Exception) {
            /** @var string $prefix */
            $prefix = config('billing.webhooks.prefix', 'billing/webhook');

            return url($prefix.'/'.$this->name());
        }
    }
}

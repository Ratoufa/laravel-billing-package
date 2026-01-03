<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Providers;

use Illuminate\Database\Eloquent\Model;
use Ratoufa\Billing\Enums\PaymentStatusEnum;
use Ratoufa\Billing\Models\Payment;
use RuntimeException;

/**
 * Null provider for testing purposes.
 *
 * This provider does not make any actual API calls and
 * can be used for testing billing functionality.
 */
final class NullProvider extends AbstractProvider
{
    public function name(): string
    {
        return 'null';
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function createCustomer(Model $billable, array $options = []): string
    {
        $customerId = 'null_customer_'.uniqid();

        $billable->update([
            'billing_provider' => $this->name(),
            'billing_provider_id' => $customerId,
        ]);

        return $customerId;
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function charge(Model $billable, int $amount, array $options = []): Payment
    {
        return $this->createPaymentRecord(
            $billable,
            $amount,
            PaymentStatusEnum::Succeeded->value,
            'null_payment_'.uniqid(),
            $options['metadata'] ?? []
        );
    }

    public function refund(Payment $payment, ?int $amount = null): Payment
    {
        $refundAmount = $amount ?? $payment->amount;

        $payment->update([
            'status' => PaymentStatusEnum::Refunded->value,
            'refunded_amount' => $refundAmount,
        ]);

        return $payment;
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array{transaction_id: string, token: string, checkout_url: string, status: string}
     */
    public function createPaymentIntent(Model $billable, int $amount, array $options = []): array
    {
        $transactionId = 'null_tx_'.uniqid();

        return [
            'transaction_id' => $transactionId,
            'token' => 'null_token_'.uniqid(),
            'checkout_url' => 'https://example.com/checkout/'.$transactionId,
            'status' => 'pending',
        ];
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function confirmPayment(string $paymentIntentId, array $options = []): Payment
    {
        /** @var class-string<Payment> $paymentModel */
        $paymentModel = config('billing.models.payment', Payment::class);

        $payment = $paymentModel::where('provider_payment_id', $paymentIntentId)->first();

        if ($payment !== null) {
            $payment->markAsSucceeded();

            return $payment;
        }

        throw new RuntimeException('Payment not found: '.$paymentIntentId);
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function getCheckoutUrl(Model $billable, int $amount, array $options = []): string
    {
        $intent = $this->createPaymentIntent($billable, $amount, $options);

        return $intent['checkout_url'];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function handleWebhook(array $payload, ?string $signature = null): void
    {
        // No-op for null provider
    }

    /**
     * @return array<int, string>
     */
    public function getSupportedCurrencies(): array
    {
        return ['XOF', 'XAF', 'GNF', 'USD', 'EUR'];
    }
}

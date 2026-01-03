<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Ratoufa\Billing\BillingManager;
use Throwable;

final class WebhookController extends Controller
{
    public function __construct(
        private readonly BillingManager $billing,
    ) {}

    public function handle(Request $request, string $provider): JsonResponse
    {
        Log::info('Billing webhook received for provider: '.$provider, [
            'payload' => $request->all(),
        ]);

        try {
            // Validate webhook signature if configured
            if (config('billing.webhooks.verify_signature', true)) {
                $signature = $request->header('X-FedaPay-Signature')
                    ?? $request->header('Stripe-Signature')
                    ?? '';

                $providerInstance = $this->billing->provider($provider);

                if (! $providerInstance->validateWebhookSignature(
                    $request->getContent(),
                    (string) $signature
                )) {
                    Log::warning('Invalid webhook signature for provider: '.$provider);

                    return response()->json(['error' => 'Invalid signature'], 401);
                }
            }

            $this->billing->handleWebhook(
                $provider,
                $request->all(),
                $request->header('X-FedaPay-Signature') ?? $request->header('Stripe-Signature')
            );

            return response()->json(['status' => 'success']);
        } catch (Throwable $throwable) {
            Log::error(sprintf('Billing webhook error for provider %s: %s', $provider, $throwable->getMessage()), [
                'exception' => $throwable,
            ]);

            return response()->json(['error' => 'Webhook processing failed'], 500);
        }
    }
}

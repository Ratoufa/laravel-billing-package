<?php

declare(strict_types=1);

namespace Ratoufa\Billing\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Ratoufa\Billing\BillingManager;
use Symfony\Component\HttpFoundation\Response;

final readonly class VerifyWebhookSignature
{
    public function __construct(
        private BillingManager $billing,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $provider): Response
    {
        if (! config('billing.webhooks.verify_signature', true)) {
            return $next($request);
        }

        $signature = $request->header('X-FedaPay-Signature')
            ?? $request->header('Stripe-Signature')
            ?? '';

        $providerInstance = $this->billing->provider($provider);

        if (! $providerInstance->validateWebhookSignature(
            $request->getContent(),
            (string) $signature
        )) {
            abort(401, 'Invalid webhook signature');
        }

        return $next($request);
    }
}

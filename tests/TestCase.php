<?php

namespace Ratoufa\Billing\Tests;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;
use Ratoufa\Billing\BillingServiceProvider;

class TestCase extends Orchestra
{
    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        Factory::guessFactoryNamesUsing(
            fn (string $modelName): string => 'Ratoufa\\Billing\\Database\\Factories\\'.class_basename($modelName).'Factory'
        );

        $this->setUpDatabase();
    }

    protected function getPackageProviders($app)
    {
        return [
            BillingServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app)
    {
        config()->set('database.default', 'testing');
        config()->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        // Set up billing configuration
        config()->set('billing.default', 'null');
        config()->set('billing.marketplace.enabled', true);
        config()->set('billing.marketplace.commission.default_rate', 0.10);
        config()->set('billing.marketplace.commission.min_payout_amount', 1000);
    }

    protected function setUpDatabase(): void
    {
        // Create users table for testing
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('billing_provider_id')->nullable();
            $table->timestamps();
        });

        // Create organizations table for testing
        Schema::create('organizations', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('payout_phone')->nullable();
            $table->string('payout_name')->nullable();
            $table->decimal('commission_rate', 5, 4)->default(0.10);
            $table->timestamps();
        });

        // Create billing tables
        Schema::create('billing_plans', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price');
            $table->string('currency', 3)->default('XOF');
            $table->string('interval')->default('month');
            $table->unsignedInteger('interval_count')->default(1);
            $table->unsignedInteger('trial_days')->default(0);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->json('features')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('billing_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->morphs('billable');
            $table->string('name')->default('default');
            $table->foreignId('plan_id')->nullable()->constrained('billing_plans')->nullOnDelete();
            $table->string('status')->default('active');
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('paused_at')->nullable();
            $table->timestamp('resume_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('billing_payments', function (Blueprint $table): void {
            $table->id();
            $table->morphs('billable');
            $table->string('provider');
            $table->string('provider_payment_id')->nullable();
            $table->unsignedBigInteger('amount');
            $table->string('currency', 3)->default('XOF');
            $table->string('status')->default('pending');
            $table->string('description')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('billing_payouts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('provider')->nullable();
            $table->string('provider_payout_id')->nullable();
            $table->unsignedBigInteger('amount');
            $table->string('currency', 3)->default('XOF');
            $table->string('method')->default('mobile_money');
            $table->string('recipient_phone')->nullable();
            $table->string('recipient_name')->nullable();
            $table->string('status')->default('pending');
            $table->unsignedInteger('transactions_count')->default(0);
            $table->timestamp('period_start')->nullable();
            $table->timestamp('period_end')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->text('failed_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('billing_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('customer_email')->nullable();
            $table->string('customer_phone')->nullable();
            $table->string('provider')->nullable();
            $table->string('provider_transaction_id')->nullable();
            $table->nullableMorphs('transactionable');
            $table->unsignedBigInteger('gross_amount');
            $table->decimal('commission_rate', 5, 4)->default(0);
            $table->unsignedBigInteger('commission_amount')->default(0);
            $table->unsignedBigInteger('net_amount');
            $table->string('currency', 3)->default('XOF');
            $table->string('status')->default('pending');
            $table->string('payout_mode')->nullable();
            $table->foreignId('payout_id')->nullable()->constrained('billing_payouts')->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }
}

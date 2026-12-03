<?php

declare(strict_types=1);

namespace Dominservice\LaraStripe\Tests\Unit;

use Dominservice\LaraStripe\Exception\ParameterBadValueException;
use Dominservice\LaraStripe\Repositories\CheckoutSession;
use Dominservice\LaraStripe\Repositories\Invoices;
use Dominservice\LaraStripe\Repositories\Subscriptions;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;
use Stripe\Checkout\Session;
use Stripe\Invoice;
use Stripe\Service\Checkout\SessionService;
use Stripe\Service\InvoiceService;
use Stripe\Service\SubscriptionService;
use Stripe\Subscription;

final class StripeSdkCompatibilityTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_legacy_checkout_method_selection_maps_to_endive_and_preserves_connected_account(): void
    {
        $session = Session::constructFrom(['id' => 'cs_fixture', 'object' => 'checkout.session']);
        $service = Mockery::mock(SessionService::class);
        $service->expects('create')->with([
            'mode' => 'payment',
            'line_items' => [['price' => 'price_fixture', 'quantity' => 1]],
            'allowed_payment_method_types' => ['card', 'blik'],
        ], ['stripe_account' => 'acct_fixture'])->andReturn($session);

        $result = (new CheckoutSession($service, 'acct_fixture'))->setParam([
            'mode' => 'payment',
            'line_items' => [['price' => 'price_fixture', 'quantity' => 1]],
            'payment_method_types' => ['card', 'blik'],
        ])->create();

        self::assertSame($session, $result);
    }

    public function test_native_allowed_methods_work_in_setup_mode_without_currency(): void
    {
        $session = Session::constructFrom(['id' => 'cs_fixture', 'object' => 'checkout.session']);
        $service = Mockery::mock(SessionService::class);
        $service->expects('create')->with(['mode' => 'setup', 'allowed_payment_method_types' => ['card']], [])->andReturn($session);
        self::assertSame($session, (new CheckoutSession($service))->setParam([
            'mode' => 'setup',
            'allowed_payment_method_types' => ['card'],
        ])->create());
    }

    public function test_connected_checkout_retrieve_passes_account_as_request_option(): void
    {
        $session = Session::constructFrom(['id' => 'cs_fixture', 'object' => 'checkout.session']);
        $service = Mockery::mock(SessionService::class);
        $service->expects('retrieve')->with('cs_fixture', [], ['stripe_account' => 'acct_fixture'])->andReturn($session);
        self::assertSame($session, (new CheckoutSession($service, 'acct_fixture'))->retrieve('cs_fixture'));
    }

    public function test_conflicting_checkout_method_fields_are_rejected_before_request(): void
    {
        $service = Mockery::mock(SessionService::class);
        $service->shouldNotReceive('create');
        $this->expectException(ParameterBadValueException::class);
        (new CheckoutSession($service))->setParam([
            'mode' => 'setup',
            'payment_method_types' => ['card'],
            'allowed_payment_method_types' => ['blik'],
        ])->create();
    }

    public function test_subscription_update_and_resume_normalize_legacy_anchors(): void
    {
        $subscription = Subscription::constructFrom(['id' => 'sub_fixture', 'object' => 'subscription']);
        $service = Mockery::mock(SubscriptionService::class);
        $service->expects('update')->with('sub_fixture', ['billing_cycle_anchor' => ['type' => 'now']], ['stripe_account' => 'acct_fixture'])->andReturn($subscription);
        $service->expects('resume')->with('sub_fixture', ['billing_cycle_anchor' => ['type' => 'unchanged']], ['stripe_account' => 'acct_fixture'])->andReturn($subscription);

        $repository = new Subscriptions($service, 'acct_fixture');
        self::assertSame($subscription, $repository->setParam('billing_cycle_anchor', 'now')->update('sub_fixture'));
        self::assertSame($subscription, $repository->setParam('billing_cycle_anchor', 'unchanged')->resume('sub_fixture'));
    }

    public function test_invoice_preview_maps_timestamp_anchor_and_keeps_other_fields(): void
    {
        $invoice = Invoice::constructFrom(['id' => 'in_fixture', 'object' => 'invoice']);
        $service = Mockery::mock(InvoiceService::class);
        $service->expects('createPreview')->with([
            'customer' => 'cus_fixture',
            'subscription_details' => [
                'billing_cycle_anchor' => ['type' => 'timestamp', 'timestamp' => 1800000000],
                'items' => [['price' => 'price_fixture']],
            ],
        ], [])->andReturn($invoice);
        self::assertSame($invoice, (new Invoices($service))->setParam([
            'customer' => 'cus_fixture',
            'subscription_details' => ['billing_cycle_anchor' => 1800000000, 'items' => [['price' => 'price_fixture']]],
        ])->preview());
    }
}

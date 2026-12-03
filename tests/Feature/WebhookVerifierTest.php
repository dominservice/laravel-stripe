<?php

declare(strict_types=1);

namespace Dominservice\LaraStripe\Tests\Feature;

use Dominservice\LaraStripe\Tests\TestCase;
use Dominservice\LaraStripe\WebhookVerifier;
use Illuminate\Http\Request;
use Stripe\Exception\SignatureVerificationException;

final class WebhookVerifierTest extends TestCase
{
    public function test_valid_test_fixture_signature_is_accepted(): void
    {
        config(['stripe.webhooks.signing_secrets.checkout' => 'whsec_fixture', 'stripe.webhooks.signature_tolerance' => 300]);
        self::assertNull((new WebhookVerifier)->verify($this->signedRequest(time() - 120), 'checkout'));
    }

    public function test_configured_signature_tolerance_is_enforced(): void
    {
        config(['stripe.webhooks.signing_secrets.checkout' => 'whsec_fixture', 'stripe.webhooks.signature_tolerance' => 60]);
        $this->expectException(SignatureVerificationException::class);
        (new WebhookVerifier)->verify($this->signedRequest(time() - 120), 'checkout');
    }

    public function test_changed_payload_is_rejected(): void
    {
        config(['stripe.webhooks.signing_secrets.checkout' => 'whsec_fixture']);
        $request = $this->signedRequest(time(), '{"id":"evt_modified"}');
        $this->expectException(SignatureVerificationException::class);
        (new WebhookVerifier)->verify($request, 'checkout');
    }

    private function signedRequest(int $timestamp, string $body = '{"id":"evt_fixture"}'): Request
    {
        $signature = hash_hmac('sha256', $timestamp.'.{"id":"evt_fixture"}', 'whsec_fixture');

        return Request::create('/fixture-webhook', 'POST', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
            'CONTENT_TYPE' => 'application/json',
        ], $body);
    }
}

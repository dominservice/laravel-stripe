<?php

declare(strict_types=1);

namespace Dominservice\LaraStripe\Tests\Feature;

use Dominservice\LaraStripe\LaraStripeService;
use Dominservice\LaraStripe\Tests\TestCase;

final class PackageBootTest extends TestCase
{
    public function test_package_registers_its_service_and_configuration(): void
    {
        self::assertTrue($this->app->bound(LaraStripeService::class));
        self::assertTrue($this->app->bound('lara_stripe'));
        self::assertSame('email', config('stripe.email_key'));
    }
}

<?php

declare(strict_types=1);

namespace Dominservice\LaraStripe\Tests\Unit;

use Dominservice\LaraStripe\Repositories\Invoices;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;
use Stripe\Collection;
use Stripe\Invoice;
use Stripe\Service\InvoiceService;

final class InvoicesTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_it_uses_the_stripe_sdk_preview_endpoint(): void
    {
        $invoice = Invoice::constructFrom([
            'id' => 'upcoming_in_123',
            'object' => 'invoice',
        ]);
        $service = Mockery::mock(InvoiceService::class);
        $service->expects('createPreview')
            ->with(['customer' => 'cus_123'], [])
            ->andReturn($invoice);

        $result = (new Invoices($service))
            ->setParam('customer', 'cus_123')
            ->preview();

        self::assertSame($invoice, $result);
    }

    public function test_legacy_upcoming_alias_uses_preview_and_passes_the_connected_account(): void
    {
        $invoice = Invoice::constructFrom([
            'id' => 'upcoming_in_456',
            'object' => 'invoice',
        ]);
        $service = Mockery::mock(InvoiceService::class);
        $service->expects('createPreview')
            ->with([], ['stripe_account' => 'acct_123'])
            ->andReturn($invoice);

        $result = (new Invoices($service, 'acct_123'))->upcoming();

        self::assertSame($invoice, $result);
    }

    public function test_it_returns_lines_from_the_invoice_preview(): void
    {
        $lines = Collection::constructFrom([
            'object' => 'list',
            'data' => [],
            'has_more' => false,
            'url' => '/v1/invoices/create_preview/lines',
        ]);
        $invoice = Invoice::constructFrom([
            'id' => 'upcoming_in_789',
            'object' => 'invoice',
            'lines' => $lines,
        ]);
        $service = Mockery::mock(InvoiceService::class);
        $service->expects('createPreview')
            ->with([], [])
            ->andReturn($invoice);

        $result = (new Invoices($service))->previewLines();

        self::assertSame($lines, $result);
    }
}

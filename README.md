# Laravel Stripe

<img src="docs/dominpress-logo.webp" alt="Laravel Stripe logo showing payment cards with a chip and motion lines" width="128" height="128">

Laravel Stripe integrates Checkout Sessions, refunds, webhook signature verification and Stripe Connect onboarding into Laravel applications.

Developed by Mateusz Domin at [Domin Software](https://dominsoftware.it/). The current release line is used in the [DominPress](https://dominsoftware.it/dominpress) stack.

[![Packagist](https://img.shields.io/packagist/v/dominservice/laravel-stripe.svg)](https://packagist.org/packages/dominservice/laravel-stripe)
[![Latest Version](https://img.shields.io/github/release/dominservice/laravel-stripe.svg?style=flat-square)](https://github.com/dominservice/laravel-stripe/releases)
[![Total Downloads](https://img.shields.io/packagist/dt/dominservice/laravel-stripe.svg?style=flat-square)](https://packagist.org/packages/dominservice/laravel-stripe)
[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE)

## Key Features

- repository-style Stripe API wrapper,
- Checkout Session creation with support for Stripe-hosted checkout parameters,
- customer, product, price and invoice helpers,
- Stripe Connect support for Express onboarding flows,
- webhook signature verification middleware,
- currency normalization and minimum amount validation,
- payment method selection helper based on customer country and presentment currency,
- optional policy filters for customer type, MCC / branch, project type and explicit allow / deny lists.

## Requirements

Current `3.x` compatibility target: Laravel 13.32+ on PHP 8.3+ and Stripe PHP SDK 23.1+. The previous `2.x` release line uses Stripe PHP SDK 21; Laravel 10–12 and Stripe PHP SDK 13 remain available through the previous `1.x` release line.

Stripe PHP SDK 23.1 pins the API version `2026-11-18.endive`. Before deployment, test checkout, subscriptions, invoice previews, Connect account scoping and webhook delivery in Stripe test mode. The Endive API filters allowed payment methods to those compatible with the checkout configuration; confirm the resulting methods for each supported currency and customer flow.

Since SDK 21, the upcoming-invoice endpoints have been replaced with invoice previews. Use
`$stripe->invoices()->preview()` and `previewLines()`. The old `upcoming()`
and `upcomingLines()` package methods remain as deprecated aliases so existing
DominPress code can be migrated without a flag day.

Subscription updates and resumes accept the Endive billing cycle anchor object (e.g. `['type' => 'now']`); existing `now` and `unchanged` inputs are mapped automatically. Invoice previews also map an existing timestamp or date object to the Endive timestamp form. Subscription creation is not changed. Webhook verification uses `stripe.webhooks.signature_tolerance` as configured; signature checks remain mandatory.


## Installation

```shell
composer require dominservice/laravel-stripe
```

For local testing, add your Stripe test credentials and the signing secret for your test endpoint to `.env`.

```env
STRIPE_KEY=pk_test_your_publishable_key
STRIPE_SECRET=sk_test_your_secret_key
STRIPE_WEBHOOK_CHECKOUT=whsec_xxx
```

Publish config:

```shell
php artisan vendor:publish --provider="Dominservice\\LaraStripe\\ServiceProvider" --tag=stripe
```

Publish migrations:

```shell
php artisan vendor:publish --provider="Dominservice\\LaraStripe\\ServiceProvider" --tag=stripe-migrations
```

Run migrations:

```shell
php artisan migrate
```

## Quick Start

Create a Price in Stripe test mode and copy its ID. Replace the example URLs with routes in your application.

```php
use Dominservice\LaraStripe\Client as StripeClient;

$stripe = new StripeClient();
$session = $stripe->checkoutSessions()
    ->setMode('payment')
    ->setSuccessUrl(url('/checkout/success') . '?session_id={CHECKOUT_SESSION_ID}')
    ->setCancelUrl(url('/checkout/cancel'))
    ->setLineItems([['price' => 'price_your_test_price_id', 'quantity' => 1]])
    ->create();

return redirect()->away($session->url);
```

The URL opens Stripe's hosted test checkout. Use the verified [webhook](#webhooks) to confirm payment status in your application.

## Configuration

Main configuration file:

- `config/stripe.php`

Important sections:

- `stripe.key`
- `stripe.secret`
- `stripe.webhooks.*`
- `stripe.currencies`
- `stripe.minimum_charge_amounts`
- `stripe.zero_decimal_currencies`
- `stripe.three_decimal_currencies`
- `stripe.payment_method_policies`

### Allowed currencies

If your application only supports specific currencies, list them in:

```php
'currencies' => ['PLN', 'EUR', 'USD', 'GBP'],
```

If a currency is not declared there, helper validation will reject it.

### User model mapping

Check whether the package config matches your project:

- `stripe.model`
- `stripe.email_key`
- `stripe.name_key`

## Webhooks

Attach the middleware `stripe.verify:{name}` to routes that receive Stripe webhook calls.

Example:

```php
Route::middleware(['stripe.verify:checkout'])->group(function () {
    Route::post('/webhook/payments', [WebhookController::class, 'payments']);
});
```

`{name}` maps to:

```php
config('stripe.webhooks.signing_secrets.checkout')
```

## Basic Usage

```php
use Dominservice\LaraStripe\Client as StripeClient;

$stripe = new StripeClient();
```

### Create a customer

```php
$customer = $stripe->customers()
    ->setName($user->name)
    ->setEmail($user->email)
    ->setPhone($user->phone)
    ->setAddress([
        'country' => 'PL',
        'city' => 'Warszawa',
        'postal_code' => '00-000',
        'line1' => 'ul. Kopernika 1/2',
    ])
    ->create($user);
```

### Create a product with price

```php
$productStripe = $stripe->products()
    ->setName($product->name)
    ->setActive(true)
    ->setExtendPricesCurrency('pln')
    ->setExtendPricesUnitAmount((float) $amount)
    ->setExtendPricesBillingScheme('per_unit')
    ->create($product);
```

### Create a Checkout Session

```php
$session = $stripe->checkoutSessions()
    ->setSuccessUrl(route('payment.afterTransaction', $order->ulid) . '?session_id={CHECKOUT_SESSION_ID}')
    ->setCancelUrl(route('payment.canceled', $order->ulid))
    ->setMode('payment')
    ->setClientReferenceId($order->ulid)
    ->setCustomer($customer->id)
    ->setLineItems([
        [
            'price' => $productStripe->default_price->id,
            'quantity' => 1,
        ],
    ])
    ->create();
```

## Stripe Checkout Support

The package allows passing Stripe Checkout parameters such as:

- `allow_promotion_codes`
- `automatic_tax`
- `billing_address_collection`
- `cancel_url`
- `consent_collection`
- `customer_creation`
- `customer_update`
- `invoice_creation`
- `locale`
- `payment_method_collection`
- `payment_method_configuration`
- `payment_method_options`
- `allowed_payment_method_types` (the previous `payment_method_types` package input is accepted as a compatibility alias; conflicting values are rejected)
- `phone_number_collection`
- `shipping_address_collection`
- `success_url`
- `tax_id_collection`
- `ui_mode`

These are handled in the Checkout Session repository and forwarded to Stripe if valid.

## Currency Helpers

Currency normalization uses [Data Locale Parser](https://github.com/dominservice/data_locale_parser).

### Normalize currency code

```php
use Dominservice\LaraStripe\Helpers\PaymentHelper;

$currency = PaymentHelper::normalizeCurrencyCode('eur', true); // eur
```

### Validate and normalize amount

```php
$unitAmount = PaymentHelper::getValidAmount('EUR', 49.99); // 4999
```

The helper:
- validates configured currencies,
- handles zero-decimal and three-decimal currencies,
- validates Stripe minimum charge amounts.

## Payment Methods by Country

The package contains a helper that can build `allowed_payment_method_types` for Stripe Checkout. The API returns the compatible subset.

```php
use Dominservice\LaraStripe\Helpers\PaymentHelper;

$methods = PaymentHelper::getPaymentMethodsByCountry('PL', 'PLN');
// ['card', 'blik', 'klarna', 'p24', 'paypal']
```

Another example:

```php
$methods = PaymentHelper::getPaymentMethodsByCountry('DE', 'EUR');
// ['card', 'klarna', 'paypal', 'sepa_debit']
```

### What the helper currently does

It:
- always keeps `card`,
- adds methods supported for the customer country,
- applies presentment currency restrictions,
- excludes deprecated methods such as `giropay` and `sofort`,
- optionally filters by project policies.

### Current optional third argument

```php
$methods = PaymentHelper::getPaymentMethodsByCountry('PL', 'PLN', [
    'customer_type' => 'private',
    'mcc' => '7991',
    'project_type' => 'travel',
    'allowed_methods' => ['card', 'blik', 'paypal'],
    'forbidden_methods' => ['klarna'],
]);
```

Supported context keys:

- `customer_type`
- `mcc`
- `project_type`
- `business_type`
- `allowed_methods`
- `forbidden_methods`

This third argument is optional. If you do not pass it, older integrations keep working as before.

## Payment Method Policies

The policy layer is configured in:

```php
stripe.payment_method_policies
```

It is optional by design. If you leave it empty, the helper falls back to country + currency only.

### 1. Allowed methods for project / business type

```php
'allowed_methods_by_project_type' => [
    'travel' => ['card', 'paypal'],
    'hotel' => ['card', 'paypal', 'klarna'],
    'saas' => ['card', 'paypal', 'sepa_debit'],
],
```

If your project prefers `business_type` naming, the package also supports:

```php
'allowed_methods_by_business_type' => [
    'tourism' => ['card', 'paypal'],
    'saas' => ['card', 'paypal', 'sepa_debit'],
],
```

### 2. Forbidden methods for project / business type

```php
'forbidden_methods_by_project_type' => [
    'travel' => ['p24'],
],
```

The same alias exists for:

```php
'forbidden_methods_by_business_type' => [
    'regulated' => ['klarna'],
],
```

### 3. Forbidden methods for customer type

By default the package excludes `klarna` for:

```php
'customer_type' => 'company'
```

because Klarna does not support B2B flows in the same way as private consumer checkout.

### 4. Forbidden MCC by payment method

The package now ships with a default MCC restriction map for `p24`, based on the current Stripe documentation.

This matters especially for projects in categories such as:

- travel agencies,
- tour operators,
- hotels,
- transport,
- software,
- healthcare,
- advertising,
- real estate,
- gambling,
- higher education.

The restriction list is configurable, so the host project can override or extend it.

### 5. Forbidden methods by MCC / branch

If the host project prefers a category-first policy view instead of the
method-first `forbidden_mcc_by_method`, it can also define:

```php
'forbidden_methods_by_mcc' => [
    '4722' => ['p24'],
    '7011-7012' => ['p24'],
],
```

Both policy styles can coexist. The helper merges them.

### Backward compatibility

All policy layers are optional:

- if you do not configure project type policies, nothing changes,
- if you do not configure business type policies, nothing changes,
- if you do not pass `customer_type`, no customer-type filtering happens,
- if you do not pass `mcc`, MCC rules are not evaluated,
- if you do not pass allow / deny lists, they are ignored.

This keeps older integrations working without forced refactors.

## Stripe Connect

The package supports the base repositories required for Stripe Connect onboarding:

- `accounts()`
- `accountLinks()`
- `loginLinks()`

Typical platform flow:

```php
use Dominservice\LaraStripe\Client as StripeClient;

$stripe = new StripeClient();

$account = $stripe->accounts()
    ->setType('express')
    ->setCountry('PL')
    ->setEmail($expert->email)
    ->setCapabilities([
        'transfers' => ['requested' => true],
    ])
    ->create($expert);

$onboarding = $stripe->accountLinks()
    ->setAccount($account->id)
    ->setRefreshUrl(route('expert.billing.refresh'))
    ->setReturnUrl(route('expert.billing.return'))
    ->setType('account_onboarding')
    ->create();

$loginLink = $stripe->loginLinks()->create($account->id);
```

For marketplace split payments handled on the platform account, create Checkout Sessions with:

- `payment_intent_data.application_fee_amount`
- `payment_intent_data.transfer_data.destination`

## Notes for DominPress-family Projects

This package is already useful for:

- public booking flows such as 44Islands,
- marketplace and panel billing flows,
- future SaaS-style projects in the DominPress family,
- DPS-related projects that need:
  - Checkout Sessions,
  - Connect onboarding,
  - invoice-compatible payment metadata,
  - project-specific payment method policies.

For projects with strongly regulated payment availability, the host application should pass:

- customer country,
- presentment currency,
- customer type,
- MCC,
- project type or business type.

That gives the helper enough context to avoid showing methods that should not be available.

## Recommended Host-Project Strategy

For Checkout-based implementations:

1. collect billing country in the public form,
2. determine presentment currency before session creation,
3. pass `customer_type` if the checkout distinguishes private vs company,
4. pass `mcc` or `project_type` if the business has method restrictions,
5. build `allowed_payment_method_types` through `PaymentHelper::getPaymentMethodsByCountry(...)`.

This is especially relevant when a single codebase serves:

- public tourism booking,
- B2B SaaS checkout,
- expert / partner payouts through Connect.

## Support

Report package issues on [GitHub](https://github.com/dominservice/laravel-stripe/issues).

If this package helps you, you can buy me a coffee to support its maintenance.

[![Buy me a coffee on Ko-fi](https://ko-fi.com/img/githubbutton_sm.svg)](https://ko-fi.com/dominservice)

## License

[MIT](LICENSE)

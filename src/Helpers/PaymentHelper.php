<?php

namespace Dominservice\LaraStripe\Helpers;

use Dominservice\LaraStripe\Exception\ParameterBadValueException;

class PaymentHelper
{
    /**
     * Country-specific methods that are currently supported by Stripe Checkout
     * and make sense to expose as explicit allowed_payment_method_types.
     *
     * The map is intentionally conservative:
     * - removed deprecated methods such as giropay / sofort
     * - focuses on methods useful for public checkout flows
     * - keeps country and currency constraints close to Stripe documentation
     *
     * @var array<string, array<int, string>>
     */
    protected const COUNTRY_PAYMENT_METHODS = [
        'AT' => ['eps', 'klarna', 'paypal'],
        'AU' => ['afterpay_clearpay'],
        'BE' => ['bancontact', 'klarna', 'paypal'],
        'CA' => ['acss_debit', 'afterpay_clearpay'],
        'CH' => ['klarna', 'paypal', 'twint'],
        'CZ' => ['klarna', 'paypal'],
        'DE' => ['klarna', 'paypal'],
        'DK' => ['klarna', 'mobilepay', 'paypal'],
        'ES' => ['klarna', 'paypal'],
        'FI' => ['klarna', 'mobilepay', 'paypal'],
        'FR' => ['cartes_bancaires', 'klarna', 'paypal'],
        'GB' => ['bacs_debit', 'paypal'],
        'GR' => ['klarna', 'paypal'],
        'IE' => ['klarna', 'paypal'],
        'IT' => ['klarna', 'paypal'],
        'JP' => ['jcb'],
        'MX' => ['oxxo'],
        'MY' => ['fpx', 'grabpay'],
        'NL' => ['ideal', 'klarna', 'paypal'],
        'NO' => ['klarna', 'paypal'],
        'NZ' => ['afterpay_clearpay'],
        'PL' => ['blik', 'klarna', 'p24', 'paypal'],
        'PT' => ['mb_way', 'multibanco', 'paypal'],
        'RO' => ['klarna', 'paypal'],
        'SE' => ['klarna', 'paypal', 'swish'],
        'SG' => ['grabpay'],
        'US' => ['afterpay_clearpay'],
    ];

    /**
     * Currency-gated methods that require explicit presentment currency matching.
     *
     * @var array<string, array<int, string>>
     */
    protected const CURRENCY_PAYMENT_METHODS = [
        'AUD' => ['afterpay_clearpay'],
        'CAD' => ['acss_debit', 'afterpay_clearpay'],
        'CHF' => ['paypal', 'twint'],
        'CZK' => ['klarna', 'paypal'],
        'DKK' => ['klarna', 'mobilepay', 'paypal'],
        'EUR' => ['eps', 'ideal', 'mb_way', 'multibanco', 'paypal', 'sepa_debit'],
        'GBP' => ['afterpay_clearpay', 'bacs_debit', 'paypal'],
        'MYR' => ['fpx', 'grabpay'],
        'NOK' => ['klarna', 'mobilepay', 'paypal'],
        'PLN' => ['blik', 'klarna', 'p24', 'paypal'],
        'RON' => ['klarna', 'paypal'],
        'SEK' => ['klarna', 'mobilepay', 'paypal', 'swish'],
        'SGD' => ['grabpay', 'paypal'],
        'USD' => ['afterpay_clearpay', 'paypal'],
    ];

    /**
     * Methods with extra customer-country restrictions even if country / currency
     * maps would otherwise include them.
     *
     * @var array<string, array<int, string>>
     */
    protected const STRICT_CUSTOMER_COUNTRY_METHODS = [
        'acss_debit' => ['CA'],
        'afterpay_clearpay' => ['AU', 'CA', 'NZ', 'GB', 'US'],
        'au_becs_debit' => ['AU'],
        'bacs_debit' => ['GB'],
        'bancontact' => ['BE'],
        'blik' => ['PL'],
        'cartes_bancaires' => ['FR'],
        'eps' => ['AT'],
        'fpx' => ['MY'],
        'grabpay' => ['MY', 'SG'],
        'ideal' => ['NL'],
        'jcb' => ['JP'],
        'mb_way' => ['PT'],
        'multibanco' => ['PT'],
        'oxxo' => ['MX'],
        'p24' => ['PL'],
        'swish' => ['SE'],
        'twint' => ['CH'],
    ];

    /**
     * @param $currency
     * @param $amount
     * @return float|int|mixed
     * @throws ParameterBadValueException
     */
    public static function getValidAmount($currency, $amount, $reverse = false): mixed
    {
        $currency = strtoupper(trim((string) $currency));
        $supportedCurrencies = (array) config('stripe.currencies', []);

        if (!in_array($currency, $supportedCurrencies, true)) {
            throw new ParameterBadValueException("The currency must be declared in the package configuration.");
        }

        if (in_array($currency, (array) config('stripe.three_decimal_currencies', []), true)) {
            $amount = $reverse ? $amount / 1000 : round(($amount * 1000), -1);
        } elseif (!in_array($currency, (array) config('stripe.zero_decimal_currencies', []), true)) {
            $amount = $reverse ? $amount / 100 : $amount * 100;
        }

        $minimumChargeAmounts = (array) config('stripe.minimum_charge_amounts', []);
        if (array_key_exists($currency, $minimumChargeAmounts)
            && (float) $amount < (float) $minimumChargeAmounts[$currency]
        ) {
            throw new ParameterBadValueException("The indicated amount is too low for this currency. Check the documentation: https://docs.stripe.com/currencies#minimum-and-maximum-charge-amounts");
        }

        return $amount;
    }

    public static function normalizeCurrencyCode($currency, bool $lowercase = false): string
    {
        $normalized = strtoupper(trim((string) $currency));

        if (!in_array($normalized, (array) config('stripe.currencies', []), true)) {
            throw new ParameterBadValueException("The currency must be declared in the package configuration.");
        }

        return $lowercase ? strtolower($normalized) : $normalized;
    }
    
    

    public static function getPaymentMethodsByCountry($country, ?string $currency = null, array $context = []): array
    {
        $countryData = (new \Dominservice\DataLocaleParser\DataParser)->parseAllDataPerCountry('en', $country);
        $paymentMethods = ['card'];

        $countryCode = strtoupper(trim((string) ($countryData->so ?? $country)));
        $normalizedCurrency = $currency
            ? strtoupper(trim((string) $currency))
            : strtoupper(trim((string) ($countryData->currency->code ?? '')));

        if ($countryCode === '') {
            return $paymentMethods;
        }

        foreach (self::COUNTRY_PAYMENT_METHODS[$countryCode] ?? [] as $paymentMethod) {
            $paymentMethods[] = $paymentMethod;
        }

        foreach (self::CURRENCY_PAYMENT_METHODS[$normalizedCurrency] ?? [] as $paymentMethod) {
            $paymentMethods[] = $paymentMethod;
        }

        $paymentMethods = array_values(array_unique(array_filter(
            $paymentMethods,
            static function (string $paymentMethod) use ($countryCode, $normalizedCurrency): bool {
                $allowedCountries = self::STRICT_CUSTOMER_COUNTRY_METHODS[$paymentMethod] ?? null;

                if (is_array($allowedCountries) && !in_array($countryCode, $allowedCountries, true)) {
                    return false;
                }

                return match ($paymentMethod) {
                    'acss_debit' => in_array($normalizedCurrency, ['CAD', 'USD'], true),
                    'afterpay_clearpay' => in_array($normalizedCurrency, ['AUD', 'CAD', 'EUR', 'GBP', 'NZD', 'USD'], true),
                    'bacs_debit' => $normalizedCurrency === 'GBP',
                    'bancontact' => $normalizedCurrency === 'EUR',
                    'blik' => $normalizedCurrency === 'PLN',
                    'cartes_bancaires' => $normalizedCurrency === 'EUR',
                    'eps' => $normalizedCurrency === 'EUR',
                    'fpx' => $normalizedCurrency === 'MYR',
                    'grabpay' => in_array($normalizedCurrency, ['MYR', 'SGD'], true),
                    'ideal' => $normalizedCurrency === 'EUR',
                    'mb_way' => $normalizedCurrency === 'EUR',
                    'multibanco' => $normalizedCurrency === 'EUR',
                    'oxxo' => $normalizedCurrency === 'MXN',
                    'p24' => in_array($normalizedCurrency, ['EUR', 'PLN'], true),
                    'paypal' => in_array($normalizedCurrency, ['AUD', 'CAD', 'CHF', 'CZK', 'DKK', 'EUR', 'GBP', 'HKD', 'NOK', 'NZD', 'PLN', 'SEK', 'SGD', 'USD'], true),
                    'sepa_debit' => $normalizedCurrency === 'EUR',
                    'swish' => $normalizedCurrency === 'SEK',
                    'twint' => $normalizedCurrency === 'CHF',
                    default => true,
                };
            }
        )));

        return self::applyPolicyFilters($paymentMethods, $context);
    }

    protected static function applyPolicyFilters(array $paymentMethods, array $context = []): array
    {
        $policies = (array) config('stripe.payment_method_policies', []);
        $customerType = strtolower(trim((string) ($context['customer_type'] ?? '')));
        $projectType = strtolower(trim((string) ($context['project_type'] ?? $context['business_type'] ?? '')));
        $mcc = trim((string) ($context['mcc'] ?? ''));
        $allowedMethods = array_values(array_unique(array_map('strval', (array) ($context['allowed_methods'] ?? []))));
        $forbiddenMethods = array_values(array_unique(array_map('strval', (array) ($context['forbidden_methods'] ?? []))));

        if ($projectType !== '') {
            $projectAllowed = array_merge(
                (array) data_get($policies, 'allowed_methods_by_project_type.' . $projectType, []),
                (array) data_get($policies, 'allowed_methods_by_business_type.' . $projectType, [])
            );
            if ($projectAllowed !== []) {
                $paymentMethods = array_values(array_intersect($paymentMethods, array_map('strval', $projectAllowed)));
            }

            $projectForbidden = array_merge(
                (array) data_get($policies, 'forbidden_methods_by_project_type.' . $projectType, []),
                (array) data_get($policies, 'forbidden_methods_by_business_type.' . $projectType, [])
            );
            if ($projectForbidden !== []) {
                $paymentMethods = array_values(array_diff($paymentMethods, array_map('strval', $projectForbidden)));
            }
        }

        if ($customerType !== '') {
            $customerForbidden = (array) data_get($policies, 'forbidden_methods_by_customer_type.' . $customerType, []);
            if ($customerForbidden !== []) {
                $paymentMethods = array_values(array_diff($paymentMethods, array_map('strval', $customerForbidden)));
            }
        }

        if ($mcc !== '') {
            $paymentMethods = array_values(array_filter(
                $paymentMethods,
                static function (string $paymentMethod) use ($policies, $mcc): bool {
                    $forbiddenMcc = (array) data_get($policies, 'forbidden_mcc_by_method.' . $paymentMethod, []);

                    foreach ($forbiddenMcc as $rule) {
                        if (self::mccMatchesRule($mcc, (string) $rule)) {
                            return false;
                        }
                    }

                    return true;
                }
            ));

            $mccForbiddenMethods = [];
            foreach ((array) data_get($policies, 'forbidden_methods_by_mcc', []) as $rule => $methods) {
                if (!self::mccMatchesRule($mcc, (string) $rule)) {
                    continue;
                }

                $mccForbiddenMethods = array_merge($mccForbiddenMethods, array_map('strval', (array) $methods));
            }

            if ($mccForbiddenMethods !== []) {
                $paymentMethods = array_values(array_diff($paymentMethods, array_unique($mccForbiddenMethods)));
            }
        }

        if ($allowedMethods !== []) {
            $paymentMethods = array_values(array_intersect($paymentMethods, $allowedMethods));
        }

        if ($forbiddenMethods !== []) {
            $paymentMethods = array_values(array_diff($paymentMethods, $forbiddenMethods));
        }

        return array_values(array_unique($paymentMethods));
    }

    protected static function mccMatchesRule(string $mcc, string $rule): bool
    {
        $mcc = trim($mcc);
        $rule = trim($rule);

        if ($mcc === '' || $rule === '') {
            return false;
        }

        if (preg_match('/^(\d{4})\s*-\s*(\d{4})$/', $rule, $matches) === 1) {
            $from = (int) $matches[1];
            $to = (int) $matches[2];
            $value = (int) $mcc;

            return $value >= $from && $value <= $to;
        }

        return $mcc === $rule;
    }
}

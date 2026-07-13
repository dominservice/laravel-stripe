<?php

return [
    /*
    |--------------------------------------------------------------------------
    | User model
    |--------------------------------------------------------------------------
    */
    'model'  => App\Models\User::class,

    /*
    |--------------------------------------------------------------------------
    | User email key on model
    |--------------------------------------------------------------------------
    */
    'email_key' => 'email',

    /*
    |--------------------------------------------------------------------------
    | User name key on model
    |--------------------------------------------------------------------------
    */
    'name_key' => 'name',

    /*
    |--------------------------------------------------------------------------
    | Stripe integration keys
    |--------------------------------------------------------------------------
    */
    'key'    => env('STRIPE_KEY'),
    'secret' => env('STRIPE_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | Webhooks
    |--------------------------------------------------------------------------
    */
    'webhooks' => [
        'signature_tolerance' => env('STRIPE_WEBHOOKS_SIGNATURE_TOLERANCE', \Stripe\Webhook::DEFAULT_TOLERANCE),
        'signing_secrets' => [
            'checkout' => env('STRIPE_WEBHOOK_CHECKOUT'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Currencies
    |--------------------------------------------------------------------------\
    |
    | If your application only supports specific currencies, you can list
    | them here. An empty array indicates that ALL currencies are supported.
    |
    */
    'currencies' => [
        'PLN',
        'GBP',
        'EUR',
        'USD',
    ],

    /*
    |--------------------------------------------------------------------------
    | Minimum Charge Amounts
    |--------------------------------------------------------------------------
    |
    | The minimum charge amounts.
    |
    | @see https://stripe.com/docs/currencies#minimum-and-maximum-charge-amounts
    */
    'minimum_charge_amounts' => [
        'USD' => 50,
        'AED' => 200,
        'AUD' => 50,
        'BGN' => 100,
        'BRL' => 50,
        'CAD' => 50,
        'CHF' => 50,
        'CZK' => 1500,
        'DKK' => 250,
        'EUR' => 50,
        'GBP' => 30,
        'HKD' => 400,
        'HUF' => 15700,
        'INR' => 50,
        'JPY' => 50,
        'MXN' => 1000,
        'MYR' => 200,
        'NOK' => 300,
        'NZD' => 50,
        'PLN' => 200,
        'RON' => 200,
        'SEK' => 300,
        'SGD' => 50,
        'THB' => 100,
    ],

    /*
    |--------------------------------------------------------------------------
    | Zero-decimal currencies
    |--------------------------------------------------------------------------\
    |
    | All API requests expect amounts to be provided in a currency’s smallest unit.
    | For example, to charge 10 USD, provide an amount value of 1000 (that is, 1000 cents).
    | For zero-decimal currencies, still provide amounts as an integer but without multiplying by 100.
    | For example, to charge ¥500, provide an amount value of 500.
    |
    */
    'zero_decimal_currencies' => [
        'BIF',
        'CLP',
        'DJF',
        'GNF',
        'JPY',
        'KMF',
        'KRW',
        'MGA',
        'PYG',
        'RWF',
        'UGX',
        'VND',
        'VUV',
        'XAF',
        'XOF',
        'XPF'
    ],

    /*
    |--------------------------------------------------------------------------
    | Three-decimal currencies
    |--------------------------------------------------------------------------\
    |
    | The API supports three-decimal currencies for the standard payment flows,
    | including Payment Intents, Refunds, and Disputes. However,
    | to ensure compatibility with Stripe’s payments partners,
    | these API calls require the least-significant (last) digit to be 0.
    | Your integration must round amounts to the nearest ten. For example,
    | 5.124 KWD must be rounded to 5120 or 5130.
    |
    */
    'three_decimal_currencies' => [
        'BHD',
        'JOD',
        'KWD',
        'OMR',
        'TND'
    ],

    /*
    |--------------------------------------------------------------------------
    | Payment Method Policies
    |--------------------------------------------------------------------------
    |
    | Optional policy layer for PaymentHelper::getPaymentMethodsByCountry().
    | Leave everything empty to preserve backward compatibility with older
    | integrations. When you provide these values in the host project, the
    | helper can additionally filter methods by customer type, MCC / branch,
    | project type, or explicit allow / deny lists.
    |
    | Supported runtime context keys:
    | - customer_type: private | company
    | - mcc: merchant category code, e.g. 4722
    | - project_type / business_type: e.g. travel, hotel, saas
    | - allowed_methods: ['card', 'paypal']
    | - forbidden_methods: ['klarna']
    |
    */
    'payment_method_policies' => [
        /*
        |--------------------------------------------------------------------------
        | Optional project / business type allow-lists
        |--------------------------------------------------------------------------
        |
        | Example:
        | 'allowed_methods_by_project_type' => [
        |     'travel' => ['card', 'paypal', 'blik'],
        |     'saas' => ['card', 'paypal', 'sepa_debit'],
        | ],
        |
        */
        'allowed_methods_by_project_type' => [],

        /*
        |--------------------------------------------------------------------------
        | Optional business type allow-lists
        |--------------------------------------------------------------------------
        |
        | Alias for projects that prefer `business_type` terminology instead of
        | `project_type`. Both can coexist and are merged together.
        |
        */
        'allowed_methods_by_business_type' => [],

        /*
        |--------------------------------------------------------------------------
        | Optional project / business type deny-lists
        |--------------------------------------------------------------------------
        */
        'forbidden_methods_by_project_type' => [],

        /*
        |--------------------------------------------------------------------------
        | Optional business type deny-lists
        |--------------------------------------------------------------------------
        |
        | Alias for projects that prefer `business_type` terminology instead of
        | `project_type`. Both can coexist and are merged together.
        |
        */
        'forbidden_methods_by_business_type' => [],

        /*
        |--------------------------------------------------------------------------
        | Customer-type restrictions
        |--------------------------------------------------------------------------
        |
        | Klarna doesn't support B2B flows, so it is excluded for `company`
        | by default when the host application explicitly passes
        | `customer_type => company`.
        |
        */
        'forbidden_methods_by_customer_type' => [
            'company' => ['klarna'],
        ],

        /*
        |--------------------------------------------------------------------------
        | MCC-based method restrictions
        |--------------------------------------------------------------------------
        |
        | Keys are payment method names.
        | Values are MCC entries or inclusive ranges, e.g. `3000-3350`.
        |
        | Default map currently focuses on documented P24 restrictions because
        | this method has especially strict category rules relevant for travel
        | and tourism projects.
        |
        */
        'forbidden_mcc_by_method' => [
            'p24' => [
                '3000-3350',
                '3501-3999',
                '4011',
                '4111',
                '4112',
                '4121',
                '4131',
                '4411',
                '4457',
                '4511',
                '4722',
                '4723',
                '4789',
                '4829',
                '5262',
                '5521',
                '5723',
                '5813',
                '5912',
                '5921',
                '5932',
                '5960',
                '5962',
                '5963',
                '5965',
                '5966',
                '5967',
                '5968',
                '5969',
                '5993',
                '6010',
                '6012',
                '6050',
                '6051',
                '6211',
                '6300',
                '6513',
                '6532',
                '6533',
                '6536',
                '6537',
                '6538',
                '6540',
                '7011',
                '7012',
                '7033',
                '7273',
                '7311',
                '7322',
                '7512',
                '7513',
                '7519',
                '7800',
                '7801',
                '7802',
                '7841',
                '7995',
                '7996',
                '8011',
                '8021',
                '8031',
                '8041',
                '8042',
                '8049',
                '8062',
                '8071',
                '8111',
                '8220',
                '8241',
                '8244',
                '8249',
                '8398',
                '8651',
                '8661',
                '9311',
                '9399',
                '9406',
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | Optional forbidden methods by MCC / branch
        |--------------------------------------------------------------------------
        |
        | Alternative view of the same policy layer, keyed by MCC instead of
        | payment method. Useful when a host project prefers to reason from
        | the business category side.
        |
        | Example:
        | 'forbidden_methods_by_mcc' => [
        |     '4722' => ['p24'],
        |     '7011-7012' => ['p24'],
        | ],
        |
        */
        'forbidden_methods_by_mcc' => [],
    ],
];

<?php

return [
    'name' => env('RESTAURANT_NAME', "Joe's Pizza, Pasta & Subs"),
    'tagline' => 'Pizza, pasta, subs and Italian entrees in Fort Worth',
    'phone' => env('RESTAURANT_PHONE', '(817) 533-8945'),
    'address_line1' => '8540 S Hulen St',
    'address_line2' => 'Fort Worth, TX 76123',
    'maps_url' => 'https://www.google.com/maps/dir/?api=1&destination=' . urlencode('8540 S Hulen St, Fort Worth, TX 76123'),

    // Hours are evaluated in this timezone, independent of config('app.timezone').
    'timezone' => env('RESTAURANT_TIMEZONE', 'America/Chicago'),

    // ISO day of week (1 = Monday ... 7 = Sunday).
    'hours' => [
        1 => ['open' => '11:00', 'close' => '21:30'],
        2 => ['open' => '11:00', 'close' => '21:30'],
        3 => ['open' => '11:00', 'close' => '21:30'],
        4 => ['open' => '11:00', 'close' => '21:30'],
        5 => ['open' => '11:00', 'close' => '21:30'],
        6 => ['open' => '11:00', 'close' => '21:30'],
        7 => ['open' => '11:00', 'close' => '21:30'],
    ],

    // Categories flagged lunch_only are orderable only inside this window.
    'lunch' => ['start' => '11:00', 'end' => '15:00'],

    'estimates' => [
        'delivery' => '30-45 min',
        'pickup' => '15-30 min',
    ],

    // 5% off online orders.
    'online_discount_rate' => (float) env('ONLINE_DISCOUNT_RATE', 0.05),

    // Sales tax applied at checkout. Adjust to match the restaurant's actual rate.
    'tax_rate' => (float) env('SALES_TAX_RATE', 0.0825),

    'delivery_fee_cents' => (int) env('DELIVERY_FEE_CENTS', 0),

    // No card data is collected by this app. Customers pay when they receive the order.
    'payment_note' => 'Pay by credit card (Visa, Mastercard, American Express) or cash when you pick up or receive your order.',
];

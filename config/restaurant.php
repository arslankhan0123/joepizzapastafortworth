<?php

$name = env('RESTAURANT_NAME', "Joe's Pizza, Pasta & Subs");
$street = env('RESTAURANT_STREET', '8540 S Hulen St');
$city = env('RESTAURANT_CITY', 'Fort Worth');
$state = env('RESTAURANT_STATE', 'TX');
$zip = env('RESTAURANT_ZIP', '76123');
$phone = env('RESTAURANT_PHONE', '123456789');

// International (E.164) number for tel: links so phones dial it correctly, e.g. +18175338945.
// A 10-digit US number gets the country code prefixed; a number that already has it is kept.
$phoneDigits = preg_replace('/\D/', '', (string) $phone);
if (strlen($phoneDigits) === 10) {
    $phoneDigits = env('RESTAURANT_PHONE_COUNTRY_CODE', '1') . $phoneDigits;
}
$phoneE164 = '+' . $phoneDigits;

return [
    'name' => $name,
    'tagline' => "Pizza, pasta, subs and Italian entrees in {$city}",

    // Contact details: change them here or in .env. Every page reads them from this file.
    'street' => $street,
    'city' => $city,
    'state' => $state,
    'zip' => $zip,
    'address_line1' => $street,
    'address_line2' => "{$city}, {$state} {$zip}",
    'address_full' => "{$street}, {$city}, {$state} {$zip}",
    'phone' => $phone,
    'phone_e164' => $phoneE164,
    'phone_href' => 'tel:' . $phoneE164,
    'email' => env('RESTAURANT_EMAIL'),
    'maps_url' => 'https://www.google.com/maps/dir/?api=1&destination=' . urlencode("{$street}, {$city}, {$state} {$zip}"),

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

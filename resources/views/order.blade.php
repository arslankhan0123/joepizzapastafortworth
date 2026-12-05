@extends('layouts.app')

@section('title', 'Order ' . $order->number . ' - ' . config('restaurant.name'))

@section('content')
<main class="narrow">
    <h1>Thanks, {{ $order->customer_name }}!</h1>
    <p>Your order <strong>{{ $order->number }}</strong> was placed {{ $order->created_at->timezone(config('restaurant.timezone'))->format('M j, Y g:i A T') }} (Fort Worth time).</p>
    <p>
        @if ($order->mode === 'delivery')
            Delivery to {{ $order->address }} in about {{ config('restaurant.estimates.delivery') }}.
        @else
            Ready for pickup in about {{ config('restaurant.estimates.pickup') }} at {{ config('restaurant.address_line1') }}, {{ config('restaurant.address_line2') }}.
        @endif
    </p>

    <ul class="cart-lines">
        @foreach ($order->items as $line)
            <li><span>{{ $line->quantity }} &times; {{ $line->name }}</span><span>{{ \App\Support\Money::format($line->price_cents * $line->quantity) }}</span></li>
        @endforeach
    </ul>
    <dl class="totals">
        <div><dt>Subtotal</dt><dd>{{ $order->money('subtotal') }}</dd></div>
        <div><dt>Online discount</dt><dd>-{{ $order->money('discount') }}</dd></div>
        <div><dt>Tax</dt><dd>{{ $order->money('tax') }}</dd></div>
        @if ($order->delivery_fee_cents > 0)<div><dt>Delivery fee</dt><dd>{{ $order->money('delivery_fee') }}</dd></div>@endif
        <div class="grand"><dt>Total</dt><dd>{{ $order->money('total') }}</dd></div>
    </dl>
    <p class="pay-note">{{ config('restaurant.payment_note') }}</p>
    <p>Questions? Call <a href="tel:{{ preg_replace('/\D/', '', config('restaurant.phone')) }}">{{ config('restaurant.phone') }}</a>.</p>
    <p><a class="btn" href="{{ route('home') }}">Back to menu</a></p>
</main>
@endsection

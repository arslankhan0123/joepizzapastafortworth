@extends('layouts.app')

@section('title', 'Checkout - ' . config('restaurant.name'))

@section('content')
<main class="narrow">
    <h1>Checkout</h1>

    @unless ($isOpen)
        <p class="error">We're closed right now. You can't place an order until we open at {{ \App\Support\Hours::todayLabel() }}.</p>
    @endunless

    @if ($errors->any())
        <div class="error">
            <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="summary">
        <h2>Your order</h2>
        <ul class="cart-lines">
            @foreach ($cart['lines'] as $line)
                <li>
                    <span>{{ $line['quantity'] }} &times; {{ $line['name'] }}</span>
                    <span>{{ $line['line'] }}</span>
                    @unless ($line['available'])<em class="error">{{ $line['reason'] }}</em>@endunless
                </li>
            @endforeach
        </ul>
        <dl class="totals">
            <div><dt>Subtotal</dt><dd>{{ $cart['subtotal'] }}</dd></div>
            <div><dt>Online discount</dt><dd>-{{ $cart['discount'] }}</dd></div>
            <div><dt>Tax</dt><dd>{{ $cart['tax'] }}</dd></div>
            @if ($cart['fee_cents'] > 0)<div><dt>Delivery fee</dt><dd>{{ $cart['fee'] }}</dd></div>@endif
            <div class="grand"><dt>Total</dt><dd>{{ $cart['total'] }}</dd></div>
        </dl>
        <p><a href="{{ route('home') }}#menu">&larr; Edit cart</a></p>
    </section>

    <form method="POST" action="{{ route('checkout.store') }}" class="form">
        @csrf
        <fieldset>
            <legend>Order type</legend>
            <label><input type="radio" name="mode" value="pickup" @checked(old('mode', $cart['mode']) === 'pickup')> Pickup ({{ config('restaurant.estimates.pickup') }})</label>
            <label><input type="radio" name="mode" value="delivery" @checked(old('mode', $cart['mode']) === 'delivery')> Delivery ({{ config('restaurant.estimates.delivery') }})</label>
        </fieldset>
        <label>Name <input type="text" name="customer_name" value="{{ old('customer_name') }}" required maxlength="100"></label>
        <label>Phone <input type="tel" name="phone" value="{{ old('phone') }}" required maxlength="30"></label>
        <label>Email (optional) <input type="email" name="email" value="{{ old('email') }}" maxlength="150"></label>
        <label>Delivery address (required for delivery) <input type="text" name="address" value="{{ old('address', $cart['address']) }}" maxlength="255"></label>
        <label>Notes (optional) <textarea name="notes" rows="3" maxlength="500">{{ old('notes') }}</textarea></label>
        <p class="pay-note">{{ config('restaurant.payment_note') }}</p>
        <button class="btn btn-primary btn-block" type="submit" @disabled(! $isOpen)>Place order</button>
    </form>
</main>
@endsection

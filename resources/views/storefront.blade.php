@extends('layouts.app')

@section('cart-button')
    <button class="cart-toggle" type="button" id="cart-toggle">Cart (<span id="cart-count">0</span>)</button>
@endsection

@section('content')
@php
    $icons = ['house-favorites'=>'⭐','pizza'=>'🍕','pizza-by-the-slice'=>'🍕','appetizers'=>'🧄','soups'=>'🍲','salads'=>'🥗','side-orders'=>'🍟','calzones-strombolis'=>'🥟','hot-subs'=>'🥖','cold-subs'=>'🥪','pasta'=>'🍝','chicken'=>'🍗','eggplant-entrees'=>'🍆','seafood-entrees'=>'🍤','kids-menu'=>'🧒','desserts'=>'🍰','drinks'=>'🥤','lunch-entrees'=>'🍽️','joes-lunch-specials'=>'🎟️'];
@endphp
<section class="hero">
    <div class="hero-inner">
        <p class="status {{ $isOpen ? 'open' : 'closed' }}">{{ $isOpen ? 'Open now' : 'Closed now' }} &middot; {{ $todayHours }} {{ $now->format('T') }}</p>
        <h1>{{ config('restaurant.name') }}</h1>
        <p class="hero-sub">{{ config('restaurant.tagline') }}</p>
        <p class="fw-time">{{ config('restaurant.city') }} time: <strong id="fw-clock">{{ $now->format('g:i A T') }}</strong></p>
        <div class="hero-actions">
            <a class="btn btn-light" href="#menu">View Menu</a>
            <button class="btn btn-primary" type="button" id="start-order">Start Order</button>
        </div>
    </div>
</section>

<div class="layout">
    <main>
        <section id="menu">
            <nav class="cat-nav" aria-label="Menu categories">
                @foreach ($categories as $category)
                    @unless ($category->is_featured)
                        <a href="#cat-{{ $category->slug }}">{{ $category->name }}</a>
                    @endunless
                @endforeach
            </nav>

            @foreach ($categories as $category)
                @php($available = $availability[$category->id])
                <section class="category {{ $category->is_featured ? 'featured' : '' }}" id="cat-{{ $category->slug }}">
                    <h2>{{ $category->name }}</h2>
                    @if ($category->note)
                        <p class="note">{{ $category->note }}</p>
                    @endif
                    @unless ($available)
                        <p class="unavailable-note">{{ \App\Support\Hours::unavailableReason($category) }}. Not orderable right now.</p>
                    @endunless

                    <div class="items {{ $category->is_featured ? 'carousel' : '' }}">
                        @foreach ($category->items as $item)
                            <article class="item {{ $available ? '' : 'is-off' }}">
                                <div class="item-body">
                                    <h3>{{ $item->name }}</h3>
                                    @if ($item->description)
                                        <p>{{ $item->description }}</p>
                                    @endif
                                    <div class="item-foot">
                                        <span class="price">{{ $item->price }}</span>
                                        <button type="button" class="add-btn" data-id="{{ $item->id }}" @disabled(! $available) aria-label="Add {{ $item->name }} to cart">
                                            {{ $available ? '+ Add' : 'Unavailable' }}
                                        </button>
                                    </div>
                                </div>
                                <div class="thumb" aria-hidden="true">{{ $icons[$category->slug] ?? '🍽️' }}</div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </section>
    </main>

    <aside class="cart" id="cart" aria-label="Your cart">
        <button class="cart-close" type="button" id="cart-close">Close</button>
        <h2>Your cart</h2>
        <div class="mode-toggle" role="group" aria-label="Order type">
            <button type="button" data-mode="delivery">Delivery</button>
            <button type="button" data-mode="pickup">Pickup</button>
        </div>
        <p class="estimate" id="cart-estimate"></p>
        <label class="address-field" id="address-field" hidden>
            <span>Delivery address</span>
            <input type="text" id="cart-address" placeholder="Add address" autocomplete="street-address">
        </label>
        <p class="error" id="cart-error" role="alert" hidden></p>
        <ul class="cart-lines" id="cart-lines"></ul>
        <div class="empty" id="cart-empty"><div class="empty-art">🛒🍕</div><p>Your cart is empty</p></div>
        <dl class="totals" id="cart-totals">
            <div><dt>Subtotal</dt><dd id="t-subtotal">$0.00</dd></div>
            <div><dt>Online discount (5%)</dt><dd id="t-discount">-$0.00</dd></div>
            <div><dt>Tax</dt><dd id="t-tax">$0.00</dd></div>
            <div id="row-fee" hidden><dt>Delivery fee</dt><dd id="t-fee">$0.00</dd></div>
            <div class="grand"><dt>Total</dt><dd id="t-total">$0.00</dd></div>
        </dl>
        <a class="btn btn-primary btn-block" id="checkout-btn" href="{{ route('checkout') }}" aria-disabled="true">Checkout</a>
        <p class="pay-note">{{ config('restaurant.payment_note') }}</p>
    </aside>
</div>
@endsection

@section('footer')
<footer class="site-footer">
    <div class="foot-grid">
        <div id="about">
            <h2>{{ config('restaurant.name') }}</h2>
            <p>{{ config('restaurant.name') }} serves pizza, pasta, hot and cold subs, calzones, salads and Italian entrees to {{ config('restaurant.city') }}. Order online for delivery or pickup and take 5% off every online order.</p>
            <p>Lunch entrees are served from 11:00 AM to 3:00 PM Central Time, and Joe's Lunch Specials run Monday through Friday.</p>
            <p>{{ config('restaurant.payment_note') }}</p>
        </div>
        <div>
            <h3>Contact</h3>
            <p class="big"><a href="{{ config('restaurant.phone_href') }}">{{ config('restaurant.phone') }}</a></p>
            <p class="big">{{ config('restaurant.address_line1') }}<br>{{ config('restaurant.address_line2') }}</p>
            @if (config('restaurant.email'))
                <p><a href="mailto:{{ config('restaurant.email') }}">{{ config('restaurant.email') }}</a></p>
            @endif
            <p><a href="{{ config('restaurant.maps_url') }}" target="_blank" rel="noopener">Get Directions</a></p>
        </div>
        <div id="hours">
            <h3>Hours <small>(Central Time, {{ $now->format('T') }})</small></h3>
            <p class="status {{ $isOpen ? 'open' : 'closed' }}">{{ $isOpen ? 'Open now' : 'Closed now' }}</p>
            <table class="hours">
                @foreach ($week as $row)
                    <tr class="{{ $row['today'] ? 'today' : '' }}"><th>{{ $row['day'] }}</th><td>{{ $row['hours'] }}</td></tr>
                @endforeach
            </table>
        </div>
    </div>
    <p class="copy">&copy; {{ date('Y') }} {{ config('restaurant.name') }}</p>
</footer>
@endsection

@push('scripts')
<script>
    window.RESTAURANT = { tz: @json(config('restaurant.timezone')), routes: { cart: @json(route('cart.show')), add: @json(route('cart.add')), items: @json(url('/cart/items')), prefs: @json(route('cart.preferences')) } };
</script>
<script src="{{ asset('js/app.js') }}" defer></script>
@endpush

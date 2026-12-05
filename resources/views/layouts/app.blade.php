<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('restaurant.name') . ' - Fort Worth, TX - Menu & Order')</title>
    <meta name="description" content="@yield('description', 'Order pizza, pasta, subs and Italian entrees online from ' . config('restaurant.name') . ' at ' . config('restaurant.address_line1') . ', Fort Worth, TX.')">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <div class="promo">5% OFF &middot; Online orders</div>
    <header class="topbar">
        <a class="brand" href="{{ route('home') }}"><span class="logo" aria-hidden="true">&#127829;</span> {{ config('restaurant.name') }}</a>
        <a class="top-phone" href="tel:{{ preg_replace('/\D/', '', config('restaurant.phone')) }}">{{ config('restaurant.phone') }}</a>
        <span class="top-addr">{{ config('restaurant.address_line1') }}, {{ config('restaurant.address_line2') }}</span>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-nav">Open Menu</button>
        <nav id="main-nav" class="main-nav">
            <a href="{{ route('home') }}#menu">Menu</a>
            <a href="{{ route('home') }}#hours">Hours</a>
            <a href="{{ route('home') }}#about">About</a>
        </nav>
        @hasSection('cart-button')
            @yield('cart-button')
        @endif
    </header>

    @if (session('status'))
        <div class="flash">{{ session('status') }}</div>
    @endif

    @yield('content')

    @hasSection('footer')
        @yield('footer')
    @else
        <footer class="footer"><p>&copy; {{ date('Y') }} {{ config('restaurant.name') }}. {{ config('restaurant.address_line1') }}, {{ config('restaurant.address_line2') }}.</p></footer>
    @endif
    @stack('scripts')
</body>
</html>

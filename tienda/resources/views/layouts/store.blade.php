@php
    $storeName = $store->name ?? 'Garras & Huellas';
    $cartCount = auth()->check() ? collect(session('shop.cart.'.auth()->id(), []))->sum() : 0;
@endphp
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#204e42">
    <title>@yield('title', 'Tienda para mascotas') · {{ $storeName }}</title>
    <meta name="description" content="Alimentos y accesorios para perros y gatos. Explora el catálogo de {{ $storeName }}, organiza tu carrito y consulta tus pedidos.">
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/favicon.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/shop.css') }}?v={{ filemtime(public_path('css/shop.css')) }}">
    @stack('head')
</head>
<body @auth class="has-floating-cart" @endauth>
<a href="#contenido" class="skip-link">Ir al contenido</a>
<div class="announcement">Pequeños cuidados, grandes momentos <span aria-hidden="true">·</span> Pagos con tarjeta de prueba</div>
<header class="store-header">
    <div class="container header-main">
        <a class="brand" href="{{ auth()->check() ? route('catalog') : route('login') }}" aria-label="{{ $storeName }}, inicio">
            @if(!empty($store->logo_path))
                <img class="brand-logo" src="{{ $store->logoUrl() }}" alt="">
            @else
                <span class="brand-mark">@include('shop.partials.icon', ['name' => 'paw'])</span>
            @endif
            <span><strong>{{ $storeName }}</strong><small>{{ $store->tagline ?? 'Cuidado que acompaña' }}</small></span>
        </a>
        @auth
            <form class="header-search" action="{{ route('catalog') }}" method="get" role="search">
                <label class="sr-only" for="global-search">Buscar productos</label>
                <input id="global-search" type="search" name="q" maxlength="100" value="{{ request('q') }}" placeholder="¿Qué necesita tu mascota?">
                <button aria-label="Buscar productos">@include('shop.partials.icon', ['name' => 'search'])</button>
            </form>
            <div class="header-actions">
                <a class="account-link" href="{{ route('profile') }}">@include('shop.partials.icon', ['name' => 'user'])<span><small>Hola, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}</small><strong>Mi cuenta</strong></span></a>
            </div>
        @else
            <div class="guest-header-note">@include('shop.partials.icon', ['name' => 'heart']) Un lugar para cuidar de ellos</div>
        @endauth
    </div>
    @auth
        <div class="header-nav"><nav class="container nav-inner" aria-label="Navegación principal">
            <a href="{{ route('catalog') }}" @if(request()->routeIs('catalog', 'product.show')) aria-current="page" @endif>@include('shop.partials.icon', ['name' => 'grid']) Catálogo</a>
            <a href="{{ route('about') }}" @if(request()->routeIs('about')) aria-current="page" @endif>Quiénes somos</a>
            <a href="{{ route('orders') }}" @if(request()->routeIs('orders', 'orders.*')) aria-current="page" @endif>Mis pedidos</a>
            @if(auth()->user()->role === 'admin')<a class="admin-link" href="{{ url('/admin') }}">Administrar tienda @include('shop.partials.icon', ['name' => 'arrow'])</a>@endif
        </nav></div>
    @endauth
</header>
<main id="contenido" class="store-main @yield('main_class')">
    @if(session('status'))<div class="container"><div class="notice notice-success" role="status">@include('shop.partials.icon', ['name' => 'check'])<span>{{ session('status') }}</span></div></div>@endif
    @if(session('error'))<div class="container"><div class="notice notice-error" role="alert">{{ session('error') }}</div></div>@endif
    @if($errors->any())
        <div class="container"><div class="notice notice-error" role="alert"><div><strong>Revisa estos datos para continuar:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div></div>
    @endif
    @yield('content')
</main>
<footer class="store-footer">
    <div class="container footer-main">
        <div class="footer-brand"><a class="brand" href="{{ auth()->check() ? route('catalog') : route('login') }}"><span class="brand-mark">@include('shop.partials.icon', ['name' => 'paw'])</span><span><strong>{{ $storeName }}</strong><small>Cuidado que acompaña</small></span></a><p>Un pequeño cuidado hace una gran diferencia.</p></div>
        @auth
            <nav aria-label="Información de la tienda"><strong>Conoce el proyecto</strong><a href="{{ route('about') }}">Quiénes somos</a><a href="{{ route('about') }}#mision">Misión y visión</a><a href="{{ route('about') }}#equipo">Nuestro equipo</a></nav>
            <nav aria-label="Tu cuenta"><strong>Estamos contigo</strong><a href="{{ route('orders') }}">Mis pedidos</a><a href="{{ route('profile') }}">Mi cuenta</a><a href="{{ route('about') }}#preguntas">Preguntas frecuentes</a></nav>
        @else
            <nav aria-label="Acceso"><strong>Tu espacio en la tienda</strong><a href="{{ route('login') }}">Iniciar sesión</a><a href="{{ route('register') }}">Crear una cuenta</a></nav>
        @endauth
        @if(!empty($store->contact_email) || !empty($store->phone) || !empty($store->address))<div class="footer-contact"><strong>Contacto</strong>@if($store->contact_email)<a href="mailto:{{ $store->contact_email }}">{{ $store->contact_email }}</a>@endif @if($store->phone)<span>{{ $store->phone }}</span>@endif @if($store->address)<span>{{ $store->address }}</span>@endif</div>@endif
    </div>
    <div class="container footer-bottom"><span>© {{ now()->year }} {{ $storeName }}.</span><span>Pago simulado · Sin cobros bancarios</span>@auth<form method="post" action="{{ route('logout') }}">@csrf<button class="text-button">Cerrar sesión @include('shop.partials.icon', ['name' => 'logout'])</button></form>@endauth</div>
</footer>
@auth
    <a class="cart-link floating-cart" data-cart-link href="{{ route('cart') }}" aria-label="Carrito, {{ $cartCount }} {{ $cartCount === 1 ? 'unidad' : 'unidades' }}">
        <span class="floating-cart-icon" aria-hidden="true">@include('shop.partials.icon', ['name' => 'cart'])</span>
        <span class="floating-cart-copy"><strong>Ver carrito</strong><small data-cart-floating-status>{{ $cartCount }} {{ $cartCount === 1 ? 'unidad' : 'unidades' }}</small></span>
        <span class="cart-badge" data-cart-count aria-hidden="true">{{ $cartCount }}</span>
    </a>
    <div class="cart-toast" data-cart-notice data-cart-state-url="{{ route('cart.state') }}" hidden role="status" aria-live="polite" aria-atomic="true"><div><span data-cart-notice-message></span><button type="button" class="cart-retry" data-cart-retry hidden>Revisar carrito</button></div><button type="button" data-cart-notice-close aria-label="Cerrar aviso">×</button></div>
    <script src="{{ asset('js/cart.js') }}?v={{ filemtime(public_path('js/cart.js')) }}" defer></script>
@endauth
@stack('scripts')
</body>
</html>

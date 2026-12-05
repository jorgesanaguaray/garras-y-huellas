@extends('layouts.store')
@section('title', 'Tu carrito')
@section('content')
<div class="container">
@if(count($items))
    <a class="back-link" href="{{ route('catalog') }}">@include('shop.partials.icon', ['name' => 'back']) Volver al catálogo</a><div class="page-heading"><span class="eyebrow">UN PASO MÁS CERCA</span><h1>Tu carrito</h1><p>Revisa las cantidades y prepara un pequeño detalle para tu mascota.</p></div>
    <div class="checkout-layout"><section class="cart-items" aria-label="Productos del carrito"><div class="cart-table-head"><span>Producto</span><span>Cantidad</span><span>Importe sin IVA</span></div>
        @foreach($items as $item)@php($product = $item['product'])
            <article class="cart-item"><a class="cart-item-image" href="{{ route('product.show', $product->slug) }}"><img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" width="120" height="120"></a><div class="cart-item-info"><span class="product-category">{{ $product->category?->name }}</span><h2>{{ $product->name }}</h2><p>{{ \App\Support\Money::format($product->price_cents) }} por unidad · {{ $product->taxLabel($storeSettings) }}</p><span class="stock-line {{ $item['available'] ? '' : 'is-empty' }}">{{ $product->stock }} disponibles</span>@unless($item['available'])<p class="availability-warning">La cantidad elegida ya no está disponible. Actualízala o retira este artículo.</p>@endunless</div><div class="cart-item-controls"><form method="post" action="{{ route('cart.update', $product) }}">@csrf @method('PATCH')<label class="sr-only" for="cart-quantity-{{ $product->id }}">Cantidad de {{ $product->name }}</label><input id="cart-quantity-{{ $product->id }}" type="number" name="quantity" min="1" max="{{ min(999, max(1, $product->stock)) }}" value="{{ $item['quantity'] }}" required><button class="text-button" @disabled($product->stock < 1)>Actualizar</button></form><form method="post" action="{{ route('cart.remove', $product) }}">@csrf @method('DELETE')<button class="text-button danger" aria-label="Eliminar {{ $product->name }}">@include('shop.partials.icon', ['name' => 'trash']) Eliminar</button></form></div><strong class="cart-line-price">{{ \App\Support\Money::format($item['line_cents']) }}</strong></article>
        @endforeach
        <p class="cart-help">@include('shop.partials.icon', ['name' => 'check']) Puedes cambiar cantidades o retirar artículos antes de confirmar.</p>
    </section>@include('shop.partials.cart-summary', ['showContinue' => true])</div>
@else
    <div class="empty-state spacious"><span class="empty-icon">@include('shop.partials.icon', ['name' => 'cart'])</span><span class="eyebrow">UN POCO DE CARIÑO POR ELEGIR</span><h1>Tu carrito está esperando</h1><p>Explora nuestros alimentos y accesorios y agrega sus favoritos.</p><a class="button button-primary" href="{{ route('catalog') }}">Explorar el catálogo @include('shop.partials.icon', ['name' => 'arrow'])</a></div>
@endif
</div>
@endsection

@extends('layouts.store')
@section('title', $product->name)
@section('content')
<div class="container">
    <nav class="breadcrumbs" aria-label="Ubicación"><a href="{{ route('catalog') }}">Catálogo</a><span>/</span><a href="{{ route('catalog', ['categoria' => $product->category_id]) }}">{{ $product->category?->name }}</a><span>/</span><span>{{ $product->name }}</span></nav>
    <section class="product-detail" aria-labelledby="product-title">
        <div class="product-detail-image"><img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" width="800" height="800" fetchpriority="high"></div>
        <div class="product-detail-copy"><span class="eyebrow">{{ $product->category?->name }}</span><h1 id="product-title">{{ $product->name }}</h1><p class="product-sku">Código: {{ $product->sku }}</p><div class="detail-price">{{ \App\Support\Money::format($product->price_cents) }} <small>USD</small></div><p class="product-tax-note">{{ $product->taxLabel($storeSettings) }} · El IVA y la entrega se desglosan antes de confirmar.</p><p class="product-long-description">{{ $product->description }}</p><p class="stock-line {{ $product->stock < 1 ? 'is-empty' : '' }}"><span></span>{{ $product->stock > 0 ? $product->stock.' unidades disponibles' : 'Producto agotado' }}</p>
            @php($selectedQuantity = $cartQuantities[$product->id] ?? 0)
            <form action="{{ route('cart.add', $product) }}" method="post" class="product-purchase" data-cart-add data-product-id="{{ $product->id }}" data-cart-confirmed-quantity="{{ $selectedQuantity }}">
                @csrf
                <input type="hidden" name="quantity_mode" value="total">
                <div class="form-field"><label for="product-quantity">Cantidad</label><div class="quantity-picker"><button class="quantity-step" type="button" data-quantity-step="-1" aria-label="Reducir cantidad" @disabled($product->stock < 1 || $selectedQuantity === 0)>−</button><input id="product-quantity" name="quantity" type="number" inputmode="numeric" min="0" max="{{ min(999, max(0, $product->stock)) }}" step="1" value="{{ $selectedQuantity }}" required @disabled($product->stock < 1) aria-describedby="product-cart-feedback"><button class="quantity-step" type="button" data-quantity-step="1" aria-label="Aumentar cantidad" @disabled($product->stock < 1)>+</button></div></div>
                <button type="submit" class="button button-primary" @disabled($product->stock < 1 || $selectedQuantity === 0 || $selectedQuantity > min(999, $product->stock))>@include('shop.partials.icon', ['name' => 'cart']) <span data-cart-button-label>{{ $product->stock < 1 ? 'Sin existencias' : ($selectedQuantity > 0 ? 'Actualizar carrito' : 'Agregar al carrito') }}</span></button>
                <noscript>@if($product->stock > 0)<button type="submit" class="button button-secondary">Guardar cantidad en carrito</button><p>Elige al menos una unidad antes de guardar.</p>@endif</noscript>
                <p id="product-cart-feedback" class="cart-form-feedback" data-cart-feedback role="status" aria-live="polite"></p>
            </form>
            <div class="product-detail-notes"><p>@include('shop.partials.icon', ['name' => 'package']) Presentación y características según la descripción.</p><p>@include('shop.partials.icon', ['name' => 'card']) Pago con tarjeta de prueba, sin cobros bancarios.</p></div><a class="inline-link" href="{{ route('catalog') }}">@include('shop.partials.icon', ['name' => 'back']) Seguir explorando</a>
        </div>
    </section>
    @if($related->isNotEmpty())<section class="related-products"><div class="section-heading"><div><span class="eyebrow">TAMBIÉN EN ESTA CATEGORÍA</span><h2>Un poco más para su día a día</h2></div></div><div class="product-grid">@foreach($related as $product)@include('shop.partials.product-card')@endforeach</div></section>@endif
</div>
@endsection

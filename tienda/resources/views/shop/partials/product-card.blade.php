@php($selectedQuantity = $cartQuantities[$product->id] ?? 0)
<article class="product-card">
    <a class="product-image" href="{{ route('product.show', $product->slug) }}" aria-label="Ver {{ $product->name }}">
        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" width="600" height="600" loading="lazy" decoding="async">
        @if($product->stock < 1)<span class="product-badge badge-soldout">Agotado</span>@endif
    </a>
    <div class="product-body">
        <span class="product-category">{{ $product->category?->name ?? 'Productos' }}</span>
        <h3><a href="{{ route('product.show', $product->slug) }}">{{ $product->name }}</a></h3>
        <p class="product-description">{{ \Illuminate\Support\Str::limit($product->description, 105) }}</p>
        <div class="product-price"><strong>{{ \App\Support\Money::format($product->price_cents) }}</strong><small>USD · {{ $product->taxLabel($storeSettings ?? null) }}</small></div>
        <p class="stock-line {{ $product->stock < 1 ? 'is-empty' : '' }}"><span></span>{{ $product->stock > 0 ? $product->stock.' disponibles' : 'Pronto estará de vuelta' }}</p>
        <form action="{{ route('cart.add', $product) }}" method="post" class="card-add-form" data-cart-add data-product-id="{{ $product->id }}" data-cart-confirmed-quantity="{{ $selectedQuantity }}">
            @csrf
            <input type="hidden" name="quantity_mode" value="total">
            <label class="quantity-label" for="card-quantity-{{ $product->id }}">Cantidad <span class="sr-only">de {{ $product->name }}</span></label>
            <div class="quantity-picker">
                <button class="quantity-step" type="button" data-quantity-step="-1" aria-label="Reducir cantidad de {{ $product->name }}" @disabled($product->stock < 1 || $selectedQuantity === 0)>−</button>
                <input id="card-quantity-{{ $product->id }}" name="quantity" type="number" inputmode="numeric" min="0" max="{{ min(999, max(0, $product->stock)) }}" step="1" value="{{ $selectedQuantity }}" required @disabled($product->stock < 1) aria-describedby="card-feedback-{{ $product->id }}">
                <button class="quantity-step" type="button" data-quantity-step="1" aria-label="Aumentar cantidad de {{ $product->name }}" @disabled($product->stock < 1)>+</button>
            </div>
            <button type="submit" class="button button-primary" @disabled($product->stock < 1 || $selectedQuantity === 0 || $selectedQuantity > min(999, $product->stock))>@include('shop.partials.icon', ['name' => 'cart']) <span data-cart-button-label>{{ $product->stock < 1 ? 'Sin existencias' : ($selectedQuantity > 0 ? 'Actualizar carrito' : 'Agregar al carrito') }}</span><span class="sr-only"> {{ $product->name }}</span></button>
            <noscript>@if($product->stock > 0)<button type="submit" class="button button-secondary">Guardar cantidad en carrito</button><p>Elige al menos una unidad antes de guardar.</p>@endif</noscript>
            <p id="card-feedback-{{ $product->id }}" class="cart-form-feedback" data-cart-feedback role="status" aria-live="polite"></p>
        </form>
    </div>
</article>

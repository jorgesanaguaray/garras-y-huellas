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
        <form action="{{ route('cart.add', $product) }}" method="post" class="card-add-form" data-cart-add data-product-id="{{ $product->id }}">
            @csrf
            <label class="quantity-label" for="card-quantity-{{ $product->id }}">Cantidad <span class="sr-only">de {{ $product->name }}</span></label>
            <div class="quantity-picker">
                <button class="quantity-step" type="button" data-quantity-step="-1" aria-label="Reducir cantidad de {{ $product->name }}" @disabled($product->stock < 1)>−</button>
                <input id="card-quantity-{{ $product->id }}" name="quantity" type="number" inputmode="numeric" min="1" max="{{ min(999, max(1, $product->stock)) }}" step="1" value="1" required @disabled($product->stock < 1) aria-describedby="card-feedback-{{ $product->id }}">
                <button class="quantity-step" type="button" data-quantity-step="1" aria-label="Aumentar cantidad de {{ $product->name }}" @disabled($product->stock < 1)>+</button>
            </div>
            <button type="submit" class="button button-primary" @disabled($product->stock < 1)>@include('shop.partials.icon', ['name' => 'cart']) <span data-cart-button-label>{{ $product->stock > 0 ? 'Agregar al carrito' : 'Sin existencias' }}</span><span class="sr-only"> {{ $product->name }}</span></button>
            <p id="card-feedback-{{ $product->id }}" class="cart-form-feedback" data-cart-feedback role="status" aria-live="polite"></p>
        </form>
    </div>
</article>

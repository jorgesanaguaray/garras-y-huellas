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
        <form action="{{ route('cart.add', $product) }}" method="post" class="card-add-form">@csrf<input type="hidden" name="quantity" value="1"><button class="button button-primary" @disabled($product->stock < 1)>@include('shop.partials.icon', ['name' => 'cart']) {{ $product->stock > 0 ? 'Agregar al carrito' : 'Sin existencias' }}<span class="sr-only"> {{ $product->name }}</span></button></form>
    </div>
</article>

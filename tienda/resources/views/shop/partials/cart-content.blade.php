@if(count($items))
    <a class="back-link" href="{{ route('catalog') }}">@include('shop.partials.icon', ['name' => 'back']) Volver al catálogo</a>
    <div class="page-heading"><span class="eyebrow">UN PASO MÁS CERCA</span><h1>Tu carrito</h1><p>Cambia las cantidades y verás los importes y el IVA actualizados automáticamente.</p><p class="cart-sync-status" data-cart-sync-status role="status" aria-live="polite"></p></div>
    <div class="checkout-layout">
        <section class="cart-items" aria-label="Productos del carrito">
            <div class="cart-table-head"><span>Producto</span><span>Cantidad</span><span>Importe sin IVA</span></div>
            @foreach($items as $item)
                @php($product = $item['product'])
                <article class="cart-item" data-cart-row="{{ $product->id }}">
                    <a class="cart-item-image" href="{{ route('product.show', $product->slug) }}"><img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" width="120" height="120"></a>
                    <div class="cart-item-info"><span class="product-category">{{ $product->category?->name }}</span><h2>{{ $product->name }}</h2><p>{{ \App\Support\Money::format($product->price_cents) }} por unidad · {{ $product->taxLabel($storeSettings) }}</p><span class="stock-line {{ $item['available'] ? '' : 'is-empty' }}">{{ $product->stock }} disponibles</span><p class="availability-warning" data-cart-availability @if($item['available']) hidden @endif>La cantidad elegida ya no está disponible. Redúcela o retira este artículo.</p></div>
                    <div class="cart-item-controls">
                        <form method="post" action="{{ route('cart.update', $product) }}" data-cart-update data-product-id="{{ $product->id }}">
                            @csrf @method('PATCH')
                            <label class="sr-only" for="cart-quantity-{{ $product->id }}">Cantidad de {{ $product->name }}</label>
                            <div class="quantity-picker">
                                <button class="quantity-step" type="button" data-quantity-step="-1" aria-label="Reducir cantidad de {{ $product->name }}" @disabled($product->stock < 1)>−</button>
                                <input id="cart-quantity-{{ $product->id }}" data-cart-quantity type="number" inputmode="numeric" name="quantity" min="1" max="{{ min(999, max(1, $product->stock)) }}" step="1" value="{{ $item['quantity'] }}" required @disabled($product->stock < 1) aria-describedby="cart-error-{{ $product->id }} cart-status-{{ $product->id }}">
                                <button class="quantity-step" type="button" data-quantity-step="1" aria-label="Aumentar cantidad de {{ $product->name }}" @disabled($product->stock < 1)>+</button>
                            </div>
                            <noscript><button class="text-button" @disabled($product->stock < 1)>Actualizar cantidad</button></noscript>
                            <p id="cart-error-{{ $product->id }}" class="cart-field-error" data-cart-field-error role="alert" hidden></p>
                            <p id="cart-status-{{ $product->id }}" class="cart-row-status" data-cart-row-status role="status" aria-live="polite"></p>
                        </form>
                        <form method="post" action="{{ route('cart.remove', $product) }}" data-cart-remove data-product-id="{{ $product->id }}">@csrf @method('DELETE')<button class="text-button danger" aria-label="Eliminar {{ $product->name }}">@include('shop.partials.icon', ['name' => 'trash']) Eliminar</button></form>
                    </div>
                    <strong class="cart-line-price" data-cart-line-price>{{ \App\Support\Money::format($item['line_cents']) }}</strong>
                </article>
            @endforeach
            <p class="cart-help">@include('shop.partials.icon', ['name' => 'check']) Los cambios se guardan automáticamente. Puedes seguir explorando y agregar más productos.</p>
        </section>
        @include('shop.partials.cart-summary', ['showContinue' => true])
    </div>
@else
    <div class="empty-state spacious"><span class="empty-icon">@include('shop.partials.icon', ['name' => 'cart'])</span><span class="eyebrow">UN POCO DE CARIÑO POR ELEGIR</span><h1>Tu carrito está esperando</h1><p>Explora nuestros alimentos y accesorios y agrega sus favoritos.</p><a class="button button-primary" href="{{ route('catalog') }}">Explorar el catálogo @include('shop.partials.icon', ['name' => 'arrow'])</a></div>
@endif

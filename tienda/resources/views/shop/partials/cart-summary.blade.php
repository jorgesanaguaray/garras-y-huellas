<aside class="order-summary" data-cart-summary aria-label="Resumen del pedido">
    <span class="eyebrow">CADA DETALLE CUENTA</span><h2>Resumen del pedido</h2>
    <p class="summary-count">{{ $unitCount }} {{ $unitCount === 1 ? 'unidad seleccionada' : 'unidades seleccionadas' }}</p>
    @if($showItems ?? false)
        <ul class="summary-items">@foreach($items as $item)<li><div><strong>{{ $item['product']->name }}</strong><small>{{ $item['quantity'] }} × {{ \App\Support\Money::format($item['product']->price_cents) }} sin IVA</small></div><span>{{ \App\Support\Money::format($item['line_cents']) }}</span></li>@endforeach</ul>
    @endif
    <dl class="summary-values">
        <div><dt>Subtotal sin IVA</dt><dd>{{ \App\Support\Money::format($subtotalCents) }}</dd></div>
        @if($quote)
            @foreach($quote['tax_breakdown'] as $tax)
                <div><dt>IVA {{ rtrim(rtrim(number_format($tax['rate_bps'] / 100, 2, '.', ''), '0'), '.') }}% <small>sobre {{ \App\Support\Money::format($tax['base_cents']) }}</small></dt><dd>{{ \App\Support\Money::format($tax['tax_cents']) }}</dd></div>
            @endforeach
            <div><dt>Entrega <small data-shipping-label>{{ $quote['shipping_label'] }}</small></dt><dd data-shipping-price>{{ $quote['shipping_cents'] === 0 ? 'Gratis' : \App\Support\Money::format($quote['shipping_cents']) }}</dd></div>
            <div class="summary-total"><dt>Total <small>USD</small></dt><dd data-checkout-total>{{ \App\Support\Money::format($quote['total_cents']) }}</dd></div>
        @else
            <div class="summary-total"><dt>Total</dt><dd>Por confirmar</dd></div>
        @endif
    </dl>
    @if($quote)
        <p class="summary-note">IVA calculado según cada producto. La tarifa de entrega es final.</p>
        <p class="summary-note" data-free-shipping-note @if(!$quote['free_shipping_applied'] && !$quote['free_shipping_remaining_cents']) hidden @endif>
            @if($quote['free_shipping_applied'])Envío gratis aplicado a tu pedido.@elseif($quote['free_shipping_remaining_cents'])Te faltan {{ \App\Support\Money::format($quote['free_shipping_remaining_cents']) }} en productos sin IVA para el envío gratis.@endif
        </p>
        @if($showContinue ?? false)<p class="summary-note">Estimación con {{ mb_strtolower($quote['shipping_label']) }}. Podrás elegir otra entrega al continuar.</p>@endif
    @else
        <p class="availability-warning">{{ $quoteError ?: 'No hay métodos de entrega disponibles en este momento. Consulta con la tienda.' }}</p>
    @endif
    @if($showContinue ?? false)
        @if($canCheckout)<a href="{{ route('checkout') }}" data-cart-checkout class="button button-primary full-width">Continuar con el pedido @include('shop.partials.icon', ['name' => 'arrow'])</a>@else<p class="availability-warning">Revisa la disponibilidad de los artículos y de la entrega antes de continuar.</p>@endif
        <a href="{{ route('catalog') }}" class="summary-back">Seguir explorando el catálogo</a>
    @endif
    <div class="simulation-note">@include('shop.partials.icon', ['name' => 'card'])<div><strong>Pago simulado</strong><p>Usa exclusivamente tarjetas de prueba. No se realizan cobros bancarios.</p></div></div>
</aside>

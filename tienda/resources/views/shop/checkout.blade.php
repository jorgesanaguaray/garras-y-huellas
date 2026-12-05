@extends('layouts.store')
@section('title', 'Confirmar pedido')
@section('content')
<div class="container">
    <a class="back-link" href="{{ route('cart') }}">@include('shop.partials.icon', ['name' => 'back']) Volver al carrito</a>
    <div class="page-heading"><span class="eyebrow">EL ÚLTIMO PASO</span><h1>Un detalle para ellos</h1><p>Elige cómo recibir tu pedido y revisa el importe completo antes de confirmar.</p></div>
    <ol class="checkout-steps" aria-label="Progreso del pedido"><li class="is-complete"><span>✓</span> Carrito</li><li aria-current="step"><span>2</span> Datos y pago</li><li><span>3</span> Confirmación</li></ol>
    <div class="checkout-layout">
        <form method="post" action="{{ route('checkout.store') }}" class="checkout-form" id="checkout-form" autocomplete="on">
            @csrf
            <input type="hidden" name="checkout_key" value="{{ $checkoutKey }}">
            <input type="hidden" name="quote_fingerprint" id="quote-fingerprint" value="{{ $quote['fingerprint'] }}">
            <section class="form-section" aria-labelledby="contact-title">
                <div class="form-section-title"><span>01</span><div><h2 id="contact-title">Tus datos de contacto</h2><p>Tu pedido quedará asociado a esta cuenta.</p></div></div>
                <div class="form-field"><label for="customer-name">Nombre completo</label><input id="customer-name" name="customer_name" autocomplete="name" maxlength="150" required value="{{ old('customer_name', auth()->user()->name) }}"></div>
                <div class="form-row">
                    <div class="form-field"><label for="customer-email">Correo de tu cuenta</label><input id="customer-email" type="email" value="{{ auth()->user()->email }}" readonly autocomplete="email"></div>
                    <div class="form-field"><label for="customer-phone">Teléfono</label><input id="customer-phone" name="customer_phone" type="tel" autocomplete="tel" maxlength="30" required value="{{ old('customer_phone', auth()->user()->phone) }}"></div>
                </div>
            </section>
            <section class="form-section" aria-labelledby="delivery-title">
                <div class="form-section-title"><span>02</span><div><h2 id="delivery-title">¿Cómo quieres recibirlo?</h2><p>La tarifa de entrega se incluye en el total que confirmarás.</p></div></div>
                <div class="form-field">
                    <label for="shipping-method">Método de entrega</label>
                    <select id="shipping-method" name="shipping_method" required aria-controls="delivery-address-fields pickup-instructions">
                        @foreach($shippingOptions as $method => $option)
                            <option value="{{ $method }}" @selected($selectedShippingMethod === $method)>{{ $option['label'] }} · {{ ($quotes[$method]['shipping_cents'] ?? $option['fee_cents']) === 0 ? 'Gratis' : \App\Support\Money::format($quotes[$method]['shipping_cents'] ?? $option['fee_cents']) }}</option>
                        @endforeach
                    </select>
                    <small id="delivery-estimate">{{ $quote['delivery_estimate'] }}</small>
                </div>
                <div class="pickup-instructions" id="pickup-instructions" @if($selectedShippingMethod !== 'pickup') hidden @endif>
                    <strong>Retiro en tienda sin costo</strong>
                    <p>Coordina el retiro con la administración cuando tu pedido esté preparado.</p>
                    @if($storeSettings->address)<p class="preserve-lines">{{ $storeSettings->address }}</p>@endif
                </div>
                <div id="delivery-address-fields" @if($selectedShippingMethod === 'pickup') hidden @endif>
                    <div class="form-row">
                        <div class="form-field"><label for="shipping-province">Provincia</label><input id="shipping-province" name="shipping_province" autocomplete="address-level1" minlength="2" maxlength="120" value="{{ old('shipping_province') }}" data-delivery-required @required($selectedShippingMethod !== 'pickup')></div>
                        <div class="form-field"><label for="shipping-city">Ciudad</label><input id="shipping-city" name="shipping_city" autocomplete="address-level2" minlength="2" maxlength="120" value="{{ old('shipping_city') }}" data-delivery-required @required($selectedShippingMethod !== 'pickup')></div>
                    </div>
                    <div class="form-field"><label for="shipping-address">Dirección de entrega</label><textarea id="shipping-address" name="shipping_address" rows="3" autocomplete="street-address" maxlength="500" minlength="8" data-delivery-required @required($selectedShippingMethod !== 'pickup') placeholder="Calles, número y una referencia para ubicarte">{{ old('shipping_address', auth()->user()->address) }}</textarea></div>
                    <p class="small-note">La entrega local corresponde a la zona de atención de la tienda. Los plazos son estimados y se coordinan con la administración.</p>
                </div>
                <div class="form-field"><label for="delivery-notes">Indicaciones para tu pedido <small>(opcional)</small></label><textarea id="delivery-notes" name="delivery_notes" rows="2" maxlength="1000" placeholder="Por ejemplo: una referencia de entrega o una indicación para el retiro">{{ old('delivery_notes') }}</textarea></div>
                <noscript><p class="notice notice-neutral">Para actualizar el método de entrega y su importe en esta pantalla necesitas JavaScript. El servidor volverá a comprobar todos los importes antes de registrar la compra.</p></noscript>
            </section>
            <section class="form-section" aria-labelledby="payment-title">
                <div class="form-section-title"><span>03</span><div><h2 id="payment-title">Tarjeta de prueba</h2><p>Esta tienda utiliza pagos simulados.</p></div></div>
                <div class="test-card-guide"><span class="test-card-icon">@include('shop.partials.icon', ['name' => 'card'])</span><div><strong>Prueba una compra sin realizar un cobro</strong><p>Aprobada: <code>4242 4242 4242 4242</code><br>Rechazada: <code>4000 0000 0000 0002</code></p><small>Usa un vencimiento futuro y un código de tres dígitos, por ejemplo 123.</small></div></div>
                <div class="form-field"><label for="card-number">Número de tarjeta de prueba</label><input id="card-number" name="card_number" type="text" inputmode="numeric" autocomplete="off" maxlength="23" required placeholder="4242 4242 4242 4242"><small>Introduce únicamente uno de los números de prueba indicados.</small></div>
                <div class="form-row card-expiry-row">
                    <div class="form-field"><label for="card-month">Mes</label><select id="card-month" name="card_expiry_month" required><option value="">MM</option>@for($month = 1; $month <= 12; $month++)<option value="{{ $month }}" @selected((int) old('card_expiry_month') === $month)>{{ str_pad($month, 2, '0', STR_PAD_LEFT) }}</option>@endfor</select></div>
                    <div class="form-field"><label for="card-year">Año</label><select id="card-year" name="card_expiry_year" required><option value="">AAAA</option>@for($year = now()->year; $year <= now()->year + 15; $year++)<option value="{{ $year }}" @selected((int) old('card_expiry_year') === $year)>{{ $year }}</option>@endfor</select></div>
                    <div class="form-field"><label for="card-cvv">Código de prueba</label><input id="card-cvv" name="card_cvv" type="text" inputmode="numeric" autocomplete="off" pattern="[0-9]{3}" maxlength="3" required placeholder="123"></div>
                </div>
                <label class="checkbox-label"><input type="checkbox" name="accept_simulation" value="1" required @checked(old('accept_simulation'))><span>Confirmo que uso una tarjeta de prueba y que este pago es simulado.</span></label>
                <button class="button button-primary full-width checkout-submit">Confirmar pedido con pago simulado · <span data-checkout-total>{{ \App\Support\Money::format($quote['total_cents']) }}</span> @include('shop.partials.icon', ['name' => 'arrow'])</button>
                <p class="checkout-caption">El importe incluye los productos, su IVA y la entrega seleccionada. No se realizan cobros bancarios.</p>
            </section>
        </form>
        @include('shop.partials.cart-summary', ['showItems' => true])
    </div>
</div>
@endsection
@push('scripts')
<script id="checkout-quotes" type="application/json">{!! json_encode($quotes, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<script src="{{ asset('js/checkout.js') }}" defer></script>
@endpush

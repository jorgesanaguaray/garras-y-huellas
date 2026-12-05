@extends('layouts.store')
@section('title', 'Pedido '.$order->number)
@section('content')
<div class="container">
    <a class="back-link" href="{{ route('orders') }}">@include('shop.partials.icon', ['name' => 'back']) Todos mis pedidos</a>
    <div class="print-only print-store-heading"><strong>{{ $storeSettings->name }}</strong><p>Constancia de pedido · Pago simulado</p></div>
    <div class="page-heading heading-with-action">
        <div><span class="eyebrow">CADA DETALLE, EN SU LUGAR</span><h1>Tu pedido {{ $order->number }}</h1><p>Registrado el {{ $order->created_at->format('d/m/Y · H:i') }}.</p></div>
        <div class="order-heading-actions"><span class="status-badge status-{{ $order->status }}">{{ $order->status_label }}</span><a href="{{ route('orders.invoice', $order) }}" class="button button-primary print-order" download>Descargar factura PDF</a><button type="button" class="button button-secondary print-order" data-print-order>Imprimir constancia</button></div>
    </div>
    @php($steps = ['confirmed' => 'Confirmado', 'preparing' => 'En preparación', 'shipped' => 'Enviado', 'delivered' => 'Entregado'])
    @if($order->status !== 'cancelled')
        <ol class="order-progress" aria-label="Estado del pedido">@foreach($steps as $status => $label)<li @if($order->status === $status) aria-current="step" @endif class="{{ array_search($status, array_keys($steps)) <= array_search($order->status, array_keys($steps)) ? 'is-reached' : '' }}"><span>{{ $loop->iteration }}</span>{{ $label }}</li>@endforeach</ol>
    @else
        <div class="notice notice-neutral">Este pedido está cancelado. Su detalle se conserva en tu historial.</div>
    @endif
    <div class="order-detail-layout">
        <section class="order-receipt" aria-labelledby="order-detail-title">
            <div class="receipt-heading"><div><span class="eyebrow">DETALLE GUARDADO</span><h2 id="order-detail-title">Los favoritos que elegiste</h2></div>@include('shop.partials.icon', ['name' => 'package'])</div>
            <div class="table-scroll">
                <table class="receipt-table">
                    <caption class="sr-only">Detalle del pedido {{ $order->number }}</caption>
                    <thead><tr><th>Producto</th><th>Cantidad</th><th>{{ $order->pricing_version >= 2 ? 'Precio sin IVA' : 'Precio unitario' }}</th>@if($order->pricing_version >= 2)<th>IVA</th>@endif<th>Importe</th></tr></thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr>
                                <td><strong>{{ $item->product_name }}</strong><small>{{ $item->sku }}</small></td>
                                <td>{{ $item->quantity }}</td><td>{{ \App\Support\Money::format($item->unit_price_cents) }}</td>
                                @if($order->pricing_version >= 2)<td>{{ rtrim(rtrim(number_format($item->tax_rate_bps / 100, 2, '.', ''), '0'), '.') }}%<small>{{ \App\Support\Money::format($item->tax_cents) }}</small></td>@endif
                                <td>{{ \App\Support\Money::format($order->pricing_version >= 2 ? $item->line_total_with_tax_cents : $item->line_total_cents) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <dl class="summary-values receipt-totals">
                <div><dt>{{ $order->pricing_version >= 2 ? 'Subtotal sin IVA' : 'Subtotal registrado' }}</dt><dd>{{ \App\Support\Money::format($order->subtotal_cents) }}</dd></div>
                @if($order->pricing_version >= 2)
                    @foreach($order->tax_breakdown ?? [] as $tax)
                        <div><dt>IVA {{ rtrim(rtrim(number_format($tax['rate_bps'] / 100, 2, '.', ''), '0'), '.') }}% <small>sobre {{ \App\Support\Money::format($tax['base_cents']) }}</small></dt><dd>{{ \App\Support\Money::format($tax['tax_cents']) }}</dd></div>
                    @endforeach
                    <div><dt>{{ $order->shipping_label }} <small>Tarifa final de entrega</small></dt><dd>{{ $order->shipping_cents === 0 ? 'Gratis' : \App\Support\Money::format($order->shipping_cents) }}</dd></div>
                @else
                    <div><dt>Entrega registrada</dt><dd>{{ \App\Support\Money::format($order->shipping_cents) }}</dd></div>
                @endif
                <div class="summary-total"><dt>Total <small>USD</small></dt><dd>{{ \App\Support\Money::format($order->total_cents) }}</dd></div>
            </dl>
            @if($order->pricing_version < 2)<p class="summary-note">Pedido anterior: el IVA no se desglosó al registrarlo. Se conservan sus importes originales.</p>@endif
            <div class="receipt-contact">
                <div><h3>Contacto</h3><p>{{ $order->customer_name }}<br>{{ $order->customer_email }}<br>{{ $order->customer_phone }}</p></div>
                <div>
                    <h3>{{ $order->shipping_method === 'pickup' ? 'Retiro en tienda' : 'Dirección de entrega' }}</h3>
                    <p class="preserve-lines">{{ $order->shipping_address }}</p>
                    @if($order->shipping_city || $order->shipping_province)<p>{{ $order->shipping_city }} · {{ $order->shipping_province }}</p>@endif
                    @if($order->delivery_estimate)<p class="small-note">Plazo estimado: {{ $order->delivery_estimate }}.</p>@endif
                </div>
            </div>
            @if($order->delivery_notes)<div class="receipt-delivery-notes"><h3>Indicaciones del pedido</h3><p class="preserve-lines">{{ $order->delivery_notes }}</p></div>@endif
            <p class="receipt-legal-note">Constancia de pedido con pago simulado. Este documento no es una factura fiscal y no acredita un cobro bancario.</p>
        </section>
        <aside class="order-side">
            <section class="side-card"><span class="side-card-icon">@include('shop.partials.icon', ['name' => 'card'])</span><h2>Pago simulado</h2><p>Tarjeta de prueba terminada en <strong>{{ $order->payment_last_four ?: '—' }}</strong>.</p><span class="status-badge status-approved">Aprobado en modo de prueba</span><p class="muted">No se realizó ningún cobro bancario.</p></section>
            <section class="side-card"><h2>Tu documento, siempre a mano</h2><p>Descarga la factura de demostración en PDF o imprime la constancia desde los botones del pedido.</p>
                @if($order->pricing_version >= 2)<p>El importe, IVA y entrega de este pedido quedan guardados tal como los confirmaste.</p>@else<p>Este pedido conserva sus importes originales y su estado para que puedas consultarlos.</p>@endif
                @if(!config('shop.mail_enabled', false))<p class="small-note">El envío de correos está desactivado temporalmente. Consulta aquí las novedades de tu pedido.</p>@endif
                <a href="{{ route('orders') }}" class="inline-link">Ver mis pedidos @include('shop.partials.icon', ['name' => 'arrow'])</a>
            </section>
            @if($order->status === 'confirmed')<section class="side-card cancellation-card"><h2>¿Cambiaste de opinión?</h2><p>Puedes cancelar mientras el pedido siga confirmado y aún no entre en preparación.</p><form action="{{ route('orders.cancel', $order) }}" method="post">@csrf<label class="checkbox-label"><input type="checkbox" name="confirm_cancel" value="1" required><span>Deseo cancelar este pedido.</span></label><button class="button button-danger full-width">Cancelar pedido</button></form></section>@endif
        </aside>
    </div>
</div>
@endsection
@push('scripts')
<script src="{{ asset('js/checkout.js') }}" defer></script>
@endpush

@extends('layouts.store')
@section('title', 'Mis pedidos')
@section('content')
<div class="container">
    <div class="page-heading heading-with-action"><div><span class="eyebrow">UN REGISTRO DE CADA CUIDADO</span><h1>Mis pedidos</h1><p>Consulta tus compras, revisa su estado y encuentra cada detalle.</p></div><a href="{{ route('catalog') }}" class="button button-secondary">Seguir comprando @include('shop.partials.icon', ['name' => 'arrow'])</a></div>
    @if($orders->isNotEmpty())<div class="orders-list">@foreach($orders as $order)
        <article class="order-list-card"><div class="order-list-icon">@include('shop.partials.icon', ['name' => 'package'])</div><div class="order-list-title"><span class="eyebrow">PEDIDO</span><h2><a href="{{ route('orders.show', $order) }}">{{ $order->number }}</a></h2><p>{{ $order->created_at->format('d/m/Y · H:i') }} · {{ $order->items_count }} {{ $order->items_count === 1 ? 'artículo' : 'artículos' }}</p></div><span class="status-badge status-{{ $order->status }}">{{ $order->status_label }}</span><div class="order-list-total"><strong>{{ \App\Support\Money::format($order->total_cents) }}</strong><small>USD · Pago simulado</small></div><a href="{{ route('orders.show', $order) }}" class="button button-secondary">Ver pedido<span class="sr-only"> {{ $order->number }}</span>@include('shop.partials.icon', ['name' => 'arrow'])</a></article>
    @endforeach</div><div class="pagination">{{ $orders->links('shop.partials.pagination') }}</div>
    @else<div class="empty-state spacious"><span class="empty-icon">@include('shop.partials.icon', ['name' => 'package'])</span><h2>Aquí comenzará su próxima historia</h2><p>Todavía no tienes pedidos. Explora el catálogo y encuentra sus favoritos.</p><a href="{{ route('catalog') }}" class="button button-primary">Descubrir productos</a></div>@endif
</div>
@endsection

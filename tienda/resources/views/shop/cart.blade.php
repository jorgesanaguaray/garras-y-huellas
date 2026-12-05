@extends('layouts.store')
@section('title', 'Tu carrito')
@section('content')
<div class="container" data-cart-content>
    @include('shop.partials.cart-content')
</div>
@endsection

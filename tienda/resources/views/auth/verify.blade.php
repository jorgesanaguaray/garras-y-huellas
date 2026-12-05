@extends('layouts.store')
@section('title', 'Verifica tu correo')
@push('head')<link rel="stylesheet" href="{{ asset('css/auth.css') }}">@endpush
@section('content')<section class="auth-single auth-panel"><span class="auth-eyebrow">TU CUENTA</span><h1>Verifica tu correo</h1>
@if(config('shop.mail_enabled'))<p>Abre el enlace enviado a {{ auth()->user()->email }} para confirmar tu dirección.</p><form method="post" action="{{ route('verification.send') }}">@csrf<button class="auth-button">Reenviar enlace</button></form>@else<p>El envío de correos está desactivado temporalmente. Tu dirección sigue pendiente de verificación.</p>@unless(config('shop.require_email_verification'))<a class="auth-link" href="{{ route('catalog') }}">Continuar a la tienda</a>@endunless @endif
<form method="post" action="{{ route('logout') }}">@csrf<button class="auth-link" type="submit">Cerrar sesión</button></form></section>@endsection

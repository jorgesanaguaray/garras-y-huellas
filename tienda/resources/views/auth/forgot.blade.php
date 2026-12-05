@extends('layouts.store')
@section('title', 'Recupera tu acceso')
@push('head')<link rel="stylesheet" href="{{ asset('css/auth.css') }}">@endpush
@section('content')
<section class="auth-single auth-panel"><span class="auth-eyebrow">VOLVAMOS A TU CUENTA</span><h1>Recupera tu acceso</h1>
@if(config('shop.mail_enabled'))<p>Escribe tu correo y te enviaremos un enlace para elegir una nueva contraseña.</p>
<form method="post" action="{{ route('password.email') }}">@csrf<label for="email">Correo electrónico</label><input type="email" name="email" id="email" value="{{ old('email') }}" required autocomplete="email"><button class="auth-button">Enviar instrucciones</button></form>
@else<p>El envío de correos está desactivado temporalmente. Comunícate con el administrador de la tienda para restablecer tu contraseña.</p>@endif
<a class="auth-link" href="{{ route('login') }}">Volver al inicio de sesión</a></section>
@endsection

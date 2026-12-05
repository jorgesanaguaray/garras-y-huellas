@extends('layouts.store')
@section('title', 'Ingresa a tu cuenta')
@push('head')<link rel="stylesheet" href="{{ asset('css/auth.css') }}">@endpush
@section('content')
<section class="auth-layout"><div class="auth-intro"><span class="auth-eyebrow">BIENVENIDO A GARRAS Y HUELLAS</span><h1>Todo para sus mejores momentos.</h1><p>Alimentos, accesorios y pequeños cuidados. Ingresa para explorar la tienda y consultar tus pedidos.</p><img src="{{ asset('assets/productos/correa-paseo.webp') }}" alt="Perro disfrutando de un paseo" width="420" height="420"></div>
<div class="auth-panel"><span class="auth-eyebrow">TU ESPACIO EN LA TIENDA</span><h2>Inicia sesión</h2><p>Nos alegra verte de nuevo.</p>
<form action="{{ route('login.store') }}" method="post">@csrf
<label for="email">Correo electrónico</label><input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="254" autocomplete="username" autofocus>
<label for="password">Contraseña</label><input id="password" name="password" type="password" required maxlength="72" autocomplete="current-password">
<label class="auth-check"><input name="remember" type="checkbox" value="1"> Mantener mi sesión iniciada</label>
<button type="submit" class="auth-button">Ingresar a la tienda</button>
</form><a class="auth-link" href="{{ route('password.request') }}">Olvidé mi contraseña</a><p class="auth-switch">¿Es tu primera visita? <a href="{{ route('register') }}">Crea tu cuenta</a></p>
<p class="auth-note">Las compras utilizan tarjetas de prueba y pagos simulados.</p></div></section>
@endsection

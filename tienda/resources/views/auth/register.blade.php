@extends('layouts.store')
@section('title', 'Crea tu cuenta')
@push('head')<link rel="stylesheet" href="{{ asset('css/auth.css') }}">@endpush
@section('content')
<section class="auth-layout"><div class="auth-intro"><span class="auth-eyebrow">UN CUIDADO QUE ACOMPAÑA</span><h1>Sus favoritos, en un solo lugar.</h1><p>Crea tu cuenta para preparar tu carrito, guardar tus pedidos y seguir cada compra.</p><img src="{{ asset('assets/productos/comedero-acero.webp') }}" alt="Perro junto a su comedero" width="420" height="420"></div>
<div class="auth-panel"><span class="auth-eyebrow">ÚNETE A GARRAS Y HUELLAS</span><h2>Crea tu cuenta</h2><p>Solo necesitamos unos datos para empezar.</p>
<form action="{{ route('register.store') }}" method="post">@csrf
<label for="name">Nombre completo</label><input id="name" name="name" value="{{ old('name') }}" required minlength="2" maxlength="120" autocomplete="name">
<label for="email">Correo electrónico</label><input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="254" autocomplete="email">
<label for="password">Contraseña</label><input id="password" name="password" type="password" required minlength="10" maxlength="72" autocomplete="new-password" aria-describedby="password-help"><small id="password-help">Al menos 10 caracteres, con letras y números.</small>
<label for="password_confirmation">Repite la contraseña</label><input id="password_confirmation" name="password_confirmation" type="password" required minlength="10" maxlength="72" autocomplete="new-password">
<label class="auth-check"><input name="accept_terms" type="checkbox" value="1" required {{ old('accept_terms') ? 'checked' : '' }}> Entiendo que los pagos son simulados y usaré únicamente tarjetas de prueba.</label>
<button type="submit" class="auth-button">Crear mi cuenta</button></form>
<p class="auth-switch">¿Ya tienes cuenta? <a href="{{ route('login') }}">Inicia sesión</a></p>
@unless(config('shop.mail_enabled'))<p class="auth-note">El envío de correos está desactivado temporalmente. Podrás ingresar después de registrarte.</p>@endunless
</div></section>
@endsection

<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\StorefrontController;

Route::redirect('/', '/catalogo');
Route::redirect('/index.php', '/catalogo');
Route::get('/archivos/{path}', \App\Http\Controllers\MediaController::class)->where('path', '.*')->middleware('signed')->name('media.show');
Route::middleware('guest')->group(function (): void {
    Route::get('/ingresar', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/ingresar', [AuthController::class, 'login'])->middleware('throttle:8,1')->name('login.store');
    Route::get('/registro', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/registro', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
    Route::get('/recuperar-contrasena', [AuthController::class, 'forgotForm'])->name('password.request');
    Route::post('/recuperar-contrasena', [AuthController::class, 'forgot'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/restablecer-contrasena/{token}', [AuthController::class, 'resetForm'])->name('password.reset');
    Route::post('/restablecer-contrasena', [AuthController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});
Route::middleware('auth')->group(function (): void {
    Route::post('/salir', [AuthController::class, 'logout'])->name('logout');
    Route::get('/verificar-correo', [AuthController::class, 'verificationNotice'])->name('verification.notice');
    Route::get('/verificar-correo/{id}/{hash}', [AuthController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/verificar-correo/reenviar', [AuthController::class, 'resend'])->middleware('throttle:3,1')->name('verification.send');
});
Route::middleware(['auth', 'shop.active'])->group(function (): void {
    Route::get('/catalogo', [StorefrontController::class, 'catalog'])->name('catalog');
    Route::get('/producto/{product:slug}', [StorefrontController::class, 'product'])->name('product.show');
    Route::get('/nosotros', [StorefrontController::class, 'about'])->name('about');
    Route::get('/carrito', [StorefrontController::class, 'cart'])->block(60, 10)->name('cart');
    Route::get('/carrito/estado', [StorefrontController::class, 'cartState'])->block(60, 10)->name('cart.state');
    Route::post('/carrito/agregar/{product}', [StorefrontController::class, 'add'])->middleware('throttle:60,1')->block(60, 10)->name('cart.add');
    Route::patch('/carrito/{product}', [StorefrontController::class, 'update'])->block(60, 10)->name('cart.update');
    Route::delete('/carrito/{product}', [StorefrontController::class, 'remove'])->block(60, 10)->name('cart.remove');
    Route::get('/comprar', [StorefrontController::class, 'checkout'])->block(60, 10)->name('checkout');
    Route::post('/comprar', [StorefrontController::class, 'placeOrder'])->middleware('throttle:10,1')->block(60, 10)->name('checkout.store');
    Route::get('/mis-pedidos', [StorefrontController::class, 'orders'])->name('orders');
    Route::get('/mis-pedidos/{order}/factura.pdf', \App\Http\Controllers\InvoiceController::class)->middleware('throttle:30,1')->name('orders.invoice');
    Route::get('/mis-pedidos/{order}', [StorefrontController::class, 'order'])->name('orders.show');
    Route::post('/mis-pedidos/{order}/cancelar', [StorefrontController::class, 'cancel'])->middleware('throttle:10,1')->name('orders.cancel');
    Route::get('/mi-cuenta', [StorefrontController::class, 'profile'])->name('profile');
    Route::patch('/mi-cuenta', [StorefrontController::class, 'updateProfile'])->middleware('throttle:10,1')->name('profile.update');
});

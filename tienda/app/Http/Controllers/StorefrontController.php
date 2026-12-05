<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\Catalog;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Rules\PasswordByteLength;
use App\Services\CheckoutService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function catalog(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'catalogo' => ['nullable', 'integer', 'min:1'],
            'categoria' => ['nullable', 'integer', 'min:1'],
            'orden' => ['nullable', 'in:recientes,nombre,precio_asc,precio_desc'],
        ]);
        $products = $this->availableProducts()->with('category.catalog');
        if ($q = trim($filters['q'] ?? '')) {
            $products->where(function ($query) use ($q) {
                $query->where('name', 'like', '%'.$q.'%')->orWhere('description', 'like', '%'.$q.'%')->orWhere('sku', 'like', '%'.$q.'%');
            });
        }
        if ($category = $filters['categoria'] ?? null) {
            $products->where('category_id', $category);
        }
        if ($catalog = $filters['catalogo'] ?? null) {
            $products->whereHas('category', fn ($query) => $query->where('catalog_id', $catalog));
        }
        match ($filters['orden'] ?? 'recientes') {
            'nombre' => $products->orderBy('name'),
            'precio_asc' => $products->orderBy('price_cents')->orderBy('id'),
            'precio_desc' => $products->orderByDesc('price_cents')->orderBy('id'),
            default => $products->orderBy('id'),
        };
        return view('shop.catalog', [
            'products' => $products->paginate(12)->withQueryString(),
            'catalogs' => Catalog::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'categories' => Category::query()->where('is_active', true)
                ->where(fn ($query) => $query->whereNull('catalog_id')->orWhereHas('catalog', fn ($catalog) => $catalog->where('is_active', true)))
                ->when($catalog, fn ($query) => $query->where('catalog_id', $catalog))->orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function product(Product $product): View
    {
        abort_unless($this->availableProducts()->whereKey($product->id)->exists(), 404);
        $product->load('category.catalog');
        $related = $this->availableProducts()->where('category_id', $product->category_id)->whereKeyNot($product->id)->limit(4)->get();
        return view('shop.product', compact('product', 'related'));
    }

    public function about(): View
    {
        return view('shop.about', ['store' => StoreSetting::current()]);
    }

    public function cart(Request $request): View
    {
        return view('shop.cart', $this->cartData($request));
    }

    public function add(Request $request, Product $product): RedirectResponse
    {
        abort_unless($this->availableProducts()->whereKey($product->id)->exists(), 404);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:999']]);
        $cart = $this->quantities($request);
        $quantity = ($cart[$product->id] ?? 0) + $data['quantity'];
        if ($quantity > min(999, $product->stock)) {
            throw ValidationException::withMessages(['quantity' => 'La cantidad supera las '.$product->stock.' unidades disponibles de '.$product->name.'.']);
        }
        $cart[$product->id] = $quantity;
        $this->saveQuantities($request, $cart);
        return redirect()->route('cart')->with('status', 'Producto agregado a tu carrito.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $cart = $this->quantities($request);
        abort_unless(isset($cart[$product->id]), 404);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:999']]);
        if (! $this->availableProducts()->whereKey($product->id)->exists() || $data['quantity'] > $product->stock) {
            throw ValidationException::withMessages(['quantity' => 'No podemos actualizar esa cantidad. Hay '.$product->stock.' unidades disponibles; también puedes retirar el artículo.']);
        }
        $cart[$product->id] = $data['quantity'];
        $this->saveQuantities($request, $cart);
        return redirect()->route('cart')->with('status', 'Cantidad actualizada. El total de tu carrito se ha recalculado.');
    }

    public function remove(Request $request, Product $product): RedirectResponse
    {
        $cart = $this->quantities($request);
        unset($cart[$product->id]);
        $this->saveQuantities($request, $cart);
        return redirect()->route('cart')->with('status', 'Retiramos el artículo de tu carrito.');
    }

    public function checkout(Request $request): View|RedirectResponse
    {
        $cart = $this->cartData($request);
        if (! $cart['items']) {
            return redirect()->route('cart')->with('status', 'Agrega algún producto antes de continuar.');
        }
        if (! $cart['canCheckout']) {
            return redirect()->route('cart')->withErrors(['cart' => 'Revisa los artículos sin disponibilidad antes de continuar.']);
        }
        $sessionKey = $this->checkoutSessionKey($request);
        $checkoutKey = $request->session()->get($sessionKey);
        if (! $checkoutKey) {
            $checkoutKey = bin2hex(random_bytes(32));
            $request->session()->put($sessionKey, $checkoutKey);
        }
        return view('shop.checkout', $cart + compact('checkoutKey'));
    }

    public function placeOrder(Request $request, CheckoutService $service): RedirectResponse
    {
        $key = (string) $request->input('checkout_key', '');
        if (preg_match('/^[a-f0-9]{64}$/', $key)) {
            $existing = Order::query()->where('checkout_key', $key)->where('user_id', $request->user()->id)->first();
            if ($existing) {
                return redirect()->route('orders.show', $existing)->with('status', 'Este pedido ya estaba registrado. No se realizó una segunda compra.');
            }
        }
        if (! $key || ! hash_equals((string) $request->session()->get($this->checkoutSessionKey($request), ''), $key)) {
            return redirect()->route('cart')->withErrors(['cart' => 'Vuelve a revisar el carrito para preparar una nueva confirmación.']);
        }
        $validator = Validator::make($request->all(), [
            'customer_name' => ['required', 'string', 'min:2', 'max:150'],
            'customer_phone' => ['required', 'string', 'max:30', 'regex:/^[+0-9 ()-]{7,30}$/'],
            'shipping_address' => ['required', 'string', 'min:8', 'max:500'],
            'card_number' => ['required', 'string', 'max:30'],
            'card_expiry_month' => ['required', 'integer', 'between:1,12'],
            'card_expiry_year' => ['required', 'integer', 'between:2026,2100'],
            'card_cvv' => ['required', 'digits:3'],
            'accept_simulation' => ['accepted'],
        ], [
            'accept_simulation.accepted' => 'Confirma que estás utilizando una tarjeta de prueba.',
            'customer_phone.regex' => 'Introduce un teléfono de contacto válido.',
            'card_cvv.digits' => 'El código de la tarjeta de prueba debe tener tres dígitos.',
        ]);
        $safeInput = $request->except(['card_number', 'card_cvv', '_token', 'password', 'password_confirmation']);
        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput($safeInput);
        }
        $data = $validator->validated();
        try {
            $order = $service->checkout($request->user(), $this->quantities($request), [
                'name' => $data['customer_name'],
                'email' => $request->user()->email,
                'phone' => $data['customer_phone'],
                'address' => $data['shipping_address'],
            ], [
                'number' => $data['card_number'],
                'expiry_month' => (int) $data['card_expiry_month'],
                'expiry_year' => (int) $data['card_expiry_year'],
                'cvv' => $data['card_cvv'],
            ], $key);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors())->withInput($safeInput);
        }
        $request->session()->forget([$this->cartSessionKey($request), $this->checkoutSessionKey($request)]);
        return redirect()->route('orders.show', $order)->with('status', 'Tu pedido quedó registrado. El pago fue aprobado en modo de prueba.');
    }

    public function orders(Request $request): View
    {
        return view('shop.orders', ['orders' => Order::query()->where('user_id', $request->user()->id)->withCount('items')->latest()->paginate(10)]);
    }

    public function order(Request $request, Order $order): View
    {
        $this->ownsOrder($request, $order);
        return view('shop.order', ['order' => $order->load('items')]);
    }

    public function cancel(Request $request, Order $order, OrderService $service): RedirectResponse
    {
        $this->ownsOrder($request, $order);
        abort_unless($order->status === 'confirmed', 422, 'Este pedido ya no admite cancelación desde tu cuenta.');
        $service->transition($order, 'cancelled', $request->user());
        return redirect()->route('orders.show', $order)->with('status', 'Pedido cancelado. Las unidades regresaron al inventario.');
    }

    public function profile(Request $request): View
    {
        return view('shop.profile', ['user' => $request->user()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[+0-9 ()-]{7,30}$/'],
            'address' => ['nullable', 'string', 'max:500'],
            'current_password' => ['nullable', 'required_with:password', 'string'],
            'password' => ['nullable', 'confirmed', 'max:72', new PasswordByteLength, Password::min(10)->letters()->numbers()],
        ]);
        $user = $request->user();
        if (! empty($data['password'])) {
            if (! Hash::check((string) ($data['current_password'] ?? ''), $user->password)) {
                throw ValidationException::withMessages(['current_password' => 'La contraseña actual no coincide.']);
            }
            $user->password = $data['password'];
            $user->remember_token = \Illuminate\Support\Str::random(60);
            \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        }
        $user->fill(collect($data)->only(['name', 'phone', 'address'])->all())->save();
        AuditEvent::create(['user_id' => $user->id, 'event' => 'profile.updated', 'subject_type' => $user::class, 'subject_id' => $user->id, 'description' => 'El cliente actualizó los datos de su cuenta.', 'metadata' => []]);
        return redirect()->route('profile')->with('status', 'Guardamos los datos de tu cuenta.');
    }

    private function availableProducts()
    {
        return Product::query()->where('is_active', true)->whereHas('category', fn ($category) => $category->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('catalog_id')->orWhereHas('catalog', fn ($catalog) => $catalog->where('is_active', true))));
    }

    private function cartSessionKey(Request $request): string
    {
        return 'shop.cart.'.$request->user()->id;
    }

    private function checkoutSessionKey(Request $request): string
    {
        return 'shop.checkout.'.$request->user()->id;
    }

    private function quantities(Request $request): array
    {
        $cart = $request->session()->get($this->cartSessionKey($request), []);
        return is_array($cart) ? array_filter($cart, fn ($quantity, $id) => is_numeric($id) && is_int($quantity) && $quantity > 0 && $quantity <= 999, ARRAY_FILTER_USE_BOTH) : [];
    }

    private function saveQuantities(Request $request, array $cart): void
    {
        $request->session()->put($this->cartSessionKey($request), $cart);
        $request->session()->forget($this->checkoutSessionKey($request));
    }

    private function cartData(Request $request): array
    {
        $quantities = $this->quantities($request);
        $products = Product::query()->with('category.catalog')->whereIn('id', array_keys($quantities))->get()->keyBy('id');
        $availableIds = $this->availableProducts()->whereIn('id', array_keys($quantities))->pluck('id')->all();
        $items = [];
        $subtotalCents = 0;
        $unitCount = 0;
        $canCheckout = true;
        foreach ($quantities as $id => $quantity) {
            if (! $product = $products->get($id)) {
                unset($quantities[$id]);
                continue;
            }
            $available = in_array($product->id, $availableIds) && $product->stock >= $quantity;
            $items[] = ['product' => $product, 'quantity' => $quantity, 'line_cents' => $product->price_cents * $quantity, 'available' => $available];
            $subtotalCents += $product->price_cents * $quantity;
            $unitCount += $quantity;
            $canCheckout = $canCheckout && $available;
        }
        $request->session()->put($this->cartSessionKey($request), $quantities);
        return compact('items', 'subtotalCents', 'unitCount', 'canCheckout');
    }

    private function ownsOrder(Request $request, Order $order): void
    {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 404);
    }
}

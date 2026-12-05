<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Rules\PasswordByteLength;
use App\Services\CheckoutService;
use App\Services\OrderService;
use App\Services\PricingService;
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
            'categoria' => ['nullable', 'integer', 'min:1'],
            'orden' => ['nullable', 'in:recientes,nombre,precio_asc,precio_desc'],
        ]);
        $products = $this->availableProducts()->with('category');
        if ($q = trim($filters['q'] ?? '')) {
            $products->where(function ($query) use ($q) {
                $query->where('name', 'like', '%'.$q.'%')->orWhere('description', 'like', '%'.$q.'%')->orWhere('sku', 'like', '%'.$q.'%');
            });
        }
        if ($category = $filters['categoria'] ?? null) {
            $products->where('category_id', $category);
        }
        match ($filters['orden'] ?? 'recientes') {
            'nombre' => $products->orderBy('name'),
            'precio_asc' => $products->orderBy('price_cents')->orderBy('id'),
            'precio_desc' => $products->orderByDesc('price_cents')->orderBy('id'),
            default => $products->orderBy('id'),
        };
        return view('shop.catalog', [
            'products' => $products->paginate(12)->appends($filters),
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'filters' => $filters,
            'storeSettings' => StoreSetting::current(),
        ]);
    }

    public function product(Product $product): View
    {
        abort_unless($this->availableProducts()->whereKey($product->id)->exists(), 404);
        $product->load('category');
        $related = $this->availableProducts()->where('category_id', $product->category_id)->whereKeyNot($product->id)->limit(4)->get();
        return view('shop.product', compact('product', 'related') + ['storeSettings' => StoreSetting::current()]);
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
            return redirect()->route('cart')->withErrors(['cart' => $cart['quote'] === null
                ? ($cart['quoteError'] ?: 'No hay métodos de entrega disponibles. Consulta con la tienda.')
                : 'Revisa los artículos sin disponibilidad antes de continuar.']);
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
            'shipping_method' => ['required', 'string', 'in:pickup,local,national'],
            'shipping_address' => ['exclude_if:shipping_method,pickup', 'nullable', 'required_unless:shipping_method,pickup', 'string', 'min:8', 'max:500'],
            'shipping_city' => ['exclude_if:shipping_method,pickup', 'nullable', 'required_unless:shipping_method,pickup', 'string', 'min:2', 'max:120'],
            'shipping_province' => ['exclude_if:shipping_method,pickup', 'nullable', 'required_unless:shipping_method,pickup', 'string', 'min:2', 'max:120'],
            'delivery_notes' => ['nullable', 'string', 'max:1000'],
            'quote_fingerprint' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D'],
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
        $safeInput = array_filter($request->except(['card_number', 'card_cvv', '_token', 'password', 'password_confirmation']),
            fn ($value): bool => is_scalar($value) || $value === null);
        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput($safeInput);
        }
        $data = $validator->validated();
        try {
            $order = $service->checkout($request->user(), $this->quantities($request), [
                'name' => $data['customer_name'],
                'email' => $request->user()->email,
                'phone' => $data['customer_phone'],
                'address' => $data['shipping_method'] === 'pickup' ? 'Retiro en tienda' : $data['shipping_address'],
            ], [
                'number' => $data['card_number'],
                'expiry_month' => (int) $data['card_expiry_month'],
                'expiry_year' => (int) $data['card_expiry_year'],
                'cvv' => $data['card_cvv'],
            ], $key, [
                'shipping_method' => $data['shipping_method'],
                'shipping_city' => $data['shipping_city'] ?? null,
                'shipping_province' => $data['shipping_province'] ?? null,
                'delivery_notes' => $data['delivery_notes'] ?? null,
                'quote_fingerprint' => $data['quote_fingerprint'],
            ]);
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
        return view('shop.order', ['order' => $order->load('items'), 'storeSettings' => StoreSetting::current()]);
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
        return Product::query()->available();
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
        $products = Product::query()->with('category')->whereIn('id', array_keys($quantities))->get()->keyBy('id');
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
        $storeSettings = StoreSetting::current();
        $pricing = app(PricingService::class);
        $shippingOptions = $pricing->shippingOptions($storeSettings);
        $preferredInput = $request->old('shipping_method', 'pickup');
        $preferredMethod = is_string($preferredInput) ? $preferredInput : 'pickup';
        $selectedShippingMethod = isset($shippingOptions[$preferredMethod]) ? $preferredMethod : (array_key_first($shippingOptions) ?? '');
        $quotes = [];
        $quoteError = null;
        if ($items && $shippingOptions) {
            try {
                foreach ($shippingOptions as $method => $option) {
                    $quotes[$method] = $pricing->quote($items, $method, $storeSettings);
                }
            } catch (ValidationException $exception) {
                $quotes = [];
                $quoteError = collect($exception->errors())->flatten()->first();
            }
        }
        $quote = $quotes[$selectedShippingMethod] ?? null;
        $canCheckout = $canCheckout && $quote !== null;
        return compact('items', 'subtotalCents', 'unitCount', 'canCheckout', 'storeSettings', 'shippingOptions', 'selectedShippingMethod', 'quotes', 'quote', 'quoteError');
    }

    private function ownsOrder(Request $request, Order $order): void
    {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 404);
    }
}

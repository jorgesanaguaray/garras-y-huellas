<?php

namespace App\Services;

use App\Models\{Product, StoreSetting};
use Illuminate\Validation\ValidationException;

class PricingService
{
    public function shippingOptions(?StoreSetting $settings = null): array
    {
        $settings ??= StoreSetting::current();
        $options = [];
        if ($settings->pickup_enabled) {
            $options['pickup'] = ['label' => 'Retiro en tienda', 'fee_cents' => 0, 'estimate' => 'Coordina el retiro con la tienda'];
        }
        if ($settings->local_delivery_enabled) {
            $options['local'] = ['label' => 'Envío local', 'fee_cents' => (int) $settings->local_shipping_cents,
                'estimate' => trim((string) $settings->local_delivery_estimate) ?: 'Plazo a coordinar con la tienda'];
        }
        if ($settings->national_delivery_enabled) {
            $options['national'] = ['label' => 'Envío nacional', 'fee_cents' => (int) $settings->national_shipping_cents,
                'estimate' => trim((string) $settings->national_delivery_estimate) ?: 'Plazo a coordinar con la tienda'];
        }
        return $options;
    }

    /** Quotes use integer cents and snapshot the tax of each product line. */
    public function quote(iterable $items, string $method = 'pickup', ?StoreSetting $settings = null): array
    {
        $settings ??= StoreSetting::current();
        $option = $this->shippingOptions($settings)[$method] ?? null;
        if (! $option) {
            throw ValidationException::withMessages(['shipping_method' => 'Selecciona una opción de entrega disponible.']);
        }
        $subtotal = $tax = $zeroBase = $taxableBase = 0;
        $breakdown = $lines = $fingerprintLines = [];
        foreach ($items as $item) {
            $product = $item['product'] ?? null;
            $quantity = $item['quantity'] ?? null;
            if (! $product instanceof Product || ! is_int($quantity) || $quantity < 1 || $quantity > 999 || isset($lines[$product->id])) {
                throw ValidationException::withMessages(['cart' => 'Revisa los productos y cantidades del carrito.']);
            }
            $rate = $product->effectiveTaxRateBps($settings);
            if ($rate < 0 || $rate > 10000 || $product->price_cents < 0 || $product->price_cents > 999999999) {
                throw ValidationException::withMessages(['cart' => 'Un producto tiene una tarifa o precio que requiere revisión de la tienda.']);
            }
            $base = $product->price_cents * $quantity;
            $lineTax = intdiv($base * $rate + 5000, 10000);
            $subtotal += $base;
            $tax += $lineTax;
            if ($rate === 0) $zeroBase += $base;
            else $taxableBase += $base;
            $breakdown[$rate] ??= ['rate_bps' => $rate, 'base_cents' => 0, 'tax_cents' => 0];
            $breakdown[$rate]['base_cents'] += $base;
            $breakdown[$rate]['tax_cents'] += $lineTax;
            $lines[$product->id] = ['tax_rate_bps' => $rate, 'tax_cents' => $lineTax, 'line_total_with_tax_cents' => $base + $lineTax];
            $fingerprintLines[$product->id] = ['id' => (int) $product->id, 'quantity' => $quantity, 'unit_price_cents' => $product->price_cents, 'tax_rate_bps' => $rate];
            if ($subtotal + $tax > 999999999) {
                throw ValidationException::withMessages(['cart' => 'El importe excede el máximo permitido por pedido.']);
            }
        }
        $shipping = (int) $option['fee_cents'];
        if ($shipping < 0 || $shipping > 999999999) {
            throw ValidationException::withMessages(['shipping_method' => 'La tarifa de entrega requiere revisión de la tienda.']);
        }
        $threshold = $settings->free_shipping_from_cents;
        $eligibleForFreeShipping = $method !== 'pickup' && $threshold !== null && $threshold > 0;
        $remaining = $eligibleForFreeShipping ? max(0, $threshold - $subtotal) : null;
        $freeShipping = $eligibleForFreeShipping && $remaining === 0 && $shipping > 0;
        if ($freeShipping) $shipping = 0;
        $total = $subtotal + $tax + $shipping;
        if ($total > 999999999) {
            throw ValidationException::withMessages(['cart' => 'El importe excede el máximo permitido por pedido.']);
        }
        ksort($breakdown, SORT_NUMERIC);
        ksort($fingerprintLines, SORT_NUMERIC);
        $fingerprint = hash('sha256', json_encode(['version' => 2, 'lines' => array_values($fingerprintLines),
            'shipping_method' => $method, 'shipping_cents' => $shipping, 'subtotal_cents' => $subtotal,
            'tax_cents' => $tax, 'total_cents' => $total], JSON_THROW_ON_ERROR));
        return ['subtotal_cents' => $subtotal, 'base_zero_cents' => $zeroBase, 'base_taxable_cents' => $taxableBase,
            'tax_cents' => $tax, 'tax_breakdown' => array_values($breakdown), 'shipping_cents' => $shipping,
            'total_cents' => $total, 'shipping_method' => $method, 'shipping_label' => $option['label'],
            'delivery_estimate' => $option['estimate'], 'free_shipping_applied' => $freeShipping,
            'free_shipping_remaining_cents' => $remaining, 'fingerprint' => $fingerprint, 'lines' => $lines];
    }
}

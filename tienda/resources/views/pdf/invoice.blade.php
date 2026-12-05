@php
    $modernPricing = (int) ($order->pricing_version ?? 1) >= 2;
    $cancelled = $order->status === 'cancelled';
    $money = fn ($value) => \App\Support\Money::format((int) $value);
    $percentage = fn ($rate) => rtrim(rtrim(number_format((int) $rate / 100, 2, '.', ''), '0'), '.');
    $taxBreakdown = $order->tax_breakdown ?? [];
@endphp
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Factura de demostración - {{ $order->number }}</title>
    <style>
        @page { margin: 36pt 38pt 74pt; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #263b34; font-family: "DejaVu Sans", sans-serif; font-size: 8.5pt; line-height: 1.4; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        td, th { vertical-align: top; word-wrap: break-word; }
        .header { margin-bottom: 12pt; }
        .header td { padding: 0; }
        .brand { width: 52%; padding-right: 16pt !important; }
        .brand-name { margin: 0 0 4pt; color: #204e42; font-size: 21pt; font-weight: bold; line-height: 1.15; }
        .tagline { margin: 0 0 7pt; color: #697970; font-size: 8pt; }
        .store-contact { color: #697970; font-size: 7.5pt; line-height: 1.45; }
        .document { width: 48%; text-align: right; }
        .document-title { margin: 0 0 6pt; color: #204e42; font-size: 10pt; font-weight: bold; letter-spacing: .6pt; }
        .document-number { margin: 0 0 6pt; font-size: 11pt; font-weight: bold; }
        .document-meta { margin: 2pt 0; color: #697970; font-size: 8pt; }
        .status { display: inline-block; margin-top: 7pt; padding: 4pt 8pt; border: 1pt solid #d9e4d8; border-radius: 4pt; background: #eef4eb; color: #204e42; font-size: 7.5pt; font-weight: bold; }
        .cancelled { margin-bottom: 8pt; padding: 6pt 8pt; border: 1pt solid #deb4a9; background: #fff2ed; color: #8c382c; page-break-inside: avoid; }
        .cancelled strong { display: inline; margin-right: 6pt; font-size: 9pt; }
        .cancelled p { display: inline; margin: 0; font-size: 7.5pt; }
        .contact-grid { margin-bottom: 12pt; background: #f3f6f0; border: 1pt solid #dce5d7; page-break-inside: avoid; }
        .contact-grid td { width: 50%; padding: 8pt 11pt; }
        .contact-grid td + td { border-left: 1pt solid #dce5d7; }
        .label { margin: 0 0 5pt; color: #617469; font-size: 7pt; font-weight: bold; letter-spacing: .6pt; text-transform: uppercase; }
        .contact-name { margin: 0 0 4pt; color: #263b34; font-size: 9pt; font-weight: bold; }
        .contact-line { margin: 2pt 0; font-size: 8pt; }
        .preserve-lines { white-space: pre-line; }
        .section-title { margin: 0 0 7pt; color: #204e42; font-size: 10pt; font-weight: bold; }
        .items { margin-bottom: 12pt; }
        .items thead { display: table-header-group; }
        .items th { padding: 8pt 6pt; border-top: 1pt solid #204e42; border-bottom: 1pt solid #204e42; background: #204e42; color: #fff; font-size: 7.1pt; font-weight: bold; line-height: 1.35; }
        .items td { padding: 6pt 6pt; border-bottom: .6pt solid #e2e8df; font-size: 8pt; }
        .items tbody tr { page-break-inside: avoid; }
        .items tbody tr:nth-child(even) td { background: #f7f9f5; }
        .item-name { display: block; margin-bottom: 2pt; color: #263b34; font-size: 8.4pt; font-weight: bold; }
        .item-sku { display: block; color: #758178; font-size: 7pt; }
        .product-col { width: 38%; text-align: left; }
        .quantity-col { width: 7%; text-align: center; }
        .price-col { width: 16%; text-align: right; }
        .tax-col { width: 17%; text-align: right; }
        .total-col { width: 22%; text-align: right; }
        .legacy-product-col { width: 48%; text-align: left; }
        .legacy-quantity-col { width: 10%; text-align: center; }
        .legacy-price-col, .legacy-total-col { width: 21%; text-align: right; }
        .numeric { white-space: nowrap; }
        .tax-rate { display: block; margin-bottom: 2pt; color: #697970; font-size: 7pt; }
        .closing { margin-top: 5pt; page-break-inside: avoid; }
        .closing > tbody > tr > td { padding: 0; }
        .closing-notes { width: 49%; padding-right: 22pt !important; }
        .totals-column { width: 51%; }
        .note-title { margin: 0 0 4pt; color: #204e42; font-size: 8pt; font-weight: bold; }
        .note { margin: 0 0 9pt; color: #697970; font-size: 7.6pt; line-height: 1.5; }
        .totals td { padding: 3pt 0; font-size: 8pt; }
        .totals .amount { width: 45%; padding-left: 8pt; text-align: right; white-space: nowrap; }
        .totals .base { display: block; color: #7a867e; font-size: 6.9pt; }
        .totals .tax-total td { padding-top: 5pt; border-top: .6pt solid #e2e8df; }
        .totals .grand-total td { padding: 8pt 0; border-top: 1.3pt solid #204e42; color: #204e42; font-size: 12pt; font-weight: bold; }
        .totals .grand-total .amount { padding-left: 8pt; }
        .currency { display: block; color: #697970; font-size: 6.9pt; font-weight: normal; }
        .historical { margin: 8pt 0 0; padding: 7pt 8pt; border-left: 2pt solid #cba557; background: #fcf8ed; color: #746440; font-size: 7.4pt; line-height: 1.5; }
        .delivery-notes { margin-top: 8pt; padding-top: 9pt; border-top: .6pt solid #e2e8df; }
        .delivery-notes h2 { page-break-after: avoid; }
        .delivery-notes p { margin: 3pt 0 0; font-size: 8pt; }
        .footer { position: fixed; right: 0; bottom: -43pt; left: 0; padding-top: 7pt; border-top: .6pt solid #dce5d7; color: #758178; font-size: 6.8pt; line-height: 1.5; }
        .footer strong { color: #4f665a; font-weight: normal; }
    </style>
</head>
<body>
    <div class="footer">
        <strong>Documento de demostración. No válido como comprobante tributario.</strong><br>
        Pago simulado. No acredita un cobro bancario.
    </div>

    <table class="header">
        <tr>
            <td class="brand">
                <div class="brand-name">{{ $storeSettings->name ?: 'Garras y Huellas' }}</div>
                @if($storeSettings->tagline)<p class="tagline">{{ $storeSettings->tagline }}</p>@endif
                <div class="store-contact">
                    @if($storeSettings->address)<div class="preserve-lines">{{ $storeSettings->address }}</div>@endif
                    @if($storeSettings->phone)<div>{{ $storeSettings->phone }}</div>@endif
                    @if($storeSettings->contact_email)<div>{{ $storeSettings->contact_email }}</div>@endif
                </div>
            </td>
            <td class="document">
                <p class="document-title">FACTURA DE DEMOSTRACIÓN</p>
                <p class="document-number">{{ $order->number }}</p>
                <p class="document-meta">Fecha del pedido: {{ $order->created_at?->format('d/m/Y H:i') ?: 'No registrada' }}</p>
                <p class="document-meta">Moneda: USD · Pago simulado</p>
                <span class="status">{{ $order->status_label }}</span>
            </td>
        </tr>
    </table>

    @if($cancelled)
        <div class="cancelled">
            <strong>PEDIDO CANCELADO</strong>
            <p>Conserva sus importes originales. No representa una compra vigente.</p>
        </div>
    @endif

    <table class="contact-grid">
        <tr>
            <td>
                <p class="label">Datos del cliente</p>
                <p class="contact-name">{{ $order->customer_name ?: 'No registrado' }}</p>
                @if($order->customer_email)<p class="contact-line">{{ $order->customer_email }}</p>@endif
                @if($order->customer_phone)<p class="contact-line">Tel. {{ $order->customer_phone }}</p>@endif
            </td>
            <td>
                <p class="label">{{ $order->shipping_method === 'pickup' ? 'Retiro en tienda' : 'Entrega del pedido' }}</p>
                <p class="contact-name">{{ $order->shipping_label ?: 'Modalidad no registrada' }}</p>
                @if($order->shipping_address)<p class="contact-line preserve-lines">{{ $order->shipping_address }}</p>@endif
                @if($order->shipping_city || $order->shipping_province)<p class="contact-line">{{ $order->shipping_city }}{{ $order->shipping_city && $order->shipping_province ? ', ' : '' }}{{ $order->shipping_province }}</p>@endif
                @if($order->delivery_estimate)<p class="contact-line">Plazo estimado: {{ $order->delivery_estimate }}</p>@endif
            </td>
        </tr>
    </table>

    <h2 class="section-title">Detalle de productos</h2>
    <table class="items">
        <thead>
            <tr>
                <th class="{{ $modernPricing ? 'product-col' : 'legacy-product-col' }}">PRODUCTO</th>
                <th class="{{ $modernPricing ? 'quantity-col' : 'legacy-quantity-col' }}">CANT.</th>
                <th class="{{ $modernPricing ? 'price-col' : 'legacy-price-col' }}">{{ $modernPricing ? 'PRECIO SIN IVA' : 'PRECIO UNITARIO' }}</th>
                @if($modernPricing)<th class="tax-col">IVA</th>@endif
                <th class="{{ $modernPricing ? 'total-col' : 'legacy-total-col' }}">{{ $modernPricing ? 'IMPORTE CON IVA' : 'IMPORTE' }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($order->items as $item)
                <tr>
                    <td><span class="item-name">{{ $item->product_name }}</span>@if($item->sku)<span class="item-sku">{{ $item->sku }}</span>@endif</td>
                    <td class="{{ $modernPricing ? 'quantity-col' : 'legacy-quantity-col' }}">{{ $item->quantity }}</td>
                    <td class="numeric {{ $modernPricing ? 'price-col' : 'legacy-price-col' }}">{{ $money($item->unit_price_cents) }}</td>
                    @if($modernPricing)<td class="tax-col"><span class="tax-rate">{{ $percentage($item->tax_rate_bps) }}%</span><span class="numeric">{{ $money($item->tax_cents) }}</span></td>@endif
                    <td class="numeric {{ $modernPricing ? 'total-col' : 'legacy-total-col' }}">{{ $money($modernPricing ? $item->line_total_with_tax_cents : $item->line_total_cents) }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ $modernPricing ? 5 : 4 }}">No hay artículos registrados en este pedido.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="closing">
        <tr>
            <td class="closing-notes">
                <p class="note-title">Información del pago</p>
                <p class="note">Pago simulado, sin cobro bancario.@if($order->payment_last_four)<br>Tarjeta de prueba terminada en {{ $order->payment_last_four }}.@endif</p>
                <p class="note-title">Importes del pedido</p>
                <p class="note">Este documento conserva los productos, precios e impuestos registrados al confirmar la compra.</p>
                @if(!$modernPricing)<p class="historical">Pedido anterior: el IVA no se desglosó al registrarlo. Se muestran sus importes originales, sin aplicar las tarifas actuales.</p>@endif
                @if($order->delivery_notes)
                    <div class="delivery-notes">
                        <p class="note-title">Indicaciones de entrega</p>
                        <p class="note preserve-lines">{{ $order->delivery_notes }}</p>
                    </div>
                @endif
            </td>
            <td class="totals-column">
                <table class="totals">
                    <tr><td>{{ $modernPricing ? 'Subtotal sin IVA' : 'Subtotal registrado' }}</td><td class="amount">{{ $money($order->subtotal_cents) }}</td></tr>
                    @if($modernPricing)
                        @foreach($taxBreakdown as $tax)
                            <tr><td>IVA {{ $percentage($tax['rate_bps']) }}%<span class="base">Base: {{ $money($tax['base_cents']) }}</span></td><td class="amount">{{ $money($tax['tax_cents']) }}</td></tr>
                        @endforeach
                        <tr class="tax-total"><td>IVA total</td><td class="amount">{{ $money($order->tax_cents) }}</td></tr>
                        <tr><td>{{ $order->shipping_label ?: 'Entrega' }}<span class="base">Tarifa final de entrega</span></td><td class="amount">{{ $order->shipping_cents === 0 ? 'Gratis' : $money($order->shipping_cents) }}</td></tr>
                    @else
                        <tr><td>IVA</td><td class="amount">No desglosado</td></tr>
                        <tr><td>Entrega registrada</td><td class="amount">{{ $money($order->shipping_cents) }}</td></tr>
                    @endif
                    <tr class="grand-total"><td>TOTAL<span class="currency">USD</span></td><td class="amount">{{ $money($order->total_cents) }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

</body>
</html>

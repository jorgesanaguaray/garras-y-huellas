<!doctype html><html lang="es"><head><meta charset="utf-8"><title>{{ $subjectLine }}</title></head>
<body style="font-family:Arial,sans-serif;color:#183b2e;background:#f8faf7;padding:24px"><main style="max-width:600px;margin:auto;background:white;padding:32px;border-radius:12px">
<h1>{{ $store->name }}</h1><p>Hola, {{ $data['greeting'] ?? '' }}.</p><p>{{ $data['text'] ?? '' }}</p>
@if(!empty($data['receipt']))
    @php($receipt = $data['receipt'])
    <h2>Pedido {{ $receipt['number'] }}</h2>
    <table style="width:100%;border-collapse:collapse;text-align:left">
        <thead><tr><th>Producto</th><th>Cantidad</th><th>Importe base</th></tr></thead>
        <tbody>
            @foreach($receipt['items'] as $item)
                <tr><td style="padding:8px 0">{{ $item['name'] }}</td><td>{{ $item['quantity'] }}</td><td>{{ \App\Support\Money::format($item['line_cents']) }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <p>Subtotal: <strong>{{ \App\Support\Money::format($receipt['subtotal_cents']) }}</strong></p>
    <p>IVA: <strong>{{ $receipt['tax_cents'] === null ? 'No desglosado en este pedido anterior' : \App\Support\Money::format($receipt['tax_cents']) }}</strong></p>
    <p>Entrega: {{ $receipt['shipping_label'] ?: 'Modalidad anterior' }} · <strong>{{ \App\Support\Money::format($receipt['shipping_cents']) }}</strong></p>
    <p>Total USD: <strong>{{ \App\Support\Money::format($receipt['total_cents']) }}</strong></p>
    @if($receipt['delivery_estimate'])<p>Plazo estimado: {{ $receipt['delivery_estimate'] }}.</p>@endif
    <p>Constancia de pedido con pago simulado.</p>
@endif
@if(!empty($data['url']))<p><a href="{{ $data['url'] }}" style="display:inline-block;background:#245c46;color:white;padding:14px 22px;border-radius:8px;text-decoration:none">{{ $data['button'] ?? 'Abrir la tienda' }}</a></p>@endif
<p>Los pagos de esta tienda están en modo simulado. No se realizan cobros bancarios.</p><p>{{ $store->contact_email }}</p></main></body></html>

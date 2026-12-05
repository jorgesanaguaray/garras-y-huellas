<!doctype html><html lang="es"><head><meta charset="utf-8"><title>{{ $subjectLine }}</title></head>
<body style="font-family:Arial,sans-serif;color:#183b2e;background:#f8faf7;padding:24px"><main style="max-width:600px;margin:auto;background:white;padding:32px;border-radius:12px">
<h1>{{ $store->name }}</h1><p>Hola, {{ $data['greeting'] ?? '' }}.</p><p>{{ $data['text'] ?? '' }}</p>
@if(!empty($data['url']))<p><a href="{{ $data['url'] }}" style="display:inline-block;background:#245c46;color:white;padding:14px 22px;border-radius:8px;text-decoration:none">{{ $data['button'] ?? 'Abrir la tienda' }}</a></p>@endif
<p>Los pagos de esta tienda están en modo simulado. No se realizan cobros bancarios.</p><p>{{ $store->contact_email }}</p></main></body></html>

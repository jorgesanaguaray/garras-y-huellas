@extends('layouts.store')
@section('title', 'Catálogo para mascotas')
@section('content')
<div class="container">
    @if(empty($filters['q']) && empty($filters['catalogo']) && empty($filters['categoria']))
        <section class="catalog-hero" aria-labelledby="hero-title">
            <div class="hero-copy"><span class="eyebrow">SU BIENESTAR, TODOS LOS DÍAS</span><h1 id="hero-title">Todo lo que necesitan.<br><em>Todo el cariño de siempre.</em></h1><p>Alimentos y accesorios para acompañar las pequeñas rutinas y los grandes momentos con tu mascota.</p><a class="button button-primary" href="#catalogo">Descubre el catálogo @include('shop.partials.icon', ['name' => 'arrow'])</a><div class="hero-signature">@include('shop.partials.icon', ['name' => 'paw']) Para perros, gatos y quienes los quieren</div></div>
            <div class="hero-display" aria-hidden="true"><div class="hero-orbit"></div><img src="{{ asset('assets/productos/correa-paseo.webp') }}" alt="" width="500" height="500" fetchpriority="high"><div class="hero-note">Más paseos.<br><strong>Más momentos juntos.</strong></div><span class="hero-paw">@include('shop.partials.icon', ['name' => 'paw'])</span></div>
        </section>
    @endif
    <section id="catalogo" class="catalog-section" aria-labelledby="catalog-title">
        <div class="section-heading"><div><span class="eyebrow">ENCUENTRA SUS FAVORITOS</span><h2 id="catalog-title">{{ !empty($filters['q']) ? 'Resultados de tu búsqueda' : 'Nuestro catálogo' }}</h2></div><p>{{ $products->total() }} {{ $products->total() === 1 ? 'producto' : 'productos' }}</p></div>
        <div class="catalog-layout">
            <aside class="catalog-sidebar" aria-label="Filtrar el catálogo">
                <div class="sidebar-title">@include('shop.partials.icon', ['name' => 'grid']) Explorar</div>
                <a class="catalog-all" href="{{ route('catalog') }}" @if(empty($filters['catalogo']) && empty($filters['categoria'])) aria-current="page" @endif>Todos los productos <span>↗</span></a>
                @if($catalogs->isNotEmpty())<h3>Catálogos</h3><div class="sidebar-links">@foreach($catalogs as $catalog)<a href="{{ route('catalog', ['catalogo' => $catalog->id, 'q' => $filters['q'] ?? null]) }}" @if(($filters['catalogo'] ?? null) == $catalog->id) aria-current="page" @endif>{{ $catalog->name }}</a>@endforeach</div>@endif
                @if($categories->isNotEmpty())<h3>Categorías</h3><div class="sidebar-links">@foreach($categories as $category)<a href="{{ route('catalog', ['categoria' => $category->id, 'catalogo' => $filters['catalogo'] ?? null, 'q' => $filters['q'] ?? null]) }}" @if(($filters['categoria'] ?? null) == $category->id) aria-current="page" @endif>{{ $category->name }}</a>@endforeach</div>@endif
                <div class="sidebar-help">@include('shop.partials.icon', ['name' => 'heart'])<strong>Cada detalle cuenta</strong><p>Revisa las presentaciones y la disponibilidad para elegir lo mejor para su día a día.</p></div>
            </aside>
            <div class="catalog-results">
                <form class="catalog-toolbar" method="get" action="{{ route('catalog') }}"><div class="catalog-search">@include('shop.partials.icon', ['name' => 'search'])<label class="sr-only" for="catalog-search">Buscar en el catálogo</label><input id="catalog-search" name="q" type="search" maxlength="100" placeholder="Buscar un alimento o accesorio" value="{{ $filters['q'] ?? '' }}"></div><input type="hidden" name="catalogo" value="{{ $filters['catalogo'] ?? '' }}"><input type="hidden" name="categoria" value="{{ $filters['categoria'] ?? '' }}"><label class="sr-only" for="sort-products">Ordenar productos</label><select id="sort-products" name="orden"><option value="recientes" @selected(($filters['orden'] ?? 'recientes') === 'recientes')>Destacados</option><option value="nombre" @selected(($filters['orden'] ?? '') === 'nombre')>Nombre A–Z</option><option value="precio_asc" @selected(($filters['orden'] ?? '') === 'precio_asc')>Menor precio</option><option value="precio_desc" @selected(($filters['orden'] ?? '') === 'precio_desc')>Mayor precio</option></select><button class="button button-secondary">Buscar</button></form>
                @if(!empty($filters['q']))<p class="search-summary">Resultados para <strong>«{{ $filters['q'] }}»</strong>. <a href="{{ route('catalog') }}">Limpiar filtros</a></p>@endif
                @if($products->isNotEmpty())<div class="product-grid">@foreach($products as $product)@include('shop.partials.product-card')@endforeach</div><div class="pagination">{{ $products->links('shop.partials.pagination') }}</div>
                @else<div class="empty-state"><span class="empty-icon">@include('shop.partials.icon', ['name' => 'search'])</span><h3>No encontramos productos con esos filtros</h3><p>Prueba otro nombre o explora el catálogo completo.</p><a href="{{ route('catalog') }}" class="button button-primary">Ver todos los productos</a></div>@endif
            </div>
        </div>
        <p class="catalog-disclaimer">Precios en USD por la presentación indicada. Fotografías referenciales. La disponibilidad se confirma al registrar el pedido. Los pagos de esta tienda se realizan en modo de prueba.</p>
    </section>
</div>
@endsection

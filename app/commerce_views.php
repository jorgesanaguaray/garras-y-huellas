<?php
declare(strict_types=1);

function commerce_icon(string $name): string {
    $paths = [
        'paw' => '<ellipse cx="7" cy="7" rx="2.3" ry="3" transform="rotate(-25 7 7)"/><ellipse cx="17" cy="7" rx="2.3" ry="3" transform="rotate(25 17 7)"/><ellipse cx="3.8" cy="12" rx="2" ry="2.7" transform="rotate(-28 3.8 12)"/><ellipse cx="20.2" cy="12" rx="2" ry="2.7" transform="rotate(28 20.2 12)"/><path d="M6 19c0-3 3.3-7 6-7s6 4 6 7c0 4-4.3 1.9-6 1.9S6 23 6 19Z"/>',
        'cart' => '<path d="M2 3h3l2.3 11.5a2 2 0 0 0 2 1.5h8.8a2 2 0 0 0 2-1.6L22 7H6"/><circle cx="10" cy="21" r="1"/><circle cx="19" cy="21" r="1"/>',
        'search' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>',
        'check' => '<path d="m5 12 4 4L20 5"/>',
        'bag' => '<path d="M5 7h14l2 14H3L5 7Z"/><path d="M8 7V5a4 4 0 0 1 8 0v2"/>',
        'trash' => '<path d="M3 6h18M9 6V3h6v3M6 6l1 15h10l1-15M10 10v7m4-7v7"/>',
        'shield' => '<path d="M12 2 3 6v6c0 5 9 10 9 10s9-5 9-10V6l-9-4Z"/><path d="m8 11 3 3 5-5"/>',
    ];
    $fill = $name === 'paw' ? 'currentColor' : 'none';
    $stroke = $name === 'paw' ? 'none' : 'currentColor';
    return '<svg class="shop-icon" viewBox="0 0 24 24" fill="'.$fill.'" stroke="'.$stroke.'" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($paths[$name] ?? $paths['bag']).'</svg>';
}

function commerce_product_art(int $id): string {
    $art = match ($id) {
        1, 2, 3 => <<<'SVG'
            <path d="M71 36h98l10 122H61L71 36Z" fill="#e9b763"/>
            <path d="M76 31h88v17H76z" fill="#175e52"/>
            <path d="M68 146h105l6 12H61z" fill="#d99d46"/>
            <rect x="79" y="65" width="82" height="63" rx="17" fill="#fff8e9"/>
            <path d="M102 109c0-8 11-20 18-20s18 12 18 20c0 10-13 4-18 4s-18 6-18-4Z" fill="#278c78"/>
            <ellipse cx="108" cy="80" rx="5" ry="7" fill="#278c78" transform="rotate(-22 108 80)"/>
            <ellipse cx="132" cy="80" rx="5" ry="7" fill="#278c78" transform="rotate(22 132 80)"/>
            SVG,
        4 => <<<'SVG'
            <path d="M59 83c-6-14 8-28 22-21l16 9h46l16-9c14-7 28 7 22 21l-6 12 6 12c6 14-8 28-22 21l-16-9H97l-16 9c-14 7-28-7-22-21l6-12-6-12Z" fill="#d9aa68"/>
            <path d="M92 76v39m56-39v39" stroke="#b68140" stroke-width="4" stroke-linecap="round"/>
            <path d="m101 86 7 6-7 6m38-12-7 6 7 6" fill="none" stroke="#fff1d9" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
            SVG,
        5 => <<<'SVG'
            <path d="M80 71c0-23 16-39 40-39s40 16 40 39v48c0 21-16 37-40 37s-40-16-40-37V71Z" fill="none" stroke="#258875" stroke-width="20"/>
            <path d="M80 80v27m80-27v27" stroke="#f5b965" stroke-width="20"/>
            <rect x="108" y="29" width="24" height="28" rx="5" fill="#df9c49"/>
            <circle cx="120" cy="124" r="17" fill="#efb663"/>
            <path d="m114 124 4 4 8-9" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            SVG,
        6 => <<<'SVG'
            <path d="M83 99C50 97 40 66 52 47c12-21 43-14 46 6 3 17-6 29-15 46l48 45c16 15 31 6 38-6" stroke="#258875" stroke-width="12" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="m85 99 13 12" stroke="#e8af60" stroke-width="13"/>
            <rect x="163" y="119" width="16" height="23" rx="5" transform="rotate(35 171 130)" fill="#d0d7cd" stroke="#74897b" stroke-width="2"/>
            <path d="m178 122 8-12c9-14 24-2 16 11l-8 11c-4 5-9 6-14 2" stroke="#82998a" stroke-width="7" stroke-linecap="round"/>
            <path d="m194 110-8 12" stroke="#f0f4eb" stroke-width="3" stroke-linecap="round"/>
            SVG,
        7 => <<<'SVG'
            <ellipse cx="120" cy="145" rx="64" ry="10" fill="#174a3e" opacity=".08"/>
            <path d="M58 92h124l-13 51H71L58 92Z" fill="#9dafa9"/>
            <path d="m66 107 8 30h91l8-30" fill="#bfcfc8"/>
            <ellipse cx="120" cy="92" rx="62" ry="20" fill="#d9e3dc"/>
            <ellipse cx="120" cy="92" rx="48" ry="13" fill="#728d80"/>
            <ellipse cx="120" cy="95" rx="42" ry="9" fill="#afc7b8"/>
            <path d="M103 119c0-5 11-10 17-10s17 5 17 10c0 6-12 3-17 3s-17 3-17-3Z" fill="#f4f4e8"/>
            SVG,
        8 => <<<'SVG'
            <circle cx="120" cy="94" r="57" fill="#d9845d"/>
            <path d="M68 73c39 25 63 56 72 76" stroke="#f7d6a1" stroke-width="11"/>
            <path d="M149 47c-26 36-31 68-22 102" stroke="#f7d6a1" stroke-width="11"/>
            <path d="M81 67c15-18 39-23 57-17" stroke="#eaa583" stroke-width="8" stroke-linecap="round"/>
            <path d="M164 116c-6 19-21 28-33 30" stroke="#bf6947" stroke-width="6" stroke-linecap="round"/>
            SVG,
        default => '<rect x="68" y="49" width="104" height="104" rx="17" fill="#dbe8d4"/><path d="M98 58v-6a22 22 0 0 1 44 0v6" stroke="#278c78" stroke-width="7" stroke-linecap="round"/>',
    };
    return '<svg class="product-art" viewBox="0 0 240 185" fill="none" aria-hidden="true"><ellipse cx="120" cy="159" rx="73" ry="8" fill="#164b3f" opacity=".07"/>'.$art.'</svg>';
}

function commerce_hero_art(): string {
    return '<svg class="hero-art" viewBox="0 0 340 280" fill="none" aria-hidden="true"><circle cx="187" cy="139" r="112" fill="#d9ede2"/><circle cx="294" cy="57" r="13" fill="#f4c06d"/><path d="m45 98 9-9m-9 0 9 9m237 108 10-10m-10 0 10 10" stroke="#e2a353" stroke-width="3" stroke-linecap="round"/><path d="M58 229c-1-28 10-53 38-53h44c27 0 39 26 37 53H58Z" fill="#d69658"/><path d="M78 140c-14-20-15-60 6-67 14-5 26 14 30 32m33 34c14-20 15-60-6-67-14-5-26 14-30 32" fill="#a96538"/><path d="M77 127c0-31 15-48 37-48s38 17 38 48v25c0 28-16 47-38 47s-37-19-37-47v-25Z" fill="#e4b17b"/><path d="M91 158c0-16 46-16 46 0 0 20-12 27-23 27s-23-7-23-27Z" fill="#fcebd8"/><circle cx="98" cy="136" r="4" fill="#254b40"/><circle cx="131" cy="136" r="4" fill="#254b40"/><path d="M106 152c0-6 17-6 17 0s-8 10-8 10-9-4-9-10Z" fill="#254b40"/><path d="M115 161v9m-9 0c3 4 15 4 18 0" stroke="#254b40" stroke-width="3" stroke-linecap="round"/><path d="M77 196c20 11 56 11 76 0" stroke="#257b67" stroke-width="12"/><circle cx="115" cy="204" r="8" fill="#f4c06d"/><path d="M180 230c0-32 14-53 42-53s46 21 46 53h-88Z" fill="#f2eee1"/><path d="m184 130-1-47 37 25 35-25-1 48c14 17 17 47-1 63-19 16-50 16-68-1-18-17-16-46-1-63Z" fill="#f9f6ee"/><path d="m192 111-1-12 14 10m32 0 10-10-1 15" fill="#dda39a"/><path d="M216 111c-5 11-4 17 4 26 9-10 10-17 5-26" fill="#d6d8c7"/><circle cx="202" cy="151" r="4" fill="#254b40"/><circle cx="240" cy="151" r="4" fill="#254b40"/><path d="m217 164 5 4 5-4" fill="#da9d92"/><path d="m222 169-4 5m4-5 4 5m-28-11-18-3m18 9-18 2m65-8 18-3m-18 9 18 2" stroke="#6f8173" stroke-width="2" stroke-linecap="round"/><path d="M189 196c17 9 46 9 63 0" stroke="#da815d" stroke-width="9"/><circle cx="222" cy="205" r="6" fill="#f4c06d"/><path d="M41 232h249" stroke="#bdd3c5" stroke-width="3" stroke-linecap="round"/></svg>';
}

function commerce_display_date(string $value): string {
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value);
    return $date ? $date->format('d/m/Y · H:i') : $value;
}

function commerce_start_layout(string $page, array $cart): void {
    $titles = [
        'catalogo' => 'Tienda para mascotas',
        'carrito' => 'Tu carrito',
        'confirmar' => 'Confirmar pedido',
        'pedido' => 'Mis pedidos',
        'nosotros' => 'Quiénes somos',
    ];
    $title = $titles[$page] ?? $titles['catalogo'];
    ?>
    <!doctype html>
    <html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <meta name="color-scheme" content="light">
        <title><?= e($title) ?> · Garras y Huellas</title>
        <meta name="description" content="<?= e($page === 'nosotros'
            ? 'Conoce Garras y Huellas, nuestra misión, visión, valores y el equipo que desarrolla este proyecto académico para el cuidado de las mascotas.'
            : 'Explora alimentos y accesorios para mascotas, prepara tu carrito y registra un pedido simulado en Garras y Huellas.') ?>">
        <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
        <link rel="stylesheet" href="assets/commerce.css">
        <?php if ($page === 'nosotros'): ?><link rel="stylesheet" href="assets/about.css"><?php endif; ?>
    </head>
    <body class="shop-body">
    <a class="skip-link" href="#contenido">Ir al contenido</a>
    <div class="academic-bar">
        Proyecto académico <span aria-hidden="true">·</span> Compras de prueba
        <span aria-hidden="true">·</span> Pago SIMULADO
    </div>
    <header class="shop-header">
        <div class="shop-container header-inner">
            <a class="shop-brand" href="<?= e(qs('catalogo')) ?>" aria-label="Garras y Huellas, ir al catálogo">
                <span class="brand-paw"><?= commerce_icon('paw') ?></span>
                <span><strong>Garras &amp; Huellas</strong><small>CUIDADO QUE ACOMPAÑA</small></span>
            </a>
            <nav class="shop-nav" aria-label="Navegación de la tienda">
                <?php foreach (['catalogo'=>'Catálogo', 'nosotros'=>'Quiénes somos', 'pedido'=>'Mis pedidos'] as $route=>$label): ?>
                    <a href="<?= e(qs($route)) ?>"<?= $page === $route ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="header-actions">
                <a class="staff-link" href="<?= e(qs('login')) ?>">Personal</a>
                <a class="cart-link" href="<?= e(qs('carrito')) ?>"<?= in_array($page,['carrito','confirmar'],true) ? ' aria-current="page"' : '' ?>>
                    <?= commerce_icon('cart') ?><span>Carrito</span>
                    <span class="cart-count"><?= (int)$cart['cantidad_total'] ?><span class="sr-only"> unidades</span></span>
                </a>
            </div>
        </div>
    </header>
    <main id="contenido" class="shop-container shop-main">
    <?php
    if (isset($_SESSION['flash'])) {
        $notice = $_SESSION['flash'];
        unset($_SESSION['flash']);
        $error = $notice['type'] === 'error';
        ?>
        <div class="shop-notice <?= $error ? 'notice-error' : 'notice-success' ?>" role="<?= $error ? 'alert' : 'status' ?>">
            <?= e($notice['message']) ?>
        </div>
        <?php
    }
}

function commerce_end_layout(): void {
    ?>
    </main>
    <footer class="shop-footer">
        <div class="shop-container footer-inner">
            <a class="footer-brand" href="<?= e(qs('catalogo')) ?>"><?= commerce_icon('paw') ?><strong>Garras &amp; Huellas</strong></a>
            <nav class="footer-links" aria-label="Información de Garras y Huellas">
                <a href="<?= e(qs('nosotros')) ?>">Quiénes somos</a>
                <a href="<?= e(qs('nosotros')) ?>#mision">Misión y visión</a>
                <a href="<?= e(qs('nosotros')) ?>#equipo">Nuestro equipo</a>
                <a href="<?= e(qs('nosotros')) ?>#preguntas">Preguntas frecuentes</a>
            </nav>
            <p>Un pequeño cuidado hace una gran diferencia.</p>
            <span>Proyecto académico · Universidad Agraria del Ecuador · Grupo 6, 6SB</span>
        </div>
    </footer>
    </body>
    </html>
    <?php
}

function commerce_payment_note(): void {
    ?>
    <div class="payment-note">
        <?= commerce_icon('shield') ?>
        <div>
            <strong>Pago SIMULADO</strong>
            <p>Este pedido es una prueba académica. La confirmación registra la orden y no acredita un pago bancario.</p>
            <p>Retiro en clínica. Sin cargos de envío.</p>
        </div>
    </div>
    <?php
}

function commerce_cart_errors(array $cart): void {
    if ($cart['errores'] === []) return;
    ?>
    <div class="shop-notice notice-error" role="alert">
        <strong>Revisa tu carrito antes de continuar.</strong>
        <ul>
            <?php foreach ($cart['errores'] as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php
}

function commerce_render_catalog(): void {
    $categoryValue = $_GET['categoria'] ?? '';
    $category = is_string($categoryValue)
        ? filter_var($categoryValue, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]])
        : false;
    $searchValue = $_GET['q'] ?? '';
    $search = is_string($searchValue) ? cut(trim($searchValue),100) : '';
    $products = commerce_products($category ?: null, $search);
    $categories = commerce_categories();
    ?>
    <section class="shop-hero" aria-labelledby="hero-title">
        <div class="hero-copy">
            <span class="eyebrow">SU BIENESTAR, TODOS LOS DÍAS</span>
            <h1 id="hero-title">Pequeños cuidados.<br><span>Grandes momentos.</span></h1>
            <p>Alimentos y accesorios para acompañar el día a día de quienes llenan tu vida de huellas.</p>
            <a class="shop-button button-primary" href="#catalogo">Explorar el catálogo </a>
            <div class="hero-caption"><span class="tiny-paw"><?= commerce_icon('paw') ?></span>Elegidos con cariño para perros y gatos</div>
        </div>
        <div class="hero-visual">
            <?= commerce_hero_art() ?>
            <span class="hero-sticker">Más momentos<br><strong>juntos.</strong></span>
        </div>
    </section>
    <section id="catalogo" aria-labelledby="catalog-title">
        <div class="section-heading">
            <div><span class="eyebrow">NUESTRA TIENDA</span><h2 id="catalog-title">Todo para su día a día</h2></div>
            <p><?= count($products) ?> <?= count($products) === 1 ? 'producto disponible' : 'productos en el catálogo' ?></p>
        </div>
        <div class="catalog-toolbar">
            <nav class="category-tabs" aria-label="Filtrar por categoría">
                <a href="<?= e(qs('catalogo',['q'=>$search])) ?>#catalogo"<?= !$category ? ' aria-current="true"' : '' ?>>Todos los productos</a>
                <?php foreach ($categories as $item): ?>
                    <a href="<?= e(qs('catalogo',['categoria'=>$item['id_categoria'],'q'=>$search])) ?>#catalogo"<?= $category === (int)$item['id_categoria'] ? ' aria-current="true"' : '' ?>><?= e($item['nombre']) ?></a>
                <?php endforeach; ?>
            </nav>
            <form class="catalog-search" method="get" action="index.php">
                <input type="hidden" name="page" value="catalogo">
                <?php if ($category): ?><input type="hidden" name="categoria" value="<?= (int)$category ?>"><?php endif; ?>
                <label class="sr-only" for="buscar-producto">Buscar productos</label>
                <input id="buscar-producto" type="search" name="q" value="<?= e($search) ?>" maxlength="100" placeholder="Buscar en la tienda">
                <button type="submit" aria-label="Buscar productos"><?= commerce_icon('search') ?></button>
            </form>
        </div>
        <?php if ($search !== ''): ?>
            <p class="search-caption">Resultados para <strong>“<?= e($search) ?>”</strong>
                <a href="<?= e(qs('catalogo',$category ? ['categoria'=>$category] : [])) ?>#catalogo">Limpiar búsqueda</a>
            </p>
        <?php endif; ?>
        <?php if ($products === []): ?>
            <div class="empty-state">
                <span class="empty-icon"><?= commerce_icon('search') ?></span>
                <h3>No encontramos esos productos</h3>
                <p>Prueba con otro nombre o revisa todas las categorías.</p>
                <a class="shop-button button-secondary" href="<?= e(qs('catalogo')) ?>#catalogo">Ver todo el catálogo</a>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $product):
                    $id = (int)$product['id_producto'];
                    $stock = (int)$product['stock'];
                    ?>
                    <article class="product-card">
                        <div class="product-image art-tone-<?= ($id-1)%4 ?>">
                            <?= commerce_product_art($id) ?>
                            <span class="category-label"><?= e($product['categoria']) ?></span>
                        </div>
                        <div class="product-content">
                            <p class="stock-line <?= $stock < 1 ? 'stock-empty' : '' ?>">
                                <?php if ($stock > 0): ?><span aria-hidden="true"></span><?= $stock ?> disponibles<?php else: ?>Agotado<?php endif; ?>
                            </p>
                            <h3><?= e($product['nombre']) ?></h3>
                            <p class="product-description"><?= e($product['descripcion']) ?></p>
                            <div class="product-price"><?= e(commerce_money((int)$product['precio_centavos'])) ?><span>USD</span></div>
                            <form class="product-add" method="post" action="index.php">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="carrito_agregar">
                                <input type="hidden" name="id_producto" value="<?= $id ?>">
                                <div class="quantity-field">
                                    <label for="cantidad-producto-<?= $id ?>">Cantidad</label>
                                    <input id="cantidad-producto-<?= $id ?>" type="number" name="cantidad" value="1" min="1" max="<?= $stock ?>" step="1" required<?= $stock < 1 ? ' disabled' : '' ?>>
                                </div>
                                <button class="shop-button button-primary" type="submit"<?= $stock < 1 ? ' disabled' : '' ?>>
                                    <?= commerce_icon('cart') ?><span><?= $stock > 0 ? 'Agregar' : 'Agotado' ?></span><span class="sr-only"> <?= e($product['nombre']) ?></span>
                                </button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <p class="catalog-footnote">Precios finales en USD. Sin cargos adicionales por impuestos, envío ni descuentos en esta demostración. Disponibilidad sujeta a confirmación.</p>
    </section>
    <section class="care-banner">
        <span><?= commerce_icon('paw') ?></span>
        <div><h2>El cuidado empieza en los pequeños detalles</h2><p>Conoce nuestro catálogo, prepara tu carrito y registra un pedido de prueba.</p></div>
        <a href="<?= e(qs('carrito')) ?>">Ver mi carrito </a>
    </section>
    <?php
}

function commerce_render_empty_cart(): void {
    ?>
    <section class="empty-state cart-empty">
        <span class="empty-icon"><?= commerce_icon('cart') ?></span>
        <span class="eyebrow">UN POCO DE CARIÑO POR ELEGIR</span>
        <h1>Tu carrito está esperando</h1>
        <p>Explora los alimentos y accesorios de la tienda y agrega sus favoritos.</p>
        <a class="shop-button button-primary" href="<?= e(qs('catalogo')) ?>">Explorar el catálogo </a>
    </section>
    <?php
}

function commerce_render_summary(array $cart, bool $checkout=false): void {
    ?>
    <aside class="order-summary" aria-labelledby="summary-title">
        <span class="eyebrow">CADA DETALLE CUENTA</span>
        <h2 id="summary-title">Resumen del pedido</h2>
        <p class="summary-count"><?= (int)$cart['cantidad_total'] ?> <?= (int)$cart['cantidad_total'] === 1 ? 'unidad seleccionada' : 'unidades seleccionadas' ?></p>
        <?php if ($checkout): ?>
            <ul class="summary-items">
                <?php foreach ($cart['items'] as $item): ?>
                    <li>
                        <span><strong><?= e($item['nombre']) ?></strong><small><?= (int)$item['cantidad'] ?> × <?= e(commerce_money((int)$item['precio_centavos'])) ?></small></span>
                        <b><?= e(commerce_money((int)$item['subtotal_centavos'])) ?></b>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <dl class="summary-totals">
            <div><dt>Subtotal</dt><dd><?= e(commerce_money((int)$cart['subtotal_centavos'])) ?></dd></div>
            <div><dt>Cargos adicionales</dt><dd><?= e(commerce_money(0)) ?></dd></div>
            <div class="summary-total"><dt>Total <small>USD</small></dt><dd><?= e(commerce_money((int)$cart['total_centavos'])) ?></dd></div>
        </dl>
        <p class="summary-note">Precios finales. Total igual al subtotal, sin cargos adicionales.</p>
        <?php if (!$checkout): ?>
            <?php if ($cart['errores'] === []): ?>
                <a class="shop-button button-primary full-width" href="<?= e(qs('confirmar')) ?>">Continuar con el pedido </a>
            <?php else: ?>
                <button class="shop-button button-primary full-width" disabled>Revisa las cantidades para continuar</button>
            <?php endif; ?>
            <a class="continue-shopping" href="<?= e(qs('catalogo')) ?>">Seguir explorando el catálogo</a>
        <?php endif; ?>
        <?php commerce_payment_note(); ?>
    </aside>
    <?php
}

function commerce_render_cart(array $cart): void {
    if ($cart['items'] === []) {
        commerce_render_empty_cart();
        return;
    }
    ?>
    <div class="shop-page-heading">
        <a class="back-link" href="<?= e(qs('catalogo')) ?>">Volver al catálogo</a>
        <span class="eyebrow">UN PASO MÁS CERCA</span>
        <h1>Tu carrito</h1>
        <p>Revisa las cantidades y prepara un pequeño detalle para tu mascota.</p>
    </div>
    <?php commerce_cart_errors($cart); ?>
    <div class="checkout-grid">
        <section class="cart-panel" aria-label="Productos del carrito">
            <div class="cart-table-heading"><span>Producto</span><span>Cantidad</span><span>Importe</span></div>
            <div class="cart-lines">
                <?php foreach ($cart['items'] as $item):
                    $id = (int)$item['id_producto'];
                    $stock = (int)$item['stock'];
                    ?>
                    <article class="cart-item">
                        <div class="cart-product">
                            <div class="cart-product-image art-tone-<?= ($id-1)%4 ?>"><?= commerce_product_art($id) ?></div>
                            <div>
                                <span class="cart-category"><?= e($item['categoria']) ?></span>
                                <h2><?= e($item['nombre']) ?></h2>
                                <p><?= e(commerce_money((int)$item['precio_centavos'])) ?> por unidad</p>
                                <span class="cart-stock"><?= $stock ?> disponibles</span>
                            </div>
                        </div>
                        <div class="cart-item-actions">
                            <form class="cart-update" method="post" action="index.php">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="carrito_actualizar">
                                <input type="hidden" name="id_producto" value="<?= $id ?>">
                                <label class="sr-only" for="cantidad-carrito-<?= $id ?>">Cantidad de <?= e($item['nombre']) ?></label>
                                <input id="cantidad-carrito-<?= $id ?>" type="number" name="cantidad" value="<?= (int)$item['cantidad'] ?>" min="1" max="<?= $stock ?>" step="1" required<?= $stock < 1 ? ' disabled' : '' ?>>
                                <button class="text-button" type="submit"<?= $stock < 1 ? ' disabled' : '' ?>>Actualizar</button>
                            </form>
                            <form method="post" action="index.php">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="carrito_eliminar">
                                <input type="hidden" name="id_producto" value="<?= $id ?>">
                                <button class="remove-button" type="submit"><?= commerce_icon('trash') ?>Eliminar<span class="sr-only"> <?= e($item['nombre']) ?></span></button>
                            </form>
                        </div>
                        <strong class="cart-line-total"><?= e(commerce_money((int)$item['subtotal_centavos'])) ?></strong>
                    </article>
                <?php endforeach; ?>
            </div>
            <div class="cart-help"><?= commerce_icon('check') ?><p>Al actualizar una cantidad se recalculan los importes. Puedes eliminar cualquier artículo antes de confirmar.</p></div>
        </section>
        <?php commerce_render_summary($cart); ?>
    </div>
    <?php
}

function commerce_render_checkout(array $cart): void {
    if ($cart['items'] === []) {
        commerce_render_empty_cart();
        return;
    }
    ?>
    <div class="shop-page-heading">
        <a class="back-link" href="<?= e(qs('carrito')) ?>">Volver al carrito</a>
        <span class="eyebrow">EL ÚLTIMO PASO</span>
        <h1>Confirma tu pedido de prueba</h1>
        <p>Usa datos ficticios para completar esta demostración.</p>
    </div>
    <ol class="checkout-steps" aria-label="Progreso del pedido">
        <li class="step-complete"><span><?= commerce_icon('check') ?></span>Carrito</li>
        <li class="step-current" aria-current="step"><span>2</span>Datos de contacto</li>
        <li><span>3</span>Confirmación</li>
    </ol>
    <?php
    commerce_cart_errors($cart);
    if ($cart['errores'] !== []) {
        ?><p><a class="shop-button button-primary" href="<?= e(qs('carrito')) ?>">Revisar mi carrito</a></p><?php
        return;
    }
    $contact = $_SESSION['commerce_contact'] ?? [];
    ?>
    <div class="checkout-grid">
        <section class="contact-panel" aria-labelledby="contact-title">
            <div class="panel-heading">
                <span class="panel-number">01</span>
                <div><h2 id="contact-title">Datos de contacto</h2><p>Todos los campos son obligatorios.</p></div>
            </div>
            <form class="checkout-form" method="post" action="index.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="pedido_confirmar">
                <input type="hidden" name="clave_confirmacion" value="<?= e(commerce_checkout_key()) ?>">
                <label for="contacto-nombre">Nombre completo <span aria-hidden="true">*</span></label>
                <input id="contacto-nombre" type="text" name="nombre" value="<?= e($contact['nombre']??'') ?>" maxlength="120" placeholder="Cliente de prueba" autocomplete="name" required>
                <label for="contacto-correo">Correo electrónico <span aria-hidden="true">*</span></label>
                <input id="contacto-correo" type="email" name="correo" value="<?= e($contact['correo']??'') ?>" maxlength="150" placeholder="cliente@example.invalid" autocomplete="email" required>
                <label for="contacto-telefono">Teléfono <span aria-hidden="true">*</span></label>
                <input id="contacto-telefono" type="tel" name="telefono" value="<?= e($contact['telefono']??'') ?>" maxlength="30" placeholder="0990000000" autocomplete="tel" required>
                <p class="form-hint">Utiliza un nombre, correo y teléfono ficticios. Este entorno trabaja con datos de prueba.</p>
                <div class="checkout-payment">
                    <span class="panel-number">02</span>
                    <div>
                        <h2>Método de pago</h2><p><strong>Simulación académica</strong></p>
                        <p>El pedido se registra con pago SIMULADO. No se solicitan datos de tarjetas ni comprobantes.</p>
                    </div>
                    <span class="selected-indicator"><?= commerce_icon('check') ?></span>
                </div>
                <button class="shop-button button-primary confirm-button" type="submit">Confirmar pedido SIMULADO </button>
                <p class="submit-note">Obtendrás un número de pedido y un enlace para consultar el registro.</p>
            </form>
        </section>
        <?php commerce_render_summary($cart,true); ?>
    </div>
    <?php
}

function commerce_render_order(?array $order, bool $hasToken): void {
    if (!$hasToken) {
        commerce_render_recent_orders();
        return;
    }
    if ($order === null) {
        ?>
        <section class="empty-state">
            <span class="empty-icon"><?= commerce_icon('search') ?></span>
            <h1>No encontramos este pedido</h1>
            <p>Revisa el enlace de consulta o busca el registro entre los pedidos de tu sesión.</p>
            <a class="shop-button button-primary" href="<?= e(qs('pedido')) ?>">Ver mis pedidos</a>
        </section>
        <?php
        return;
    }
    ?>
    <div class="order-success">
        <span class="success-check"><?= commerce_icon('check') ?></span>
        <span class="eyebrow">PEDIDO REGISTRADO</span>
        <h1>¡Gracias por cuidar de ellos!</h1>
        <p>Tu pedido de prueba <strong><?= e($order['codigo']) ?></strong> quedó guardado correctamente.</p>
        <span class="simulated-badge">Pago SIMULADO</span>
    </div>
    <div class="order-detail-grid">
        <section class="order-detail" aria-labelledby="order-title">
            <div class="order-detail-heading">
                <div><span class="eyebrow">CONSTANCIA DE PEDIDO</span><h2 id="order-title"><?= e($order['codigo']) ?></h2></div>
                <span class="order-status"><?= e($order['estado']) ?></span>
            </div>
            <dl class="order-metadata">
                <div><dt>Fecha y hora</dt><dd><?= e(commerce_display_date($order['creado_en'])) ?></dd></div>
                <div><dt>Contacto de prueba</dt><dd><?= e($order['contacto_nombre']) ?></dd></div>
                <div><dt>Correo electrónico</dt><dd><?= e($order['contacto_email']) ?></dd></div>
                <div><dt>Teléfono</dt><dd><?= e($order['contacto_telefono']) ?></dd></div>
            </dl>
            <div class="order-items-table">
                <table>
                    <caption class="sr-only">Detalle guardado del pedido <?= e($order['codigo']) ?></caption>
                    <thead><tr><th scope="col">Producto</th><th scope="col">Cantidad</th><th scope="col">Precio unitario</th><th scope="col">Importe</th></tr></thead>
                    <tbody>
                        <?php foreach ($order['items'] as $item): ?>
                            <tr><td><?= e($item['nombre']) ?></td><td><?= (int)$item['cantidad'] ?></td><td><?= e(commerce_money((int)$item['precio_centavos'])) ?></td><td><?= e(commerce_money((int)$item['subtotal_centavos'])) ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <dl class="summary-totals order-totals">
                <div><dt>Subtotal</dt><dd><?= e(commerce_money((int)$order['subtotal_centavos'])) ?></dd></div>
                <div><dt>Cargos adicionales</dt><dd><?= e(commerce_money(0)) ?></dd></div>
                <div class="summary-total"><dt>Total <small>USD</small></dt><dd><?= e(commerce_money((int)$order['total_centavos'])) ?></dd></div>
            </dl>
        </section>
        <aside class="order-follow-up">
            <h2>Tu constancia, siempre a mano</h2>
            <p>Guarda este enlace para volver a consultar los datos y los importes registrados del pedido.</p>
            <a class="shop-button button-secondary full-width" href="<?= e(qs('pedido',['token'=>$order['token_consulta']])) ?>">Consultar este pedido </a>
            <a class="shop-button button-primary full-width" href="<?= e(qs('catalogo')) ?>">Volver a la tienda <?= commerce_icon('bag') ?></a>
            <?php commerce_payment_note(); ?>
        </aside>
    </div>
    <?php
}

function commerce_render_recent_orders(): void {
    $orders = commerce_recent_orders();
    ?>
    <div class="shop-page-heading">
        <span class="eyebrow">UN REGISTRO DE CADA CUIDADO</span><h1>Mis pedidos</h1>
        <p>Consulta los pedidos de prueba registrados durante esta sesión.</p>
    </div>
    <?php if ($orders === []): ?>
        <section class="empty-state">
            <span class="empty-icon"><?= commerce_icon('bag') ?></span><h2>Todavía no tienes pedidos</h2>
            <p>Cuando confirmes un pedido, encontrarás su registro y su enlace de consulta aquí.</p>
            <a class="shop-button button-primary" href="<?= e(qs('catalogo')) ?>">Explorar el catálogo </a>
        </section>
    <?php else: ?>
        <section class="recent-orders" aria-label="Pedidos de esta sesión">
            <?php foreach ($orders as $recent): ?>
                <article class="recent-order">
                    <span class="recent-order-icon"><?= commerce_icon('bag') ?></span>
                    <div><h2><?= e($recent['codigo']) ?></h2><p><?= e(commerce_display_date($recent['creado_en'])) ?></p></div>
                    <span class="simulated-badge">Pago SIMULADO</span>
                    <strong><?= e(commerce_money((int)$recent['total_centavos'])) ?></strong>
                    <a class="shop-button button-secondary" href="<?= e(qs('pedido',['token'=>$recent['token_consulta']])) ?>">Ver pedido <span class="sr-only"> <?= e($recent['codigo']) ?></span></a>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
    <?php
}

function render_commerce_page(string $page): void {
    $cart = commerce_cart();
    $tokenValue = $_GET['token'] ?? '';
    $token = is_string($tokenValue) ? $tokenValue : '';
    $order = $page === 'pedido' && $token !== '' ? commerce_order($token) : null;
    if ($page === 'pedido' && $token !== '' && $order === null) http_response_code(404);
    commerce_start_layout($page,$cart);
    match ($page) {
        'carrito' => commerce_render_cart($cart),
        'confirmar' => commerce_render_checkout($cart),
        'pedido' => commerce_render_order($order,$token!==''),
        'nosotros' => commerce_render_about(),
        default => commerce_render_catalog(),
    };
    commerce_end_layout();
}

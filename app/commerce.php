<?php
declare(strict_types=1);

const COMMERCE_MAX_QUANTITY = 999;
const COMMERCE_MAX_ITEMS = 100;
const COMMERCE_MAX_TOTAL_CENTS = 999999999999;

function commerce_to_cents(string $decimal): int
{
    if (!preg_match('/\A([0-9]{1,10})(?:\.([0-9]{1,2}))?\z/', $decimal, $parts)) {
        throw new DomainException('El precio de un producto no es válido.');
    }
    return (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
}

function commerce_decimal(int $centavos): string
{
    return intdiv($centavos, 100) . '.' . str_pad((string) ($centavos % 100), 2, '0', STR_PAD_LEFT);
}

function commerce_money(int $centavos): string
{
    return '$' . number_format(intdiv($centavos, 100), 0, '.', ',') . '.'
        . str_pad((string) ($centavos % 100), 2, '0', STR_PAD_LEFT);
}

function commerce_categories(): array
{
    return select_all('SELECT id_categoria,nombre FROM categorias_comercio ORDER BY id_categoria');
}

function commerce_products(?int $categoryId = null, string $search = ''): array
{
    $sql = 'SELECT p.id_producto,p.id_categoria,p.sku,p.nombre,p.descripcion,p.precio,p.stock,
                   c.nombre AS categoria
            FROM productos_comercio p
            JOIN categorias_comercio c ON c.id_categoria=p.id_categoria
            WHERE p.activo=1';
    $params = [];
    if ($categoryId !== null) {
        $sql .= ' AND p.id_categoria=?';
        $params[] = $categoryId;
    }
    $search = trim(cut($search, 100));
    if ($search !== '') {
        $sql .= ' AND (p.nombre LIKE ? OR p.descripcion LIKE ?)';
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
    }
    $rows = select_all($sql . ' ORDER BY p.id_categoria,p.id_producto', $params);
    foreach ($rows as &$row) {
        $row['id_producto'] = (int) $row['id_producto'];
        $row['id_categoria'] = (int) $row['id_categoria'];
        $row['stock'] = (int) $row['stock'];
        $row['precio_centavos'] = commerce_to_cents((string) $row['precio']);
    }
    unset($row);
    return $rows;
}

function commerce_cart_state(): array
{
    $raw = $_SESSION['commerce_cart'] ?? [];
    $quantities = [];
    $errors = [];
    if (!is_array($raw) || count($raw) > COMMERCE_MAX_ITEMS) {
        return ['quantities' => [], 'errores' => ['El carrito contiene datos inválidos.']];
    }
    foreach ($raw as $id => $quantity) {
        if (!is_int($id) || $id < 1 || $id > 2147483647
            || !is_int($quantity) || $quantity < 1 || $quantity > COMMERCE_MAX_QUANTITY) {
            $errors[] = 'El carrito contiene una cantidad inválida.';
            continue;
        }
        $quantities[$id] = $quantity;
    }
    ksort($quantities, SORT_NUMERIC);
    return ['quantities' => $quantities, 'errores' => array_unique($errors)];
}

function commerce_count(): int
{
    return array_sum(commerce_cart_state()['quantities']);
}

function commerce_cart(): array
{
    $state = commerce_cart_state();
    $cart = [
        'items' => [],
        'errores' => $state['errores'],
        'cantidad_total' => array_sum($state['quantities']),
        'subtotal_centavos' => 0,
        'total_centavos' => 0,
    ];
    if (!$state['quantities']) return $cart;

    $ids = array_keys($state['quantities']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $rows = select_all(
        'SELECT p.id_producto,p.nombre,p.precio,p.stock,p.activo,c.nombre AS categoria
         FROM productos_comercio p JOIN categorias_comercio c ON c.id_categoria=p.id_categoria
         WHERE p.id_producto IN (' . $placeholders . ') ORDER BY p.id_producto',
        $ids
    );
    $products = array_column($rows, null, 'id_producto');
    foreach ($state['quantities'] as $id => $quantity) {
        $product = $products[$id] ?? null;
        $item = [
            'id_producto' => $id,
            'nombre' => $product['nombre'] ?? 'Producto no disponible (#' . $id . ')',
            'categoria' => $product['categoria'] ?? '',
            'precio' => $product['precio'] ?? '0.00',
            'precio_centavos' => $product ? commerce_to_cents((string) $product['precio']) : 0,
            'stock' => (int) ($product['stock'] ?? 0),
            'cantidad' => $quantity,
            'errores' => [],
        ];
        if (!$product || !(int) $product['activo']) {
            $item['errores'][] = $item['nombre'] . ' ya no está disponible. Elimínalo del carrito.';
        } elseif ($quantity > $item['stock']) {
            $item['errores'][] = 'El stock disponible de ' . $item['nombre'] . ' es ' . $item['stock'] . '.';
        }
        $item['subtotal_centavos'] = $item['precio_centavos'] * $quantity;
        $cart['subtotal_centavos'] += $item['subtotal_centavos'];
        $cart['errores'] = array_merge($cart['errores'], $item['errores']);
        $cart['items'][] = $item;
    }
    $cart['total_centavos'] = $cart['subtotal_centavos'];
    if ($cart['total_centavos'] > COMMERCE_MAX_TOTAL_CENTS) {
        $cart['errores'][] = 'El importe del pedido supera el máximo permitido.';
    }
    return $cart;
}

function commerce_cart_fingerprint(): string
{
    return hash('sha256', json_encode(commerce_cart_state()['quantities'], JSON_THROW_ON_ERROR));
}

function commerce_checkout_key(): string
{
    $fingerprint = commerce_cart_fingerprint();
    $key = $_SESSION['commerce_checkout_key'] ?? null;
    if (!is_string($key) || ($_SESSION['commerce_checkout_keys'][$key] ?? null) !== $fingerprint) {
        $key = bin2hex(random_bytes(32));
        $_SESSION['commerce_checkout_key'] = $key;
        $_SESSION['commerce_checkout_keys'][$key] = $fingerprint;
    }
    return $key;
}

function commerce_order(string $token): ?array
{
    if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) return null;
    $order = select_one(
        'SELECT id_pedido,codigo,token_consulta,contacto_nombre,contacto_email,contacto_telefono,
                subtotal,total,estado,pago,creado_en
         FROM pedidos_comercio WHERE token_consulta=?',
        [$token]
    );
    if ($order === null) return null;
    $order['subtotal_centavos'] = commerce_to_cents((string) $order['subtotal']);
    $order['total_centavos'] = commerce_to_cents((string) $order['total']);
    $order['items'] = select_all(
        'SELECT id_producto,nombre,precio_unitario,cantidad
         FROM detalle_pedido_comercio WHERE id_pedido=? ORDER BY id_detalle',
        [$order['id_pedido']]
    );
    foreach ($order['items'] as &$item) {
        $item['id_producto'] = (int) $item['id_producto'];
        $item['cantidad'] = (int) $item['cantidad'];
        $item['precio_centavos'] = commerce_to_cents((string) $item['precio_unitario']);
        $item['subtotal_centavos'] = $item['precio_centavos'] * $item['cantidad'];
    }
    unset($item);
    return $order;
}

function commerce_recent_orders(): array
{
    $tokens = $_SESSION['commerce_order_tokens'] ?? [];
    if (!is_array($tokens)) return [];
    $tokens = array_slice(array_values(array_filter(
        $tokens,
        static fn ($token): bool => is_string($token) && preg_match('/\A[a-f0-9]{64}\z/', $token) === 1
    )), 0, 10);
    if (!$tokens) return [];
    $placeholders = implode(',', array_fill(0, count($tokens), '?'));
    $orders = select_all(
        'SELECT codigo,token_consulta,creado_en,total,estado FROM pedidos_comercio
         WHERE token_consulta IN (' . $placeholders . ') ORDER BY id_pedido DESC LIMIT 10',
        $tokens
    );
    foreach ($orders as &$order) {
        $order['total_centavos'] = commerce_to_cents((string) $order['total']);
    }
    unset($order);
    return $orders;
}

function commerce_post_integer(string $field, int $maximum): int
{
    $value = $_POST[$field] ?? null;
    if (!is_string($value) || !preg_match('/\A[1-9][0-9]{0,9}\z/', $value)
        || (int) $value > $maximum) {
        throw new DomainException($field === 'cantidad'
            ? 'La cantidad debe ser un entero entre 1 y ' . $maximum . '.'
            : 'Selecciona un producto válido.');
    }
    return (int) $value;
}

function commerce_contact(): array
{
    $contact = [];
    foreach (['nombre', 'correo', 'telefono'] as $field) {
        $value = $_POST[$field] ?? '';
        $contact[$field] = is_string($value) ? trim($value) : '';
    }
    $_SESSION['commerce_contact'] = $contact;
    if ($contact['nombre'] === '' || cut($contact['nombre'], 120) !== $contact['nombre']) {
        throw new DomainException('Escribe un nombre de contacto de hasta 120 caracteres.');
    }
    if (strlen($contact['correo']) > 150 || !filter_var($contact['correo'], FILTER_VALIDATE_EMAIL)) {
        throw new DomainException('Escribe un correo electrónico válido.');
    }
    $digits = preg_replace('/[^0-9]/', '', $contact['telefono']);
    if (!preg_match('/\A[0-9+(). -]{7,30}\z/', $contact['telefono'])
        || strlen($digits) < 7 || strlen($digits) > 15) {
        throw new DomainException('Escribe un teléfono de contacto válido.');
    }
    return $contact;
}

function commerce_save_order(array $quantities, string $key, array $contact): string
{
    $connection = db();
    $connection->beginTransaction();
    try {
        // Todos los pedidos toman los productos en el mismo orden antes de revisar el stock.
        $ids = array_keys($quantities);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $products = select_all(
            'SELECT id_producto,nombre,precio,stock,activo FROM productos_comercio
             WHERE id_producto IN (' . $placeholders . ') ORDER BY id_producto FOR UPDATE',
            $ids
        );
        // La primera lectura sin bloqueo ocurre después de esperar por los productos.
        $existing = select_one(
            'SELECT token_consulta FROM pedidos_comercio WHERE clave_confirmacion=?',
            [$key]
        );
        if ($existing) {
            $connection->commit();
            return $existing['token_consulta'];
        }
        if (count($products) !== count($quantities)) {
            throw new DomainException('Un producto del carrito ya no está disponible.');
        }
        $total = 0;
        foreach ($products as &$product) {
            $quantity = $quantities[(int) $product['id_producto']];
            if (!(int) $product['activo'] || (int) $product['stock'] < $quantity) {
                throw new DomainException('No hay stock suficiente de ' . $product['nombre'] . '. Revisa el carrito.');
            }
            $product['precio_centavos'] = commerce_to_cents((string) $product['precio']);
            $product['cantidad'] = $quantity;
            $total += $product['precio_centavos'] * $quantity;
        }
        unset($product);
        if ($total > COMMERCE_MAX_TOTAL_CENTS) {
            throw new DomainException('El importe del pedido supera el máximo permitido.');
        }
        $token = bin2hex(random_bytes(32));
        $code = 'GH-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
        run_sql(
            'INSERT INTO pedidos_comercio
             (codigo,token_consulta,clave_confirmacion,contacto_nombre,contacto_email,contacto_telefono,subtotal,total)
             VALUES (?,?,?,?,?,?,?,?)',
            [$code, $token, $key, $contact['nombre'], $contact['correo'], $contact['telefono'],
             commerce_decimal($total), commerce_decimal($total)]
        );
        $orderId = (int) $connection->lastInsertId();
        $decrement = $connection->prepare(
            'UPDATE productos_comercio SET stock=stock-? WHERE id_producto=? AND activo=1 AND stock>=?'
        );
        $detail = $connection->prepare(
            'INSERT INTO detalle_pedido_comercio (id_pedido,id_producto,nombre,precio_unitario,cantidad)
             VALUES (?,?,?,?,?)'
        );
        foreach ($products as $product) {
            $quantity = $product['cantidad'];
            $decrement->execute([$quantity, $product['id_producto'], $quantity]);
            if ($decrement->rowCount() !== 1) {
                throw new DomainException('El stock ha cambiado. Revisa el carrito antes de confirmar.');
            }
            $detail->execute([
                $orderId, $product['id_producto'], $product['nombre'],
                commerce_decimal($product['precio_centavos']), $quantity,
            ]);
        }
        $connection->commit();
        return $token;
    } catch (PDOException $exception) {
        if ($connection->inTransaction()) $connection->rollBack();
        if ($exception->getCode() === '23000') {
            $existing = select_one('SELECT token_consulta FROM pedidos_comercio WHERE clave_confirmacion=?', [$key]);
            if ($existing) return $existing['token_consulta'];
        }
        throw $exception;
    } finally {
        if ($connection->inTransaction()) $connection->rollBack();
    }
}

function commerce_finish_order(string $key, string $token): never
{
    if (!isset($_SESSION['commerce_completed_keys'][$key])
        && ($_SESSION['commerce_checkout_keys'][$key] ?? null) === commerce_cart_fingerprint()) {
        unset($_SESSION['commerce_cart']);
    }
    $_SESSION['commerce_completed_keys'][$key] = $token;
    if (($_SESSION['commerce_checkout_key'] ?? null) === $key) {
        unset($_SESSION['commerce_checkout_key']);
    }
    $tokens = $_SESSION['commerce_order_tokens'] ?? [];
    $_SESSION['commerce_order_tokens'] = array_slice(array_values(array_unique(array_merge([$token], $tokens))), 0, 10);
    flash('Pedido confirmado. El pago de esta demostración es simulado.');
    go('pedido', ['token' => $token]);
}

function handle_commerce_post(): never
{
    $returnPage = 'carrito';
    try {
        $action = $_POST['action'] ?? '';
        if ($action === 'pedido_confirmar') {
            $returnPage = 'confirmar';
            $key = $_POST['clave_confirmacion'] ?? null;
            if (!is_string($key) || !preg_match('/\A[a-f0-9]{64}\z/', $key)
                || !isset($_SESSION['commerce_checkout_keys'][$key])) {
                throw new DomainException('La confirmación ha caducado. Revisa el pedido e inténtalo de nuevo.');
            }
            $existing = select_one('SELECT token_consulta FROM pedidos_comercio WHERE clave_confirmacion=?', [$key]);
            if ($existing) commerce_finish_order($key, $existing['token_consulta']);
            if ($_SESSION['commerce_checkout_keys'][$key] !== commerce_cart_fingerprint()) {
                throw new DomainException('El carrito ha cambiado. Revisa el pedido antes de confirmarlo.');
            }
            $contact = commerce_contact();
            $returnPage = 'carrito';
            $state = commerce_cart_state();
            if ($state['errores']) throw new DomainException(implode(' ', $state['errores']));
            if (!$state['quantities']) throw new DomainException('Agrega productos antes de confirmar el pedido.');
            $token = commerce_save_order($state['quantities'], $key, $contact);
            commerce_finish_order($key, $token);
        }

        $id = commerce_post_integer('id_producto', 2147483647);
        $state = commerce_cart_state();
        if ($state['errores']) throw new DomainException(implode(' ', $state['errores']));
        $quantities = $state['quantities'];
        if ($action === 'carrito_eliminar') {
            unset($quantities[$id]);
        } elseif ($action === 'carrito_agregar' || $action === 'carrito_actualizar') {
            $quantity = commerce_post_integer('cantidad', COMMERCE_MAX_QUANTITY);
            if ($action === 'carrito_agregar') $quantity += $quantities[$id] ?? 0;
            if ($quantity > COMMERCE_MAX_QUANTITY) {
                throw new DomainException('Puedes añadir hasta ' . COMMERCE_MAX_QUANTITY . ' unidades por producto.');
            }
            if ($action === 'carrito_actualizar' && !isset($quantities[$id])) {
                throw new DomainException('El producto ya no está en el carrito.');
            }
            $product = select_one('SELECT stock FROM productos_comercio WHERE id_producto=? AND activo=1', [$id]);
            if (!$product || $quantity > (int) $product['stock']) {
                throw new DomainException('La cantidad solicitada supera el stock disponible.');
            }
            if (!isset($quantities[$id]) && count($quantities) >= COMMERCE_MAX_ITEMS) {
                throw new DomainException('El carrito alcanzó el máximo de productos diferentes.');
            }
            $quantities[$id] = $quantity;
        } else {
            throw new DomainException('Operación de tienda no reconocida.');
        }
        $_SESSION['commerce_cart'] = $quantities;
        unset($_SESSION['commerce_checkout_key']);
        flash('Carrito actualizado.');
        go('carrito');
    } catch (DomainException $exception) {
        flash($exception->getMessage(), 'error');
        go($returnPage);
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        flash('No se pudo completar la operación. Revisa el carrito e inténtalo de nuevo.', 'error');
        go($returnPage);
    }
}

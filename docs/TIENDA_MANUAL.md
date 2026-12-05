# Garras y Huellas · Manual de la tienda

## Acceso

[Tienda](https://garras-y-huellas-production.up.railway.app/) · [Administración](https://garras-y-huellas-production.up.railway.app/admin) · [Código](https://github.com/jorgesanaguaray/garras-y-huellas)

Los clientes se registran desde «Registrarme». El formulario público siempre crea clientes, nunca administradores. La migración conserva el acceso del administrador anterior con su contraseña existente. Las cuentas del antiguo personal clínico no obtienen acceso administrativo a la tienda.

Los correos están desactivados por decisión del propietario. Se puede comprar sin verificar el email; el sistema no lo marca como verificado. La recuperación automática por correo también está desactivada. Un administrador puede restablecer el acceso desde Clientes o Administradores.

## Operación desde el panel

1. **Categorías:** crea las familias de productos, como Alimentos, Accesorios o Juguetes. Solo necesitas indicar nombre, descripción y disponibilidad.
2. **Productos:** agrega nombre, código único, categoría, precio, descripción, fotografía y existencias iniciales. Desactiva su disponibilidad para ocultarlo de la tienda.
3. **Ajustar existencias:** introduce el nuevo total y un motivo. Movimientos de inventario conserva el saldo anterior, posterior y responsable.
4. **Pedidos:** consulta contacto, dirección, artículos, cantidades, precios históricos y total. Avanza de confirmado a en preparación, enviado y entregado. Cancelar devuelve stock una sola vez. El cliente solo puede cancelar su propio pedido antes de la preparación.
5. **Clientes y Administradores:** consulta cuentas, desactiva accesos y restablece contraseñas. La gestión de administradores no está disponible para clientes.
6. **Pagos de prueba, Correos y Actividad:** revisa resultados y acciones sin consultar código ni tablas de MySQL.
7. **Configuración de la tienda:** edita textos comerciales, contacto, misión, visión y logotipo.

Las categorías desactivadas ocultan sus productos. Editar el precio o nombre de un producto no modifica pedidos anteriores. «Catálogo» es el nombre de la página pública que reúne todos los productos; no es un nivel adicional que debas administrar.

## Compra de demostración

Inicia sesión, busca productos, agrega cantidades al carrito y confirma los datos de entrega. Tarjeta ficticia aprobada: **4242 4242 4242 4242**. Tarjeta ficticia rechazada: **4000 0000 0000 0002**. Usa fecha futura y código de tres cifras. Solo se admiten estas tarjetas de prueba; no uses tarjetas bancarias reales.

No existe cobro bancario. Una aprobación guarda el pedido y reduce inventario en una transacción; un rechazo no crea pedido ni reduce stock. Repetir la misma confirmación no duplica la compra. No se conservan el número completo de tarjeta ni el código de seguridad. El cliente consulta sus compras en Mis pedidos.

## Instalación local

La aplicación actual está en `tienda/`. Requiere PHP 8.2 o superior con intl, mbstring, zip y PDO MySQL, Composer y MySQL. Desde esa carpeta:

```powershell
composer install
Copy-Item .env.example .env
# Configura la conexión MySQL en .env.
# En una instalación nueva define SHOP_OWNER_EMAIL, SHOP_OWNER_NAME y SHOP_OWNER_PASSWORD.
php artisan key:generate
php artisan shop:install
php artisan filament:assets
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8010
```

No se requiere Node ni Vite para las vistas actuales. `php artisan test` ejecuta las pruebas con SQLite en memoria sin modificar la información comercial.

## Despliegue y persistencia

Railway construye el Dockerfile de la raíz con PHP 8.3 y Apache. Solo publica `tienda/public`. Los archivos PHP originales de la raíz quedan como antecedente y no se sirven en este despliegue.

MySQL conserva los datos y las nuevas tablas usan el prefijo `shop_`. El arranque aplica migraciones e importa el catálogo y pedidos anteriores de forma idempotente. No elimina tablas anteriores ni reemplaza cambios hechos en el nuevo panel al reiniciar.

Las nuevas fotografías se guardan en el bucket privado **imagenes** de Railway. La aplicación las sirve mediante enlaces firmados temporales. Las fotografías iniciales se incluyen como archivos estáticos. Las claves del bucket permanecen en variables privadas del servicio.

| Variable | Configuración |
| --- | --- |
| APP_KEY | Clave privada persistente, conservar entre despliegues |
| APP_ENV / APP_DEBUG | production / false |
| APP_URL | URL HTTPS pública |
| DB_CONNECTION / DB_TABLE_PREFIX | mysql / shop_ |
| VET_DB_HOST, VET_DB_PORT, VET_DB_NAME, VET_DB_USER, VET_DB_PASS | Conexión existente; también se admiten DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME y DB_PASSWORD |
| SESSION_DRIVER / CACHE_STORE / QUEUE_CONNECTION | database |
| SESSION_SECURE_COOKIE | true en producción HTTPS |
| SHOP_MAIL_ENABLED / SHOP_REQUIRE_EMAIL_VERIFICATION | false / false actualmente |
| SHOP_STORAGE_DRIVER / SHOP_STORAGE_VISIBILITY | s3 / private en Railway; local / public para desarrollo |
| AWS_ACCESS_KEY_ID, AWS_SECRET_ACCESS_KEY, AWS_BUCKET, AWS_ENDPOINT, AWS_DEFAULT_REGION | Referencias privadas al bucket |

Para una tienda nueva sin administrador anterior, `SHOP_OWNER_EMAIL`, `SHOP_OWNER_NAME` y `SHOP_OWNER_PASSWORD` permiten crear el propietario una sola vez. Los reinicios no cambian su contraseña. No publiques credenciales, `.env`, registros o archivos de clientes en Git.

## Correo preparado para activación futura

Configura un proveedor SMTP y remitente autorizado en MAIL_*, activa `SHOP_MAIL_ENABLED=true` y despliega. El arranque inicia el trabajador cuando está activado. Para exigir verificación antes del acceso, activa también `SHOP_REQUIRE_EMAIL_VERIFICATION=true`. Los enlaces están firmados y caducan; el panel registra estados y permite reintentos.

No actives el requisito sin un proveedor funcional. «Desactivado» significa que no se envió el mensaje, no que fue entregado.

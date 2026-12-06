# Garras y Huellas · Manual de la tienda

## Acceso

[Tienda](https://garras-y-huellas-production.up.railway.app/) · [Administración](https://garras-y-huellas-production.up.railway.app/admin) · [Código](https://github.com/jorgesanaguaray/garras-y-huellas)

Los clientes se registran desde «Registrarme». El formulario público siempre crea clientes, nunca administradores. La migración conserva el acceso del administrador anterior con su contraseña existente. Las cuentas del antiguo personal clínico no obtienen acceso administrativo a la tienda.

Los correos están desactivados por decisión del propietario. Se puede comprar sin verificar el email; el sistema no lo marca como verificado. La recuperación automática por correo también está desactivada. Un administrador puede restablecer el acceso desde Clientes o Administradores.

## Operación desde el panel

1. **Categorías:** crea las familias de productos, como Alimentos, Accesorios o Juguetes. Solo necesitas indicar nombre, descripción y disponibilidad.
2. **Productos:** agrega nombre, código único, categoría, precio, descripción, fotografía y existencias iniciales. Desactiva su disponibilidad para ocultarlo de la tienda.
3. **Ajustar existencias:** introduce el nuevo total y un motivo. Movimientos de inventario conserva el saldo anterior, posterior y responsable.
4. **Pedidos:** consulta contacto, dirección, artículos, cantidades, precios históricos y total. **Descargar factura PDF** descarga el documento de ese pedido. Avanza de confirmado a en preparación, enviado y entregado. Cancelar devuelve stock una sola vez. El cliente solo puede cancelar su propio pedido antes de la preparación.
5. **Clientes y Administradores:** consulta cuentas, desactiva accesos y restablece contraseñas. La gestión de administradores no está disponible para clientes.
6. **Pagos de prueba, Correos y Actividad:** revisa resultados y acciones sin consultar código ni tablas de MySQL.
7. **Configuración de la tienda:** edita textos comerciales, contacto, misión, visión y logotipo.

### IVA y entrega

En **Mi tienda** configura la tarifa general del IVA, las modalidades de entrega y sus tarifas. La configuración inicial ofrece retiro gratis, envío local de USD 3 y envío nacional de USD 5. Puedes desactivar modalidades y editar los plazos estimados. El umbral opcional para envío gratis está desactivado inicialmente; si lo configuras, se compara con el subtotal de productos sin IVA.

En **Productos**, el precio es la base sin IVA. El selector de IVA permite usar la tarifa general de la tienda o una tarifa específica del artículo. El catálogo informa si se añade IVA o si el producto tiene tarifa 0%. Los tres alimentos balanceados iniciales (perro adulto, gato adulto y cachorro) se configuran con 0%; los otros artículos heredan inicialmente la tarifa general de 15%. La tarifa de cada producto se puede cambiar desde el panel.

La compra muestra el subtotal, las bases por tarifa, el IVA, el costo final de entrega y el total antes de confirmar. El IVA se redondea a centavos por línea de producto. La tarifa de entrega se usa como importe final y no se vuelve a incrementar con IVA. Por ejemplo: alimento de USD 18,50 con IVA 0% y pelota de USD 5,75 con IVA 15%, más envío nacional de USD 5, dan subtotal USD 24,25, IVA USD 0,86 y total USD 30,11.

El cliente elige retiro, envío local o envío nacional. Los envíos requieren dirección, ciudad y provincia; puede añadir instrucciones de entrega. Los plazos son estimados de la tienda, no un seguimiento de transportista. Los importes se recalculan en el servidor; si cambian después de abrir la compra, el cliente debe revisar y volver a confirmar el total actualizado.

Cada pedido conserva los precios, tarifas e importes con los que se confirmó. Los pedidos anteriores a esta mejora mantienen sus totales y muestran que el IVA no fue desglosado. La constancia imprimible, la factura PDF y el detalle del panel utilizan esos importes guardados; no son una factura electrónica del SRI. Los correos permanecen desactivados.

Referencias de la configuración inicial: [SRI, alimentos nutricionales para mascotas con IVA 0%](https://www.sri.gob.ec/detalle-noticias?idnoticia=1125&marquesina=1) y [SRI, circular sobre la tarifa general de 15%](https://www.sri.gob.ec/o/sri-portlet-biblioteca-alfresco-internet/descargar?id=236482f4-6125-42fd-b073-62c99d08233d&nombre=NAC-DGECCGC25-00000006.pdf).

Las categorías desactivadas ocultan sus productos. Editar el precio o nombre de un producto no modifica pedidos anteriores. «Catálogo» es el nombre de la página pública que reúne todos los productos; no es un nivel adicional que debas administrar.

## Compra de demostración

Inicia sesión y busca productos. En cada tarjeta del catálogo cambia la cantidad con los botones **+ / −** o escribiendo el número: se guarda automáticamente, sin pulsar «Agregar» ni «Actualizar». Los productos que aún no están añadidos empiezan en **0**. Puedes seguir eligiendo otros productos sin salir del catálogo.

El botón flotante **Ver carrito**, situado abajo a la derecha, permanece visible al desplazarte por las páginas de la tienda. Su contador muestra el total de unidades guardadas, no solo el número de productos distintos. Mientras se guarda un cambio muestra **Guardando…**; espera a que termine antes de abrir el carrito.

Al volver al catálogo o al detalle de un producto, el selector muestra la cantidad guardada en el carrito. Cambiarla sustituye el total de ese artículo y no suma unidades por repetir el mismo número. Para retirarlo, cambia la cantidad a **0**: se elimina automáticamente desde el catálogo, el detalle o el carrito. También puedes usar **Eliminar** dentro del carrito. Si el producto todavía no estaba añadido, dejarlo en 0 no envía cambios al servidor.

En el carrito, cambia la cantidad con el campo numérico o los botones de cantidad: se guarda automáticamente y se recalculan el precio de la línea, el subtotal, el IVA y el total. Puedes bajar hasta 0 para retirar esa línea; mientras se procesa su eliminación, sus controles quedan bloqueados brevemente. Espera a que termine de guardarse antes de continuar a la compra. Si una cantidad supera las existencias, se muestra el motivo y se conserva la última cantidad confirmada. **Eliminar** retira únicamente ese artículo. Si se pierde la conexión y no se puede confirmar el estado, usa **Revisar carrito** o recarga antes de continuar. Sin JavaScript se mantiene un botón **Actualizar** como alternativa.

En el catálogo, el detalle y el carrito, escribir una cantidad fuera del rango disponible muestra inmediatamente el aviso junto al campo y lo resalta en rojo. Ese valor no se guarda ni cambia los importes, y no bloquea la navegación. Corrige el número para guardarlo automáticamente; si sales del campo con una cantidad inválida, se recupera la última cantidad confirmada o la que ya se estaba guardando. **Guardando…** aparece únicamente mientras hay cambios válidos pendientes de confirmar.

Confirma los datos de entrega. Tarjeta ficticia aprobada: **4242 4242 4242 4242**. Tarjeta ficticia rechazada: **4000 0000 0000 0002**. Usa fecha futura y código de tres cifras. Solo se admiten estas tarjetas de prueba; no uses tarjetas bancarias reales.

No existe cobro bancario. Una aprobación guarda el pedido y reduce inventario en una transacción; un rechazo no crea pedido ni reduce stock. Repetir la misma confirmación no duplica la compra. No se conservan el número completo de tarjeta ni el código de seguridad. El cliente consulta sus compras en Mis pedidos.

## Descargar factura PDF

Desde **Mis pedidos**, abre **Ver pedido** y pulsa **Descargar factura PDF**. El navegador descarga directamente un archivo llamado `Factura-NUMERO-DEL-PEDIDO.pdf`. También puedes seguir usando **Imprimir constancia**.

El administrador dispone de **Descargar factura PDF** en cada fila de **Administración → Pedidos**, incluidos los pedidos históricos. El documento contiene los datos de la tienda, el cliente y la entrega; los artículos y cantidades; los precios guardados; el IVA, envío y total; el estado del pedido y los números de página. Los pedidos cancelados se identifican claramente. Los importes antiguos se conservan sin recalcular impuestos con las tarifas actuales.

Cada cliente solo puede descargar sus propios pedidos y los administradores activos pueden descargar los pedidos de la tienda. Los PDF se generan al solicitarlos, sin guardar copias en una carpeta pública y sin enviar correos.

El documento se identifica como **Factura de demostración**, porque los pagos son simulados. No es un comprobante tributario ni acredita un cobro bancario.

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

Para comprobar también la sincronización del carrito, ejecuta `node --test tests/js/cart.test.cjs` desde `tienda/`. Node solo se utiliza para estas pruebas, no para servir la tienda.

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

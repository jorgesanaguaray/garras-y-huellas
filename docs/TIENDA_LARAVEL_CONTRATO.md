# Nueva tienda Garras y Huellas

Aplicación Laravel 12 y Filament 5 en `tienda/`. PHP 8.2 compatible con XAMPP. La instalación anterior se conserva como antecedente; no se borran tablas clínicas ni compras históricas. Producción continuará en el dominio Railway existente cuando las pruebas pasen.

## Decisión del usuario

El 5 de diciembre de 2026 el usuario indicó que, por ahora, no se envíen correos. Implementar infraestructura de correos y controles de estado, desactivados por configuración. No afirmar que un correo fue verificado o enviado si no ocurrió. El acceso del cliente funcionará mientras `SHOP_REQUIRE_EMAIL_VERIFICATION=false` y `SHOP_MAIL_ENABLED=false`.

## Contrato compartido

- Base MySQL existente; conexión Laravel con `DB_TABLE_PREFIX=shop_` (predeterminado). La conexión `legacy` usa las mismas credenciales sin prefijo y solo lee los datos anteriores durante la importación explícita e idempotente. Nunca usar migrate:fresh sobre esta base.
- Código en `tienda/app`, vistas en `tienda/resources/views`, assets existentes copiados a `tienda/public/assets`. El servidor publica únicamente `tienda/public`.
- `User`: name,email,password,role (`admin`,`customer`),is_active,email_verified_at,phone,address. Registro público crea customer; admins por invitación autorizada. Implementa MustVerifyEmail y FilamentUser. Ninguna cuenta pública elige rol.
- `Category`: name,slug,description,is_active. `Product`: category_id,name,slug,sku,description,price_cents,stock,low_stock_threshold,is_active,image_path. El dinero es entero en centavos; el stock se cambia mediante servicio transaccional y movimiento, no una actualización sin historial. Catálogos ya no es un nivel administrable: las antiguas tablas y referencias se conservan únicamente como datos históricos. La visibilidad depende del producto y su categoría.
- `Order`: user_id nullable para anteriores,number,checkout_key único,customer_name,customer_email,customer_phone,shipping_address,subtotal_cents,shipping_cents,total_cents,status (`confirmed`,`preparing`,`shipped`,`delivered`,`cancelled`),payment_status (`approved`),payment_last_four,notes,confirmed_at,cancelled_at. Todos los pagos actuales son simulados. No persistir PAN ni CVV. Pedidos aprobados idempotentes; rechazos en `PaymentAttempt` sin descontar stock.
- `OrderItem`: order_id,product_id nullable,product_name,sku,unit_price_cents,quantity,line_total_cents. Snapshot histórico.
- `PaymentAttempt`: user_id,order_id nullable,checkout_key,card_last_four,status (`approved`,`declined`),reason,amount_cents; sin PAN/CVV.
- `InventoryMovement`: product_id,user_id nullable,order_id nullable,type (`initial`,`in`,`sale`,`adjustment`,`return`),before_stock,quantity (signed),after_stock,reason.
- `AuditEvent`: user_id nullable,event,subject_type,subject_id nullable,description,metadata JSON sin secretos.
- `EmailDelivery`: user_id nullable,order_id nullable,kind,recipient,subject,status (`disabled`,`pending`,`sent`,`failed`),attempts,error,sent_at,payload cifrado/oculto, idempotency_key único. El panel muestra estado/reintentar y nunca tokens secretos.
- `StoreSetting`: singleton id1,name,tagline,contact_email,phone,address,about,mission,vision,logo_path,currency=USD. Formularios sin configuración técnica visible al cliente.
- Relaciones en inglés: product.category,order.user,order.items,item.product,inventoryMovement.product/user/order.
- Servicios de dominio `CheckoutService::checkout(User $user,array $quantities,array $contact,array $card,string $key): Order`, `InventoryService::adjust(Product $product,int $newStock,string $reason,?User $actor=null): Product`, `OrderService::transition(Order $order,string $status,?User $actor=null): Order`. Errores de negocio mediante ValidationException. Ordenar locks por product_id. Cancelación devuelve stock una única vez. Cambios de estados auditados; no borrado físico de pedidos.
- Servicio raíz `TransactionalMailService::orderConfirmation(Order $order): void`, `::sendVerification(User $user): void`, `::passwordReset(User $user,string $token): void`; desactivado registra disabled, no envío ni falso éxito. Despachar después de commit.
- Rutas cliente: `catalog` GET /catalogo, `product.show` GET /producto/{product:slug}, `about` GET /nosotros, `cart` GET /carrito, `cart.add` POST /carrito/agregar/{product}, `cart.update` PATCH /carrito/{product}, `cart.remove` DELETE /carrito/{product}, `checkout` GET /comprar, `checkout.store` POST /comprar, `orders` GET /mis-pedidos, `orders.show` GET /mis-pedidos/{order}, `orders.cancel` POST /mis-pedidos/{order}/cancelar, `profile` GET /mi-cuenta, `profile.update` PATCH /mi-cuenta. Root gestiona auth y middleware; agente de interfaz crea controlador StorefrontController para estas rutas comerciales y vistas shop/*.
- Vistas auth compartidas layout `layouts.store`. Layout recibe StoreSetting via View composer `$store`; helpers PHP no globales preferir `App\Support\Money::format(int)` (USD). Root añade auth/*.blade.php usando ese layout; agente frontend proporciona sus secciones y estilos.
- Filament panel `/admin`, rol admin activo. Recursos catálogos, categorías, productos, pedidos, clientes, inventario, auditoría, correos, ajustes de tienda; métricas. Roles verificados en servidor/policies. No registro público de admin. Estados legibles en español.
- Imágenes subidas en disco public persistente (storage/app/public) o S3; no escribirlas en filesystem efímero de producción. Importación inicial usa rutas `assets/productos/...` y URL resuelta por Product::imageUrl(): string.
- Tarjetas permitidas de demostración: 4242424242424242 aprobada y 4000000000000002 rechazada. El formulario indica uso exclusivo de tarjetas de prueba. Validar vencimiento futuro y CVV de prueba, sin almacenarlos. No conectar procesadores reales.

## Propiedad de archivos durante implementación

- Agente dominio: modelos excepto User, migración comercial, servicios Checkout/Inventory/Order, importación/seed, Money, policies comerciales y pruebas de dominio.
- Agente panel: Filament recursos/páginas/widgets/provider y pruebas del panel. Sin tocar User, migraciones ni servicios dominio.
- Agente interfaz: StorefrontController, resources/views/shop/*, layouts/store, public/css/shop.css. Sin tocar auth, rutas, modelos ni Filament.
- Raíz: dependencias, configuración, User, auth/routes/middleware, correo, despliegue, integración y QA.

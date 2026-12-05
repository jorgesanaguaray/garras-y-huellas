# Verificación de la tienda

Fecha: 5 de diciembre de 2026, America/Guayaquil.

## Pruebas automáticas

Se aprobaron 42 pruebas de permisos de acceso, registro sin elevación de rol, correo desactivado, verificación opcional, límite de contraseñas, revocación de sesiones, privacidad de pedidos, carrito por usuario, formularios del panel, inventario, cancelaciones, compra idempotente, rechazo de tarjeta, importación repetible e imágenes privadas mediante enlaces firmados. Las pruebas usan SQLite en memoria. La ejecución local se realiza con PHP 8.2 y las extensiones intl y zip habilitadas; la imagen pública usa PHP 8.3.

## Pruebas en la dirección pública

- El acceso sin sesión abre el inicio de sesión.
- La cuenta administrativa anterior mantiene su acceso y ve los módulos comerciales.
- Un producto ficticio se creó desde el panel con fotografía, precio y stock. La imagen se guardó en el bucket privado de Railway.
- Una cuenta ficticia se registró desde el formulario público sin recibir ni requerir correo de verificación.
- La tarjeta ficticia rechazada mostró el error sin crear pedido.
- La tarjeta ficticia aprobada creó el pedido **GH-261205-AD9C0B7132** por **USD 1,00** con un artículo de prueba.
- La cancelación conservó el historial y devolvió la unidad al inventario.
- Después de un nuevo despliegue se conservaron la fotografía, el producto, el pedido y la cuenta. La imagen cargó correctamente desde la ruta firmada `/archivos/` de la aplicación.
- La cuenta de cliente recibió un 403 al intentar acceder a Administración.
- El panel mostró dos notificaciones como «Envío desactivado», con cero intentos y sin fecha de envío.
- Al terminar se desactivaron el producto y la cuenta ficticios. El catálogo volvió a mostrar los ocho productos originales, sin imágenes rotas. El pedido cancelado permanece como evidencia identificable.

El pedido y su cuenta usan datos ficticios; no existió cobro bancario ni envío de mensajes. La [captura de la compra](evidencias/compra-publica.jpg) muestra el resultado del flujo público.

Capturas adicionales: [catálogo público](evidencias/catalogo-publico.jpg), [panel administrativo](evidencias/panel-publico.jpg) y [correos desactivados](evidencias/correos-desactivados.jpg).

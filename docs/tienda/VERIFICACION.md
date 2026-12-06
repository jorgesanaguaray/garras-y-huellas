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

## Actualización de IVA y entrega

Se verificaron 69 pruebas de la compra ampliada, incluyendo tarifas mixtas de IVA, redondeo entero por línea, métodos de entrega, envío gratis opcional, configuración desde el panel, exportación CSV, importes históricos, rechazo de precios modificados, datos de entrega malformados y constancias. Las notificaciones se probaron con correo y colas simulados; el envío real continúa desactivado.

En MySQL local se compararon productos, existencias, pedidos, artículos y movimientos antes y después de la migración, sin cambios en sus valores originales. Se asignó IVA 0% a los tres alimentos balanceados identificados; los demás productos usan inicialmente la tarifa general de 15%, editable desde el panel.

La prueba de compra local **GH-261205-B237F79EAE** combinó alimento de USD 18,50 con IVA 0% y pelota de USD 5,75 con IVA 15%. El resumen mostró subtotal USD 24,25, IVA USD 0,86 y totales de USD 25,11 con retiro, USD 28,11 con envío local y USD 30,11 con envío nacional. Se confirmó con tarjeta ficticia y se consultó el mismo desglose en el panel administrativo. Al cancelar, se devolvieron las unidades al inventario y se conservaron los importes del pedido.

## Carrito automático

Se corrigió la pérdida de artículos causada por cantidades de formularios guardadas como texto. Las cantidades enteras válidas de sesiones anteriores se recuperan y normalizan. Las operaciones comparten un bloqueo de sesión, incluidas las consultas desde otras pestañas, para evitar que una respuesta guarde un carrito antiguo.

Se aprobaron las 78 pruebas del servidor (768 aserciones) y las dos pruebas adicionales de controles y alternativa sin JavaScript (25 aserciones): 80 pruebas en total. También se comprobó la sintaxis de `cart.js` con Node.

Tres pruebas adicionales de JavaScript ejecutan el archivo real del carrito y comprueban que los avisos entre pestañas consulten únicamente el estado necesario, sin iniciar consultas repetitivas. La prueba concurrente reprodujo el fallo en la revisión anterior y pasó con la corrección.

La prueba local en navegador añadió dos alimentos y tres pelotas desde el catálogo sin cambiar de página. El contador mostró cinco unidades. Desde el carrito se cambiaron ambas cantidades a tres y cuatro, respectivamente: las líneas pasaron a USD 55,50 y USD 23,00; el subtotal a USD 78,50, el IVA a USD 3,45 y el total a USD 81,95. Al recargar se conservaron las cantidades. Introducir 99 pelotas mostró una validación y restableció las cuatro confirmadas, sin afectar el alimento. Eliminar la pelota retiró solo esa línea y recalculó el total. No se creó ningún pedido ni se modificaron existencias durante estas comprobaciones.

También se añadió una correa desde el detalle del producto en otra pestaña mientras se editaba el alimento en el carrito. La nueva línea apareció sin recargar ni perder la cantidad editada. Al terminar se retiraron los artículos agregados en esta sesión de prueba; la consola no registró errores.

## Cantidades recordadas en el catálogo

Se aprobaron 85 pruebas PHP (945 aserciones) y ocho pruebas JavaScript. Los selectores del catálogo y del detalle parten de 0 si el artículo no está en el carrito. En cero, el botón queda deshabilitado con fondo gris. Un producto ya añadido muestra su cantidad actual y permite sustituirla mediante «Actualizar carrito», sin sumar unidades por repetir la misma selección.

En el navegador local se comprobó la transición 0 → 1 → 0, el botón gris, el agregado de tres pelotas sin redirección y la repetición de la misma selección sin duplicar unidades. Tras editar el carrito a cinco y luego a cuatro, regresar con «Atrás» recuperó la cantidad guardada, también cuando el navegador restauró HTML antiguo sin bfcache. El detalle mostró cuatro unidades. Después de eliminar el artículo, el catálogo volvió a 0 con el botón deshabilitado. Se retiraron únicamente los artículos de la prueba, sin crear pedidos ni modificar existencias.

## Eliminación automática al elegir cero

Se aprobaron 91 pruebas PHP (1083 aserciones) y 14 pruebas JavaScript. Elegir 0 elimina la línea del carrito tanto mediante la selección total del catálogo como mediante la actualización del propio carrito. La operación es idempotente, mantiene los demás artículos, recalcula importes y no modifica existencias ni pedidos. También permite retirar un producto que ya no está disponible.

Las pruebas del navegador local añadieron dos alimentos y tres pelotas. Poner la pelota en 0 desde el catálogo la eliminó automáticamente: el contador pasó de cinco a dos y el carrito conservó únicamente los alimentos, con total USD 37,00. Dos pulsaciones de «−» en el alimento del carrito lo llevaron a 0 y mostraron el carrito vacío. Al volver al catálogo, ambos selectores mostraron 0 y la consola no registró errores.

Las regresiones JavaScript verifican que un campo temporalmente vacío no se interprete como cero, que un cambio de 0 a una cantidad positiva antes de guardarse cancele la eliminación pendiente y que elegir 0 mientras se añade un producto espere a la primera petición antes de retirarlo. No se reintentan añadidos de forma automática después de una pérdida de conexión.

## Cantidades automáticas y carrito flotante

Se aprobaron 93 pruebas PHP (1125 aserciones) y 22 pruebas JavaScript. El catálogo y el detalle guardan cada cantidad válida automáticamente después de una breve pausa al editar. No muestran botones normales de agregar ni actualizar; los botones manuales se conservan únicamente como alternativa sin JavaScript. Las cantidades se envían como totales y las respuestas del servidor actualizan el contador, sin duplicar unidades.

El acceso al carrito es un único botón flotante, visible incluso con cero unidades. Se mantiene dentro de la pantalla al desplazarse, muestra las unidades guardadas y avisa mientras se están guardando cambios. Se comprobó su posición fija en el navegador local y en una vista móvil de 390 × 844, sin desbordamiento horizontal.

La prueba local escribió dos alimentos y tres pelotas sin pulsar «Agregar»: el contador pasó a cinco unidades y el carrito mostró subtotal USD 54,25, IVA USD 2,59 y total USD 56,84. Desde el detalle de la pelota se cambió a cuatro y el contador pasó a seis; elegir cero la retiró y dejó dos unidades. También se verificó la eliminación desde el carrito y se retiraron todos los artículos utilizados en la prueba, sin crear pedidos ni modificar existencias. La consola no registró errores.

Las regresiones cubren cantidades rápidas, varios productos, ediciones mientras hay peticiones pendientes, restauración de páginas, sesiones vencidas y recuperación de conexión sin repetir escrituras. Una entrada temporalmente vacía durante el guardado no se convierte en una eliminación, y una caída de existencias permite corregir o retirar el artículo sin bloquear indefinidamente el carrito flotante.

## Descarga de factura PDF

Se aprobaron 102 pruebas PHP (1196 aserciones), incluidas nueve pruebas de descarga e interfaz. Se verificaron archivos PDF reales, encabezados privados y nombres seguros, acceso del propietario, denegación a otros clientes y cuentas desactivadas, acceso del administrador a pedidos históricos, escape de textos e importes guardados. Descargar el documento no cambió pedidos, artículos, pagos ni inventario.

La revisión visual utilizó datos ficticios en SQLite en memoria, sin modificar la base comercial. Se generaron pedidos normales, cancelados, históricos y de 40 artículos. Los tres primeros quedaron en una página y el de 40 artículos en cuatro, con encabezados de tabla repetidos, numeración y pie en todas las páginas. La extracción comprobó que ningún carácter quedara fuera de los límites del papel; también se revisaron todas las páginas renderizadas como imágenes.

Desde **Mis pedidos** en el navegador local se descargó `Factura-GH-261205-B237F79EAE.pdf`: firma `%PDF-`, una página, número correcto, total guardado USD 30,11 y aviso de pedido cancelado. La página del pedido permaneció abierta y la consola no registró errores. El documento está rotulado como factura de demostración y pago simulado.

## Validación inmediata de cantidades — 6 de diciembre de 2026

Se corrigió el bloqueo de navegación causado por tratar una cantidad inválida como un cambio pendiente de guardar. El aviso y el resaltado del campo aparecen en el evento de entrada, antes de perder el foco. Los borradores inválidos conservan el importe confirmado, no envían peticiones de escritura ni bloquean el carrito flotante o el acceso a la compra. Las peticiones válidas en curso mantienen su protección hasta terminar.

Se aprobaron las 30 pruebas JavaScript ejecutando el archivo real del carrito. Ocho regresiones nuevas comprueban el aviso inmediato y `aria-invalid`, navegación disponible, ausencia de escrituras inválidas, corrección con guardado automático, independencia entre productos, actualización del rango al cambiar las existencias y restauración de la cantidad enviada si el usuario sale del campo durante una petición. También se comprobó la sintaxis de JavaScript y la ausencia de errores de espacio en el diff. Esta modificación no cambia archivos PHP ni el esquema de datos.

En el navegador local, con 35 pelotas disponibles y dos guardadas, escribir 99 mostró el aviso con el campo todavía enfocado; el carrito siguió habilitado y mostró dos unidades. Corregir a tres guardó el cambio automáticamente. En el carrito, escribir 99 conservó la línea de USD 17,25 y el total de USD 19,84, con acceso a la compra disponible. Salir del campo recuperó las tres unidades confirmadas. Cambiar a dos recalculó la línea a USD 11,50, el IVA a USD 1,73 y el total a USD 13,23. Se retiraron los artículos agregados para la prueba y la consola no registró errores. No se crearon pedidos ni se modificaron existencias.

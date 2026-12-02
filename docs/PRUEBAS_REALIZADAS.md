# Verificación de Garras y Huellas

La verificación de la Unidad 2 utiliza PHP 8.2, PDO MySQL y MariaDB de XAMPP. Las pruebas crean bases temporales y las eliminan al terminar. Las baterías históricas de 13 pruebas funcionales, 4 del instalador y 10 de publicación se ejecutaron el 28 de noviembre de 2026 y conservan sus registros originales. Las verificaciones visuales posteriores se describen con su propia fecha.

## Comercio y continuidad

`node pruebas/comercio.mjs` superó 13 comprobaciones. Incluyen catálogo de ocho productos y dos categorías, agregar dos artículos, modificar cantidades, eliminar, bloquear exceso de stock, confirmar y consultar un pedido persistente y rechazar contacto incompleto. Las comprobaciones adicionales cubren reintentos sin duplicación, entradas inválidas, protección CSRF, privacidad, compra simultánea de la última unidad, migración repetible y acceso a los cinco módulos clínicos con una cuenta configurada por consola.

## Instalación y despliegue

`node pruebas/despliegue.mjs` superó cuatro comprobaciones. El instalador crea el sistema en una base vacía, conserva registros clínicos y pedidos cuando se repite, rechaza una instalación clínica parcial y coordina dos instaladores simultáneos con un bloqueo de MySQL.

Las tres bases temporales de la batería de despliegue se eliminaron. La migración comercial conserva precios y existencias al ejecutarse nuevamente.

## Publicación en Railway

El sitio público superó diez comprobaciones HTTP adicionales, registradas en `docs/unidad2/resultados_publicacion.json`. Se verificaron HTTPS, las protecciones de la cookie, carrito y recálculo, un pedido simulado persistido en MySQL, consulta independiente mediante su enlace privado, rechazo de identificadores incorrectos, CSRF y bloqueo de rutas internas. La API anónima de GitHub confirmó que el repositorio de `jorgesanaguaray` es público. Los enlaces están en `docs/unidad2/PUBLICACION.md`.

## Interfaz y documento

Se recorrió la tienda en navegador, se verificaron los importes USD 25.75, USD 62.75 y USD 55.50 y se consultó el pedido registrado. La validación de una cantidad superior a las existencias mostró un mensaje claro. La vista móvil de 375 píxeles no mostró desbordamiento horizontal.

Las capturas se encuentran en `docs/unidad2/evidencias`. El informe se actualizó el 1 de diciembre con ocho figuras y se revisó visualmente en las 14 páginas exportadas desde Word. Contiene 12 páginas de desarrollo más portada y bibliografía.

La versión final completa la plantilla DOCX proporcionada, con Calibri y cabeceras verdes. Se conservaron los catorce marcadores, la numeración 1–12, las cuatro geometrías de sección y las partes de estilos y numeración del documento de referencia. La comprobación detallada está en `docs/unidad2/resultados_plantilla.json`.

La semilla SQL publicada contiene cuentas ficticias sin contraseñas utilizables. Las cuentas del personal se configuran localmente mediante `tools/crear_usuario.php`.

## Página Quiénes somos del 1 de diciembre de 2026

Se verificó la nueva ruta pública `index.php?page=nosotros` en el servidor local. Contiene misión, visión, valores, información del proyecto, los cinco integrantes y cuatro preguntas frecuentes. Las cinco fotografías originales de 420 × 420 píxeles se copiaron sin alteraciones y no contienen metadatos EXIF. Se comprobaron su carga, los enlaces del menú y del pie, las anclas y la apertura de preguntas mediante teclado.

La revisión visual cubrió anchos de 1280, 768, 375 y 320 píxeles, sin desbordamiento horizontal. Un producto agregado al carrito se conservó al visitar Quiénes somos y regresar al carrito, con total USD 18,50; después se retiró el artículo de la sesión de prueba, sin registrar pedidos ni modificar existencias. La consola del navegador no mostró errores ni avisos durante el recorrido.

## Catálogo fotográfico del 1 de diciembre de 2026

Las ocho imágenes proporcionadas se integraron en catálogo y carrito conservando sus bytes originales. Se actualizaron las descripciones de marca, sabor, color y presentación mediante `sql/catalogo_fotografias.sql`, con condiciones que preservan las descripciones personalizadas. Los precios de demostración permanecen iguales.

La batería aislada `pruebas/catalogo_fotografias.mjs` superó tres casos: preparación desde la semilla anterior, actualización conservando precio y stock modificados, descripción personalizada y pedido con detalle, y repetición idempotente. La base temporal se eliminó. Al aplicar la revisión a la instalación local también se contrastaron las huellas de productos y pedidos: no cambiaron precios, existencias, identificadores ni detalles históricos.

En navegador se verificaron las ocho fotografías cargadas, imágenes completas sin recortes, filtros por categoría y miniatura del collar en el carrito por USD 7,25. Se revisaron anchos de 1280, 375 y 320 píxeles sin desbordamiento horizontal y sin errores de consola. El artículo de la sesión de prueba se retiró al terminar; no se registraron compras adicionales.

## Evidencias públicas e informe del 1 de diciembre de 2026

Las figuras 1 a 6 se recapturaron en el sitio publicado con las fotografías actuales: catálogo, carrito de USD 25,75, modificación a USD 62,75, eliminación del collar con total de USD 55,50, validación de cantidad y constancia. La figura 5 registra la validación HTML nativa al intentar 25 unidades con máximo 24: el navegador bloqueó el envío. El rechazo del servidor corresponde a la prueba histórica P04, no a esa captura. Las imágenes se obtuvieron en distintos momentos y sus existencias visibles pueden diferir.

Se registró y consultó el pedido público `GH-261201-FDD505FAAB`, con tres unidades de alimento para perro adulto a USD 18,50 y total USD 55,50. La operación utilizó contacto ficticio, pago SIMULADO y retiro en clínica; no procesó dinero real. Las capturas omiten el enlace privado de consulta y las credenciales. Esta comprobación no modifica los resultados de las baterías históricas del 28 de noviembre.

Las figuras 7 y 8 muestran Quiénes somos, misión, visión y los cinco integrantes con sus fotografías. La evidencia adicional `07_movil.jpg` se obtuvo con viewport de 390 píxeles; el ancho de contenido y el ancho de desplazamiento fueron ambos de 375 píxeles, sin desbordamiento horizontal.

El informe conserva la plantilla verde y Calibri, doce apartados numerados, once tablas, cuatro secciones de Word y catorce marcadores. Incluye ocho capturas y un diagrama. El renderizador empaquetado no encontró `soffice.exe`; se exportó el documento desde Microsoft Word a PDF y se convirtió con Poppler del runtime incluido. Se inspeccionaron las catorce imágenes de página a tamaño original, sin cortes, superposiciones ni tablas truncadas. La referencia DOCX retenida conserva su SHA-256 registrado.

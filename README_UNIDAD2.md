# Garras y Huellas y su módulo de compras

Proyecto académico de Sistemas de Información Avanzada, Unidad 2, grupo 6 de 6SB. La tienda amplía el sistema veterinario de la Unidad 1 con ocho productos ficticios en las categorías Alimentos y Accesorios, carrito y pedidos persistentes. El pago aparece como SIMULADO en la confirmación y en el pedido.

[Abrir la tienda pública](https://garras-y-huellas-production.up.railway.app/) · [Repositorio en GitHub](https://github.com/jorgesanaguaray/garras-y-huellas)

La página [Quiénes somos](https://garras-y-huellas-production.up.railway.app/index.php?page=nosotros) presenta el propósito, misión, visión y valores de Garras y Huellas, el equipo con sus cinco fotografías y preguntas frecuentes. Se accede desde el menú y el pie de página. Sus perfiles describen las responsabilidades académicas del proyecto.

## Ejecutar en XAMPP

Se requiere Apache, PHP 8.2 o superior con PDO MySQL y MySQL o MariaDB con InnoDB. El módulo utiliza PHP, HTML y CSS locales. No requiere descargar paquetes de JavaScript.

1. Extraer la carpeta `garras_y_huellas` en `C:\xampp\htdocs`.
2. Iniciar Apache y MySQL en XAMPP.
3. Si existe la base de la Unidad 1, conservarla. En una instalación nueva, importar `sql/garras_huellas.sql` en phpMyAdmin. Ese archivo de instalación inicial contiene instrucciones DROP y debe utilizarse exclusivamente en una base de demostración nueva.
4. Comprobar `config.php`. Admite `VET_DB_HOST`, `VET_DB_PORT`, `VET_DB_NAME`, `VET_DB_USER` y `VET_DB_PASS` mediante variables del entorno. El valor predeterminado corresponde a XAMPP local.
5. Ejecutar la migración aditiva desde PowerShell en la carpeta del proyecto.

```powershell
& C:\xampp\php\php.exe tools\instalar_comercio.php
```

También se puede importar `sql/comercio.sql` desde phpMyAdmin después de seleccionar la base correcta. La migración se puede repetir y conserva el stock, los precios y los pedidos ya registrados.

Después de la semilla, importar también `sql/catalogo_fotografias.sql` para actualizar las descripciones según las fotografías del catálogo. El instalador por consola ejecuta ambos archivos automáticamente. La revisión solo reemplaza descripciones originales de la semilla y conserva textos personalizados, precios, existencias y pedidos.

6. Abrir [la tienda local](http://localhost/garras_y_huellas/). El catálogo y las compras de prueba funcionan como visitante.

## Recorrido de compra

Elegir productos, agregarlos al carrito, cambiar cantidades o retirar artículos, revisar el total y continuar a la confirmación. Usar nombres ficticios y correos de prueba como `comprador@example.invalid`. Se solicita nombre, correo y teléfono. El pedido recibe un código y se guarda en MariaDB junto con su detalle.

Los importes se expresan en USD. Los precios son finales para esta demostración. No se añaden impuestos, descuentos ni cargos de envío. La entrega propuesta es retiro en clínica. Subtotal y total coinciden.

El enlace de consulta permite recuperar el pedido desde otro navegador. Contiene un identificador secreto y debe conservarse de forma privada. La página Pedidos muestra los últimos diez pedidos de la sesión actual. No existe una búsqueda pública de pedidos por nombre o correo.

## Acceso del personal

El enlace Personal abre los módulos clínicos y utiliza las cuentas de la instalación existente. El ZIP entregable no incluye contraseñas ni hashes de acceso. En una instalación nueva, las filas ficticias de usuarios conservan sus relaciones con las citas, pero carecen de una contraseña utilizable.

Para establecer una cuenta local, definir en el entorno `VET_SETUP_EMAIL`, `VET_SETUP_NAME`, `VET_SETUP_PASSWORD` y `VET_SETUP_ROLE`, y ejecutar el siguiente comando. El rol debe existir en la tabla roles. La contraseña requiere entre 10 y 72 bytes. El comando puede actualizar y activar el correo indicado.

```powershell
& C:\xampp\php\php.exe tools\crear_usuario.php
```

Las variables deben introducirse localmente. Evitar copiarlas al informe, a capturas o a archivos compartidos.

## Pruebas reproducibles

La batería usa Node.js 20 o superior y los ejecutables PHP y MySQL de XAMPP. Crea una base temporal con un nombre aleatorio y la elimina al terminar. La cuenta de base de datos necesita permiso para crear esa base de prueba.

```powershell
node pruebas\comercio.mjs
node pruebas\despliegue.mjs
```

Se pueden establecer `VET_PHP_BIN` y `VET_MYSQL_BIN` para otras ubicaciones. Los resultados se escriben en `docs/unidad2/resultados_pruebas.json`. P01 a P06 corresponden a las pruebas de la consigna. Las comprobaciones adicionales cubren reintentos, cantidades malformadas, CSRF, privacidad, concurrencia y repetición de la migración.

La publicación en Railway se comprobó con diez pruebas HTTP adicionales, registradas en `docs/unidad2/resultados_publicacion.json`. El script `pruebas/publicacion.mjs` requiere `VET_PUBLIC_URL` explícito y registra un pedido simulado por ejecución. Ejecutarlo nuevamente modifica el stock del catálogo de demostración.

`node pruebas/catalogo_fotografias.mjs` comprueba la actualización de descripciones, la conservación de datos personalizados y pedidos y la repetición de la instalación en una base temporal. Su registro independiente está en `docs/unidad2/resultados_catalogo_fotografias.json`.

## Estructura

| Archivo | Responsabilidad |
|---|---|
| `index.php` | Rutas públicas de compra y rutas del sistema clínico |
| `app/commerce.php` | Carrito en sesión, validaciones y transacciones de pedidos |
| `app/commerce_views.php` | Catálogo, carrito, confirmación y consulta |
| `app/about_views.php` | Página pública Quiénes somos, equipo y preguntas frecuentes |
| `assets/commerce.css` | Presentación adaptable a escritorio y móvil |
| `assets/about.css` y `assets/equipo/` | Presentación de la página informativa y fotos proporcionadas por el equipo |
| `assets/productos/` | Ocho fotografías proporcionadas para catálogo y carrito |
| `sql/comercio.sql` | Cuatro tablas nuevas y catálogo ficticio |
| `sql/catalogo_fotografias.sql` | Revisión protegida de las descripciones de la semilla |
| `tools/instalar_comercio.php` | Instalación aditiva por consola |
| `tools/crear_usuario.php` | Configuración local de acceso del personal |
| `pruebas/comercio.mjs` | Pruebas con almacenamiento real en una base temporal |
| `docs/unidad2/` | Evidencias, resultados y guía de exposición |

## Integridad y límites

El servidor obtiene los precios desde la base y calcula en centavos enteros. Al confirmar, bloquea los productos en un orden estable, comprueba existencias, registra la cabecera y el detalle y descuenta stock en una transacción. La clave única de confirmación evita duplicar el pedido ante un reintento. Los formularios usan un token CSRF. Las consultas emplean parámetros preparados.

Los pedidos son simulados, no acreditan pagos bancarios y utilizan información ficticia. La disponibilidad se vuelve a comprobar al confirmar. El carrito no reserva stock. El módulo no envía correos ni procesa tarjetas. La aplicación permite una demostración académica pública y también se puede ejecutar localmente.

Desde el 1 de diciembre de 2026, el catálogo usa las ocho fotos proporcionadas y descripciones acordes con sus marcas y características visibles. Los precios conservan sus valores de demostración; no son cotizaciones de mercado. La ficha de Master Cat corresponde a venta por 1 kg y aclara que la imagen muestra un empaque de referencia de 20 kg. Las fotografías originales se conservan sin cambios de formato ni contenido.

## Documentación y entrega

El informe editable se encuentra en `docs/unidad2/Informe_Unidad2_Garras_y_Huellas.docx` en el repositorio y se incluye en `docs/unidad2` del ZIP. La guía de exposición está en `docs/unidad2/GUIA_EXPOSICION.md`. El informe identifica las responsabilidades asignadas a los integrantes y los componentes entregados en cada área.

El informe final completa la plantilla DOCX proporcionada: conserva Calibri, títulos y cabeceras verdes, numeración 1–12 y las tablas de identificación, evidencias, pruebas, riesgos, indicadores y contribuciones. Sus 14 páginas, con 12 páginas de desarrollo más portada y bibliografía, se exportaron desde Word y se revisaron visualmente. `docs/unidad2/resultados_plantilla.json` registra el método y las comprobaciones de formato y conservación de la referencia.

Las ocho figuras del informe utilizan capturas actualizadas del sitio público del 1 de diciembre de 2026: seis estados comerciales con las nuevas fotografías y dos evidencias de Quiénes somos, misión, visión y equipo. El pedido de demostración `GH-261201-FDD505FAAB` contiene tres unidades de alimento por USD 55,50, con pago SIMULADO. Las capturas documentan momentos distintos de la publicación; el stock visible puede variar. La validación HTML de la figura 5 se distingue de la prueba del servidor P04. Los registros de 13 pruebas funcionales, 4 del instalador y 10 de publicación conservan su fecha histórica del 28 de noviembre.

La evidencia móvil adicional `07_movil.jpg` se comprobó con viewport de 390 píxeles y área de contenido de 375 píxeles, sin desbordamiento horizontal. Se incluye en el paquete de evidencias y complementa las ocho figuras del documento.

Para volver a completar esa plantilla con Python, Pillow y lxml, indicar la ruta al DOCX original. El constructor comprueba su huella antes de producir una copia y conserva el archivo original. La salida debe revisarse visualmente antes de reemplazar el informe del repositorio.

```powershell
python tools/adaptar_informe_plantilla.py --plantilla "Tarea_Unidad2_S6_S7_S8.docx"
```

Para regenerar el paquete desde el workspace de preparación se utiliza `tools/preparar_entrega.py` con Python. Este comando reúne los archivos necesarios y elimina credenciales del contenido de instalación que incorpora al ZIP.

## Herramientas y autoría

Se utilizó Codex para apoyar implementación, pruebas y documentación. El equipo es responsable de revisar el código, reproducir la demostración y comprender los resultados. Las referencias técnicas se registran en el informe.

# Verificación de Garras y Huellas

La verificación de la Unidad 2 utiliza PHP 8.2, PDO MySQL y MariaDB de XAMPP. Las pruebas crean bases temporales y las eliminan al terminar. El registro del resultado está en `docs/unidad2/resultados_pruebas.json` y `docs/unidad2/resultados_despliegue.json`.

## Comercio y continuidad

`node pruebas/comercio.mjs` superó 13 comprobaciones. Incluyen catálogo de ocho productos y dos categorías, agregar dos artículos, modificar cantidades, eliminar, bloquear exceso de stock, confirmar y consultar un pedido persistente y rechazar contacto incompleto. Las comprobaciones adicionales cubren reintentos sin duplicación, entradas inválidas, protección CSRF, privacidad, compra simultánea de la última unidad, migración repetible y acceso a los cinco módulos clínicos con una cuenta configurada por consola.

## Instalación y despliegue

`node pruebas/despliegue.mjs` superó cuatro comprobaciones. El instalador crea el sistema en una base vacía, conserva registros clínicos y pedidos cuando se repite, rechaza una instalación clínica parcial y coordina dos instaladores simultáneos con un bloqueo de MySQL.

Las tres bases temporales de la batería de despliegue se eliminaron. La migración comercial conserva precios y existencias al ejecutarse nuevamente.

## Interfaz y documento

Se recorrió la tienda en navegador, se verificaron los importes USD 25.75, USD 62.75 y USD 55.50 y se consultó el pedido registrado. La validación de una cantidad superior a las existencias mostró un mensaje claro. La vista móvil de 375 píxeles no mostró desbordamiento horizontal.

Las seis capturas se encuentran en `docs/unidad2/evidencias`. El informe Word fue abierto en Word, exportado para comprobación y revisado visualmente en sus 13 páginas. Contiene 11 páginas de desarrollo más portada y bibliografía.

La semilla SQL publicada contiene cuentas ficticias sin contraseñas utilizables. Las cuentas del personal se configuran localmente mediante `tools/crear_usuario.php`.

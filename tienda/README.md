# Garras y Huellas · Laravel y Filament

La aplicación actual se encuentra en esta carpeta. Consulta [el manual](../docs/TIENDA_MANUAL.md) para instalarla y administrar la tienda.

Requisitos: PHP 8.2+, intl, mbstring, zip, PDO MySQL, Composer y MySQL. No requiere compilar Vite. Copia `.env.example` a `.env`, configura MySQL y el propietario inicial, ejecuta `composer install`, `php artisan key:generate`, `php artisan shop:install`, `php artisan filament:assets`, `php artisan storage:link` y `php artisan serve --port=8010`.

Ejecuta `php artisan test` para validar permisos, autenticación, formularios del panel, carrito, stock, compras y cancelaciones. Las pruebas usan SQLite en memoria.

El pago utiliza exclusivamente tarjetas ficticias y no cobra dinero. Los correos están desactivados de forma predeterminada.

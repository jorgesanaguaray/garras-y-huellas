# Despliegue de Garras y Huellas

El Dockerfile actual publica la tienda Laravel 12 y Filament 5 ubicada en `tienda/`, con PHP 8.3, Apache y MySQL. Sigue el [manual actual](../docs/TIENDA_MANUAL.md) para sus variables, almacenamiento de imágenes y operación. Los correos permanecen desactivados por decisión del propietario.

## Antecedente del despliegue PHP original

El contenedor conserva PHP 8.2, Apache y PDO MySQL. El mismo Dockerfile puede ejecutarse en un alojamiento que admita contenedores y una base MySQL o MariaDB accesible.

## Variables de conexión

Configura estas variables en el servicio web con los valores de su base de datos.

| Variable | Contenido |
|---|---|
| `VET_DB_HOST` | Nombre del servidor de base de datos |
| `VET_DB_PORT` | Puerto MySQL, habitualmente `3306` |
| `VET_DB_NAME` | Base de datos existente seleccionada para la aplicación |
| `VET_DB_USER` | Usuario con permisos sobre esa base |
| `VET_DB_PASS` | Contraseña del usuario de base de datos |
| `VET_SECURE_COOKIES` | Establecer `1` cuando el sitio público usa HTTPS detrás del proxy del alojamiento |
| `PORT` | Puerto HTTP interno, entre `1` y `65535`. El valor predeterminado es `8080` |

En Railway, agrega un servicio MySQL y un servicio web desde el repositorio. El servicio web detecta el Dockerfile. Sus variables pueden referenciar las del servicio llamado `MySQL`.

```text
VET_DB_HOST=${{MySQL.MYSQLHOST}}
VET_DB_PORT=${{MySQL.MYSQLPORT}}
VET_DB_NAME=${{MySQL.MYSQLDATABASE}}
VET_DB_USER=${{MySQL.MYSQLUSER}}
VET_DB_PASS=${{MySQL.MYSQLPASSWORD}}
```

Genera un dominio público para el servicio web y verifica el catálogo, el carrito y una confirmación de prueba. Mantén el servicio MySQL en la red privada del proyecto. La documentación oficial describe la detección del Dockerfile y las variables de conexión. [Dockerfiles de Railway](https://docs.railway.com/builds/dockerfiles), [MySQL de Railway](https://docs.railway.com/databases/mysql)

## Inicialización

El arranque verifica la base de datos hasta quince veces, con dos segundos entre intentos. Si faltan las seis tablas clínicas, instala sus tablas y registros iniciales. Si todas existen, conserva su contenido. Si encuentra una instalación clínica parcial, se detiene y muestra el motivo para que se revise la base de datos. La migración comercial se ejecuta de manera idempotente y conserva las existencias y los pedidos.

Para ejecutar la misma inicialización manualmente en el contenedor, usa `php tools/instalar_sistema.php`.

Las cuentas iniciales requieren configurar una contraseña personal mediante `tools/crear_usuario.php`. Para crear o activar explícitamente una cuenta durante el arranque, define `VET_SETUP_ON_START=1` junto con `VET_SETUP_EMAIL`, `VET_SETUP_NAME`, `VET_SETUP_PASSWORD` y `VET_SETUP_ROLE`. El rol debe existir, por ejemplo `Administrador`. La contraseña admite entre 10 y 72 bytes. Elimina estas variables de configuración de cuenta después de verificar el acceso para que los siguientes arranques conserven su contraseña actual.

## Recursos gratuitos

El plan Free documentado por Railway incluye un dólar de uso por mes, hasta tres servicios, un volumen de 0,5 GB y dominio Railway sin tarjeta. Los servicios duermen cuando están inactivos y se detienen al agotar el crédito mensual. El periodo inicial de prueba tiene sus propias condiciones. Comprueba el plan y los recursos disponibles en la cuenta antes de crear servicios. [Plan Free de Railway](https://docs.railway.com/pricing/free-plan)

Render también admite el Dockerfile. Su servicio gratuito usa almacenamiento efímero y requiere una base MySQL externa para mantener los pedidos, o un servicio MySQL con disco de pago. Configura Apache mediante `PORT` y las mismas variables de base de datos. [Docker en Render](https://render.com/docs/docker), [Servicios gratuitos de Render](https://render.com/docs/free), [MySQL en Render](https://render.com/docs/deploy-mysql)

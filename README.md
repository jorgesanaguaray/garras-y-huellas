# Garras y Huellas · Tienda de mascotas

La aplicación actual utiliza **Laravel 12, Filament 5 y MySQL**. Está en [tienda/](tienda/) y se publica con el Dockerfile de la raíz. Incluye cuentas de clientes, catálogo, carrito, pago simulado, pedidos, inventario y administración visual. Los correos están desactivados por indicación del propietario.

Consulta el [manual de instalación, operación y despliegue](docs/TIENDA_MANUAL.md). Accede a la [tienda](https://garras-y-huellas-production.up.railway.app/) o al [panel](https://garras-y-huellas-production.up.railway.app/admin).

## Antecedentes de la versión PHP original

**Proyecto académico de Programación 4, adaptado para la Tarea Autónoma 2 de Sistemas de Información Avanzada.**

La Unidad 2 incorpora una tienda pública con catálogo, carrito y pedidos simulados. Consulta [README_UNIDAD2.md](README_UNIDAD2.md) para instalar las tablas comerciales, ejecutar las pruebas y preparar la entrega. La raíz del sitio abre la tienda y el enlace Personal conduce a los módulos clínicos.

La [tienda pública](https://garras-y-huellas-production.up.railway.app/) funciona en Railway con PHP y MySQL. El código está en [GitHub del proyecto](https://github.com/jorgesanaguaray/garras-y-huellas). La configuración de despliegue está documentada en [deploy/README.md](deploy/README.md).

Este proyecto es **una reconstrucción nueva** basada en la documentación del sistema anterior; no se recuperó el código fuente ni la base de datos originales. La documentación describe una clínica interna llamada **Garras y Huellas** (Quito, Ecuador) con gestión de **clientes, mascotas, citas, historial clínico, usuarios y roles**, en **HTML/CSS/JavaScript + PHP 8 + MySQL 8 + PDO**, arquitectura MVC.

> **Advertencia de integridad académica:** todos los registros entregados son **DATOS SIMULADOS PARA FINES ACADÉMICOS**. No se deben presentar como registros históricos reales. Los nombres y correos de la base de datos SQL son ficticios y se usaron dominios de prueba. El archivo CSV exportado de clientes elimina datos personales; el exportado de atenciones elimina el contenido clínico.

## Archivos principales

| Archivo o carpeta | Función |
|---|---|
| `index.php` | Punto de entrada, enrutamiento y vistas del sistema real PHP/MySQL. |
| `app/bootstrap.php` | PDO, sesión, CSRF, funciones comunes y validación. |
| `app/actions.php` | Operaciones de registro y actualización con roles. |
| `app/views.php` | Vistas, formularios, tablas y dashboard. |
| `app/exportar.php` | Exportación CSV sin datos personales ni contenido clínico. |
| `assets/` | Diseño CSS, interacciones JS. |
| `config.php` | Configuración de conexión MySQL. |
| `sql/garras_huellas.sql` | Base de datos + claves foráneas + registros simulados + cuentas de demostración. |
| `datos_powerbi/` | 6 CSV con datos simulados y campos anonimizados. |
| `demo/index.html` | Demostración local con datos en el navegador, sin PHP/MySQL. |
| `Vista_Previa_Garras_y_Huellas.html` | La misma demostración en **un único archivo HTML**. |
| `docs/` | Guía BI y esquema de datos. |
| `generar_datos.py` | Script reproducible para regenerar datos sintéticos. |

## OPCIÓN 1: ver la demostración sin instalar nada

1. Descomprime el ZIP.
2. Abre `Vista_Previa_Garras_y_Huellas.html` con Chrome, Firefox o Edge (doble clic).
3. Navega por los módulos; registra o edita clientes, mascotas, citas, historiales y usuarios en modo de demostración.
4. Los cambios se guardan en `localStorage` del navegador; no están compartidos con otros equipos ni guardados en MySQL.
5. Usa **Descargar CSV** en cada módulo para obtener una exportación simplificada. Para Power BI, se recomienda utilizar los archivos de `datos_powerbi/`.

Esta vista previa es una **demostración local de interfaz y lógica**, no tiene autenticación ni control de roles seguros; **no debe usarse con información real**.

## OPCIÓN 2: ejecutar el sistema PHP + MySQL con XAMPP

### Requisitos

- Windows con **XAMPP** instalado (Apache, PHP 8.x, MySQL/MariaDB y phpMyAdmin).
- Navegador web actualizado.
- Extensión **PDO MySQL** habilitada en PHP (incluida habitualmente en XAMPP).

### Paso a paso

1. Descomprime `garras_y_huellas.zip`.
2. Copia **la carpeta `garras_y_huellas` completa** dentro de `C:\xampp\htdocs\`. La ruta final será similar a `C:\xampp\htdocs\garras_y_huellas\index.php`.
3. Abre **XAMPP Control Panel** e inicia **Apache** y **MySQL**.
4. Ingresa a `http://localhost/phpmyadmin/`.
5. Selecciona **Importar** y carga `C:\xampp\htdocs\garras_y_huellas\sql\garras_huellas.sql`. El script crea la base de datos `garras_huellas`, sus tablas y los datos de demostración.
6. Abre `config.php` y verifica la conexión. En XAMPP predeterminado se usa `host=127.0.0.1`, `port=3306`, `username=root` y `password` vacía. Si tu instalación es diferente, edita esos valores.
7. Abre **http://localhost/garras_y_huellas/**.
8. Para los módulos clínicos, selecciona Personal e inicia sesión con una cuenta configurada localmente.

**IMPORTANTE:** el SQL contiene instrucciones `DROP TABLE IF EXISTS` dentro de la base `garras_huellas`. **No lo importes sobre una base con datos que quieras conservar**. Está diseñado para una instalación académica nueva.

### Acceso del personal

Los roles disponibles son Administrador, Veterinario y Recepcionista. Las credenciales se configuran localmente mediante `tools/crear_usuario.php`, según los pasos de [README_UNIDAD2.md](README_UNIDAD2.md). El ZIP de la Unidad 2 elimina los hashes de la semilla en su copia de instalación. La tienda funciona como visitante.

### Permisos por rol

- **Administrador:** todas las páginas y operaciones. Puede crear usuarios y eliminar atenciones clínicas.
- **Recepcionista:** consulta general, registra y edita clientes, mascotas y citas; solo consulta historiales.
- **Veterinario:** consulta clientes y mascotas, gestiona citas y registra/edita historiales; no administra usuarios.

### Problemas habituales

- **No conecta a MySQL:** comprueba que MySQL esté iniciado y la contraseña en `config.php`.
- **Base inexistente:** vuelve a importar el archivo SQL en phpMyAdmin.
- **Error PDO:** habilita la extensión `pdo_mysql` en la configuración de PHP de XAMPP.
- **Página en blanco:** revisa el log de errores de Apache/PHP.
- **Cambios no se ven:** confirma que abriste `http://localhost/garras_y_huellas/`, no la vista previa HTML.

## Datos simulados para Power BI

El proyecto contiene:

| Archivo | Registros | Uso |
|---|---:|---|
| `clientes.csv` | 42 | Clientes codificados y fecha de registro. |
| `mascotas.csv` | 68 | Pacientes codificados, especies y vinculación con clientes. |
| `citas.csv` | 130 | Hechos/eventos: fecha, veterinario, estado y motivo. |
| `atenciones.csv` | 74 | Metadatos de atenciones sin diagnóstico ni tratamiento. |
| `usuarios.csv` | 4 | Personal codificado, vinculación con roles. |
| `roles.csv` | 3 | Catálogo de roles. |

**Relaciones recomendadas en Power BI:** `Clientes[id_cliente]` 1 → * `Mascotas[id_cliente]`; `Mascotas[id_mascota]` 1 → * `Citas[id_mascota]`; `Usuarios[id_usuario]` 1 → * `Citas[id_veterinario]`; `Roles[id_rol]` 1 → * `Usuarios[id_rol]`; `Citas[id_cita]` 1 → * `Atenciones[id_cita]` (si existen valores compatibles). Usa una dirección de filtro desde las dimensiones a los hechos.

Consulta [docs/GUIA_POWER_BI.md](docs/GUIA_POWER_BI.md) para el desarrollo completo de la tarea, ejemplos DAX, cuatro indicadores y controles de calidad.

## Alcance y límites

Incluido: login y sesiones PHP, contraseñas cifradas mediante hash, roles, CRUD básico, relaciones MySQL, panel descriptivo, exportaciones. **No incluido:** portal para propietarios, pagos, inventario avanzado, facturación, historias clínicas de pacientes reales, automatizaciones externas ni un `.pbix` de Power BI. El `.pbix` debe elaborarse en Power BI Desktop a partir de los CSV, tal como exige la guía.

La versión PHP se diseñó para uso educativo local; **no se ha auditado para producción**. Para manejar datos médicos reales harían falta políticas de acceso más estrictas, registro de auditoría, respaldo seguro, consentimiento, cifrado donde corresponda y pruebas adicionales.

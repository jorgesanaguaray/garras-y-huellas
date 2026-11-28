# Publicación verificada

Fecha de comprobación: 28 de noviembre de 2026.

- [Repositorio público en la cuenta de Jorge](https://github.com/jorgesanaguaray/garras-y-huellas), rama `main`.
- [Tienda pública con HTTPS](https://garras-y-huellas-production.up.railway.app/).
- PHP 8.2 y Apache en un contenedor Docker; MySQL 8 con volumen persistente en Railway.
- MySQL utiliza la red privada del proyecto, sin dominio ni proxy TCP público.

La comprobación anónima devolvió HTTP 200 tanto en el catálogo como en la API pública del repositorio. Railway informó ambos servicios en línea. Las diez pruebas de `resultados_publicacion.json` comprobaron catálogo, cookie segura, carrito, recálculo, eliminación, registro de un pedido simulado por USD 5,75, recuperación desde otra sesión, privacidad y protección de archivos internos. Se utilizaron exclusivamente contactos ficticios. Los identificadores privados de consulta se omitieron del registro público.

Las 13 pruebas funcionales locales y las 4 de instalación se ejecutaron en bases temporales separadas. Sus cantidades, existencias y KPI corresponden a esas bases de prueba; el catálogo público tiene su propio inventario de demostración.

Los cambios enviados a `main` se despliegan automáticamente. La disponibilidad depende de los recursos y del crédito del plan Free de Railway. El sitio no procesa pagos reales.

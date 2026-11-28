# Exposición de Garras y Huellas para la Unidad 2

Duración total prevista de cinco minutos. El equipo distribuye la intervención según las responsabilidades asignadas. Abrir el catálogo publicado antes de empezar, ensayar el recorrido y utilizar exclusivamente contacto ficticio.

[Tienda pública](https://garras-y-huellas-production.up.railway.app/) · [Código en GitHub](https://github.com/jorgesanaguaray/garras-y-huellas)

| Tiempo | Integrante | Acción y explicación |
|---|---|---|
| 0 a 40 segundos | Romina Luna | Presentar la clínica y la continuidad de la Unidad 1. Justificar B2C por la venta directa de alimentos y accesorios al propietario de la mascota. |
| 40 a 100 segundos | Evelyn Pérez | Mostrar las dos categorías y los ocho productos. Añadir dos artículos y abrir el carrito. |
| 100 a 160 segundos | Solange Saa | Cambiar una cantidad, explicar el recálculo, eliminar un artículo y mostrar el rechazo de una cantidad superior al stock. |
| 160 a 230 segundos | Jorge Sanaguaray | Confirmar con contacto ficticio, señalar el pago SIMULADO y el código. Explicar cálculo del servidor, transacción y protección frente a doble envío. |
| 230 a 300 segundos | Dayanna Solís | Volver a consultar el registro. Explicar número de pedidos y ticket promedio, la evidencia de pruebas y una mejora futura. Cerrar dentro del tiempo. |

## Preparación del caso

Se propone añadir una unidad del alimento para perro y una del collar. El total inicial es USD 25.75. Cambiar el alimento a tres unidades produce USD 62.75. Eliminar el collar deja USD 55.50. Confirmar tres unidades de alimento con nombre Comprador de prueba, correo `comprador@example.invalid` y teléfono ficticio `0990000000`.

Las existencias visibles pueden haber disminuido por pedidos anteriores. Ajustar el ejemplo a los valores que muestre el sistema. Para demostrar el error por stock, utilizar un artículo cuya disponibilidad sea inferior a 999, escribir una unidad más que el stock y comprobar el mensaje de validación. Si el navegador bloquea el envío por el máximo del campo, explicar ese control y mostrar además el resultado del caso P04 en la matriz, que prueba el rechazo del servidor.

## Preguntas que debe poder responder el equipo

- Por qué el caso corresponde al modelo B2C y cuáles componentes se reutilizaron.
- Dónde persiste un pedido y qué información conserva su detalle.
- Cómo se garantiza que el precio procede de la base y que el stock no se vuelve negativo.
- Qué sucede ante un doble clic en confirmar, un carrito vacío o un contacto incompleto.
- Cómo se recupera un pedido y por qué el enlace de consulta debe mantenerse privado.
- Cómo se calculan el número de pedidos y el ticket promedio con transacciones simuladas.

## Comprobaciones antes de la entrega

Abrir el Word y revisar portada, responsabilidades y conclusiones. Confirmar la hora de cierre en Moodle. Ensayar el recorrido con todos los integrantes. El coordinador entrega el informe, el ZIP o repositorio, las seis capturas y la matriz de pruebas. El uso de video de respaldo depende de la autorización de la docente.

# Esquema relacional de Garras y Huellas

Los nombres de la izquierda corresponden a **tablas de la aplicación MySQL**; los CSV para Power BI usan los mismos nombres excepto `atenciones.csv`, exportación segura de metadatos de `historial_clinico`.

```text
ROLES [id_rol] 1 ──────── * USUARIOS [id_rol]
                                │
                                │ 1
                                │
                                * CITAS [id_veterinario]
                                  │
                                  │ id_cita
                                  │ 1
                                  │
                                  * ATENCIONES [id_cita]

CLIENTES [id_cliente] 1 ── * MASCOTAS [id_cliente]
                                     │
                                     │ 1
                                     │
                                     * CITAS [id_mascota]
                                     │
                                     * ATENCIONES [id_mascota]
```

| Tabla BI | Tipo recomendado | Clave primaria | Relaciones |
|---|---|---|---|
| `Clientes` | Dimensión | `id_cliente` | 1:M con `Mascotas[id_cliente]` |
| `Mascotas` | Dimensión | `id_mascota` | 1:M con `Citas[id_mascota]`; 1:M con `Atenciones[id_mascota]` |
| `Usuarios` | Dimensión | `id_usuario` | 1:M con `Citas[id_veterinario]`; 1:M con `Atenciones[id_veterinario]` |
| `Roles` | Dimensión | `id_rol` | 1:M con `Usuarios[id_rol]` |
| `Citas` | Hechos | `id_cita` | M:1 con `Mascotas`, M:1 con `Usuarios`; 1:M con `Atenciones` si corresponde |
| `Atenciones` | Hechos | `id_atencion` | M:1 con `Citas`, `Mascotas` y `Usuarios` |

**Advertencia para Power BI:** las relaciones paralelas pueden generar rutas ambiguas al vincular simultáneamente `Atenciones` con `Citas`, `Usuarios` y `Mascotas`. Como modelo inicial, activa solamente la relación `Citas[id_cita]` → `Atenciones[id_cita]` y las relaciones de `Citas` con dimensiones, o documenta qué relaciones quedan inactivas según el análisis. No actives filtrado bidireccional indiscriminadamente.

## Diccionario de campos de los CSV

- `Clientes`: `id_cliente` (entero), `codigo_cliente` (texto anónimo), `fecha_registro` (fecha), `activo` (0/1).
- `Mascotas`: `id_mascota`, `id_cliente`, `codigo_mascota` (sin nombre de paciente), `especie`, `raza`, `sexo`, `fecha_nacimiento`, `activo`.
- `Usuarios`: `id_usuario`, `id_rol`, `codigo_profesional` (anonimizado), `activo`.
- `Roles`: `id_rol`, `nombre`.
- `Citas`: `id_cita`, `id_mascota`, `id_veterinario`, `fecha_cita`, `motivo`, `estado`, `creado_en`.
- `Atenciones`: `id_atencion`, `id_mascota`, `id_cita`, `id_veterinario`, `fecha_atencion`. **No se incluyen diagnósticos ni tratamientos**.

Este modelo es un ejemplo educativo; no incluye facturación, inventario, receta electrónica ni gestión para propietarios.

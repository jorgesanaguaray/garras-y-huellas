# Guía para la Tarea Autónoma 2 de Sistemas de Información Avanzada

**Tema:** Del software desarrollado al modelo BI: análisis, KPI y dashboard en Power BI.<br>
**Proyecto base:** Clínica Veterinaria Garras y Huellas.<br>
**Condición importante:** el sistema original se perdió; esta versión es una **reconstrucción nueva basada en su documentación**, con **datos simulados para fines académicos**. Ninguna cifra aquí corresponde a la actividad real de la clínica.

## 1. Contextualización

- **Objetivo original:** centralizar clientes, mascotas, citas veterinarias, historial clínico y usuarios con roles del personal.
- **Usuarios:** administrador, recepcionista y veterinario; no incluye acceso de propietarios.
- **Tecnologías de la versión reconstruida:** PHP, HTML, CSS, JavaScript y MySQL.
- **Proceso:** registrar cliente → asociar mascota → programar cita → marcar cita atendida → registrar atención.
- **Decisiones basadas en los datos:** ajustar la distribución de horarios según volumen de citas y priorizar recordatorios para reducir inasistencias (requeriría implementar recordatorios y comprobar eficacia).

## 2. Comparación breve de herramientas BI (cinco criterios)

| Criterio | Power BI | Tableau | Looker Studio | Conclusión para el sistema |
|---|---|---|---|---|
| Fuentes | Excel, CSV, bases relacionales y más | Múltiples conectores, archivos y BD | Hojas, conectores y datos online | Se dispone de CSV: las tres pueden importar fuentes por rutas compatibles. |
| Preparación/modelo | Power Query, relaciones, DAX | Preparación y relaciones/modelado propios | Combinaciones de datos más limitadas para este caso | Power BI resulta adecuado para varias tablas relacionadas. |
| Visualización | Tarjetas, barras, líneas, matrices y filtros | Visualización analítica avanzada | Informes web y gráficos | Las tres permiten gráficos básicos del ejercicio. |
| Colaboración | Power BI Service y permisos según licencia | Tableau Cloud/Server y permisos | Compartición online mediante Google | Depende de cuentas y condiciones de publicación. |
| Condiciones de uso | Desktop de uso local gratuito; compartir puede requerir licencia | Licencias/plataformas según edición | Servicios de Google y conectores | Power BI Desktop satisface el trabajo sin publicar datos. |

**Elección:** Power BI Desktop, por el requisito de entregar `.pbix`, su modelo relacional y las medidas DAX solicitadas. No se afirma que sea universalmente superior.

## 3. Tres preguntas analíticas

| Pregunta | Nivel | Variables | ¿Se puede responder actualmente? |
|---|---|---|---|
| ¿Cuántas citas se registraron al mes y qué proporción fueron atendidas? | Descriptiva | `fecha_cita`, `estado`, `id_cita` | **Sí**, con las filas simuladas. |
| ¿Cuántas citas podrían requerirse el próximo mes? | Predictiva | Serie temporal y suficientes periodos reales | **No con validez operativa**; solo puede formularse una hipótesis, porque son datos ficticios. |
| ¿Cómo distribuir al personal por franja para reducir tiempos de espera? | Prescriptiva | Hora, personal, duración de atención, capacidad y tiempos de espera | **No completamente**; faltan duración real y capacidad por profesional. |

El producto es **descriptivo**: resume registros y los compara con metas académicas. No se entrena modelo predictivo.

## 4. Cargar tablas y modelo

1. En Power BI Desktop: **Inicio > Obtener datos > Texto/CSV**.
2. Importa `clientes.csv`, `mascotas.csv`, `citas.csv`, `atenciones.csv`, `usuarios.csv` y `roles.csv` desde `datos_powerbi/`.
3. Pulsa **Transformar datos** y verifica los tipos numéricos de identificadores; fechas de `fecha_registro`, `fecha_nacimiento` y `fecha_atencion`; y fecha/hora de `fecha_cita` y `creado_en`.
4. Cambia los nombres de las consultas a `Clientes`, `Mascotas`, `Citas`, `Atenciones`, `Usuarios` y `Roles`.
5. **Cerrar y aplicar**.
6. En la **Vista Modelo**, crea las relaciones indicadas en `docs/MODELO_DATOS.md`; comprueba que las claves del lado `1` no se repiten.
7. Toma captura completa de la Vista Modelo.

### Tres verificaciones mínimas de calidad

- **Duplicados:** en `Citas`, comprobar si `id_cita` se repite (debe ser único). No confundas consultas repetidas de una mascota con duplicados.
- **Claves ajenas nulas o no coincidentes:** revisar que cada `Citas[id_mascota]` se encuentre en `Mascotas[id_mascota]`; revisar también `Mascotas[id_cliente]` contra `Clientes[id_cliente]`.
- **Tipos y estados:** `fecha_cita` como fecha/hora, `fecha_atencion` como fecha; estados limitados a Pendiente, Confirmada, Atendida, Cancelada y No asistió.

Registra cada verificación en una bitácora: fecha, tabla/campo, problema detectado o verificación, transformación, resultado, evidencia.

## 5. Medidas DAX (crear desde Modelado > Nueva medida)

```dax
Citas Registradas = COUNTROWS(Citas)
```

```dax
Citas Atendidas =
CALCULATE(
    COUNTROWS(Citas),
    Citas[estado] = "Atendida"
)
```

```dax
Mascotas con Cita = DISTINCTCOUNT(Citas[id_mascota])
```

```dax
Tasa de Atención =
DIVIDE([Citas Atendidas], [Citas Registradas], 0)
```

```dax
Citas Canceladas =
CALCULATE(
    COUNTROWS(Citas),
    Citas[estado] = "Cancelada"
)
```

```dax
Tasa de Cancelación =
DIVIDE([Citas Canceladas], [Citas Registradas], 0)
```

**Formato:** selecciona `Tasa de Atención` y `Tasa de Cancelación` y aplica formato **Porcentaje** con 1 decimal.

## 6. Cuatro fichas de indicadores y KPI

| Indicador | Objetivo | Fórmula / medida | Unidad | Frecuencia | Fuente | Meta | Interpretación |
|---|---|---|---|---|---|---|---|
| Citas registradas | Medir carga de agenda | `COUNTROWS(Citas)` | Citas | Mensual | `Citas` | No aplica | Volumen de citas del periodo. |
| Mascotas con cita | Medir alcance de atención | `DISTINCTCOUNT(Citas[id_mascota])` | Mascotas | Mensual | `Citas` | No aplica | Pacientes distintos con cita. |
| **KPI Tasa de atención** | Medir conversión de citas a atención | `DIVIDE([Citas Atendidas],[Citas Registradas],0)` | % | Mensual | `Citas` | **≥ 70% (supuesto académico)** | Porcentaje de citas registradas marcadas como atendidas. |
| **KPI Tasa de cancelación** | Vigilar cancelaciones | `DIVIDE([Citas Canceladas],[Citas Registradas],0)` | % | Mensual | `Citas` | **≤ 15% (supuesto académico)** | Proporción de citas que se cancelaron. |

Las metas **no son políticas reales** de la veterinaria. Se eligieron únicamente para practicar indicadores de gestión. Al analizar un período parcial no confundir citas futuras con citas incumplidas.

## 7. Dashboard de una página

Construye al menos estas visualizaciones:

1. **Tarjetas** con `[Citas Registradas]` y `[Tasa de Atención]`.
2. **Gráfico de barras** con `Citas[estado]` como eje y `[Citas Registradas]` como valores.
3. **Gráfico de líneas** con `Citas[fecha_cita]` agrupada por mes y `[Citas Registradas]` como valores.
4. **Segmentador** con `Mascotas[especie]` o `Citas[estado]`. Es mejor usar una tabla calendario si se necesita análisis temporal riguroso por períodos.

Toma una captura donde se vean claramente títulos, cifras y filtros.

## 8. Validación y limitaciones

- **Total de control inicial:** `Citas Registradas = 130`, antes de aplicar filtros o modificar registros.
- **Clientes:** 42; **Mascotas:** 68; **Atenciones resumen:** 74. Estas cifras son del generador de datos simulado, no estadísticas reales.
- El sistema PHP/MySQL se puede editar y exportar de nuevo; por ello el total puede cambiar si se hacen modificaciones.
- **Hallazgos y decisiones:** redactarlos solamente después de observar el dashboard generado en Power BI; no presentar datos hipotéticos como hechos observados de la clínica.
- **Limitación principal:** los datos son sintéticos, por lo que no permiten inferir el volumen real de pacientes, ni estimar demanda futura confiable ni evaluar tratamientos médicos.

## 9. Estructura del informe PDF requerido por la guía

Portada con universidad, asignatura, nombres, paralelo, docente y fecha; introducción de media página; caracterización de los datos; matriz BI; preguntas analíticas; modelo y relaciones con captura; cuatro fichas KPI; tres expresiones DAX; dashboard con captura y explicaciones; validaciones, tres hallazgos, dos decisiones, advertencia, conclusiones, bibliografía y declaración de uso de IA.

**Extensión sugerida:** 4 a 6 páginas de contenido, sin portada, anexos y bibliografía. **Entrega:** PDF + `.pbix` + datos anonimizados, al finalizar semana 4 en Moodle.

## 10. Declaración sugerida de procedencia (adaptar con honestidad)

> Se utilizó una reconstrucción nueva del sistema web académico «Clínica Veterinaria Garras y Huellas» debido a que el código fuente y los registros originales ya no estaban disponibles. Los archivos CSV contienen datos simulados para fines académicos, estructurados de manera coherente con el proyecto documentado. Se utilizó asistencia de inteligencia artificial para apoyar la reconstrucción del software, la elaboración de datos sintéticos y la preparación de ejemplos; los resultados y decisiones del análisis se validaron mediante Power BI.

---
inclusion: always
---

# Estructura y convenciones

## Repositorio obligatorio

Raíz: `preverix-equipoN/`; sustituir N cuando se conozca el número real. Mantener las rutas exigidas por el Documento 2.

| Ruta relativa | Propósito | Responsable de generación |
| --- | --- | --- |
| README.md | Equipo, cinco líneas del PMV y enlaces. | Equipo con asistencia IA. |
| .gitignore | Evitar secretos y datos locales. | Equipo. |
| .kiro/steering/product.md | Producto, usuario, seis componentes y exclusiones. | Equipo. |
| .kiro/steering/tech.md | Stack, integraciones y políticas. | Equipo. |
| .kiro/steering/structure.md | Esta estructura y convenciones. | Equipo. |
| .kiro/steering/reglas-preverix.md | Reglas, datos e invariantes. | Equipo. |
| .kiro/specs/preverix-pmv/requirements.md | Requisitos, historias, EARS y trazabilidad. | Kiro, seguido de revisión humana. |
| .kiro/specs/preverix-pmv/design.md | C4, modelo ER, contratos y pantallas. | Kiro, seguido de revisión humana. |
| .kiro/specs/preverix-pmv/tasks.md | Plan derivado del diseño, sin ejecutar hoy. | Kiro, seguido de revisión humana. |
| docs/D0.pdf | D0 compacto A–G, revisión P-01; M7 «Sí», prioridad baja, coherente con Markdown y steering. | Equipo. |
| docs/validacion.md | Cuatro bloques de evidencia. | Equipo. |
| docs/adr/ADR-001-fuente-obligatoria.md | INV-1 en PHP y persistencia. | Equipo. |
| docs/adr/ADR-002-historial-inmutable.md | INV-6 y separación de vigencia. | Equipo. |

La carpeta de specs está reservada. No generar otros archivos para simular sus tres documentos. El D0 Markdown ampliado sirve como contexto adjunto de Kiro; sus reglas ampliadas están distribuidas en steering. docs/D0_PREVERIX.md y docs/D0.pdf incorporan la revisión P-01: M7 «Sí», prioridad baja, en concordancia con product.md y reglas-preverix.md. El cambio del «No» anterior queda documentado en [P-01](../../docs/validacion.md#p-01-aplicabilidad-vigente-de-m7). No añadir archivos de implementación al repositorio del Día 2 como si se hubieran ejecutado tareas.

## Convenciones documentales

- Archivos Markdown de steering con nombres exactos en minúscula. ADR con prefijo `ADR-NNN-`, tema en minúscula y guiones. Texto en español y UTF-8.
- Requisitos `R-01`…`R-15`; conservar R-01 a R-08 del D0. Criterios: `R-01-CA01`, etc., únicos dentro de la spec. Extensiones posteriores solo si son necesarias y no duplican funciones.
- Componentes C1–C6, invariantes INV-1–INV-8 y celdas M1–M9 estables. Tareas identificadas y vinculadas a requisitos reales.
- Mermaid editable dentro de Markdown. JSON con nombres en snake_case, tipos consistentes y referencias que pertenezcan al expediente/entorno. Definir contrato antes de generar consumidores.
- `validacion.md` citará ID de criterio y encabezado/campo realmente presentes; nunca elementos supuestos. Un cambio de ID obliga a actualizar las referencias.

## Convenciones físicas para el diseño de datos

Tablas: minúsculas, singular y snake_case, sin tildes. Campos: snake_case; claves `id` y foráneas `<entidad>_id`. Fechas ISO `YYYY-MM-DD`; marcas de tiempo con zona/UTC definida por el diseño y visualización local documentada. Un valor desconocido se representa con NULL o ausencia contractual permitida y causa; no con un dato inventado.

| Entidad obligatoria | Tabla propuesta | Restricción que debe conservar el diseño |
| --- | --- | --- |
| Organización | organizacion | razon_social, nombre_comercial, alias_es y alias_en separados, dominio_oficial. |
| Cargo | cargo | titulo_original, idioma, traduccion separados; sin titular obligatorio. |
| Persona | persona | Sin cargo textual ni contactos; simulada implica `codigo_demo` obligatorio con prefijo `DEMO-`. |
| Vínculo | vinculo | persona/organizacion distintos; cargo_id e inicio/fin opcionales. |
| Fuente | fuente | fecha_consulta obligatoria; fecha_dato opcional; autor/sección desconocidos explícitos. |
| Afirmación | afirmacion | Sujeto, atributo, valor, fuente obligatoria, E/V, versión e histórico. |
| Expediente | expediente | Ficha y tres decisiones B con historial. |
| Celda de matriz | celda_matriz | Combinación única expediente/familia/nivel; nueve celdas, aplicabilidad y prioridad distintas. |
| Acción | accion | Paso, responsable/fecha/canal conocidos o pendientes con causa; cinco estados oficiales. |

Tablas de apoyo propuestas: sede, afirmacion_fuente, expediente_version, afirmacion_version, revision y solicitud_ia. La autoridad de compra es atributo con evidencia, no jerarquía inferida. Las tablas de versiones complementan las identidades lógicas, no duplican la fuente de verdad. Concretar cardinalidades, FK, nulabilidad y restricciones en design.md.

Estado de revisión, naturaleza, estado de versión, evidencia E, vigencia V y estado de celda son campos distintos. `fecha_dato` de la fuente identifica publicación/actualización; `fecha_efectiva_atributo` pertenece a la afirmación/version y no se rellena copiando publicación o consulta.

DEMO y real usarán bases separadas (nombres propuestos `preverix_demo` y `preverix_real`) sobre MySQL. Toda fila simulada de cualquier tabla persistente llevará `codigo_demo` obligatorio, único en su tabla y con prefijo `DEMO-`; su clave primaria interna y `es_demo` no sustituyen ese código. En la base real `codigo_demo` será NULL. Los nombres de las bases no constituyen prueba de aislamiento: definir y verificar la selección de conexión por entorno.

## Historial y referencias

Aplicar ADR-002: identidad lógica, versión numerada y puntero activo único. Los respaldos y fragmentos anteriores no se modifican retrospectivamente. Un puntero activo no equivale a aprobación ni a vigencia V1. Referencias del plan a afirmaciones incluyen la versión. Si se cambia la nomenclatura propuesta, sincronizar diseño, ADR y validación antes de cerrar la spec.

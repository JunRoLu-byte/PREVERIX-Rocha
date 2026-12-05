# ADR-002 — Historial por versiones sin sobrescritura

Fecha: 05/12/2026  
Estado: decisión de diseño propuesta para incorporar a la especificación.  
Proyecto: PREVERIX PMV, proveedor FRP/PRFV → Las Bambas.  
Ubicación: `docs/adr/ADR-002-historial-inmutable.md`.

## 1. Contexto

El Documento 2 exige INV-6: una corrección crea nueva versión y la anterior pasa a histórico. El D0_PREVERIX.md amplía esta obligación en R-11 a la ficha del expediente y las afirmaciones, conservando autor, fecha y motivo. Aunque el PMV tenga un único operador, solicitudes repetidas o concurrentes pueden provocar actualizaciones incompatibles.

El D0 distingue dos hechos distintos: una versión puede estar sustituida porque existe una corrección, mientras que V3 significa antigüedad o cese documentado del atributo. Corregir una tilde no demuestra que el cargo haya cesado. La fecha de publicación de una fuente tampoco prueba por sí sola la actualidad del vínculo.

Estado de versión y vigencia del atributo son dimensiones diferentes. El cierre por sustitución conservará el contenido histórico íntegro, sin usarlo como prueba de cese del atributo.

## 2. Decisión

### 2.1 Identidad estable y versiones inmutables

Para cada ficha y afirmación se conservará una identidad lógica estable y versiones numeradas. Se proponen ExpedienteVersion y AfirmacionVersion, asociadas respectivamente a Expediente y a la identidad lógica de Afirmacion. Los nombres físicos se cerrarán en structure.md y design.md.

Cada versión guardará su contenido, número, autor, fecha de creación, motivo del cambio, referencia a la anterior y, cuando corresponda, fuentes, fragmentos, E, V, naturaleza, revisión y fechas del atributo. `UNIQUE(identidad_logica_id, numero_version)` impedirá números duplicados.

La identidad lógica tendrá un único puntero a versión activa, limitado a versiones de esa misma identidad. El estado «histórica sustituida» se obtiene de que una versión anterior ya no sea la apuntada; podrá exponerse como indicador histórico derivado o vista, sin reescribir el contenido de la versión anterior. Esto satisface el indicador histórico exigido por el Documento 2.

No se modificarán retroactivamente valores, autor, fecha, motivo, E/V guardados, fuentes ni fragmentos de versiones anteriores. La trazabilidad de decisiones de revisión se conservará en registros separados, sin borrar los anteriores; para publicar se consultará la última decisión aplicable a la versión. Si se corrige contenido o clasificación persistida, se generará otra versión con motivo.

### 2.2 Corrección atómica y concurrencia

1. PHP recibe identidad, versión esperada, nuevos datos, autor, motivo e identificador único de operación.
2. Valida permisos, expediente/entorno, fuentes y datos del nuevo contenido. La ficha conserva cliente, oferta, ruta, objetivo y las tres decisiones; una afirmación cumple ADR-001.
3. Inicia transacción y bloquea la fila que contiene el puntero activo de la identidad.
4. Si la versión activa no coincide con la esperada, devuelve conflicto de versión y no inserta la corrección.
5. Si coincide, inserta n+1 con su evidencia y metadatos; actualiza el puntero y registra la operación.
6. Confirma todo junto. Ante error se revierte todo: no quedan dos activas, una corrección parcial ni un puntero sin versión.

Una repetición del mismo identificador de operación devuelve el resultado ya registrado; no crea otra versión. Dos correcciones distintas sobre la misma versión producen una confirmación y un conflicto. No es necesario agregar otro usuario o servicio al PMV para resolverlo.

### 2.3 Historial y vigencia separados

Pasar una versión a histórica sustituida no significa asignar V3 a la nueva versión ni demostrar cese del atributo anterior. La versión anterior conserva su evaluación E/V tal como fue registrada, junto con su fecha de evaluación, y se muestra con el rótulo «versión histórica sustituida».

La nueva versión evalúa V1/V2/V3 según H del D0: fecha efectiva del atributo si existe; en su defecto, fecha del documento solo si el fragmento respalda expresamente actualidad a esa fecha. Sin fecha o sin actualidad sustentada queda V2; cese documentado o antigüedad superior a 24 meses determina V3. No se copia publicación a fecha efectiva y nunca se usa fecha de consulta como sustituto.

Si se necesita una reevaluación de vigencia con otra fecha, se conserva su evidencia y se registra una nueva evaluación o versión; no se recalcula sobrescribiendo silenciosamente el valor histórico.

### 2.4 Publicación y revisión

La versión activa corregida de una afirmación empieza propuesta y requiere revisión humana. Mientras no esté aprobada, el directorio y reporte no mostrarán como hecho actual ni esa propuesta ni la anterior sustituida. El historial permite consultar ambas, con sus estados visibles; auditoría muestra la limitación correspondiente. El puntero activo no equivale a aprobación ni a V1.

Ficha y acciones actualizadas manualmente conservarán sus cambios con autor/fecha/motivo conforme al diseño; la revisión editorial obligatoria de afirmaciones no se confunde con asignar una acción o actualizar su estado. R01 no se declara obtenido por cambiar una acción a «completado».

### 2.5 Respuestas IA repetidas o tardías

Las propuestas Gemini y el respaldo Groq conservarán operación, intento y proveedor en metadatos de procedencia. La persistencia aceptada para una operación será única. Una respuesta tardía del otro intento no reemplaza la versión activa ni genera aprobación; se registra el resultado descartado sin conservar cargas prohibidas. Si el operador decide incorporar contenido diferente, se trata como nueva corrección explícita, con fuente y revisión. No se crean llamadas IA adicionales para versionar manualmente.

## 3. Alternativas descartadas

| Alternativa | Motivo de descarte en PREVERIX |
| --- | --- |
| UPDATE del contenido actual | Pierde la versión anterior y vulnera INV-6. |
| Guardar solo fecha y descripción del cambio | No permite reconstruir íntegramente valores y evidencias anteriores. |
| Copiar a log y sobrescribir la misma fila actual | Hace menos claras las referencias a versiones desde fuentes, matriz y plan. |
| Equiparar «sustituida» con vigencia V3 | Confunde historial de edición con antigüedad o cese del atributo. |
| Publicar automáticamente la nueva versión | Una corrección aún puede contener errores; activa no significa aprobada. |
| Event sourcing completo | Añade complejidad de reconstrucción innecesaria para un expediente local. |
| Aceptar la última respuesta IA que llegue | Una respuesta tardía podría duplicar o reemplazar una revisión ya válida. |

## 4. Consecuencias

El historial conserva contenido y evidencia verificables, con una sola versión activa y correcciones trazables. Se puede explicar qué cambió sin fabricar continuidad laboral, autoridad de compra o vigencia. La ficha del expediente también mantiene sus decisiones previas, como exige R-11 del D0 adjunto.

Se necesitan más filas, transacciones, manejo de conflicto y una pantalla de historial. Directorio, MCP, auditor y reporte deben consultar IDs de versión concretos y validar de nuevo las referencias antes de publicar un plan; un ID lógico por sí solo no basta. Las referencias históricas siguen disponibles para auditoría, pero no respaldan hechos actuales por haber estado aprobadas antes.

Durante la revisión de una corrección puede existir un vacío temporal en la vista actual. Se muestra su causa, conservando la versión anterior en historial. El mecanismo no agrega colaboración multiusuario ni búsqueda automática al alcance.

### Trazabilidad prevista

| Origen en D0 adjunto | Aplicación de esta decisión |
| --- | --- |
| R-11 / INV-6 | Versiones de ficha y afirmación; autor, fecha, motivo y una activa. |
| R-01 / INV-1 | La versión nueva mantiene fuentes válidas, sin heredar referencias a ciegas. |
| R-06 / INV-4 e INV-5 | Fecha del atributo, publicación y consulta separadas; historial distinto de V. |
| R-12 | Corrección propuesta y revisión humana sin autoaprobación. |
| R-14 y R-15 | Referencias exactas en plan/reporte y control de respuestas IA duplicadas. |

Elementos a materializar en design.md: identidades lógicas, ExpedienteVersion, AfirmacionVersion, punteros activos, registro de revisión y operación idempotente. validacion.md deberá citar los nombres finales y criterios efectivamente existentes; este ADR no sustituye esos archivos.

Comprobaciones de implementación: corregir ficha y afirmación preservando la versión anterior; fallo transaccional sin cambios parciales; dos correcciones simultáneas con una sola confirmación; repetición de operación sin nueva versión; título corregido sin asignación automática de V3; propuesta activa invisible como hecho; respuesta IA tardía sin duplicado. No se presentan como pruebas ya ejecutadas.

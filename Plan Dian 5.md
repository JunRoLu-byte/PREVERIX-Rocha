# Plan Día 5 — Agentes y Orquestación (PREVERIX)

Base normativa: [Documento 5 — Día 5 Agentes y orquestación](docs/Reto%20PREVERIX%20-%20Documento%205%20-%20Dia%205%20Agentes%20y%20orquestacion.md) y [design.md](.kiro/specs/preverix-pmv/design.md).

---

## 1. Diagnóstico del estado actual del proyecto

### Lo que ya se tiene (base del Día 3 y Día 4)
- **Esquema y migraciones MySQL (`preverix_demo` / `preverix_real`)**:
  - [database/schema.sql](database/schema.sql): contiene las 20 tablas base del PMV, incluyendo `expediente`, `expediente_version`, `cargo`, `persona`, `vinculo`, `afirmacion`, `afirmacion_version`, `evaluacion`, `revision`, `celda_matriz`, `afirmacion_celda`, `accion`, `accion_respaldo` y `accion_historial`.
  - [database/migrations/dia4_001.sql](database/migrations/dia4_001.sql) y [database/migrations/dia4_002_mcp.sql](database/migrations/dia4_002_mcp.sql): añaden `clase_evidencia` en `fuente`, `unidad_organizativa`, presupuesto/operaciones IA (`presupuesto_ia`, `operacion_ia`, `intento_ia`, `ingesta`, `propuesta`, `descarte`) y las vistas MCP `v_preverix_mcp_cargos`, `v_preverix_mcp_unidades` y `v_preverix_mcp_afirmaciones`.
  - [database/dia4-permisos.sql](database/dia4-permisos.sql) y [database/dia4-permisos-pmv.sql](database/dia4-permisos-pmv.sql): definen los permisos mínimos de `preverix_php_demo`, `preverix_php_real` y la cuenta de solo lectura `preverix_mcp_demo`.
- **Aplicación web PHP (`app/`)**:
  - Shell común, autenticación, CSRF, CSP y selector de entorno en [app/web.php](app/web.php) y [app/database.php](app/database.php).
  - Pantallas operativas existentes: Ficha del expediente ([app/index.php](app/index.php), [app/expediente.php](app/expediente.php), [app/corregir.php](app/corregir.php)), Directorio P3 ([app/directorio.php](app/directorio.php), [app/directorio-data.php](app/directorio-data.php)), Detalle con evidencia ([app/detalle.php](app/detalle.php), [app/detalle-data.php](app/detalle-data.php)), Registro de afirmaciones ([app/afirmacion.php](app/afirmacion.php), [app/afirmacion-data.php](app/afirmacion-data.php)) y Extractor C4 P5 ([app/extraer.php](app/extraer.php), [app/extraer-data.php](app/extraer-data.php), [app/verificador.php](app/verificador.php)).
  - Adaptador LLM en [app/llm.php](app/llm.php): implementado para Groq (principal) y Gemini (respaldo ante cuota o HTTP 503), actualmente enfocado solo en extracción estructurada con [app/extractor-schema.json](app/extractor-schema.json).
- **Servidor MCP Python (`mcp/`)**:
  - [mcp/servidor.py](mcp/servidor.py) y [.mcp.json](.mcp.json): servidor `stdio` (`FastMCP("PREVERIX")`) conectado con la cuenta `preverix_mcp_demo` (solo lectura) y **2 herramientas**: `buscar_cargos` y `ver_afirmaciones`.
- **Prompts (`prompts/`)**:
  - Existen `extractor_v1.md`, `extractor_v2.md` y `extractor_v3.md`.

### Lo que falta o debe cambiar para el Día 5
1. **Pendientes del Día 4**:
   - Cerrar y actualizar en [docs/pruebas-dia4.md](docs/pruebas-dia4.md) los resultados pendientes (E1–E5) tras la estabilización con `extractor_v3.md` y Groq `openai/gpt-oss-120b`.
2. **Incompatibilidades en BD y contratos**:
   - **Restricción D3 en `accion`**: en [database/schema.sql](database/schema.sql#L411), el constraint `ck_accion_procedencia_d3` (`CHECK (origen = 'manual' AND plan_sugerido_id IS NULL)`) impide guardar acciones aceptadas desde el plan R01 (`origen = 'plan_c6'`). Debe eliminarse/actualizarse en una migración D5.
   - **Tablas faltantes**: no existen tablas para guardar los informes periódicos de n8n (`informe` / `informe_auditoria`) ni el plan sugerido (`plan_sugerido`, si se persiste la propuesta antes de aceptar).
   - **Estados del auditor (Doc 5 vs `design.md`)**: `design.md` (§5.2) usa 4 estados (`sin_investigar`, `sin_evidencia_suficiente`, `en_conflicto`, `con_evidencia_util`), mientras que el **Documento 5 (§3)** exige **5 estados**: `No aplica`, `Sin evidencia`, `Solo sugerida`, `Evidencia parcial` y `Con evidencia del cliente`, además de la frase de cierre textual obligatoria. Se debe implementar exactamente el criterio del Documento 5 y registrar la enmienda en `design.md`.
3. **Componentes inexistentes en el repositorio**:
   - Lógica del **Auditor de vacíos** (código PHP determinista, sin IA) y pantalla del **Mapa familia × nivel (3 × 3)**.
   - Herramientas MCP **`ver_vacios`** y **`ver_expediente`** en [mcp/servidor.py](mcp/servidor.py) (más sus vistas/permisos `SELECT` en MySQL).
   - Prompt versionado del agente estratega: `prompts/estratega_v1.md`.
   - Interfaz y lógica del **Agente estratega R01** (según Ruta A o Ruta B), validador en código del JSON del plan R01 y guardado transaccional de acciones al aceptar.
   - Pantalla imprimible **Reporte R01** (`app/reporte.php` + estilos `@media print`) para exportar a `docs/reporte-r01.pdf`.
   - Endpoints API para n8n (`app/api/auditoria.php` y `app/api/informe.php`), visualización de informes en la app y flujo exportado en `n8n/flujo_auditoria.json`.
   - Documentos del día: `docs/bitacora-dia5.md` y `docs/pruebas-dia5.md`.

---

## 2. Qué debe cambiar en lo existente

| Elemento actual | Cambio necesario |
| :--- | :--- |
| [database/schema.sql](database/schema.sql) (`accion`, `celda_matriz`) | Crear migración `database/migrations/dia5_001.sql` para: (1) eliminar `ck_accion_procedencia_d3` y habilitar `origen = 'plan_c6'`; (2) crear tabla `informe` (id, expediente_id, resumen ≤ 1000 chars, origen, fecha_creacion, codigo_demo) y tabla `plan_sugerido` (opcional/recomendada para trazabilidad); (3) crear vistas MCP `v_preverix_mcp_expediente` y `v_preverix_mcp_celdas` (o `v_preverix_mcp_vacios`). |
| Permisos MySQL (`preverix_php_*`, `preverix_mcp_demo`) | Crear `database/dia5-permisos.sql` otorgando `INSERT`/`SELECT` a `preverix_php_demo` y `preverix_php_real` sobre `informe`, `plan_sugerido`, `accion`, `accion_respaldo`, `accion_historial`; y `SELECT` a `preverix_mcp_demo` sobre las nuevas vistas MCP (nunca `INSERT`/`UPDATE`/`DELETE`). |
| [mcp/servidor.py](mcp/servidor.py) | Mantener `buscar_cargos` y `ver_afirmaciones`, y agregar `ver_vacios` y `ver_expediente` usando la misma función `consultar()` de solo lectura (`SET SESSION TRANSACTION READ ONLY`). |
| [app/web.php](app/web.php) | Actualizar `preverix_page_start()` para incluir en la barra lateral los enlaces a **Mapa y Auditor**, **Estratega R01** (o **Importar plan**) y **Reporte R01**; añadir los títulos de página correspondientes en el mapa `$title` y en el selector de entorno. |
| [app/styles.css](app/styles.css) | Agregar estilos para la matriz 3×3 coloreada por los 5 estados del auditor, el panel de chat/importación del estratega, la lista de informes de n8n y reglas `@media print` para que el Reporte R01 se exporte en una sola hoja limpia a PDF. |
| [.env.example](.env.example) y `.env` | Añadir token local para los endpoints de n8n (p. ej. `PREVERIX_N8N_TOKEN`) para autenticar `app/api/auditoria.php` y `app/api/informe.php` sin usar sesión de navegador ni exponer secretos en `n8n/flujo_auditoria.json`. |
| [.kiro/specs/preverix-pmv/design.md](.kiro/specs/preverix-pmv/design.md) | Declarar enmienda D5 alineando los 5 estados del auditor del Documento 5, la ruta elegida (A o B) y los endpoints de n8n. |

---

## 3. Plan paso a paso para completar el Día 5

### Paso 1 — Cierre de pendientes del Día 4 y enmiendas de base de datos
1. Actualizar [docs/pruebas-dia4.md](docs/pruebas-dia4.md) con el estado final de las observaciones del Día 4.
2. Redactar `database/migrations/dia5_001.sql`:
   - `ALTER TABLE accion DROP CHECK ck_accion_procedencia_d3;`
   - `CREATE TABLE plan_sugerido (...)` para registrar la propuesta JSON validada antes de su aceptación humana.
   - `CREATE TABLE informe (...)` para almacenar los resúmenes de auditoría enviados por n8n (`resumen VARCHAR(1000) NOT NULL`, `fecha_creacion TIMESTAMP`).
   - `CREATE OR REPLACE SQL SECURITY DEFINER VIEW v_preverix_mcp_expediente` (cliente, oferta, ruta, objetivo, idiomas, decisiones y las 6 acciones/hitos R01) y `v_preverix_mcp_celdas` (celdas M1–M9, aplicabilidad, prioridad y conteos/estados de afirmaciones activas aprobadas).
3. Redactar `database/dia5-permisos.sql` con los `GRANT` de `SELECT`/`INSERT` para `preverix_php_demo`/`preverix_php_real` y `SELECT` exclusivo para `preverix_mcp_demo`.
4. Aplicar la migración y los permisos en `preverix_demo` (y `preverix_real` si corresponde).

### Paso 2 — Auditor de vacíos (código sin IA) y Mapa familia × nivel
1. Crear `app/auditor-data.php` con lógica **100 % determinista en PHP** (sin llamadas a IA):
   - Recorre las 9 celdas (`M1`–`M9`: 3 familias × 3 niveles) del expediente activo en `celda_matriz` junto con las afirmaciones vinculadas (`afirmacion_celda`, `afirmacion`, `afirmacion_version` activa aprobada, `evaluacion`, `cargo`).
   - Calcula exactamente los **5 estados del Documento 5 (§3)**:
     1. `No aplica`: `aplica = 0` en `celda_matriz` (no genera vacío).
     2. `Sin evidencia`: ninguna afirmación vigente apunta a un cargo de esa familia y nivel.
     3. `Solo sugerida`: todas las afirmaciones de la celda están en `E5` («Sugerido por PREVERIX») o `E6` («Pendiente o en conflicto»).
     4. `Evidencia parcial`: hay al menos una afirmación `E4` (tercero) o `E2` (declarada por el profesional), pero ninguna `E1` o `E3`.
     5. `Con evidencia del cliente`: hay al menos una afirmación `E1` («Confirmado por el cliente») o `E3` («Corroborado por fuentes independientes») con vigencia `V1` («vigente con evidencia»).
   - Por cada celda con vacío (`Sin evidencia`, `Solo sugerida`, `Evidencia parcial`), genera: `celda`, `motivo` y `tarea_correctiva` incluyendo las consultas manuales previstas en la matriz de la sección F de [docs/D0.md](docs/D0.md).
   - **Regla de cierre**: si no hay vacíos en ninguna celda, devuelve exactamente el texto obligatorio:
     > `Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos`
   - Nunca declara «cobertura total».
2. Crear `app/mapa.php` (pantalla del mapa familia × nivel):
   - Muestra la matriz 3 × 3 coloreada según los 5 estados del auditor, indicando en cada celda el número de cargos y afirmaciones.
   - Cada celda enlaza a `directorio.php?entorno=...&familia=...&nivel=...` (P3) para ver la lista de cargos con su evidencia.
   - Conserva la etiqueta `Simulado` (`preverix_demo_label()`) en registros DEMO.
   - Muestra el listado de vacíos detectados, su motivo, su tarea correctiva y (cuando aplique) la frase de cierre textual.
   - Muestra también una sección con los últimos **informes guardados por n8n** desde la tabla `informe`.

### Paso 3 — Completar herramientas MCP y definir ruta del Agente (A o B)
1. Actualizar [mcp/servidor.py](mcp/servidor.py) agregando las dos herramientas de solo lectura faltantes (requeridas en §4.1):
   - `ver_vacios()`: consulta las vistas/tablas de solo lectura y aplica exactamente la misma lógica determinista de los 5 estados y la frase de cierre que `app/auditor-data.php` (devolviendo celdas, estado, motivo y tarea correctiva).
   - `ver_expediente()`: consulta `v_preverix_mcp_expediente` y devuelve la ficha del caso (cliente, oferta, ruta, objetivo) y las acciones R01 registradas con su estado.
2. Elegir e implementar la ruta de construcción del agente (§4.2):
   - **Si se elige Ruta A (Agente dentro de la app PHP)**:
     - Extender [app/llm.php](app/llm.php) para soportar `tools` / function calling (o ciclo de herramientas de solo lectura) con Gemini/Groq, exponiendo únicamente `buscar_cargos`, `ver_afirmaciones`, `ver_vacios` y `ver_expediente` ejecutadas con la cuenta de solo lectura o consultas `SELECT` acotadas.
     - Crear `app/agente.php` con panel de chat + renderizado de llamadas a herramientas + vista de propuesta del plan R01 con botón «Aceptar plan».
   - **Si se elige Ruta B (Agente en VS Code + MCP)**:
     - Usar el chat de agente de VS Code conectado a [.mcp.json](.mcp.json) con las 4 herramientas de [mcp/servidor.py](mcp/servidor.py).
     - Crear `app/agente.php` como pantalla **«Importar plan R01»**, donde el operador pega el JSON generado por el agente en VS Code para que PHP lo valide y permita aceptarlo.

### Paso 4 — Prompt versionado del estratega y validación/aceptación del Plan R01
1. Redactar `prompts/estratega_v1.md` con el encabezado estándar del equipo (propósito, versión, herramientas, salida, reglas y cambios) e incluir obligatoriamente las **7 reglas** de §4.3 del Documento 5:
   - Citar código de afirmación o cargo en toda recomendación.
   - Separar `pertinencia` (`alta | media | baja`) de `confianza` (estado de evidencia de la afirmación citada).
   - Si la evidencia es `E5` o `E6`, proponer como tarea de verificación (`es_verificacion: true`), no como contacto.
   - Usar únicamente el canal oficial registrado en la base (nunca redes sociales ni correos inventados).
   - No inventar solicitudes de cotización, licitaciones ni nombres; ante ausencia de dato, declararlo y proponer tarea de investigación.
   - Nombrar los registros simulados como simulados (`simulado: true`).
   - Rechazar cualquier solicitud de escritura/modificación en la base explicando que es de solo lectura.
   - Exigir la estructura JSON obligatoria de `plan_r01` (5 a 8 pasos cubriendo los 6 hitos R01), `vacios_que_limitan_el_plan` y `advertencia: "El plan no garantiza una solicitud de cotización."`.
2. Crear `app/estratega-data.php` con el validador en código PHP del JSON del plan R01:
   - Verifica que `plan_r01` tenga entre **5 y 8 pasos**.
   - Rechaza el plan si algún paso no tiene `afirmaciones_citadas` (salvo tareas explícitas de investigación/verificación que indiquen vacío, o según regla estricta: exigir cita de afirmación/cargo existente en la BD) o si mezcla `pertinencia` y `confianza`.
   - Verifica que `advertencia` esté presente y los campos obligatorios cumplan tipos y dominios.
3. Implementar la acción **«Aceptar plan»**:
   - Al confirmar la persona, PHP guarda en una transacción los pasos en `accion` (con `estado = 'pendiente'`, `origen = 'plan_c6'`, `pertinencia_nivel`, `pertinencia_justificacion`, `limitacion`) y sus respaldos en `accion_respaldo` / `accion_historial`. El agente nunca escribe directamente.

### Paso 5 — Reporte exportable R01
1. Crear `app/reporte.php`:
   - Reúne en una sola vista imprimible:
     1. Ficha del expediente activo (cliente, oferta, ruta, objetivo, etiqueta DEMO si aplica).
     2. Mapa 3 × 3 familia × nivel con sus estados y conteos.
     3. Lista de vacíos detectados con motivo y tarea correctiva (o frase de cierre).
     4. Plan R01 aceptado (pasos, pertinencia, confianza, citas de afirmaciones/cargos y estado `pendiente`).
     5. Advertencia obligatoria: *«El plan no garantiza una solicitud de cotización.»*
   - Incluye botón de impresión (`window.print()` desde `app/app.js` cumpliendo CSP `script-src 'self'`) para guardar como PDF desde el navegador y archivar el ejemplo en `docs/reporte-r01.pdf`.

### Paso 6 — Endpoints PHP y flujo de n8n
1. Crear `app/api/auditoria.php`:
   - Valida cabecera `Authorization: Bearer <PREVERIX_N8N_TOKEN>` (configurado en `.env`).
   - Ejecuta la función del auditor determinista (`app/auditor-data.php`) sobre `preverix_demo` (o el entorno indicado por parámetro acotado) y responde `application/json` con las 9 celdas, vacíos y frase de cierre.
2. Crear `app/api/informe.php`:
   - Valida cabecera `Authorization: Bearer <PREVERIX_N8N_TOKEN>`.
   - Recibe JSON con el resumen generado por n8n, valida que sea texto plano, que **no supere los 1000 caracteres**, lo sanitiza y lo inserta como dato en la tabla `informe` con fecha actual (nunca lo ejecuta ni lo interpreta como instrucción).
3. Construir el flujo en n8n con exactamente los **5 nodos** (§5 del Documento 5):
   - **Nodo 1 — Disparador**: Manual Trigger (o Schedule Trigger diario).
   - **Nodo 2 — HTTP Request**: `GET` a `app/api/auditoria.php` (local vía XAMPP o túnel ngrok si n8n está en la nube) enviando el token Bearer.
   - **Nodo 3 — IF**: evalúa si `vacios.length > 0`. Si es falso, registra «sin vacíos detectados» y termina (o guarda ese estado).
   - **Nodo 4 — Gemini (o HTTP Request a la API)**: recibe únicamente el JSON del auditor y redacta un resumen de 5 líneas de los vacíos sin inventar datos.
   - **Nodo 5 — HTTP Request**: `POST` a `app/api/informe.php` enviando el resumen (≤ 1000 caracteres) para guardarlo en MySQL.
   - *(Fuera de alcance: no enviar correos, WhatsApp ni mensajes).*
4. Exportar el flujo **sin credenciales** a `n8n/flujo_auditoria.json` y revisar el JSON para confirmar que no contiene API keys ni tokens en texto plano.

### Paso 7 — Documentación y cierre del repositorio
1. Completar `docs/bitacora-dia5.md` detallando:
   - Ruta elegida (A o B) y justificación.
   - Versiones de `prompts/estratega_vX.md` y sus cambios.
   - Archivo y función exacta del auditor y de la validación en código del plan R01.
   - Enmiendas realizadas a `design.md`.
   - Decisión sobre ejecución de n8n (local vs ngrok).
2. Dejar preparada la plantilla de `docs/pruebas-dia5.md` para registrar las pruebas A1–A5 y sus transcripciones.
3. Verificar que no haya claves en ningún archivo versionado (`.env` fuera de Git) antes de hacer `commit` y `push`.

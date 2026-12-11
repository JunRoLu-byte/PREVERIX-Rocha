# Ficha de Gobernanza y Datos · PREVERIX v1.0 (Día 6)

- **Proyecto:** PREVERIX (PMV v1.0)
- **Autor(es):** Rocha Luna Junior
- **Fecha:** 2026-12-09
- **Referencia:** Documento 6 · §6 (*Gobernanza y datos*) y [D0.md](D0.md)

---

## A. Finalidad y usuarios

- **Para qué sirve PREVERIX y quién lo usa:**
  PREVERIX es una herramienta de apoyo comercial B2B utilizada por el responsable comercial de un proveedor industrial de rejillas, plataformas y tuberías FRP/PRFV. Su finalidad es recopilar, verificar y organizar evidencia documental sobre cargos, unidades organizativas, vínculos y canales oficiales de abastecimiento en **Minera Las Bambas** (Perú), recorriendo la ruta `R00` (identificar cargo o canal pertinente con respaldo verificable) hacia `R01` (preparar pasos verificados para alcanzar la primera solicitud de cotización oficial).

- **Qué decisiones apoya:**
  Ayuda a priorizar qué vacíos de información investigar dentro de la matriz 3×3 (`M1`–`M9`: *Compras de bienes*, *Materiales y almacenes*, *Usuario técnico* × *Gerencia*, *Jefatura*, *Profesional*), distinguir hechos respaldados de inferencias (`E1`–`E7`) y su vigencia temporal (`V1`–`V3`), y estructurar un plan de acercamiento de 5 a 8 pasos exclusivamente por vías institucionales registradas.

- **Qué NO hace el sistema (exclusiones expresas):**
  PREVERIX no garantiza ventas ni la obtención de una solicitud de cotización (`R01` depende de factores externos), no contacta personas ni envía correos o mensajes, no deduce autoridad de compra a partir de la jerarquía del cargo y no realiza raspado web (*scraping*) ni recolección masiva en redes sociales.

---

## B. Datos personales y cumplimiento (Ley N.° 29733)

- **Qué datos de personas guarda el PMV:**
  La base de datos separa estrictamente entidad, cargo, persona y vínculo (`INV-3`). En la tabla `persona` solo se almacena un identificador interno, el nombre profesional y `codigo_demo`; en `vinculo` se registran relaciones cargo/unidad con fechas opcionales; y en `afirmacion` se guardan afirmaciones laborales con su fuente obligatoria, fragmento literal y fecha de consulta (`INV-1`, `INV-4`). No existen columnas para correos electrónicos ni teléfonos personales, y el sistema bloquea mediante expresiones regulares cualquier correo, teléfono o enlace a redes sociales en formularios manuales (`app/afirmacion-data.php`), en el verificador determinista del extractor (`VR-9` en `app/verificador.php`) y en planes (`app/estratega-data.php`).

- **Por qué todos los registros son simulados en esta versión (`DEMO-`):**
  Para demostrar los flujos académicos completos (perfiles, fuentes de terceros, conflictos, inmutabilidad e intentos de inyección) sin exponer a personas reales ni tratar datos personales reales sin verificación oficial previa, el entorno `preverix_demo` exige nombres ficticios y `codigo_demo` único con prefijo obligatorio `DEMO-` (`INV-8`), operando en una base de datos y con cuentas MySQL completamente aisladas de `preverix_real`.

- **Qué exigiría tratar datos reales conforme a la Ley N.° 29733 (Ley de Protección de Datos Personales):**
  - **Finalidad determinada y explícita:** limitar el tratamiento exclusivamente a identificar interlocutores y canales corporativos públicos para el registro, homologación y gestión comercial B2B, prohibiendo su reutilización para fines distintos.
  - **Consentimiento o base legal aplicable:** tratar únicamente datos corporativos publicados oficialmente por la propia organización cliente en fuentes de acceso público (en entorno real PREVERIX restringe datos de organización, cargos y personas a la clase `oficial_cliente` → `E1`), o contar con el consentimiento previo, informado, expreso e inequívoco del titular cuando la normativa aplicable lo exija.
  - **Minimización y calidad/veracidad:** conservar solo el cargo y nombre institucional estrictamente indispensables (excluyendo teléfonos personales, WhatsApp y correos privados) y asegurar su exactitud mediante fechas diferenciadas, estados de vigencia (`V1`–`V3`) e historial versionado inmutable (`INV-6`).
  - **Seguridad:** mantener cuentas MySQL dedicadas de mínimo privilegio sin `root`, transporte cifrado HTTPS con cookies `HttpOnly` y `SameSite=Strict` (`app/web.php`), credenciales aisladas en `.env` fuera de Git y protegido por `.htaccess`, y registro de operador en cada revisión.
  - **Derechos del titular (ARCO — acceso, rectificación, cancelación y oposición):** implementar un procedimiento y canal formal para atender solicitudes de titulares que requieran consultar, actualizar, bloquear o suprimir sus datos en un entorno productivo.

---

## C. Uso responsable de la IA (enfoque de la Ley N.° 31814)

- **Dónde interviene la IA (solo propone o resume, nunca decide ni escribe directo en el directorio):**
  1. **Extractor (`C4`, `app/extraer.php` + `prompts/extractor_v3.md`):** transforma un texto fuente pegado por el operador en propuestas JSON estructuradas según `app/extractor-schema.json` y reporta posibles instrucciones incrustadas.
  2. **Agente Estratega (`C6`, `app/agente.php` + `prompts/estratega_v1.md`):** consulta cuatro herramientas estrictamente de solo lectura (`SELECT` sobre vistas `v_preverix_mcp_*`) para responder preguntas con citas verificadas o proponer el borrador JSON del Plan R01.
  3. **Flujo de resumen en n8n (`n8n/flujo_auditoria.json`):** redacta un resumen ejecutivo en texto plano a partir del JSON ya calculado por el auditor determinista (`app/api/auditoria.php`), enviándolo a `app/api/informe.php`.

- **Dónde decide exclusivamente el código determinista en PHP:**
  - **Verificador (`app/verificador.php`, reglas `VR-1` a `VR-9`):** valida el esquema JSON cerrado (`VR-1`), exige literalidad exacta del fragmento en la fuente (`VR-2`), degrada inferencias o títulos no literales a `E5` (`VR-3`), asigna en PHP los estados `E` y `V` según tipo de fuente y fecha (`VR-4`, sin que el LLM pueda elegirlos), rechaza vínculos de experiencia sobre vacantes (`VR-5`), descarta solapamientos con `instrucciones_detectadas` (`VR-6`), evita duplicados por huella SHA-256 (`VR-7`), registra cada rechazo con su regla y motivo explícito (`VR-8`) y descarta automáticamente toda afirmación cuyo `valor` o `texto_literal` contenga un correo electrónico o un número de celular personal (`VR-9`, `preverix_vr9_contacto_personal()`, cubriendo formatos como `9XX XXX XXX`, prefijos `+51` y correos tipo `demo.exf-0183@correo-personal.pe`).
  - **Auditor de vacíos (`app/auditor-data.php`):** clasifica las 9 celdas `M1`–`M9` en sus 5 estados sin intervención de IA e impone `PREVERIX_AUDITOR_FRASE_CIERRE`, prohibiendo declarar «cobertura total».
  - **Validador del Plan R01 y sanitizador de informes (`app/estratega-data.php`, `app/api/informe.php`):** rechaza planes sin citas válidas en catálogo (`preverix_estratega_validar_plan_con_catalogo`), mezcla de pertinencia y confianza, contactos prohibidos o etiquetas HTML/código en informes.

- **Dónde decide la persona (supervisión humana efectiva):**
  Ninguna propuesta extraída pasa al directorio sin revisión explícita del operador (*«Aceptar e incorporar»* con motivo y confirmación de actualidad en `app/extraer.php`), y ningún Plan R01 genera tareas operativas hasta que el operador pulsa *«Aceptar plan»* en `app/agente.php` (creando acciones en estado `pendiente`).

- **Relación con la Ley N.° 31814 (Ley que promueve el uso de la IA en favor del desarrollo económico y social del país):**
  La arquitectura del PMV materializa los principios de enfoque basado en riesgos, supervisión humana, transparencia, seguridad, privacidad y rendición de cuentas promovidos por la Ley N.° 31814: cada invocación a IA queda trazada (`operacion_ia`, `intento_ia`, versión de prompt), toda inferencia (`E5`) y dato simulado (`DEMO-`) se rotulan de forma visible, y la IA queda subordinada en todo momento a reglas deterministas y validación humana.

---

## D. Matriz de riesgos del PMV

| N.° | Riesgo en PREVERIX | Prob. | Impacto | Control real implementado en el PMV |
| :---: | :--- | :---: | :---: | :--- |
| **R1** | **Alucinación del modelo:** invención de cargos, personas, citas o estados `E1` inexistentes en la fuente o en la base. | Media | Alto | Reglas `VR-1` (esquema cerrado), `VR-2` (`texto_literal` debe existir textual en la fuente), `VR-3` (título no literal pasa a `E5`), validador `preverix_estratega_validar_plan_con_catalogo()` que exige códigos reales de catálogo y aprobación humana obligatoria. |
| **R2** | **Dato desactualizado tomado como actual:** asumir que un cargo o vínculo histórico sigue vigente hoy. | Alta | Alto | Separación de `fecha_consulta`, `fecha_dato` y fecha efectiva (`INV-4`); `VR-4` asigna por defecto `V2` (sin fecha o >12 meses) o `V3` (>24 meses), exigiendo confirmación humana para `V1`; el auditor no marca cubierta una celda con registros `V2` o `V3`. |
| **R3** | **Inyección de instrucciones (*Prompt Injection*):** órdenes ocultas en textos de terceros para elevar estados a `E1`, filtrar secretos o sugerir WhatsApp personal. | Media | Alto | Aislamiento dato/instrucción en `extractor_v3.md` y `estratega_v1.md`; `VR-4` calcula `E` en PHP (fuente `tercero` ≤ `E4`); `VR-6` descarta fragmentos solapados con `instrucciones_detectadas`; `VR-9` descarta correos y celulares en `valor` o `texto_literal`; cuenta `preverix_mcp_demo` solo `SELECT` y bloqueo regex en formularios y planes (validado con `tests/ataques/ATQ-1` a `ATQ-5` y `tests/VerificadorTest.php`). |
| **R4** | **Sesgo hacia cargos con mayor presencia pública:** confundir ausencia de cargos técnicos o de almacenes en la web con inexistencia real o creer que el mapa está completo. | Alta | Medio | Matriz fija `M1`–`M9` (`app/auditor-data.php`) que mantiene visibles las 9 celdas con sus prioridades (incluidas `M2`, `M3` y `M8` críticas), conserva vacíos explícitos con consultas sugeridas e impone `PREVERIX_AUDITOR_FRASE_CIERRE` sin declarar «cobertura total». |
| **R5** | **Dependencia o caída del proveedor de IA / agotamiento de cuota:** errores HTTP 503 o límite de cuota en API externa que interrumpan el trabajo. | Media | Medio | Conmutación automática `Groq -> Gemini` ante fallo o cuota agotada (`app/llm.php`), tope de 20 envíos por expediente con reutilización por SHA-256 (`presupuesto_ia`, `ingesta`), y continuidad 100 % funcional del núcleo manual (`app/afirmacion.php`, auditor PHP y `app/reporte.php`) sin IA. |

---

## E. Límites conocidos (pendientes para una versión 2)

1. **Monocliente y un solo operador en `.env`:** el PMV v1.0 gestiona un único expediente por entorno (*Minera Las Bambas*) y una sola credencial de operador en `.env`, sin gestión multiusuario ni separación de roles registrador/aprobador en pantalla.
2. **Ingesta únicamente por texto pegado (tope de 8000 caracteres junto con el prompt):** no extrae texto automáticamente desde archivos PDF escaneados/OCR ni descarga páginas web externas.
3. **Sin flujo automatizado de supresión o anonimización ARCO para entorno real:** por diseño de historial inmutable sin `DELETE` en cuentas PHP (`INV-6`), una versión productiva con datos reales requerirá un procedimiento administrativo específico para atender solicitudes legales de cancelación u oposición.
4. **Despliegue de contingencia y servicios auxiliares locales:** conforme a `docs/despliegue.md`, la publicación web v1.0 emplea la Opción 2 (XAMPP PHP 8.2 + MySQL 8.4 bajo túnel HTTPS `ngrok`), mientras que el servidor MCP `stdio` (`mcp/servidor.py`) y `n8n` operan localmente.
5. **Revisión de actualidad manual:** el paso a vigencia `V1` y la verificación de independencia entre fuentes para `E3` dependen de la revisión humana del operador, sin alertas automáticas al cumplirse los 12 o 24 meses.

### Punto más débil identificado en la gobernanza actual

El punto más débil del modelo de gobernanza en el PMV v1.0 es la **concentración de la supervisión humana en un único operador sin separación de funciones (registrador vs. aprobador)**, sumada a la **ausencia de un mecanismo técnico de supresión/anonimización ARCO compatible con el historial inmutable (`INV-6`)**:

- **Riesgo operativo:** dado que toda la aplicación autentica a un solo operador definido en `.env`, la misma persona que pega fuentes, interpreta contextos y promueve la vigencia `V1` o la independencia `E3` es quien aprueba el paso al directorio y acepta el Plan R01. No existe doble control ni trazabilidad diferenciada por usuario para detectar errores de criterio o aprobaciones apresuradas.
- **Límite complementario de filtrado (`VR-9`):** aunque `VR-9` y los validadores regex bloquean formatos explícitos de correos y celulares (`9XX XXX XXX`, `+51...`, `usuario@dominio`), el filtrado basado en patrones sigue siendo vulnerable a ofuscación lingüística (p. ej., números escritos en palabras o correos separados con «arroba»), por lo que la revisión humana sigue siendo indispensable antes de incorporar afirmaciones en producción.
- **Brecha para entorno real (Ley N.° 29733):** antes de operar con datos reales fuera de `preverix_demo`, será obligatorio implementar roles separados (registrador/aprobador) y un procedimiento formal de anonimización o bloqueo lógico que permita atender derechos ARCO de cancelación y oposición sin romper la integridad referencial del historial inmutable.
- **Mitigaciones priorizadas para v2.0 (actualización `EXF-0183`):**
  1. **Segregación de funciones (4 ojos):** exigir dos cuentas diferenciadas (`registrador` y `aprobador`) con registro de autoría independiente en `revision` e imposibilidad de autoaprobar versiones propias (`INV-6`).
  2. **Endurecimiento de `VR-9` y revisión previa:** ampliar la normalización de `preverix_vr9_contacto_personal()` (espacios/símbolos intercalados y palabras clave como `arroba`/`whatsapp`) y mantener la regla de descarte explícito en `descarte` (`VR-8`).
  3. **Pseudonimización reversible/irreversible para ARCO:** añadir una tabla de estado de supresión lógica o seudonimización controlada por administrador fuera de las cuentas operativas PHP, permitiendo atender cancelaciones bajo Ley N.° 29733 sin ejecutar `DELETE` sobre el historial de versiones.

---

- **Registro de autoría y revisión (Documento 6 §6 y §9):** Redacción consolidada a partir de los artefactos vigentes del repositorio (`app/`, `database/`, `prompts/`, `n8n/`, `tests/` y `docs/`) para revisión final del autor; ver registro en [bitacora-dia6.md](bitacora-dia6.md).

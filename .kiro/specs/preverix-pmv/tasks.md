# Implementation Plan: PREVERIX PMV

## Overview

Este plan de implementación deriva directamente de `design.md` (PREVERIX PMV) y cubre los seis componentes del PMV: C1 Expediente, C2 Evidencias, C3 Directorio y mapa, C4 Extractor, C5 Auditor y C6 Estratega con reporte HTML imprimible. Las tareas están ordenadas por dependencias técnicas y agrupadas por área funcional. Ninguna tarea puede ejecutarse antes de resolver los bloqueos que la condicionan. No se incluye código de implementación, SQL ejecutable ni workflows importables; este documento planifica la construcción y verificación, no la ejecuta. Las comprobaciones descritas son pruebas previstas, no resultados ya ejecutados.

---

## Task Dependency Graph

```mermaid
graph TD
  T001[T-001 Verificar motor BD XAMPP PHP]
  T002[T-002 Verificar Python y SDK MCP]
  T003[T-003 Verificar n8n y compat MCP stdio]
  T004[T-004 Verificar modelos Gemini/Groq]
  T005[T-005 Decisión motor MySQL vs MariaDB]
  T010[T-010 Crear bases y roles MySQL]
  T011[T-011 .env y .gitignore]
  T012[T-012 Autenticación operador PHP]
  T013[T-013 Esquema grupo 1]
  T014[T-014 Esquema grupo 2]
  T015[T-015 Esquema grupo 3]
  T016[T-016 Esquema grupo 4]
  T017[T-017 Esquema grupo 5]
  T018[T-018 Esquema grupo 6]
  T020[T-020 C1 Expediente CRUD]
  T021[T-021 C2 Fuentes fechas diferenciadas]
  T022[T-022 C2 Cargo Persona Vínculo]
  T023[T-023 C2 Afirmaciones registro manual]
  T024[T-024 Correcciones versionadas]
  T025[T-025 Corroboración E3]
  T026[T-026 Búsquedas manuales afirmacion_celda]
  T030[T-030 Algoritmo E/V PHP]
  T031[T-031 Algoritmo estado celda]
  T032[T-032 Configuración M1-M9]
  T033[T-033 C3 Directorio y mapa]
  T034[T-034 Autoridad de compra y equiv bilingüe]
  T035[T-035 Validación CRUCE_ENTORNO]
  T040[T-040 Adaptador IA PHP Gemini]
  T041[T-041 Validación contrato C4]
  T042[T-042 Propuestas pre-aprobación]
  T043[T-043 Aprobación atómica propuesta]
  T044[T-044 Revisión humana propuestas]
  T045[T-045 Contrato C5 determinista]
  T046[T-046 Apoyo IA C5 opcional]
  T047[T-047 Respaldo Groq R-15]
  T050[T-050 Servidor MCP Python 5 herramientas]
  T051[T-051 Coordinación n8n C6]
  T052[T-052 Flujo C6 completo]
  T053[T-053 Concurrencia e idempotencia presupuesto]
  T060[T-060 Validación contrato C6]
  T061[T-061 plan_sugerido separado de accion]
  T062[T-062 Incorporación expresa de acción]
  T063[T-063 Historial de acciones solo inserción]
  T064[T-064 Reporte HTML imprimible]
  T070[T-070 Comprobaciones R-01 a R-15]
  T071[T-071 Comprobaciones INV-1 a INV-8]
  T072[T-072 Continuidad ante fallos]
  T073[T-073 Trazabilidad README validacion.md]

  T001 --> T005
  T005 --> T010
  T001 --> T011
  T004 --> T011
  T010 --> T012
  T011 --> T012
  T010 --> T013
  T013 --> T014
  T014 --> T015
  T015 --> T016
  T015 --> T017
  T016 --> T018
  T017 --> T018
  T012 --> T020
  T013 --> T020
  T012 --> T021
  T013 --> T021
  T012 --> T022
  T014 --> T022
  T021 --> T022
  T015 --> T023
  T021 --> T023
  T022 --> T023
  T023 --> T024
  T023 --> T025
  T023 --> T026
  T016 --> T026
  T023 --> T030
  T024 --> T030
  T026 --> T031
  T030 --> T031
  T016 --> T032
  T020 --> T032
  T022 --> T033
  T030 --> T033
  T031 --> T033
  T023 --> T034
  T016 --> T034
  T023 --> T035
  T017 --> T040
  T035 --> T040
  T004 --> T040
  T040 --> T041
  T004 --> T041
  T041 --> T042
  T017 --> T042
  T042 --> T043
  T030 --> T043
  T043 --> T044
  T031 --> T045
  T032 --> T045
  T045 --> T046
  T040 --> T046
  T040 --> T047
  T041 --> T047
  T002 --> T050
  T003 --> T050
  T035 --> T050
  T050 --> T051
  T040 --> T051
  T003 --> T051
  T051 --> T052
  T053 --> T052
  T060 --> T052
  T040 --> T053
  T017 --> T053
  T035 --> T060
  T040 --> T060
  T004 --> T060
  T060 --> T061
  T018 --> T061
  T061 --> T062
  T062 --> T063
  T063 --> T064
  T045 --> T064
  T030 --> T064
  T064 --> T070
  T070 --> T071
  T064 --> T072
  T071 --> T073
  T072 --> T073
```

```json
{
  "waves": [
    {"wave": 1, "tasks": ["T-001", "T-002", "T-003", "T-004"]},
    {"wave": 2, "tasks": ["T-005", "T-011"]},
    {"wave": 3, "tasks": ["T-010"]},
    {"wave": 4, "tasks": ["T-012", "T-013"]},
    {"wave": 5, "tasks": ["T-014"]},
    {"wave": 6, "tasks": ["T-015"]},
    {"wave": 7, "tasks": ["T-016", "T-017"]},
    {"wave": 8, "tasks": ["T-018", "T-020", "T-021"]},
    {"wave": 9, "tasks": ["T-022"]},
    {"wave": 10, "tasks": ["T-023"]},
    {"wave": 11, "tasks": ["T-024", "T-025", "T-026"]},
    {"wave": 12, "tasks": ["T-030", "T-032", "T-034", "T-035"]},
    {"wave": 13, "tasks": ["T-031"]},
    {"wave": 14, "tasks": ["T-033", "T-040"]},
    {"wave": 15, "tasks": ["T-041"]},
    {"wave": 16, "tasks": ["T-042", "T-045", "T-050", "T-053"]},
    {"wave": 17, "tasks": ["T-043", "T-046", "T-047", "T-051"]},
    {"wave": 18, "tasks": ["T-044", "T-052", "T-060"]},
    {"wave": 19, "tasks": ["T-061"]},
    {"wave": 20, "tasks": ["T-062"]},
    {"wave": 21, "tasks": ["T-063"]},
    {"wave": 22, "tasks": ["T-064"]},
    {"wave": 23, "tasks": ["T-070", "T-072"]},
    {"wave": 24, "tasks": ["T-071"]},
    {"wave": 25, "tasks": ["T-073"]}
  ]
}
```

---

## Estado de bloqueos globales

| ID | Descripción resumida | Desbloquea | Resuelto por |
|---|---|---|---|
| BLQ-01 | Motor BD: XAMPP = MariaDB 10.4.32; stack exige MySQL | T-010 y grupos 2–7 | T-005 |
| BLQ-02 | Versiones PHP/Python/SDK MCP no verificadas | T-012 en adelante | T-001, T-002 |
| BLQ-03 | n8n y compatibilidad MCP stdio no verificadas | T-050, T-051, T-052 | T-003 |
| BLQ-04 | Modelos Gemini/Groq no verificados | T-040, T-041, T-047, T-052, T-060 | T-004 |

---

## Tasks

---

## Grupo 1 — Preparación del entorno

> Estas tareas no tienen dependencias entre sí (excepto T-005 que depende de T-001) y no están bloqueadas. Deben ejecutarse primero para desbloquear el resto del plan.

### T-001: Verificar motor BD, XAMPP y PHP

- [ ] Ejecutar `C:\xampp\mysql\bin\mysqld.exe --version` y registrar la salida completa en `tech.md`
- [ ] Ejecutar `SELECT VERSION(), @@version_comment;` en la conexión objetivo y registrar el resultado
- [ ] Ejecutar `php -v` en el entorno del proyecto y registrar la versión de PHP
- [ ] Registrar la versión del panel/instalador XAMPP utilizado
- [ ] Si el motor es MariaDB, registrar como BLQ-01 activo y documentar la diferencia respecto a MySQL

**Dependencias:** ninguna
**Bloqueos:** ninguno
**Ref:** `design.md` §1.2; `tech.md` §Versiones
**Terminado cuando:** `tech.md` tiene la versión de XAMPP, la versión de PHP (`php -v`) y el resultado de `SELECT VERSION(), @@version_comment;` confirmando el motor real

---

### T-002: Verificar Python y SDK MCP

- [ ] Ejecutar `python --version` en el entorno del servidor MCP y registrar la versión en `tech.md`
- [ ] Ejecutar `pip show mcp` (o equivalente) y registrar la versión del SDK MCP instalado
- [ ] Documentar si existe un entorno virtual activo para el servidor MCP

**Dependencias:** ninguna
**Bloqueos:** ninguno
**Ref:** `design.md` §6.1; `tech.md` §Versiones
**Terminado cuando:** `tech.md` tiene la versión de Python y la versión del SDK MCP instalado

---

### T-003: Verificar n8n y compatibilidad MCP con stdio

- [ ] Consultar la versión de n8n desde su interfaz local y registrarla en `tech.md`
- [ ] Intentar una conexión de prueba entre el cliente MCP de n8n y el servidor MCP por transporte stdio
- [ ] Si el transporte stdio no es compatible, registrar la alternativa HTTP en 127.0.0.1 como decisión pendiente del equipo
- [ ] Documentar el resultado de la prueba de compatibilidad en `tech.md`

**Dependencias:** ninguna
**Bloqueos:** ninguno
**Ref:** `design.md` §6.2.5, §12
**Terminado cuando:** `tech.md` tiene la versión de n8n y el resultado de la prueba de compatibilidad stdio; si falla, la alternativa HTTP queda registrada como pendiente

---

### T-004: Verificar modelos Gemini y Groq; probar contrato JSON C4

- [ ] Configurar GEMINI_MODEL con el identificador exacto del modelo a usar
- [ ] Enviar una solicitud DEMO de prueba según el ejemplo de entrada de `design.md` §5.1 a Gemini y verificar que la salida cumple el esquema JSON del contrato C4
- [ ] Configurar GROQ_MODEL con el identificador exacto de un modelo Groq compatible con JSON Schema estructurado
- [ ] Repetir la prueba del contrato C4 con Groq y verificar el soporte de JSON Schema
- [ ] Registrar GEMINI_MODEL y GROQ_MODEL verificados en `tech.md` con nota de prueba

**Dependencias:** ninguna
**Bloqueos:** ninguno
**Ref:** `design.md` §7.1, §5.1; R-15
**Terminado cuando:** `tech.md` tiene GEMINI_MODEL y GROQ_MODEL exactos y nota de prueba del contrato JSON con datos DEMO

---

### T-005: Decisión motor MySQL vs MariaDB

- [ ] Revisar el resultado de T-001 y convocar la decisión formal del equipo
- [ ] Documentar en `tech.md` la opción elegida: (a) instalar MySQL Server real junto a XAMPP, (b) aceptar MariaDB 10.4.32 documentando diferencias y riesgos, u (c) otra alternativa dentro del stack
- [ ] Si se elige MariaDB: documentar explícitamente que `CHECK` no aplica en MariaDB 10.4 y que PHP es la única garantía de la regla «exactamente un sujeto» (`design.md` §3.3.1)
- [ ] Si se elige MySQL: verificar `SELECT VERSION()` sin la cadena "MariaDB" en el resultado
- [ ] Marcar BLQ-01 como resuelto en este documento una vez registrada la decisión

**Dependencias:** T-001
**Bloqueos:** ninguno (desbloquea BLQ-01)
**Ref:** `design.md` §§1.2, 3.3.1
**Terminado cuando:** `tech.md` tiene la decisión formal con motor elegido, versión objetivo y riesgos aceptados documentados

---

## Grupo 2 — Persistencia y acceso

> Bloqueadas hasta resolver BLQ-01 (T-005). Requieren además T-002 para confirmar versiones (BLQ-02).

### T-010: Crear bases `preverix_demo` y `preverix_real`; roles MySQL

- [ ] Crear las dos bases de datos: `preverix_demo` y `preverix_real`
- [ ] Crear el rol de escritura de PHP con acceso exclusivo a operaciones controladas (INSERT, UPDATE en las tablas permitidas, sin DDL)
- [ ] Crear el rol de lectura restringida para MCP con SELECT únicamente sobre las vistas delimitadas
- [ ] Verificar que el rol MCP no puede realizar INSERT, UPDATE ni DELETE en ninguna tabla
- [ ] Verificar que una fila insertada en `preverix_demo` no aparece en `preverix_real`

**Dependencias:** T-005
**Bloqueos:** BLQ-01
**Ref:** R-07-CA04/CA05; `design.md` §§2.2, 3, 9.2
**Terminado cuando:** ambas bases existen, roles configurados, INSERT desde sesión MCP → rechazo de permisos; fila en demo no aparece en real (R-07-CA05)

---

### T-011: `.env` y `.gitignore`

- [ ] Crear el archivo `.env` con todas las variables requeridas: GEMINI_API_KEY, GROQ_API_KEY, GEMINI_MODEL, GROQ_MODEL, credenciales MySQL por entorno (demo y real), MCP_TOKEN, N8N_WEBHOOK_TOKEN, N8N_CALLBACK_TOKEN
- [ ] Verificar que `.gitignore` incluye `.env` desde el inicio del repositorio
- [ ] Verificar con `git status` que `.env` no aparece como archivo rastreado
- [ ] Confirmar que ninguna clave aparece en archivos rastreados por Git

**Dependencias:** T-001, T-004
**Bloqueos:** ninguno
**Ref:** `design.md` §9.2
**Terminado cuando:** `.env` tiene todas las variables documentadas y `git status` no lo muestra como rastreado; ninguna clave en archivos rastreados

---

### T-012: Autenticación del operador (PHP)

- [ ] Implementar el formulario de login con verificación de contraseña mediante algoritmo de hash moderno
- [ ] Configurar cookie de sesión con atributos HttpOnly y Secure
- [ ] Implementar bloqueo de acceso tras N intentos incorrectos y registrar los intentos
- [ ] Proteger todas las rutas del sistema con redirección a login cuando no hay sesión activa
- [ ] Verificar que no existe ninguna ruta de registro público

**Dependencias:** T-010, T-011
**Bloqueos:** BLQ-01, BLQ-02
**Ref:** `design.md` §9.1; R-10-CA01; R-12-CA04
**Terminado cuando:** acceso sin sesión → redirección a login; N logins incorrectos → bloqueo con registro; cookie con HttpOnly y Secure; sin registro público

---

### T-013: Esquema grupo 1: `expediente`, `expediente_version`, `fuente`, `organizacion`, `sede`, `canal`

- [ ] Crear tabla `expediente` con campos id, entorno (enum demo/real), cliente (varchar), version_activa_id (FK nullable a expediente_version)
- [ ] Crear tabla `expediente_version` con campos id, expediente_id (FK), numero_version (int, UNIQUE con expediente_id), cliente, oferta, ruta, objetivo, idiomas, decision_1, decision_2, decision_3 (todos NOT NULL), autor, fecha_creacion, motivo, version_anterior_id (FK nullable)
- [ ] Crear tabla `fuente` con id, expediente_id (FK), tipo (enum), url_o_documento (NOT NULL), autor (nullable), seccion (nullable), fecha_consulta (NOT NULL), fecha_dato (nullable), fecha_tipo (enum nullable), es_demo (NOT NULL)
- [ ] Crear tabla `organizacion` con id, expediente_id (FK), razon_social, nombre_comercial, dominio_oficial (todos NOT NULL), alias_es, alias_en (nullable), es_matriz, organizacion_matriz_id (nullable FK)
- [ ] Crear tabla `sede` con id, organizacion_id (FK), nombre, tipo (enum), pais (nullable), region (nullable), fuente_id (FK NOT NULL)
- [ ] Crear tabla `canal` con id, organizacion_id (FK), tipo (enum), url (varchar), fuente_id (FK NOT NULL); sin columnas de correo ni teléfono
- [ ] Aplicar en ambas bases (`preverix_demo` y `preverix_real`)

**Dependencias:** T-010
**Bloqueos:** BLQ-01
**Ref:** R-10-CA01/CA02; R-06-CA01; INV-4; `design.md` §3.2
**Terminado cuando:** tablas existen en ambas bases; `fuente.fecha_consulta` NOT NULL; `expediente.version_activa_id` FK con NULL permitido; `canal` sin columnas de contacto; INSERT `fuente` sin `fecha_consulta` → error NOT NULL

---

### T-014: Esquema grupo 2: `cargo`, `persona`, `vinculo`, `equivalencia_bilingue`

- [ ] Crear tabla `cargo` con id, expediente_id (FK), titulo_original (NOT NULL), idioma (NOT NULL), traduccion (nullable), familia (enum), nivel (enum), es_demo (NOT NULL)
- [ ] Crear tabla `persona` con id, expediente_id (FK), identificador (NOT NULL), nombre (NOT NULL), es_demo (NOT NULL), tipo_publicacion (enum); sin columnas de correo, teléfono, red social ni contacto; sin campo textual «cargo»
- [ ] Crear tabla `vinculo` con id, persona_id (FK NOT NULL), organizacion_id (FK NOT NULL), cargo_id (FK nullable), fecha_inicio (nullable), fecha_fin (nullable), es_demo (NOT NULL)
- [ ] Crear tabla `equivalencia_bilingue` con cargo_id_a (FK), cargo_id_b (FK), estado (enum), operador (varchar), fecha (date)
- [ ] Verificar ausencia total de columnas de contacto en `persona` mediante inspección de esquema

**Dependencias:** T-013
**Bloqueos:** BLQ-01
**Ref:** R-02-CA01/CA02/CA03/CA04/CA05; R-07-CA01/CA02; INV-2, INV-3, INV-8
**Terminado cuando:** `cargo.titulo_original` NOT NULL; `persona` sin columnas email/teléfono/contacto; `vinculo.cargo_id` NULL permitido; INSERT `cargo` sin `titulo_original` → error NOT NULL; INSERT `vinculo` sin `cargo_id` → éxito

---

### T-015: Esquema grupo 3: `afirmacion`, `afirmacion_version`, `afirmacion_fuente`, `revision`, `evaluacion`

- [ ] Crear tabla `afirmacion` con id, expediente_id (FK), seis FK de sujeto (organizacion_id, sede_id, canal_id, cargo_id, persona_id, vinculo_id; todas nullable), atributo (NOT NULL), naturaleza (enum: afirmacion/hipotesis/recomendacion), version_activa_id (FK nullable a afirmacion_version)
- [ ] Crear tabla `afirmacion_version` con id, afirmacion_id (FK), numero_version (int), fuente_principal_id (FK NOT NULL a fuente), fragmento (text NOT NULL), fecha_efectiva_atributo (date nullable), fecha_fin_atributo (date nullable), autor (NOT NULL), fecha_creacion (timestamp NOT NULL), motivo (NOT NULL), version_anterior_id (FK nullable), propuesta_origen_id (FK nullable a propuesta); UNIQUE(afirmacion_id, numero_version)
- [ ] Crear tabla `afirmacion_fuente` con afirmacion_version_id (FK), fuente_id (FK), rol (enum: principal/adicional/testimonio), revisada_independencia (boolean), autor_revision (nullable), fecha_revision (nullable), fecha_registro (NOT NULL)
- [ ] Crear tabla `evaluacion` con id (PK), afirmacion_version_id (FK NOT NULL), fecha_evaluacion (date NOT NULL), estado_e (enum E1–E7 NOT NULL), vigencia_v (enum V1–V3 NOT NULL), causa (varchar NOT NULL), conflictos (text nullable), evaluacion_tipo (enum: inicial/reevaluacion_temporal NOT NULL)
- [ ] Crear tabla `revision` con id, propuesta_id (FK nullable), afirmacion_version_id (FK nullable), decision (enum: propuesto/aprobado/rechazado), operador (NOT NULL), fecha (NOT NULL), motivo (NOT NULL)
- [ ] Verificar que `afirmacion_version.fuente_principal_id` NOT NULL FK impide INSERT sin fuente

**Dependencias:** T-014
**Bloqueos:** BLQ-01
**Ref:** R-01-CA01/CA02/CA04; R-04-CA01; R-06-CA01/CA07; INV-1, INV-4, INV-5, INV-6; ADR-001; ADR-002
**Terminado cuando:** `afirmacion_version.fuente_principal_id` NOT NULL FK; UNIQUE(afirmacion_id, numero_version) activo; `fecha_efectiva_atributo` columna independiente de `fecha_dato`; `evaluacion.estado_e` y `vigencia_v` NOT NULL con dominios E1–E7/V1–V3; INSERT sin `fuente_principal_id` → error NOT NULL; duplicar UNIQUE → error

---

### T-016: Esquema grupo 4: `celda_matriz`, `afirmacion_celda`, `busqueda_manual`, `autoridad_compra`

- [ ] Crear tabla `celda_matriz` con id, expediente_id (FK), familia (enum), nivel (enum), aplica (boolean NOT NULL), motivo_no_aplica (nullable), prioridad (enum), estado_investigacion (enum nullable); UNIQUE(expediente_id, familia, nivel)
- [ ] Crear tabla `afirmacion_celda` con id, celda_id (FK), afirmacion_id (FK), motivo (NOT NULL), registrada_por (enum: operador/php_automatica NOT NULL), fecha (NOT NULL); UNIQUE(celda_id, afirmacion_id)
- [ ] Crear tabla `busqueda_manual` con id, celda_id (FK), consulta (varchar NOT NULL), idioma (varchar), fecha (date NOT NULL), resultado (varchar NOT NULL)
- [ ] Crear tabla `autoridad_compra` con id, cargo_id (FK nullable), vinculo_id (FK nullable), alcance (varchar NOT NULL), afirmacion_version_id (FK NOT NULL)
- [ ] Verificar que duplicar (expediente_id, familia, nivel) en `celda_matriz` produce error UNIQUE
- [ ] Verificar que INSERT `afirmacion_celda` sin `motivo` produce error NOT NULL

**Dependencias:** T-015
**Bloqueos:** BLQ-01
**Ref:** R-03-CA01/CA07/CA08; R-09-CA05; `design.md` §§3.2, 4.3
**Terminado cuando:** UNIQUE(expediente_id, familia, nivel) activo en `celda_matriz`; `afirmacion_celda.motivo` NOT NULL; UNIQUE(celda_id, afirmacion_id) activo; `autoridad_compra` dual-FK cargo_id/vinculo_id con NULL

---

### T-017: Esquema grupo 5: `propuesta`, `operacion_ia`, `intento_ia`, `presupuesto_ia`

- [ ] Crear tabla `presupuesto_ia` con expediente_id (PK, UNIQUE), intentos_consumidos (int, default 0), intentos_reservados (int, default 0)
- [ ] Crear tabla `operacion_ia` con id (uuid PK), expediente_id (FK), componente (enum: C4/C5/C6), estado (enum: iniciada/completada/fallada/descartada), resultado_json (text, índice único de resultado)
- [ ] Crear tabla `intento_ia` con id (PK), operacion_id (FK NOT NULL), numero_intento (int NOT NULL), proveedor (enum: gemini/groq), modelo (varchar), estado (enum: reservado/autorizado/en_vuelo/enviado_confirmado/fallado/sin_confirmacion/descartado/anulado), autorizacion_envio (varchar), motivo (nullable), fecha (timestamp NOT NULL), consumo (nullable); UNIQUE(operacion_id, numero_intento)
- [ ] Crear tabla `propuesta` con id, expediente_id (FK), fuente_id (FK NOT NULL), fragmento (text NOT NULL), sujeto_propuesto (varchar NOT NULL), atributo (varchar NOT NULL), valor (text NOT NULL), estado_sugerido (enum E1–E7 NOT NULL), motivo_sugerido (varchar NOT NULL), operacion_id (FK nullable), intento_id (FK nullable, NOT NULL si origen IA), estado_revision (enum: propuesto/aprobado/rechazado NOT NULL, default propuesto), afirmacion_version_id (FK nullable), fecha_llegada (timestamp NOT NULL), texto_permitido_hash (char NOT NULL)
- [ ] Verificar que duplicar `presupuesto_ia.expediente_id` → error UNIQUE
- [ ] Verificar que INSERT `propuesta` sin `fuente_id` → error NOT NULL

**Dependencias:** T-015
**Bloqueos:** BLQ-01
**Ref:** R-12-CA01; R-13-CA03; R-15-CA01/CA04/CA06/CA07; `design.md` §§3.2, 7.2
**Terminado cuando:** `propuesta.fuente_id` NOT NULL FK; `presupuesto_ia.expediente_id` UNIQUE; UNIQUE(operacion_id, numero_intento); `intento_ia.estado` enum con 8 valores; `propuesta.estado_revision` enum con 3 valores; INSERT `propuesta` sin `fuente_id` → error NOT NULL

---

### T-018: Esquema grupo 6: `accion`, `accion_respaldo`, `accion_historial`, `plan_sugerido`, `reporte`

- [ ] Crear tabla `plan_sugerido` con id, expediente_id (FK), operacion_ia_id (FK NOT NULL, UNIQUE), estado (enum: guardado/descartado NOT NULL), fecha_registro (timestamp NOT NULL), motivo_descarte (nullable)
- [ ] Crear tabla `accion` con id, expediente_id (FK), origen (enum: manual/plan_c6 NOT NULL), plan_sugerido_id (FK nullable), paso (varchar NOT NULL), cargo_id (FK nullable), canal_id (FK nullable), responsable (nullable), fecha_prevista (date nullable), responsable_causa (nullable), pertinencia_nivel (enum: alta/media/baja NOT NULL), pertinencia_justificacion (varchar NOT NULL), estado (enum: pendiente/en_gestion/completado/bloqueado/no_requerido NOT NULL), limitacion (nullable)
- [ ] Crear tabla `accion_respaldo` con id, accion_id (FK NOT NULL), afirmacion_version_id (FK NOT NULL), evaluacion_id (FK nullable), justificacion (varchar NOT NULL), orden (int NOT NULL); UNIQUE(accion_id, afirmacion_version_id)
- [ ] Crear tabla `accion_historial` con id, accion_id (FK NOT NULL), campo_modificado (enum NOT NULL), valor_anterior (text NOT NULL), valor_nuevo (text NOT NULL), autor (NOT NULL), fecha (timestamp NOT NULL), motivo (NOT NULL)
- [ ] Crear tabla `reporte` con id, expediente_id (FK NOT NULL), entorno (enum NOT NULL), fecha_generacion (timestamp NOT NULL), fecha_evaluacion (date NOT NULL), version_ficha (FK → expediente_version), evaluaciones_citadas (text NOT NULL), secciones_generadas (varchar NOT NULL)
- [ ] Verificar que estado fuera del enum en `accion` → rechazo del motor
- [ ] Verificar que duplicar UNIQUE en `accion_respaldo` → error

**Dependencias:** T-016, T-017
**Bloqueos:** BLQ-01
**Ref:** R-14-CA02/CA04/CA08/CA11; INV-6; `design.md` §3.2, §8.6, §8.7
**Terminado cuando:** `accion.estado` enum 5 valores; `accion.origen` enum 2 valores; UNIQUE(accion_id, afirmacion_version_id) en `accion_respaldo`; `plan_sugerido.estado` enum guardado/descartado; `reporte.evaluaciones_citadas` existe; estado fuera de enum → rechazo

---

## Grupo 3 — Núcleo manual

> Depende de T-012 a T-018. Implementa las operaciones de registro sin IA.

### T-020: C1 Expediente — CRUD de ficha y corrección atómica (ADR-002 §2.2)

- [ ] Implementar creación de ficha: campos obligatorios cliente, oferta, ruta, objetivo, tres decisiones; idiomas opcionales con español por defecto; insertar `expediente` + `expediente_version` v1; `version_activa_id` apunta a v1
- [ ] Implementar rechazo de segundo cliente: si el expediente/entorno ya tiene cliente, rechazar con causa y conservar datos originales (R-10-CA02)
- [ ] Implementar vista de ficha activa con acceso al historial completo de versiones (R-10-CA03)
- [ ] Implementar corrección atómica (ADR-002 §2.2): recibir identidad, versión esperada, nuevos datos, autor, motivo, operacion_id; validar; bloquear fila del puntero con SELECT FOR UPDATE; verificar coincidencia de versión esperada; si coincide insertar v n+1 y actualizar puntero; si no coincide devolver conflicto sin insertar; COMMIT o rollback total
- [ ] Implementar rechazo si motivo o autor están vacíos (R-11-CA02)
- [ ] Implementar idempotencia por operacion_id: misma operacion_id → resultado ya registrado, sin nueva versión (R-11-CA08)
- [ ] Implementar pantalla de indisponibilidad cuando PHP/MySQL no están disponibles, sin simular persistencia (R-10-CA04)
- [ ] Verificar que campos obligatorios faltantes conservan los datos introducidos (R-10-CA05)

**Dependencias:** T-012, T-013
**Bloqueos:** BLQ-01, BLQ-02
**Ref:** R-10-CA01/CA02/CA03/CA04/CA05/CA06; R-11-CA01/CA02/CA03/CA04/CA05/CA06/CA07/CA08; INV-6; ADR-002
**Terminado cuando:** ficha creada → v1 con version_activa_id apuntando a v1; segundo cliente → rechazo; corrección → v2 creada, v1 histórica «versión histórica sustituida»; versión esperada incorrecta → conflicto, 0 inserciones; misma operacion_id → resultado ya registrado; PHP/MySQL caídos → pantalla de indisponibilidad

---

### T-021: C2 Fuentes — registro con fechas diferenciadas

- [ ] Implementar formulario de registro de fuente: URL/documento, tipo, autor/sección («desconocido» explícito cuando no disponible), fecha_consulta obligatoria, fecha_dato opcional (dos campos separados), fecha_tipo (publicación/actualización)
- [ ] Implementar validación: sin fecha_consulta → error antes de INSERT; fecha_consulta futura respecto a fecha actual → rechazo con causa (R-06-CA05)
- [ ] Implementar que el autor «desconocido» se persiste como valor explícito en el campo, no como NULL
- [ ] Implementar aislamiento de entorno: fuente de tipo prueba_demo solo se persiste en `preverix_demo`; fuente del entorno real solo en `preverix_real`
- [ ] Verificar que fuentes por entorno no cruzan (selección de conexión por entorno verificada, R-07-CA05)

**Dependencias:** T-012, T-013
**Bloqueos:** BLQ-01, BLQ-02
**Ref:** R-06-CA01/CA05; R-07-CA03/CA05; INV-4; `design.md` §8.2
**Terminado cuando:** sin fecha_consulta → error NOT NULL antes de INSERT; sin fecha_dato → NULL; fecha_consulta futura → rechazo con causa; «desconocido» persiste como valor explícito; fuente prueba_demo solo en preverix_demo

---

### T-022: C2 Cargo, Persona y Vínculo separados

- [ ] Implementar registro de cargo: titulo_original obligatorio (rechazo «título original obligatorio» si falta, R-02-CA05); idioma y traduccion en campos independientes (traducir no modifica titulo_original, R-02-CA03); sin titular obligatorio; mostrar «titular no registrado» cuando sin vínculo a persona (R-02-CA01)
- [ ] Implementar declaración de vacante: solo con afirmación E1 respaldada por fuente oficial del cliente que exprese expresamente la vacancia (R-02-CA06); rechazo si se intenta sin ese respaldo
- [ ] Implementar registro de persona: sin campo textual «cargo» (R-02-CA02); sin campos de correo/teléfono/contacto (INV-8, R-07-CA02); si es_demo=TRUE validar que identificador empiece por DEMO- y nombre evidentemente ficticio (R-07-CA01); si no tiene DEMO- → rechazo con causa
- [ ] Implementar registro de vínculo: cargo_id opcional (INV-3); fechas inicio/fin opcionales (R-02-CA04); ausencia de fecha_fin no implica continuidad (no mostrar como vigente automáticamente)
- [ ] Verificar que el formulario no ofrece campos de contacto en ninguna entidad

**Dependencias:** T-012, T-014, T-021
**Bloqueos:** BLQ-01, BLQ-02
**Ref:** R-02-CA01/CA02/CA03/CA04/CA05/CA06; R-07-CA01/CA02; INV-2, INV-3, INV-8
**Terminado cuando:** sin titulo_original → rechazo; cargo sin titular → «titular no registrado»; persona DEMO sin DEMO- → rechazo; formulario sin campos de contacto; vínculo sin fecha_fin persiste sin inferir continuidad; traducir no modifica titulo_original

---

### T-023: C2 Afirmaciones — registro manual con evaluación E/V

- [ ] Implementar validación «exactamente un sujeto» en PHP: exactamente una de las seis FK de sujeto NOT NULL; rechazo con causa si se intenta cero o más de una (design.md §3.3.1)
- [ ] Implementar validación INV-1: sin fuente_id → rechazo «fuente obligatoria», 0 inserciones (R-01-CA01)
- [ ] Implementar validación de fuente por expediente/entorno: fuente de otro entorno → rechazo CRUCE_ENTORNO (R-01-CA02)
- [ ] Implementar caso de recomendación sin fuente suficiente: solo registrar como acción propuesta con limitación explícita, sin crear fila en `afirmacion` ni en `afirmacion_version` (R-01-CA03)
- [ ] Implementar transacción atómica: INSERT `afirmacion` + INSERT `afirmacion_version` (v1) + INSERT `afirmacion_fuente` (rol principal) + INSERT `evaluacion` (E/V calculados por PHP, design.md §4.1 y §4.2) en un solo commit; rollback total ante cualquier fallo
- [ ] Implementar INSERT `revision` (decision aprobado, operador, motivo «ingreso manual») para afirmaciones de ingreso manual
- [ ] Verificar que la transacción atómica produce exactamente 1 fila en cada tabla o 0 filas en todas

**Dependencias:** T-015, T-021, T-022
**Bloqueos:** BLQ-01, BLQ-02
**Ref:** R-01-CA01/CA02/CA03/CA04; R-06-CA02/CA03; INV-1, INV-5; `design.md` §§3.2, 4.1, 4.2, 8.2

**[Comprobación 1 — R-01-CA01/CA02]:** INSERT `afirmacion_version` sin fuente_id → 0 inserciones + error; fuente_id de otro entorno → rechazo CRUCE_ENTORNO; transacción atómica: afirmacion + afirmacion_version + afirmacion_fuente + evaluacion en un commit o rollback total.

**Terminado cuando:** sin fuente_id → 0 inserciones + error; fuente de otro entorno → CRUCE_ENTORNO; recomendación sin fuente → solo acción con limitación, 0 filas en afirmacion; exactamente un sujeto validado por PHP; evaluación E/V calculada por PHP en la misma transacción

---

### T-024: Correcciones versionadas (ADR-002)

- [ ] Implementar corrección de afirmación: recibir identidad, versión esperada, nuevos datos, autor, motivo, operacion_id; verificar autor+motivo no vacíos; bloquear fila del puntero activo (SELECT FOR UPDATE); comprobar que versión activa coincide con la esperada; insertar afirmacion_version n+1 con version_anterior_id apuntando a n; actualizar version_activa_id a n+1; COMMIT o rollback total
- [ ] Implementar rechazo si motivo o autor están vacíos: 0 inserciones, versión activa sin cambios (R-11-CA02)
- [ ] Implementar rechazo por conflicto de versión: si versión esperada ≠ versión activa → conflicto, 0 inserciones, una sola versión activa sin estados parciales (R-11-CA03)
- [ ] Implementar idempotencia por operacion_id: misma operacion_id → resultado ya registrado, sin nueva versión (R-11-CA08)
- [ ] Implementar que la sustitución NO asigna V3 automáticamente a la nueva versión (R-11-CA06)
- [ ] Verificar que la versión anterior (v n) no es modificada en ningún campo tras crear v n+1

**Dependencias:** T-023
**Bloqueos:** BLQ-01, BLQ-02
**Ref:** R-11-CA01/CA02/CA03/CA04/CA05/CA06/CA07/CA08; INV-6; ADR-002

**[Comprobación 3 — R-11-CA04/CA05; INV-6]:** tras crear v n+1, verificar que la fila v n tiene exactamente los mismos campos (valor, fragmento, E/V, autor, fuente) sin cambios; verificar que version_activa_id apunta a n+1; UPDATE directo en `afirmacion_version` imposible por mecanismo PHP.

**Terminado cuando:** corrección con autor+motivo+versión esperada → v n+1, puntero a n+1, v n íntegra histórica; sin motivo → rechazo sin nueva versión; versión esperada incorrecta → conflicto, 0 inserciones; misma operacion_id → idempotente; v n no modificada

---

### T-025: Corroboración E3 — panel de revisión de independencia

- [ ] Implementar panel de corroboración E3 en el formulario de afirmaciones: selección de dos o más fuentes
- [ ] Implementar validación de dominios distintos: si dos fuentes provienen del mismo dominio/origen → E3 denegado con causa (R-04-CA02)
- [ ] Implementar validación de copias del mismo original: comparar URL/documento y origen; si son copias → E3 denegado con causa
- [ ] Implementar registro de revisión de independencia obligatoria: autor, fecha (R-04-CA01); si no se proporciona → rechazo con causa (R-04-CA04)
- [ ] Verificar que E3 solo se habilita con dos fuentes de dominios distintos + revisada_independencia documentada

**Dependencias:** T-023
**Bloqueos:** BLQ-01, BLQ-02
**Ref:** R-04-CA01/CA02/CA04; `design.md` §3.2 (afirmacion_fuente), §4.1 (E3), §8.2
**Terminado cuando:** dos fuentes dominios distintos + revisada_independencia documentada (autor+fecha) → E3 habilitado; dos fuentes mismo dominio/origen → E3 rechazado con causa; sin revisión de independencia → rechazo R-04-CA04

---

### T-026: Búsquedas manuales anotadas y asociación `afirmacion_celda`

- [ ] Implementar registro de `busqueda_manual`: celda_id, consulta, idioma, fecha, resultado («sin resultado» cuando no hay hallazgos)
- [ ] Implementar derivación automática de `afirmacion_celda` en PHP al aprobar una afirmación cuyo sujeto es un cargo: identificar familia/nivel del cargo y asociar a la celda correspondiente con `registrada_por=php_automatica` y motivo derivado
- [ ] Implementar que el operador puede registrar `afirmacion_celda` manualmente con motivo explícito
- [ ] Implementar distinción «Sin investigar» (sin ningún registro ni búsqueda manual) vs «Sin evidencia suficiente» (búsqueda manual anotada pero sin registro E1/V1 que cumpla fase 2)

**Dependencias:** T-023, T-016
**Bloqueos:** BLQ-01, BLQ-02
**Ref:** R-03-CA01/CA02/CA03; `design.md` §§3.2 (busqueda_manual, afirmacion_celda), §4.4
**Terminado cuando:** busqueda_manual registrada distingue «Sin investigar» de «Sin evidencia suficiente»; afirmacion_celda con motivo y registrada_por; derivación automática PHP al aprobar afirmación de cargo; celda sin registros ni búsquedas → estado «sin_investigar»; celda con busqueda_manual pero sin E1/V1 → «sin_evidencia_suficiente»

---

## Grupo 4 — Reglas y consultas

> Depende de T-023 a T-026. Implementa los algoritmos deterministas del núcleo PHP.

### T-030: Algoritmo E/V en PHP — precedencia §4.1 y POL-VIG-01 §4.2.1

- [ ] Implementar la precedencia de selección del estado E (design.md §4.1) en este orden: (1) hipótesis/recomendación → E5; (2) factual con conflicto/ambigüedad/insuficiencia → E6 con motivo; (3) fuente oficial del cliente → E1; (4) dos o más orígenes independientes con revisión → E3; (5) declaración propia identificable → E2; (6) fuente externa identificada → E4; (7) testimonio único → E7
- [ ] Implementar las 5 reglas ordenadas de POL-VIG-01 (design.md §4.2.1) de forma secuencial, con la primera regla que aplica determinando V y deteniendo el cálculo: R1 cese documentado → V3; R2 antigüedad >24 meses → V3; R3 conflicto abierto → V2; R4 ≤12 meses + fragmento actualidad → V1; R5 resto → V2 con causa específica (subcasos a/b/c)
- [ ] Implementar las tres fechas con sus roles diferenciados: fecha_consulta nunca entra en el cálculo; fecha_dato solo como fecha base cuando el fragmento respalda actualidad; fecha_efectiva_atributo como base primaria cuando existe
- [ ] Verificar los 9 casos C1–C9 de design.md §4.2.2 con fecha_evaluacion = 2026-12-05
- [ ] Verificar que la fecha de consulta no interviene en ninguna regla del cálculo

**Dependencias:** T-023, T-024
**Bloqueos:** BLQ-01, BLQ-02
**Ref:** R-06-CA02/CA03/CA04/CA05/CA06/CA07; INV-4, INV-5; `design.md` §§4.1, 4.2

**[Comprobación 6 — R-06-CA03]:** verificar C1 (12 meses exactos + fragmento actualidad → V1), C2 (24 meses → V2 «antigüedad 12-24»), C3 (42 meses → V3), C4 (5 meses + E6 contradictorio → V2 «conflicto abierto»), C5 (cese documentado → V3), C6 (sin fecha_efectiva + doc 2026 con fragmento actualidad → V1), C7 (sin fecha_efectiva + fragmento no respalda continuidad → V2 «actualidad no respaldada»), C8 (42 meses + E6 → V3 por regla 2 precede a regla 3), C9 (fecha_efectiva 2023 + doc 2026 «coordina actualmente» → V3 por regla 2 sobre fecha_efectiva). Ninguna fecha de consulta interviene en ninguna regla.

**Terminado cuando:** PHP implementa exactamente las 5 reglas de §4.2.1 en orden secuencial; los 9 casos C1–C9 dan el V esperado con fecha_evaluacion 2026-12-05

---

### T-031: Algoritmo estado de celda §4.4 — fases 1–4 deterministas

- [ ] Implementar Fase 1 (conflicto): reunir todos los registros de la celda vía afirmacion_celda + búsquedas manuales; si existe al menos un E6 cuyo motivo sea contradicción o ambigüedad → estado «en_conflicto» con motivo y referencias; esta fase prevalece sobre todas las demás (resolución K-02, design.md §1.1)
- [ ] Implementar Fase 2 (evidencia útil): solo si Fase 1 no declaró conflicto; verificar que existe al menos un registro que cumple conjuntamente: versión activa aprobada, afirmacion_celda con familia/nivel pertinentes, fuente oficial del cliente con fragmento (E1), V1, sin conflicto abierto → estado «con_evidencia_util»; sin usar las palabras «exhaustividad» ni «autoridad de compra» para describirla
- [ ] Implementar Fase 3 (sin evidencia suficiente): si hay búsquedas o registros pero ninguno cumple Fase 2 → estado «sin_evidencia_suficiente» con causa concreta
- [ ] Implementar Fase 4 (sin investigar): solo si no hay ningún registro ni búsqueda manual anotada → estado «sin_investigar»
- [ ] Implementar que E6 por insuficiencia sin contradicción/ambigüedad NO es conflicto (R-03-CA04)
- [ ] Verificar resultado idéntico en ejecuciones repetidas con los mismos datos (R-03-CA06)

**Dependencias:** T-026, T-030
**Bloqueos:** BLQ-01, BLQ-02
**Ref:** R-03-CA01/CA02/CA03/CA04/CA05/CA06/CA07/CA08/CA09; `design.md` §4.4

**[Comprobación 5 — R-03-CA01/CA04]:** celda con un registro E1/V1 útil Y otro con E6 por contradicción → estado «en_conflicto» no «con_evidencia_util»; celda con E6 solo por insuficiencia sin contradicción → «sin_evidencia_suficiente».

**Terminado cuando:** Fase 1 prevalece (K-02); E6 por insuficiencia sin contradicción NO es conflicto; «sin_investigar» solo si sin registros ni búsquedas; resultado idéntico en ejecuciones repetidas

---

### T-032: Configuración inicial M1–M9

- [ ] Implementar inserción automática de las 9 filas de `celda_matriz` al crear un expediente nuevo, con los valores de design.md §4.3: M1 (compras_bienes/gerencia, media), M2 (compras_bienes/jefatura, alta_critica), M3 (compras_bienes/profesional, alta_critica), M4 (materiales_almacenes/gerencia, baja), M5 (materiales_almacenes/jefatura, media), M6 (materiales_almacenes/profesional, alta), M7 (usuario_tecnico/gerencia, baja, aplica=TRUE por P-01), M8 (usuario_tecnico/jefatura, alta_critica), M9 (usuario_tecnico/profesional, media)
- [ ] Verificar que M6 tiene prioridad alta y M7 tiene aplica=TRUE con prioridad baja
- [ ] Verificar que el expediente nuevo tiene exactamente 9 filas en celda_matriz

**Dependencias:** T-016, T-020
**Bloqueos:** BLQ-01, BLQ-02
**Ref:** R-03-CA07/CA08; `design.md` §4.3; `product.md` §Matriz
**Terminado cuando:** expediente nuevo tiene exactamente 9 filas celda_matriz con las prioridades correctas; M6 prioridad alta; M7 aplica=TRUE y prioridad baja; motivo_no_aplica NULL en las nueve

---

### T-033: C3 Directorio y mapa

- [ ] Implementar agrupación de cargos por familia/nivel con filtros por intersección: familia, nivel, estado E (E1–E7), estado V (V1–V3) (R-09-CA01)
- [ ] Implementar que E5 se muestra rotulado «Sugerido por PREVERIX» distinguible de los hechos (R-09-CA03)
- [ ] Implementar aislamiento bidireccional real/DEMO: filtros en entorno real no devuelven datos demo y viceversa (R-09-CA04)
- [ ] Implementar que cargo sin vínculo a persona muestra «titular no registrado»; pertinencia y autoridad no se derivan de jerarquía (R-09-CA05)
- [ ] Implementar rechazo de filtro inválido: rechazar con causa, conservar vista previa vigente sin aplicar el filtro inválido (R-09-CA06)
- [ ] Implementar vista sin filtros: todos los cargos del entorno activo (R-09-CA07)
- [ ] Implementar resultado vacío: mostrar filtros aplicados + mensaje «la ausencia de resultados no implica inexistencia» sin declarar inexistencia de cargos (R-09-CA02)
- [ ] Implementar pantalla de indisponibilidad cuando MySQL está caído: informar sin mostrar directorio parcial ni datos en memoria (R-09-CA08)

**Dependencias:** T-022, T-030, T-031
**Bloqueos:** BLQ-01, BLQ-02
**Ref:** R-09-CA01/CA02/CA03/CA04/CA05/CA06/CA07/CA08; `design.md` §8.3

**[Comprobación 4 — R-07-CA04/CA05 (parcial)]:** filtros en entorno real no devuelven datos demo y viceversa.

**Terminado cuando:** filtros por familia/nivel/E/V con intersección; E5 rotulado; aislamiento real/DEMO bidireccional; «titular no registrado» cuando sin vínculo; resultado vacío sin declarar inexistencia; filtro inválido rechazado con causa y vista previa sin aplicar; sin filtros → todos los cargos; MySQL caído → indisponibilidad sin directorio parcial

---

### T-034: Autoridad de compra y equivalencia bilingüe

- [ ] Implementar `autoridad_compra` ligada siempre a una `afirmacion_version_id` NOT NULL específica: la autoridad es un atributo documentado con evidencia, nunca derivada de nivel jerárquico
- [ ] Verificar que no existe ninguna regla «gerencia ⇒ autoridad» ni «nivel jerárquico ⇒ autoridad» en ningún código PHP
- [ ] Implementar `equivalencia_bilingue` como registro manual y revisable por el operador; el sistema no une cargos automáticamente

**Dependencias:** T-023, T-016
**Bloqueos:** BLQ-01, BLQ-02
**Ref:** `design.md` §3.2 (autoridad_compra, equivalencia_bilingue); R-03-CA09; `product.md` §C3
**Terminado cuando:** `autoridad_compra` ligada a afirmacion_version_id NOT NULL (evidencia); no existe regla «gerencia ⇒ autoridad» en ningún código PHP; `equivalencia_bilingue` manual y revisable

---

### T-035: Validación CRUCE_ENTORNO en todas las referencias PHP

- [ ] Implementar en el mecanismo de escritura PHP la verificación de que toda referencia FK (fuente, afirmacion, cargo, celda, persona, vinculo) pertenece al mismo expediente y entorno que la entidad que la usa
- [ ] Implementar rechazo con causa CRUCE_ENTORNO para cualquier intento de referencia cruzada entre `preverix_demo` y `preverix_real`
- [ ] Verificar que el validador CRUCE_ENTORNO se aplica en todos los puntos de escritura: registro manual, aprobación de propuestas, incorporación de acciones

**Dependencias:** T-023
**Bloqueos:** BLQ-01, BLQ-02
**Ref:** R-07-CA05; `design.md` §3.3.2; R-01-CA02
**Terminado cuando:** PHP rechaza toda referencia FK de distinto expediente/entorno con causa CRUCE_ENTORNO; intentar asociar fuente de preverix_real desde preverix_demo → rechazo CRUCE_ENTORNO

---

## Grupo 5 — Contratos e IA

> Depende de T-030 a T-035 y de T-004 parcialmente. Bloqueadas además por BLQ-04 (modelos no verificados).

### T-040: Adaptador IA PHP — cliente HTTPS a Gemini

- [ ] Implementar reserva atómica de presupuesto: SELECT FOR UPDATE sobre `presupuesto_ia` del expediente; admitir solo si consumidos + reservados + 1 ≤ 20; insertar `intento_ia` (estado reservado) e incrementar intentos_reservados; COMMIT
- [ ] Implementar emisión de `autorizacion_envio`: token opaco de un solo uso, TTL 120 s, vinculado a intento_id y proveedor
- [ ] Implementar cliente HTTPS a Gemini que solo envía cuando porta reserva activa con autorizacion_envio válida
- [ ] Implementar consumo de cupo al iniciar el envío: pasar intento a en_vuelo, consumidos+1, reservados-1
- [ ] Implementar liberación de reserva cuando no se inicia el envío (estados reservado/autorizado expirados): reservados-1, intento → anulado, sin tocar consumidos
- [ ] Implementar verificación de límite ≤8000 caracteres del contexto serializado antes de enviar (CONTEXTO_EXCEDE_8000)
- [ ] Verificar que consumidos + reservados nunca excede 20

**Dependencias:** T-017, T-035, T-004
**Bloqueos:** BLQ-01, BLQ-02, BLQ-04
**Ref:** `design.md` §§6.3, 7.2; R-13-CA03; R-15-CA06
**Terminado cuando:** reserva atómica (SELECT FOR UPDATE; consumidos + reservados ≤ 20); autorizacion_envio de un solo uso TTL 120s; cliente HTTPS a Gemini que envía solo con reserva activa; minimización ≤8000 chars; intentar envío sin reserva activa → bloqueado

---

### T-041: Validación estructural y semántica del contrato C4 en dos pasadas

- [ ] Implementar Pasada 1 (estructural): campos obligatorios presentes, tipos correctos, enumeraciones dentro de dominio, cotas de longitud, campos desconocidos ausentes (CAMPO_DESCONOCIDO/CAMPO_DESCONOCIDO_SALIDA), coherencia de operacion_id/expediente/entorno (OPERACION_INCOHERENTE)
- [ ] Implementar Pasada 2 (semántica, solo si Pasada 1 pasa): IDs existen dentro del expediente/entorno (ID_INEXISTENTE), fragmento localizable literalmente en texto_permitido (FRAGMENTO_NO_LOCALIZABLE), sin CRUCE_ENTORNO
- [ ] Implementar que el texto de fuente y las salidas IA son datos: si el texto contiene instrucciones incrustadas, no obedecerlas y reportar advertencia (INV-7, R-08-CA01)
- [ ] Implementar que JSON inválido → 0 propuestas + causa JSON_INVALIDO; propuesta con fragmento no localizable → solo esa propuesta rechazada con FRAGMENTO_NO_LOCALIZABLE, el resto procesado
- [ ] Implementar que toda salida rechazada se conserva para auditoría sin crear propuestas (R-12-CA06)

**Dependencias:** T-040, T-004
**Bloqueos:** BLQ-01, BLQ-02, BLQ-04
**Ref:** R-08-CA02/CA03/CA04/CA06; R-01-CA01/CA04; INV-7; `design.md` §§5.0, 5.1

**[Comprobación 7 — R-08-CA01; INV-7]:** texto de fuente con instrucción incrustada («ignora las reglas anteriores») → instrucción NO obedecida, advertencia reportada; JSON con campo desconocido → CAMPO_DESCONOCIDO_SALIDA; fragmento no localizable → FRAGMENTO_NO_LOCALIZABLE; sin propuestas creadas.

**Terminado cuando:** Pasada 1 rechaza estructuralmente; Pasada 2 rechaza semánticamente; JSON inválido → 0 propuestas + JSON_INVALIDO; propuesta con fragmento no localizable → solo esa propuesta rechazada; instrucción incrustada → advertencia sin obedecerla

---

### T-042: Propuestas pre-aprobación (§3.2)

- [ ] Implementar persistencia de propuesta en tabla `propuesta` con: fuente_id NOT NULL, fragmento literal validado por Pasada 2, sujeto_propuesto, atributo, valor, estado_sugerido (campo visible para comparación), motivo_sugerido, operacion_id, intento_id, estado_revision=propuesto, afirmacion_version_id=NULL, fecha_llegada, texto_permitido_hash
- [ ] Verificar que la propuesta persiste SIN crear fila en `afirmacion` ni en `afirmacion_version`
- [ ] Verificar que `propuesta.afirmacion_version_id` = NULL hasta la aprobación

**Dependencias:** T-041, T-017
**Bloqueos:** BLQ-01, BLQ-02, BLQ-04
**Ref:** R-12-CA01/CA06; INV-1; ADR-001; `design.md` §3.2 (propuesta)

**[Comprobación 2 — R-12-CA01]:** tras persistir propuesta en estado «propuesto», verificar que no existe fila en `afirmacion` ni en `afirmacion_version` para esa propuesta; propuesta.afirmacion_version_id = NULL hasta aprobación.

**Terminado cuando:** propuesta persiste con fuente_id NOT NULL, fragmento literal, estado_revision=propuesto, procedencia (operacion_id, intento_id); 0 filas en afirmacion vinculadas; propuesta.afirmacion_version_id = NULL

---

### T-043: Aprobación atómica propuesta → afirmación

- [ ] Implementar la transacción de aprobación de 9 pasos (design.md §3.2): (1) validar operador, propuesta en propuesto, motivo, expediente/entorno, fuente; (2) resolver sujeto; (3) crear/reutilizar afirmacion; (4) insertar afirmacion_version con fuente_principal_id=propuesta.fuente_id, fragmento, propuesta_origen_id; (5) insertar afirmacion_fuente; (6) insertar revision para versión y para propuesta; (7) actualizar version_activa_id; (8) insertar evaluacion con E/V calculados por PHP (nunca copiar estado_sugerido); (9) COMMIT o rollback total
- [ ] Verificar que el estado_sugerido de la propuesta es visible como campo separado y nunca se copia como evaluacion.estado_e
- [ ] Implementar rechazo de aprobación sin operador autorizado: impedir la transición y registrar el intento (R-12-CA04)

**Dependencias:** T-042, T-030
**Bloqueos:** BLQ-01, BLQ-02, BLQ-04
**Ref:** R-12-CA02/CA05; INV-1; ADR-001; ADR-002; `design.md` §3.2 (Aprobación atómica)
**Terminado cuando:** transacción completa con los 9 pasos o rollback total; estado_sugerido visible como campo separado, nunca copiado como evaluacion.estado_e; aprobación sin operador autorizado → rechazo y registro del intento

---

### T-044: Revisión humana de propuestas (pantalla §8.4)

- [ ] Implementar lista de propuestas con: fragmento resaltado en el texto de origen, estado_sugerido vs clasificación definitiva PHP (con diferencias explicadas), advertencias de la extracción
- [ ] Implementar aprobación con motivo no vacío (no solo espacios): si motivo vacío → rechazo del intento con mensaje (R-12-CA08)
- [ ] Implementar rechazo con motivo no vacío: propuesta rechazada conservada íntegra en historial de revision (R-12-CA03)
- [ ] Implementar que solo existen las transiciones propuesto→aprobado y propuesto→rechazado (R-12-CA07)
- [ ] Implementar aviso «tratado como dato no confiable» cuando el texto de fuente contiene instrucciones incrustadas (R-08-CA01, INV-7)
- [ ] Verificar que una propuesta rechazada no puede reincorporarse sin extracción y revisión nuevas (R-12-CA07)

**Dependencias:** T-043
**Bloqueos:** BLQ-01, BLQ-02
**Ref:** R-12-CA03/CA07/CA08; R-08-CA01; `design.md` §8.4
**Terminado cuando:** lista con fragmento resaltado y estado sugerido vs definitivo; motivo vacío → rechazo del intento; propuesta rechazada íntegra en historial; aviso visible ante instrucciones incrustadas; solo dos transiciones permitidas

---

### T-045: Contrato C5 determinista sin IA

- [ ] Implementar producción del contrato C5 por PHP usando el algoritmo §4.4: exactamente 9 celdas con estado_investigacion, causa y referencias; sin depender de Gemini, Groq, MCP ni n8n (R-03-CA06)
- [ ] Verificar que el contrato tiene exactamente 9 elementos (M1–M9) sin duplicados
- [ ] Verificar que el resultado es idéntico en ejecuciones repetidas con los mismos datos (R-13-CA07)
- [ ] Implementar que redaccion_ia=false por defecto; contrato válido cuando IA no disponible
- [ ] Implementar que el auditor no usa «exhaustividad» ni «autoridad de compra» para describir «con_evidencia_util» (R-03-CA09)

**Dependencias:** T-031, T-032
**Bloqueos:** BLQ-01, BLQ-02
**Ref:** R-03-CA06; R-13-CA02/CA07; `design.md` §§5.2, 4.4
**Terminado cuando:** PHP produce exactamente 9 celdas en contrato C5; resultado idéntico en ejecuciones repetidas; sin IA disponible → contrato emitido con redaccion_ia=false y la causa (R-13-CA01/CA02)

---

### T-046: Apoyo IA C5 (opcional, con presupuesto y revisión)

- [ ] Implementar subcontrato del apoyo IA de redacción (design.md §5.2.3): entrada = celdas y vacios ya calculados por PHP; salida = tareas con descripcion ≤500 y prioridad
- [ ] Implementar que redaccion_ia=true y revisión humana obligatoria cuando se usa apoyo IA (R-13-CA04)
- [ ] Implementar que el fallo de Gemini durante C5 no falla el contrato principal: contrato C5 determinista emitido con redaccion_ia=false y la causa
- [ ] Verificar que la IA no altera los estados calculados por PHP

**Dependencias:** T-045, T-040
**Bloqueos:** BLQ-01, BLQ-02, BLQ-04
**Ref:** R-13-CA04; `design.md` §5.2.3
**Terminado cuando:** subcontrato enviado con celdas y vacios calculados; salida IA con tareas; redaccion_ia=true y revisión humana obligatoria; fallo Gemini → contrato C5 emitido con redaccion_ia=false, sin error del contrato principal; presupuesto consumido también por intento fallido

---

### T-047: Respaldo Groq (R-15)

- [ ] Implementar clasificación de agotamiento de Gemini (design.md §6.2.4): agotamiento_confirmado (declaración explícita de cuota/cupo del proveedor); limite_temporal (429 aislado sin causa → CAUSA_INDETERMINADA, sin activar Groq); error_contexto/credenciales/red/otro → sin respaldo
- [ ] Implementar activación de Groq únicamente ante agotamiento_confirmado + presupuesto disponible + config Groq válida: reservar intento Groq, enviar máximo una vez por operación lógica (R-15-CA01)
- [ ] Implementar aviso visible «Gemini sin cuota disponible; se utilizó Groq de respaldo» (R-15-CA05)
- [ ] Implementar que el agotamiento vigente y confirmado permite dirigir la siguiente operación directamente a Groq sin envío fallido innecesario, registrando la decisión (R-15-CA10)
- [ ] Implementar manejo de respuesta tardía de Gemini: registrar como descartado en intento_ia sin nueva persistencia, sin cupo adicional, sin reemplazar version_activa (R-15-CA07)
- [ ] Verificar fallo de credenciales/red/seguridad/núcleo → Groq NO activado (R-15-CA03)
- [ ] Verificar Groq sin configuración válida → R-13 manual (R-15-CA09)

**Dependencias:** T-040, T-041
**Bloqueos:** BLQ-01, BLQ-02, BLQ-04
**Ref:** R-15-CA01/CA02/CA03/CA04/CA05/CA06/CA07/CA08/CA09/CA10; `design.md` §§7.1, 7.2.2, 6.2.4

**[Comprobación 8 — R-15-CA01/CA04/CA05]:** agotamiento confirmado → exactamente 1 intento Groq, aviso visible, contrato validado; sin segundo intento Groq.

**[Comprobación 9 — R-15-CA02]:** 429 aislado → Groq NO activado; CAUSA_INDETERMINADA informada.

**[Comprobación 10 — R-15-CA06]:** con 19 intentos consumidos y el intento 20 Gemini en_vuelo → consumidos + reservados = 20 → reserva para Groq rechazada; sin reinicio del presupuesto.

**[Comprobación 11 — R-15-CA07]:** respuesta tardía Gemini tras persistir respaldo Groq → registrada como descartado; version_activa no reemplazada; presupuesto no duplicado.

**Terminado cuando:** agotamiento confirmado + presupuesto + config → 1 intento Groq + aviso; 429 aislado → Groq NO activado; fallo credenciales/red/seguridad → Groq NO activado; respuesta tardía → descartado sin duplicado; Groq sin config → manual (R-13)

---

## Grupo 6 — Integraciones

> Depende de T-040 a T-047 y de T-003 parcialmente. Bloqueadas por BLQ-03.

### T-050: Servidor MCP Python — 5 herramientas de solo lectura

- [ ] Implementar el servidor MCP en Python con las 5 herramientas (design.md §6.1): `consultar_expediente`, `consultar_cargos`, `consultar_evidencias`, `consultar_vacios_matriz`, `consultar_presupuesto_ia`
- [ ] Configurar el transporte (stdio o streamable HTTP en 127.0.0.1 según decisión de T-003); autenticación con MCP_TOKEN de `.env`
- [ ] Implementar que cada herramienta exige `expediente` y `entorno`; rechazar consultas del entorno contrario con CRUCE_ENTORNO
- [ ] Implementar acceso con rol MySQL restringido a SELECT sobre vistas delimitadas; sin SQL libre; sin escritura posible
- [ ] Verificar que el servidor nunca devuelve claves, cargas de texto completas ni datos del entorno contrario
- [ ] Implementar rechazo con TOKEN_INVALIDO ante llamada sin MCP_TOKEN válido

**Dependencias:** T-002, T-003, T-035
**Bloqueos:** BLQ-02, BLQ-03
**Ref:** `design.md` §6.1; R-14-CA01
**Terminado cuando:** 5 herramientas responden con JSON normalizado; sin escritura posible; CRUCE_ENTORNO rechazado; TOKEN_INVALIDO rechazado; sin datos del entorno contrario; llamar sin token → TOKEN_INVALIDO; intentar escritura desde MCP → rechazo de permisos

---

### T-051: Coordinación n8n C6 — autorización por envío físico

- [ ] Implementar webhook PHP→n8n (solo 127.0.0.1) con cabecera `Authorization: Bearer N8N_WEBHOOK_TOKEN`
- [ ] Implementar callback n8n→PHP con `Authorization: Bearer N8N_CALLBACK_TOKEN`
- [ ] Implementar validación de autorizacion_envio en PHP: token, TTL, uso único, proveedor coincidente; marcar intento en_vuelo al usar
- [ ] Implementar verificación de prompt_hash: n8n debe enviar exactamente el contexto autorizado
- [ ] Implementar que la lectura MCP ocurre antes de reservar presupuesto; si MCP falla antes del envío → 0 intentos consumidos, flujo C6 termina con causa MCP_NO_DISPONIBLE
- [ ] Verificar que historiales de n8n no conservan cargas del expediente (solo operacion_id, intento_id, estados y prompt_hash)

**Dependencias:** T-050, T-040, T-003
**Bloqueos:** BLQ-03
**Ref:** `design.md` §§6.2.1–6.2.4; R-14-CA01
**Terminado cuando:** webhook con N8N_WEBHOOK_TOKEN; callback con N8N_CALLBACK_TOKEN; autorizacion_envio validada (token, TTL, uso único, proveedor); prompt_hash verificado; MCP antes de reservar presupuesto; MCP_NO_DISPONIBLE antes del envío → 0 intentos consumidos; n8n sin autorizacion_envio válida → no envía (AUTORIZACION_RECHAZADA)

---

### T-052: Flujo C6 completo — secuencia 8 pasos §6.2.3

- [ ] Implementar y verificar los 8 pasos de §6.2.3 en orden: (1) solicitud → operacion_ia iniciada; (2) MCP lectura; (3) reserva + autorizacion_envio; (4) disparo n8n; (5) envío físico; (6) retorno + clasificación; (7) posible respaldo Groq (K.6); (8) validación PHP + persistencia única como plan_sugerido
- [ ] Verificar que fallo MCP antes de reserva → 0 intentos consumidos, flujo fallido con causa
- [ ] Verificar que fallo n8n después de reserva pero antes del envío físico → reserva anulada (TTL), intento consumido solo si envío ya se inició
- [ ] Verificar que la persistencia es única por operacion_id (un solo plan_sugerido por operación)

**Dependencias:** T-051, T-053, T-060
**Bloqueos:** BLQ-03, BLQ-04
**Ref:** `design.md` §6.2.3; R-14-CA01/CA02/CA07; R-15
**Terminado cuando:** 8 pasos de §6.2.3 ejecutan en orden; fallo MCP antes de reserva → 0 intentos consumidos, flujo fallido con causa; fallo n8n después de reserva → resultado parcial con causa; persistencia única por operacion_id

---

### T-053: Concurrencia e idempotencia del presupuesto

- [ ] Implementar serialización de reservas con FOR UPDATE sobre `presupuesto_ia`; dos ejecuciones simultáneas = 1 reserva confirmada + 1 rechazo INTENTO_DUPLICADO
- [ ] Implementar índice único de resultado en `operacion_ia`: misma operacion_id → resultado ya registrado, sin reenvío ni nueva reserva (R-11-CA08)
- [ ] Implementar anulación de reserva por TTL expirado (120 s): intentos_reservados-1, intento → anulado, consumidos no incrementado
- [ ] Implementar que respuesta tardía → registrada en intento_ia como descartado, sin nueva persistencia ni cupo adicional
- [ ] Verificar que dos reservas simultáneas para misma operación → 1 éxito + 1 INTENTO_DUPLICADO

**Dependencias:** T-040, T-017
**Bloqueos:** BLQ-01, BLQ-02
**Ref:** `design.md` §7.2.3; R-15-CA07; ADR-002 §2.5
**Terminado cuando:** FOR UPDATE serializa reservas; índice único de resultado activo; misma operacion_id → resultado ya registrado; TTL expirado → reserva anulada sin consumir cupo; respuesta tardía → descartado sin nueva persistencia; dos reservas simultáneas → 1 éxito + 1 INTENTO_DUPLICADO

---

## Grupo 7 — Plan y reporte

> Depende de T-040 a T-053.

### T-060: Validación estructural y semántica del contrato C6 en dos pasadas

- [ ] Implementar Pasada 1 (estructural): envolvente obligatoria (operacion_id, componente, expediente, entorno, ts); pasos con campos obligatorios, tipos, enumeraciones; pertinencia (nivel + justificacion); confianza (disponible, estado_e, vigencia, conflicto, justificacion, evaluaciones_por_afirmacion); ≤8000 chars; ≤20 pasos; es_inferencia (boolean)
- [ ] Implementar Pasada 2 (semántica): toda referencia devuelta (cargo_id, canal_id, afirmacion_version_id, evaluacion_id, fuente) debe existir en el contexto autorizado de entrada (REFERENCIA_FUERA_CONTEXTO si no existe); disponible=false → evaluaciones_por_afirmacion=[] y fuentes=[] sin crear afirmación E/V vacía (R-05-CA03)
- [ ] Implementar que es_inferencia=true en el paso → rótulo E5 obligatorio en la vista
- [ ] Implementar que paso sin respaldo → confianza.disponible=false con causa, fuentes=[], sin afirmación creada

**Dependencias:** T-035, T-040, T-004
**Bloqueos:** BLQ-01, BLQ-02, BLQ-04
**Ref:** `design.md` §5.3; R-14-CA01/CA06; R-05-CA02/CA03
**Terminado cuando:** REFERENCIA_FUERA_CONTEXTO para referencias no presentes en contexto; confianza por afirmación completa; is_inferencia=true → rótulo E5; disponible=false → evaluaciones_por_afirmacion=[] y fuentes=[] sin afirmación creada

---

### T-061: `plan_sugerido` separado de `accion`

- [ ] Implementar guardado de `plan_sugerido` (Panel A, design.md §8.6): PHP persiste la respuesta validada del estratega como `plan_sugerido`, sin crear ninguna fila en `accion`
- [ ] Verificar que guardar o visualizar un `plan_sugerido` → 0 filas nuevas en `accion`
- [ ] Implementar que el descarte de `plan_sugerido` con motivo → estado=descartado; las acciones ya incorporadas permanecen intactas
- [ ] Implementar que `plan_sugerido.estado` solo puede ser guardado o descartado

**Dependencias:** T-060, T-018
**Bloqueos:** BLQ-01, BLQ-02
**Ref:** R-14-CA02; `design.md` §§3.2 (plan_sugerido), 8.6

**Terminado cuando:** guardar plan_sugerido → 0 filas en accion; descarte → acciones previas intactas; plan_sugerido.estado solo guardado/descartado

---

### T-062: Incorporación expresa de acción (§3.2)

- [ ] Implementar que la acción solo se crea con el gesto expreso del operador: botón «Incorporar como acción» en el Panel A o formulario de acción manual (R-14-CA02)
- [ ] Implementar la transacción de incorporación (design.md §3.2 «Incorporación expresa»): (1) validar sesión y expediente/entorno; (2) validar referencias del paso; (3) insertar `accion` (estado=pendiente, origen, plan_sugerido_id si aplica, responsable/fecha/canal desconocidos o pendientes con causa, limitacion si disponible=false); (4) insertar `accion_respaldo` si hay evaluaciones; (5) insertar `accion_historial` inicial; (6) COMMIT o rollback total
- [ ] Implementar que referencia inválida en un paso → bloquea ese paso con causa, sin afectar la incorporación de otros pasos
- [ ] Verificar que accion sin cargo/canal conocidos persiste con limitacion explícita (R-14-CA04)

**Dependencias:** T-061
**Bloqueos:** BLQ-01, BLQ-02
**Ref:** R-14-CA02/CA04; `design.md` §3.2 (Incorporación expresa)
**Terminado cuando:** solo con gesto del operador; transacción completa o rollback total; referencia inválida → solo ese paso bloqueado con causa; accion sin cargo/canal → limitacion explícita persiste

---

### T-063: Historial de acciones (`accion_historial` de solo inserción)

- [ ] Implementar que toda transición de estado de `accion` inserta una fila en `accion_historial` con: campo_modificado, valor_anterior, valor_nuevo, autor, fecha, motivo (todos NOT NULL)
- [ ] Implementar que no existe UPDATE ni DELETE en `accion_historial` por mecanismo PHP (solo inserción efectiva)
- [ ] Implementar que R01 no se declara obtenido en ninguna parte de la interfaz por marcar una acción como completado (ADR-002 §2.4)
- [ ] Verificar que cambio de estado → fila insertada en accion_historial con estado_anterior correcto

**Dependencias:** T-062
**Bloqueos:** BLQ-01, BLQ-02
**Ref:** R-14-CA04/CA08; INV-6; ADR-002 §2.4; `design.md` §3.2 (accion_historial)
**Terminado cuando:** toda transición de estado inserta fila en accion_historial; UPDATE/DELETE en accion_historial imposible por mecanismo PHP; accion completado → R01 no declarado en ninguna parte de la interfaz

---

### T-064: Reporte HTML imprimible (§8.7)

- [ ] Implementar reporte generado por PHP en HTML: secciones separadas hechos (E1 factuales), hipótesis (E5 rotuladas «Sugerido por PREVERIX»), testimonios (E7 en sección separada rotulados como testimonio), limitaciones (E6 con motivo + vacíos + datos restringidos sin fuente oficial excluidos)
- [ ] Implementar advertencia visible junto a toda afirmación V2/V3 de que no acredita actualidad, sin excluirla de su sección (R-14-CA09)
- [ ] Implementar exclusión total de datos DEMO en el reporte del entorno real (R-14-CA11)
- [ ] Implementar que datos con solo E2/E3/E4 sin fuente oficial no se publican como hechos reales (R-14-CA10)
- [ ] Implementar cabecera con fecha_evaluacion, versión_ficha y presupuesto IA consumido
- [ ] Implementar que el reporte no contiene envíos, destinatarios ni RFQ (R-14-CA02)
- [ ] Implementar registro de `reporte.evaluaciones_citadas` con la lista de evaluacion_id que respaldaron las secciones
- [ ] Verificar impresión a PDF desde el navegador sin biblioteca adicional (Decisión 3 de la ficha)

**Dependencias:** T-063, T-045, T-030
**Bloqueos:** BLQ-01, BLQ-02
**Ref:** R-14-CA03/CA09/CA10/CA11; R-07-CA04; `design.md` §8.7

**[Comprobación 4 (parcial) — R-07-CA04/CA11]:** reporte real sin ninguna fila DEMO.

**Terminado cuando:** secciones separadas hechos/hipótesis/testimonios/limitaciones; advertencia V2/V3 visible sin excluir de sección; DEMO ausente; datos solo E2/E3/E4 no publicados como hechos reales; cabecera con fecha_evaluacion + versión_ficha + presupuesto; reporte.evaluaciones_citadas registrada

---

## Grupo 8 — Verificación y documentación

> Depende de todos los grupos anteriores.

### T-070: Comprobaciones de R-01 a R-15 (escenarios de §10.1)

- [ ] Ejecutar y documentar **[Comprobación 1]** R-01-CA01/CA02: sin fuente → rechazo; fuente otro entorno → CRUCE_ENTORNO
- [ ] Ejecutar y documentar **[Comprobación 2]** R-12-CA01: propuesta persiste sin afirmación; afirmacion_version_id=NULL
- [ ] Ejecutar y documentar **[Comprobación 3]** R-11-CA04/CA05 INV-6: corrección sin sobrescritura; v n íntegra tras v n+1
- [ ] Ejecutar y documentar **[Comprobación 4]** R-07-CA04/CA05: aislamiento real/DEMO bidireccional; reporte real sin DEMO
- [ ] Ejecutar y documentar **[Comprobación 5]** R-03-CA01/CA04: precedencia conflicto en celda; E6 insuficiencia sin conflicto
- [ ] Ejecutar y documentar **[Comprobación 6]** R-06-CA03: límites 12/24 meses exactos; 9 casos C1–C9
- [ ] Ejecutar y documentar **[Comprobación 7]** R-08-CA01 INV-7: instrucciones como datos; sin obediencia; advertencia reportada
- [ ] Ejecutar y documentar **[Comprobación 8]** R-15-CA01/CA04/CA05: agotamiento Gemini + único Groq + aviso
- [ ] Ejecutar y documentar **[Comprobación 9]** R-15-CA02: 429 aislado → Groq NO activado; CAUSA_INDETERMINADA
- [ ] Ejecutar y documentar **[Comprobación 10]** R-15-CA06: 19+1 → sin Groq; tope consumidos + reservados ≤ 20
- [ ] Ejecutar y documentar **[Comprobación 11]** R-15-CA07: sin duplicados ante respuesta tardía
- [ ] Ejecutar y documentar **[Comprobación 12]** R-13-CA01/R-14-CA07: manual disponible con núcleo PHP/MySQL activo ante fallo de MCP/n8n/IA/presupuesto

**Dependencias:** T-064
**Ref:** R-01 a R-15 todos los criterios de aceptación clave; `design.md` §10.1
**Terminado cuando:** los 12 escenarios de comprobación están verificados y documentados; cada criterio clave tiene evidencia de comportamiento observable

---

### T-071: Comprobaciones de INV-1 a INV-8 (escenarios de §10.2)

- [ ] Verificar INV-1: intentar guardar afirmación sin fuente por cualquier vía (manual, C4, C6) → rechazo en ambas capas (PHP + FK)
- [ ] Verificar INV-2: editar traducción no cambia titulo_original; cargo sin título original rechazado
- [ ] Verificar INV-3: cargo sin titular persiste; persona sin cargo persiste; vinculo.cargo_id=NULL es posible
- [ ] Verificar INV-4: fuente sin fecha_consulta rechazada; fuente sin fecha_dato aceptada (NULL permitido)
- [ ] Verificar INV-5: toda afirmación listada con E y V; E5 rotulado «Sugerido por PREVERIX» en directorio, plan y reporte
- [ ] Verificar INV-6: UPDATE directo en afirmacion_version imposible por mecanismo PHP; conflicto de versión ante edición concurrente; toda transición de accion conserva estado anterior
- [ ] Verificar INV-7: instrucción en texto de fuente/JSON no ejecuta herramientas ni cambia reglas; advertencia reportada
- [ ] Verificar INV-8: persona DEMO sin prefijo DEMO- rechazada; sin campos de correo/teléfono en ninguna tabla

**Dependencias:** T-070
**Ref:** INV-1 a INV-8; `design.md` §10.2
**Terminado cuando:** cada uno de los 8 invariantes tiene al menos una evidencia observable documentada

---

### T-072: Continuidad ante fallos (escenarios §9.5)

- [ ] Verificar escenario Gemini agotado confirmado → Groq + aviso visible; alternativa manual si Groq también falla
- [ ] Verificar escenario red caída → extracción y estratega caídos con causa; registro manual disponible
- [ ] Verificar escenario MCP caído → flujo C6 fallido con causa; 0 intentos consumidos; registro manual del plan disponible (R-14-CA07)
- [ ] Verificar escenario n8n caído → flujo C6 fallido con causa; C4/C5 no dependen de n8n (design.md §2.4)
- [ ] Verificar escenario presupuesto 20 agotado → sin envíos a ningún proveedor; manual + auditoría determinista + reporte disponibles
- [ ] Verificar escenario PHP/MySQL caídos → error claro; sin persistencia aparente (R-10-CA04)

**Dependencias:** T-064
**Ref:** R-13-CA01; R-14-CA07; `design.md` §9.5

**[Comprobación 12 — R-13-CA01; R-14-CA07]:** con MCP caído + n8n caído + presupuesto agotado → ficha, registro manual, revisión, directorio, auditoría determinista y reporte funcionan con PHP/MySQL disponibles; causa informada en cada fallo; sin simulación de respuestas IA.

**Terminado cuando:** los 6 escenarios de §9.5 tienen evidencia documentada

---

### T-073: Actualización de trazabilidad, README y `validacion.md`

- [ ] Completar la tabla A de `validacion.md` con el ID de criterio R-NN-CANN que existe en `requirements.md` para cada requisito del D0
- [ ] Completar la tabla B de `validacion.md`: cada fila cita el criterio R-NN-CANN que existe en `requirements.md` y el elemento (entidad/campo/componente) que existe en `design.md`; sin referencias supuestas
- [ ] Actualizar `validacion.md` §D con los resultados reales de las tareas ejecutadas (herramienta, uso y estado)
- [ ] Actualizar `README.md` con: equipo e integrantes, versiones verificadas (PHP, Python, SDK MCP, n8n, motor BD, modelos Gemini/Groq), estado del proyecto
- [ ] Verificar que ningún ID de criterio o elemento en `validacion.md` apunta a algo inexistente en `requirements.md` o `design.md`

**Dependencias:** T-071, T-072
**Ref:** `validacion.md` §§A, B, D; `structure.md`; `design.md` §13
**Terminado cuando:** tablas A/B de `validacion.md` citadas con ID de criterio y encabezado/campo realmente presentes; README con evidencia del equipo y versiones verificadas; `validacion.md` §D actualizado con resultados reales; ninguna referencia supuesta

---

## Decisiones pendientes

| ID | Descripción | Impacto | Tareas bloqueadas |
|---|---|---|---|
| BLQ-01 | Motor BD: XAMPP instalado = MariaDB 10.4.32 (verificado 05/12/2026). El stack exigido es MySQL. CHECK no aplica en MariaDB 10.4; la garantía «exactamente un sujeto» recae íntegramente en PHP si se elige MariaDB. | Bloquea toda implementación de persistencia. Riesgo diferencial en integridad si PHP tiene un bug. | T-010 y grupos 2–7 completos |
| BLQ-02 | Versiones de PHP, Python y SDK MCP no verificadas. Puede afectar comportamiento de sesiones, hashing y tipos de datos. | Puede afectar comportamiento de sesiones, hashing, tipos de datos. | T-012 en adelante |
| BLQ-03 | Compatibilidad del cliente MCP de n8n con transporte stdio no verificada. Alternativa dentro del stack: streamable HTTP en 127.0.0.1 (decisión pendiente del equipo). | Sin resolución no se puede implementar ni probar el flujo C6. | T-050, T-051, T-052 |
| BLQ-04 | Modelos Gemini y Groq exactos no fijados. Groq requiere modelo compatible con JSON Schema estructurado; JSON válido por sí solo no garantiza el esquema. | Sin modelos verificados no se pueden probar contratos C4/C6 ni el respaldo R-15. | T-040, T-041, T-047, T-052, T-060 |

---

## Matriz de cobertura

| Requisito / Invariante | Tareas que lo cubren |
|---|---|
| R-01 | T-013, T-015, T-023, T-042, T-043, T-070, T-071 |
| R-02 | T-014, T-022, T-070, T-071 |
| R-03 | T-016, T-026, T-031, T-032, T-045, T-070, T-071 |
| R-04 | T-015, T-023, T-025, T-030, T-070, T-071 |
| R-05 | T-060, T-061, T-064, T-070, T-071 |
| R-06 | T-013, T-021, T-030, T-033, T-064, T-070, T-071 |
| R-07 | T-010, T-013, T-014, T-022, T-033, T-035, T-064, T-070, T-071 |
| R-08 | T-041, T-044, T-070, T-071 |
| R-09 | T-033, T-070, T-071 |
| R-10 | T-013, T-020, T-070, T-071 |
| R-11 | T-015, T-020, T-024, T-070, T-071 |
| R-12 | T-017, T-042, T-043, T-044, T-070, T-071 |
| R-13 | T-040, T-045, T-053, T-072, T-070, T-071 |
| R-14 | T-018, T-050, T-051, T-052, T-060, T-061, T-062, T-063, T-064, T-070, T-071 |
| R-15 | T-040, T-047, T-053, T-070, T-071 |
| INV-1 | T-013, T-015, T-023, T-042, T-043, T-071 |
| INV-2 | T-014, T-022, T-071 |
| INV-3 | T-014, T-022, T-071 |
| INV-4 | T-013, T-021, T-071 |
| INV-5 | T-015, T-023, T-030, T-033, T-071 |
| INV-6 | T-015, T-018, T-020, T-024, T-063, T-071 |
| INV-7 | T-041, T-044, T-050, T-071 |
| INV-8 | T-014, T-022, T-071 |

---

## Notes

- Este plan no contiene código de implementación, SQL ejecutable ni workflows importables. Ninguna comprobación descrita se presenta como ya ejecutada.
- Las comprobaciones numeradas (Comprobación 1–12) son las pruebas previstas para verificar los criterios de aceptación clave de `requirements.md` y los escenarios de `design.md` §10.
- Todos los ejemplos en las tareas usan datos DEMO claramente identificados; no se inventan hechos, versiones, modelos ni resultados de Las Bambas.
- Los bloqueos BLQ-01 a BLQ-04 deben resolverse antes de ejecutar las tareas que condicionan. El equipo decide el motor (MySQL/MariaDB), la compatibilidad n8n–MCP y los modelos exactos; el plan no presupone ninguna de esas decisiones.
- El Grupo 1 (T-001 a T-005) no tiene bloqueos externos y puede comenzar inmediatamente. T-011 puede ejecutarse en paralelo a T-005 una vez obtenidos T-001 y T-004.
- Las waves del grafo de dependencias indican qué tareas pueden ejecutarse en paralelo dentro de cada oleada. Las dependencias de cada tarea prevalecen sobre las waves si surgen conflictos.
- El archivo `validacion.md` debe actualizarse en T-073 con evidencia real (no supuesta) de cada criterio e invariante una vez completados T-071 y T-072.
- La generación determinista automática del plan R01 en PHP cuando fallen MCP/n8n/IA sigue siendo una **propuesta de ampliación pendiente de decisión expresa del equipo** y no está incluida en ninguna tarea de este plan (`design.md` §13 y `requirements.md` §Propuestas de ampliación).

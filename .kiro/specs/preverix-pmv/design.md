# Design Document

PREVERIX PMV — Feature Spec `preverix-pmv`

Base: `requirements.md` (R-01 a R-15, criterios R-XX-CANN), `docs/D0.md`, steering (product, tech, structure, reglas-preverix), ADR-001 (fuente obligatoria), ADR-002 (historial inmutable) y `docs/validacion.md` (correcciones K-01 a K-05, decisiones P-01 a P-05).

Este documento es diseño y contratos. No contiene código de implementación, SQL ejecutable ni workflows importables. Ninguna comprobación descrita se presenta como ejecutada.

---

## 1. Verificación previa de contradicciones

Antes de diseñar se revisaron los conflictos que afectan al diseño. Ninguno exige modificar requirements.md, steering o ADR; los que requieren decisión del equipo quedan registrados en la sección 12.

### 1.1 Precisión K-02: precedencia de estados de celda

`validacion.md` (K-02, «Precisión pendiente de revisión») señala que R-03-CA03 y R-03-CA05 deben interpretarse bajo la precedencia de R-03-CA01, para que un registro útil o insuficiente no desplace una contradicción presente en otro registro de la misma celda.

**Resolución adoptada en el diseño, sin cambio de requisito:** el cálculo del estado de investigación es un algoritmo de dos fases (§4.4). La fase 1 examina el **conjunto completo de registros y búsquedas de la celda** en busca de contradicción o ambigüedad (E6 de conflicto) y, si existe alguna abierta, la celda queda «En conflicto» con independencia de que otros registros cumplan las condiciones de «Con evidencia útil». La fase 2 solo se ejecuta si la fase 1 no declaró conflicto. Esto materializa la precedencia «en conflicto» > «con evidencia útil» > «sin evidencia suficiente» > «sin investigar» de R-03-CA01 y hace imposible el desplazamiento señalado. La base normativa es el criterio existente; no se modifica requirements.md.

### 1.2 Motor de base de datos: MySQL definido

Verificación del entorno local (05/12/2026, método: `C:\xampp\mysql\bin\mysqld.exe --version`):

```
Ver 10.4.32-MariaDB for Win64 on AMD64 (mariadb.org binary distribution)
```

**Motor aprobado para el D3.** MySQL Community Server 8.4.13 con tablas InnoDB. El ejecutable del servicio Windows `MySQL84` se identificó como MySQL Community Server 8.4.13 y el saludo inicial de `127.0.0.1:3306` anunció 8.4.13. El resultado anterior corresponde al MariaDB integrado en XAMPP, que queda fuera del motor aprobado.

T-005 se verificó el 06/12/2026 con PHP 8.2.12 y una instancia temporal de MySQL Community Server 8.4.13: PDO identificó la distribución, seleccionó cada base prevista y mantuvo activas las claves foráneas. La configuración de credenciales persistentes queda local en `.env`; las pruebas de aplicación de restricciones corresponden a T-019.

### 1.3 Ruta del extractor directo

`tech.md` exige definir la ruta o no prometerla. El diseño la define en la sección 7.3: C4 (extracción) y el apoyo IA opcional de C5 usan un **adaptador IA en PHP** (HTTPS directo a Gemini/Groq) que no depende de n8n; n8n queda reservado al flujo del estratega C6 (cliente MCP + llamada final). La validación, reserva de presupuesto y persistencia son siempre de PHP.

### 1.4 Contradicciones descartadas tras verificación

- **M7**: coherente en D0, product.md, reglas-preverix.md y requirements.md tras P-01 («Sí», prioridad baja). Sin conflicto.
- **Groq**: la política de K.6 en tech.md, R-15 y ADR-001 §2.4 son consistentes entre sí.
- **Nombres de ADR vs structure.md**: `AfirmacionFuente` ↔ `afirmacion_fuente`, `ExpedienteVersion`/`AfirmacionVersion` ↔ tablas de apoyo propuestas. El diseño adopta los nombres físicos de structure.md y los declara en la sección 3.
- **Nombre del D0**: `structure.md`/`product.md` citan `docs/D0_PREVERIX.md`; el archivo real es `docs/D0.md`. Diferencia de nomenclatura documental, registrada en la sección 12; no afecta al diseño.

---

## 2. Arquitectura

### 2.1 Diagrama C4 — Nivel 1: Contexto

```mermaid
C4Context
title PREVERIX PMV — Diagrama de contexto (C4 nivel 1)

Person(operador, "Operador autorizado único", "Responsable comercial del proveedor FRP/PRFV. Ingresa, extrae, revisa, aprueba, audita y consulta.")
System(pmpv, "PREVERIX", "PMV que organiza evidencia verificable del cliente único (Las Bambas), declara vacíos y propone pasos hacia R01. No promete venta ni RFQ.")

System_Ext(gemini, "API de Gemini", "Proveedor de IA principal. Recibe contexto mínimo permitido (≤8 000 caracteres) y devuelve JSON estructurado.")
System_Ext(groq, "API de Groq", "Proveedor de IA de respaldo. Solo por agotamiento confirmado de cuota/tokens de Gemini, un intento por operación lógica.")
System_Ext(fuentes, "Fuentes del cliente (externas al producto)", "Portales y canales oficiales. La consulta es manual, fuera del producto; el operador registra URL/documento, fragmento y fechas.")

Rel(operador, pmpv, "Usa", "HTTPS local, sesión autenticada")
Rel(pmpv, gemini, "Envía contexto mínimo permitido (extracción C4, apoyo C5, estratega C6)", "HTTPS, API key del servidor")
Rel(pmpv, groq, "Respaldo por agotamiento confirmado de Gemini", "HTTPS, API key del servidor")
Rel(operador, fuentes, "Consulta manual (fuera del producto)", "Navegador")
Rel(pmpv, fuentes, "Registra referencia, no navega", "Sin acceso directo: el producto no busca automáticamente")
```

Límites local/externo: PHP/MySQL, servidor MCP Python y n8n se ejecutan localmente. Solo Gemini y Groq requieren Internet. Ningún flujo del producto navega o consulta fuentes automáticamente.

### 2.2 Diagrama C4 — Nivel 2: Contenedores

```mermaid
C4Container
title PREVERIX PMV — Diagrama de contenedores (C4 nivel 2)

Person(operador, "Operador autorizado único", "PHP protege el acceso")

Container_Boundary(nucleo, "Núcleo local (XAMPP)") {
  Container(web, "Aplicación web PHP", "PHP + HTML/CSS/JS sin frameworks", "Autoridad de negocio: reglas, validación, presupuesto, historial, revisión, reporte. ÚNICA vía de escritura.")
  Container(db, "MySQL Server", "Base de datos", "Motor obligatorio. Bases separadas preverix_demo / preverix_real por entorno.")
  Container(mcp, "Servidor MCP Python", "Python, SDK MCP, de SOLO LECTURA", "Herramientas acotadas de consulta del expediente. No escribe, no acepta SQL libre.")
  Container(ia, "Adaptador IA en PHP", "Módulo del núcleo", "HTTPS directo a Gemini/Groq para C4 y apoyo C5; reserva atómica de presupuesto e idempotencia.")
}

Container_Boundary(orch, "Orquestación (local)") {
  Container(n8n, "n8n", "Orquestador local", "Cliente MCP del estratega (C6) y llamada final a Gemini/Groq con autorización del núcleo. No es backend del producto.")
}

Container_Ext(gemini, "API de Gemini", "IA principal", "JSON estructurado")
Container_Ext(groq, "API de Groq", "IA de respaldo", "JSON validado por el mismo contrato")

Rel(operador, web, "Registra, revisa, aprueba, audita, imprime", "HTTPS local")
Rel(web, db, "Lee y escribe (única vía)", "Conexión por entorno; sin SQL libre externo")
Rel(web, ia, "Solicita extracción / apoyo de auditoría", "Llamada interna")
Rel(ia, gemini, "Envío único con reserva previa", "HTTPS")
Rel(ia, groq, "Respaldo por agotamiento confirmado", "HTTPS")
Rel(n8n, mcp, "Consulta de solo lectura (estratega)", "Transporte local")
Rel(mcp, db, "Lee mediante consultas delimitadas de solo lectura", "Rol MySQL restringido a SELECT de vistas permitidas")
Rel(n8n, gemini, "Llamada final del estratega con autorización PHP", "HTTPS")
Rel(n8n, groq, "Respaldo del estratega según K.6", "HTTPS")
Rel(web, n8n, "Dispara el flujo C6 con operacion_id y autorizacion_envio por intento", "Llamada local autorizada")
Rel(n8n, web, "Devuelve JSON del estratega para validación y persistencia en PHP", "Llamada local")
```

**Lectura vs escritura:** todo `Rel` hacia `db` con escritura proviene exclusivamente de `web`. El contenedor `mcp` solo lee. `n8n` y las APIs externas no tienen credenciales de escritura en MySQL.

### 2.3 Responsabilidades

| Contenedor | Responsabilidades | Prohibido |
| --- | --- | --- |
| PHP (`web`) | Reglas de negocio, validación de contratos JSON, asignación de estados E/V, precedencia de celdas, reserva y control del presupuesto de IA, historial versionado, revisión humana, autenticación del operador, aislamiento de entorno, minimización, generación del reporte HTML. | Ejecutar contenido JSON como código; delegar persistencia; enviar claves al navegador. |
| MySQL (`db`) | Persistencia transaccional; integridad referencial (FK `fuente_principal_id` obligatoria); unicidad de versiones; aislamiento `preverix_demo`/`preverix_real`. | Aceptar escrituras de MCP, n8n o APIs externas. |
| MCP Python (`mcp`) | Exponer las cinco herramientas de consulta de solo lectura, con parámetros acotados, validación de entorno/expediente y respuestas JSON normalizadas. | Escribir; aceptar SQL libre; exponer datos del otro entorno. |
| n8n (`n8n`) | Coordinar el flujo C6: obtener contexto por MCP de lectura, solicitar la respuesta final a Gemini (o respaldo Groq según K.6) y devolverla a PHP. | Ser backend del producto; conservar cargas del expediente en historiales de ejecución. |
| Gemini | Extracción (C4), apoyo de redacción del auditor (C5, opcional) y razonamiento del estratega (C6), sobre contexto mínimo permitido. | Aprobar datos, modificar estados, crear RFQ, enviar mensajes. |
| Groq | Respaldo exclusivo por agotamiento confirmado de cuota/tokens de Gemini, máximo un intento por operación lógica, mismo contrato. | Ser proveedor principal; activarse por cualquier otro fallo. |

### 2.4 Flujos de datos autorizados

**Flujo A — Registro y revisión (sin IA):** operador → PHP → MySQL. Registro manual de fuentes, cargos, personas, vínculos, afirmaciones; revisión propuesta/aprobada/rechazada; versionado. Disponible siempre que PHP/MySQL estén operativos (R-13).

**Flujo B — Extracción (C4, adaptador directo):** operador pega texto permitido → PHP valida fuente y minimiza → PHP reserva intento IA (atómico) → adaptador IA envía a Gemini (o respaldo Groq según K.6) → respuesta JSON → PHP valida contrato C4 → persiste cada propuesta en la tabla `propuesta` con fuente obligatoria, fragmento, estado sugerido y procedencia (operación/intento), en estado de revisión `propuesto`, **sin crear afirmación** (R-12-CA01) → revisión humana → aprobación atómica (§3.2). No depende de n8n ni MCP.

**Flujo C — Auditoría (C5):** PHP calcula el estado de las nueve celdas de forma determinista desde los datos registrados; produce el contrato JSON del auditor. El apoyo IA (redacción de tareas) es opcional, con presupuesto y revisión, sin alterar estados calculados. Sin IA produce el mismo contrato con redacción mínima factual.

**Flujo D — Estratega (C6, vía n8n):** operador solicita plan → PHP valida y crea `operacion_id` → n8n consulta el MCP (cinco herramientas de lectura; si MCP falla aquí, no se reserva ni consume presupuesto y el flujo termina con causa) → PHP reserva el intento Gemini y emite la `autorizacion_envio` (§6.2) → n8n llama a Gemini (respaldo Groq solo según K.6, un intento máximo) → PHP valida el contrato C6 → **persiste la respuesta sugerida como `plan_sugerido`, sin crear ninguna acción** (R-14-CA02) → el operador revisa la sugerencia; si lo decide, incorpora pasos **expresamente** como `accion` (§3.2, «Incorporación expresa de una acción»); el reporte se produce desde PHP. Sin contacto, sin RFQ, sin destinatarios. Guardar la respuesta sugerida no registra acciones ni actualiza estados de acción (§8.6).

**Flujo E — Falla de MCP/n8n:** el flujo D falla con causa; PHP/MySQL conservan registro manual, auditoría determinista, consulta de expediente/directorio y reporte (R-14-CA07). No existe generación determinista del plan; esa ampliación sigue pendiente de decisión expresa del equipo y **no se incorpora** a este diseño.

---

## 3. Modelo de datos

Convenciones de `structure.md`: tablas en minúscula, singular, snake_case; campos snake_case; claves `id` y `<entidad>_id`; fechas ISO `YYYY-MM-DD`; marcas de tiempo en UTC con visualización local documentada; un desconocido se representa con NULL (o ausencia contractual) más su causa, nunca con un dato inventado. Bases físicas separadas: `preverix_demo` y `preverix_real`, ambas en MySQL; toda FK pertenece al mismo expediente y entorno.

### 3.1 Diagrama entidad-relación

```mermaid
erDiagram
    EXPEDIENTE ||--o{ EXPEDIENTE_VERSION : "versiona"
    EXPEDIENTE ||--o| ORGANIZACION : "cliente unico"
    ORGANIZACION ||--o{ SEDE : "tiene"
    ORGANIZACION |o--o{ ORGANIZACION : "matriz vinculada"
    ORGANIZACION ||--o{ CANAL : "publica"
    EXPEDIENTE ||--o{ CARGO : "registra"
    EXPEDIENTE ||--o{ PERSONA : "registra"
    EXPEDIENTE ||--o{ FUENTE : "registra"
    PERSONA ||--o{ VINCULO : "participa"
    ORGANIZACION ||--o{ VINCULO : "vincula"
    CARGO |o--o{ VINCULO : "ejerce (opcional)"
    AFIRMACION ||--o{ AFIRMACION_VERSION : "versiona"
    AFIRMACION_VERSION ||--|| FUENTE : "fuente principal obligatoria"
    AFIRMACION_VERSION ||--o{ AFIRMACION_FUENTE : "respaldos adicionales"
    AFIRMACION_VERSION ||--o{ EVALUACION : "evalua E/V (identificada)"
    AFIRMACION_VERSION |o--o| AUTORIDAD_COMPRA : "documenta"
    ORGANIZACION ||--o{ AFIRMACION : "sujeto"
    SEDE ||--o{ AFIRMACION : "sujeto"
    CANAL ||--o{ AFIRMACION : "sujeto"
    CARGO ||--o{ AFIRMACION : "sujeto"
    PERSONA ||--o{ AFIRMACION : "sujeto"
    VINCULO ||--o{ AFIRMACION : "sujeto"
    PROPUESTA }o--|| FUENTE : "fuente obligatoria"
    PROPUESTA }o--o| INTENTO_IA : "procedencia"
    PROPUESTA |o--o| AFIRMACION_VERSION : "aprueba y crea (1 a 1)"
    PROPUESTA ||--o{ REVISION : "revisa"
    AFIRMACION_VERSION ||--o{ REVISION : "revisa"
    CELDA_MATRIZ ||--o{ AFIRMACION_CELDA : "asocia"
    AFIRMACION ||--o{ AFIRMACION_CELDA : "asociada (pertinencia)"
    EXPEDIENTE ||--o{ CELDA_MATRIZ : "evalua"
    CELDA_MATRIZ ||--o{ BUSQUEDA_MANUAL : "anota"
    CARGO |o--o{ AUTORIDAD_COMPRA : "documentada"
    VINCULO ||--o{ AUTORIDAD_COMPRA : "documentada"
    AUTORIDAD_COMPRA }o--|| AFIRMACION_VERSION : "evidencia"
    CARGO |o--o{ EQUIVALENCIA_BILINGUE : "equipara (manual)"
    EXPEDIENTE ||--o{ ACCION : "planifica"
    EXPEDIENTE ||--o{ PLAN_SUGERIDO : "guarda respuestas del estratega"
    OPERACION_IA ||--o| PLAN_SUGERIDO : "respuesta validada"
    PLAN_SUGERIDO |o--o{ ACCION : "origen de acciones incorporadas"
    CANAL |o--o{ ACCION : "usa"
    CARGO |o--o{ ACCION : "dirige"
    ACCION ||--o{ ACCION_RESPALDO : "respaldos multiples"
    AFIRMACION_VERSION ||--o{ ACCION_RESPALDO : "respalda"
    EVALUACION |o--o{ ACCION_RESPALDO : "evaluacion citada"
    ACCION ||--o{ ACCION_HISTORIAL : "transiciones registradas"
    EXPEDIENTE ||--o{ REPORTE : "genera"
    EXPEDIENTE ||--|| PRESUPUESTO_IA : "limite 20 intentos"
    EXPEDIENTE ||--o{ INTENTO_IA : "registra intentos fisicos"
    INTENTO_IA }o--|| OPERACION_IA : "pertenece"
```

Nota sobre el sujeto de una afirmación: `afirmacion` no usa una referencia polimórfica `sujeto_tipo/sujeto_id`; mantiene **una columna FK por tipo de sujeto** (`organizacion_id`, `sede_id`, `canal_id`, `cargo_id`, `persona_id`, `vinculo_id`), con exactamente una NOT NULL (regla «exactamente uno» validada por PHP; véase §3.3.1). Las seis flechas «sujeto» del diagrama representan esas FK.


### 3.2 Entidades obligatorias (nueve) y de apoyo

**Código obligatorio para cada registro simulado (R-07, INV-8).** Las tablas persistentes tienen `codigo_demo`. El código es obligatorio en una fila simulada, único en su tabla y comienza exactamente por `DEMO-`. Una fila real o de configuración que no represente una simulación guarda NULL, incluso en `preverix_demo`. `preverix_real` admite únicamente códigos nulos. `entorno` identifica la base de trabajo, y `es_demo`, donde ya existe, refleja la naturaleza de la fila. Las respuestas que serialicen una fila incluyen su código. PHP asigna los códigos; MySQL comprueba la regla por tabla según §3.4.

#### organizacion
| Campo | Tipo | Nulidad | Restricciones |
| --- | --- | --- | --- |
| id | PK | NOT NULL | |
| expediente_id | FK → expediente | NOT NULL | Mismo expediente/entorno |
| razon_social | varchar | NOT NULL | |
| nombre_comercial | varchar | NOT NULL | |
| alias_es, alias_en | varchar | NULL | Etiquetas de búsqueda identificadas como tales; no alias oficiales sin respaldo |
| dominio_oficial | varchar | NOT NULL | |
| es_matriz | boolean | NOT NULL | FALSE por defecto |
| organizacion_matriz_id | FK → organizacion | NULL | Solo para organización vinculada (matriz), con evidencia oficial |

Identidad real respaldada por fuente oficial pública (regla de datos). La matriz se registra solo como organización vinculada; no se investiga como cliente.

#### sede
| Campo | Tipo | Nulidad | Restricciones |
| --- | --- | --- | --- |
| id, organizacion_id (FK) | PK/FK | NOT NULL | |
| nombre, tipo (operativa/corporativa/otro) | varchar/enum | NOT NULL | |
| pais, region | varchar | NULL | |
| fuente_id | FK → fuente | NOT NULL | Fuente oficial pública para sede real. En el D3 las sedes son simuladas y citan una fuente simulada. |

#### cargo
| Campo | Tipo | Nulidad | Restricciones |
| --- | --- | --- | --- |
| id, expediente_id (FK) | PK/FK | NOT NULL | |
| titulo_original | varchar | NOT NULL | INV-2: tal como aparece en la fuente; obligatorio (R-02-CA05) |
| idioma | varchar | NOT NULL | Idioma del título original |
| traduccion | varchar | NULL | Campo separado; traducir no modifica el original (INV-2) |
| familia | enum (compras_bienes, materiales_almacenes, usuario_tecnico) | NOT NULL | |
| nivel | enum (gerencia, jefatura, profesional) | NOT NULL | |
| es_demo | boolean | NOT NULL | Indica la naturaleza simulada; debe corresponder a `codigo_demo`. En el D3 todo cargo es simulado. |

Sin titular obligatorio: un cargo existe sin persona (INV-3). La ausencia de titular se muestra como «titular no registrado»; una vacante solo se declara con afirmación E1 respaldada por fuente oficial que exprese esa condición (R-02-CA06).

#### persona
| Campo | Tipo | Nulidad | Restricciones |
| --- | --- | --- | --- |
| id, expediente_id (FK) | PK/FK | NOT NULL | |
| identificador | varchar | NOT NULL | Identificador propio de Persona; no sustituye `codigo_demo` |
| nombre | varchar | NOT NULL | En el D3, nombre evidentemente ficticio |
| es_demo | boolean | NOT NULL | En el D3 es verdadero y requiere `codigo_demo` |
| tipo_publicacion | enum (publicada_por_organizacion, no_publicada_demo) | NOT NULL | El D3 admite solo `no_publicada_demo` |

**No existen** campos de correo, teléfono, red social ni contacto personal (INV-8, R-07-CA02). **No existe** campo textual «cargo» (R-02-CA02): la relación persona–cargo vive solo en `vinculo`.

#### vinculo
| Campo | Tipo | Nulidad | Restricciones |
| --- | --- | --- | --- |
| id, persona_id (FK), organizacion_id (FK) | PK/FK | NOT NULL | persona ≠ organización (entidades distintas) |
| cargo_id | FK → cargo | **NULL** | INV-3: opcional; puede haber vínculo sin cargo |
| fecha_inicio | date | NULL | |
| fecha_fin | date | NULL | La ausencia de fecha de fin NO implica continuidad (R-02-CA04) |
| es_demo | boolean | NOT NULL | En el D3 es verdadero porque toda persona vinculada es ficticia; requiere `codigo_demo` |

#### fuente
| Campo | Tipo | Nulidad | Restricciones |
| --- | --- | --- | --- |
| id, expediente_id (FK) | PK/FK | NOT NULL | |
| tipo | enum (oficial_cliente, externa, testimonio, prueba_demo) | NOT NULL | Datos reales restringidos exigen `oficial_cliente` para publicarse |
| url_o_documento | varchar | NOT NULL | URL o documento identificable |
| autor | varchar | NULL | Desconocido se declara, no se inventa |
| seccion | varchar | NULL | Ídem |
| fecha_consulta | date | NOT NULL | INV-4; ≤ `fecha_evaluacion` (R-06-CA05) |
| fecha_dato | date | NULL | Publicación/actualización; INV-4 |
| fecha_tipo | enum (publicacion, actualizacion) | NULL | Califica `fecha_dato` |
| es_demo | boolean | NOT NULL | Indica fuente simulada y requiere `codigo_demo`. Una fuente oficial real lleva falso y código NULL incluso en la demostración. |

Inmutabilidad (§3.3.5): tras su registro, `fuente` no se edita ni se elimina si está referenciada; los datos que la citaron conservan la referencia original.

#### afirmacion (identidad lógica) y afirmacion_version
`afirmacion` es la identidad lógica estable; `afirmacion_version` es la serie inmutable numerada (ADR-002).

**afirmacion:**

| Campo | Tipo | Nulidad | Restricciones |
| --- | --- | --- | --- |
| id, expediente_id (FK) | PK/FK | NOT NULL | |
| organizacion_id | FK → organizacion | NULL | Sujeto (una sola FK no NULL) |
| sede_id | FK → sede | NULL | Ídem |
| canal_id | FK → canal | NULL | Ídem |
| cargo_id | FK → cargo | NULL | Ídem |
| persona_id | FK → persona | NULL | Ídem |
| vinculo_id | FK → vinculo | NULL | Ídem |
| atributo | varchar | NOT NULL | |
| naturaleza | enum (afirmacion, hipotesis, recomendacion) | NOT NULL | |
| **version_activa_id** | FK → afirmacion_version | NULL | Puntero único; solo versiones de esta identidad (§3.3.2) |

**Regla «exactamente un sujeto» (§3.3.1):** de las seis FK de sujeto, exactamente una es NOT NULL por fila. PHP la valida en todo guardado; MySQL 8.0.16 o posterior respalda la regla con una restricción CHECK. Ninguna FK «dangling» es posible: todas son claves foráneas reales.

**afirmacion_version:**

| Campo | Tipo | Nulidad | Restricciones |
| --- | --- | --- | --- |
| id, afirmacion_id (FK) | PK/FK | NOT NULL | |
| numero_version | int | NOT NULL | `UNIQUE(afirmacion_id, numero_version)` (ADR-002) |
| valor | text | NOT NULL | |
| fuente_principal_id | FK → fuente | **NOT NULL** | INV-1 en persistencia; misma fuente del expediente (ADR-001) |
| fragmento | text | NOT NULL | Cita literal localizable en el texto/URL de la fuente |
| fecha_efectiva_atributo | date | NULL | Desde cuándo es cierto; distinta de documento y consulta (R-06-CA07) |
| fecha_fin_atributo | date | NULL | Hasta cuándo; cese documentado → V3 |
| autor, fecha_creacion, motivo | varchar/timestamp | NOT NULL | Motivo no vacío en correcciones (R-11-CA02) |
| version_anterior_id | FK → afirmacion_version | NULL | Referencia a la sustituida |
| propuesta_origen_id | FK → propuesta | NULL | Trazabilidad: versión creada al aprobar esa propuesta («Aprobación atómica», §3.2) |

El estado E y la vigencia V no son columnas de la versión: se registran en `evaluacion` (§3.2, tabla «evaluacion»), una evaluación inmutable e identificada por versión. Una versión conserva las evaluaciones con las que fue evaluada; una reevaluación crea una nueva evaluación, sin sobrescribir (ADR-002 §2.3, y §3.3.4).

`UNIQUE(afirmacion_id, numero_version)` impide números duplicados; el puntero `version_activa_id` garantiza **una sola versión activa** (R-11-CA04). Las versiones históricas no se modifican jamás (INV-6, R-11-CA05); el rótulo «versión histórica sustituida» es un indicador derivado (la versión no es la apuntada y existe una posterior de la misma identidad).

#### propuesta (persistencia pre-aprobación de C4, R-12-CA01)
Las propuestas del extractor se persisten **sin crear afirmación**. Una propuesta es un registro completo y auditable desde su llegada:

| Campo | Tipo | Nulidad | Restricciones |
| --- | --- | --- | --- |
| id, expediente_id (FK) | PK/FK | NOT NULL | Mismo expediente/entorno |
| fuente_id | FK → fuente | **NOT NULL** | INV-1 aplicado ya a la propuesta (ADR-001: fuente y fragmento desde que se persiste) |
| fragmento | text | NOT NULL | Literal localizable en el texto/URL de la fuente (validado al llegar, R-08-CA04) |
| sujeto_propuesto / atributo / valor | varchar/text | NOT NULL | Datos propuestos; sujeto_propuesto es descriptivo hasta la aprobación (la FK real se crea con la afirmación) |
| estado_sugerido | enum E1–E7 | NOT NULL | Sugerido por la IA; nunca se copia como clasificación definitiva |
| motivo_sugerido | varchar | NOT NULL | |
| operacion_id, intento_id | FK → operacion_ia / intento_ia | NULL/NOT NULL | Procedencia: operación e intento físicos que la produjeron; NULL solo para propuesta registrada manualmente por el operador |
| estado_revision | enum (propuesto, aprobado, rechazado) | NOT NULL | Inicial `propuesto`; transiciones propuesto→aprobado / propuesto→rechazado (R-12-CA07) |
| afirmacion_version_id | FK → afirmacion_version | NULL | Se llena SOLO al aprobar (1 a 1): la versión creada a partir de esta propuesta |
| fecha_llegada, texto_permitido_hash | timestamp/char | NOT NULL | Hash del texto de origen para auditar sin conservar la carga completa |

Una propuesta rechazada se conserva íntegra con su revisión (R-12-CA03) y no se reincorpora sin extracción y revisión nuevas (R-12-CA07). El historial de decisiones vive en `revision` (dual-FK, abajo). La aprobación es la transacción atómica descrita en la subsección «Aprobación atómica propuesta → afirmación» (§3.2).

#### afirmacion_fuente (respaldos múltiples)
afirmacion_version_id (FK), fuente_id (FK), rol (enum: principal, adicional, testimonio), revisada_independencia (boolean + autor/fecha de la revisión), fecha_registro. El respaldo principal se refleja también en `fuente_principal_id` de la versión; PHP garantiza que exista siempre al menos una asociación (ADR-001: una tabla N:M que permita cero filas es insuficiente). Para E3 se exigen dos fuentes de dominios distintos con `revisada_independencia` documentada (R-04-CA01); copias del mismo original se detectan comparando URL/documento y dominio y NO habilitan E3 (R-04-CA02). Las filas de `afirmacion_fuente` son de solo inserción: los respaldos que avalaron una versión no se retiran ni editan retrospectivamente (INV-6 aplicado a respaldos).

#### evaluacion (E/V inmutable e identificada)
| Campo | Tipo | Nulidad | Restricciones |
| --- | --- | --- | --- |
| id | PK | NOT NULL | Identifica inequívocamente la evaluación; es la citada por plan y reporte |
| afirmacion_version_id | FK | NOT NULL | |
| fecha_evaluacion | date | NOT NULL (≤ hoy) | R-06-CA05: fechas posteriores rechazadas |
| estado_e | enum E1–E7 | NOT NULL | |
| vigencia_v | enum V1–V3 | NOT NULL | |
| causa | varchar | NOT NULL | |
| conflictos | text | NULL | Motivo de contradicción/ambigüedad si aplica |
| evaluacion_tipo | enum (inicial, reevaluacion_temporal) | NOT NULL | Distingue la evaluación inicial de una reevaluación de vigencia (§3.3.4) |

INV-5: toda afirmación versionada lleva exactamente un E y un V por evaluación. Varias evaluaciones de la misma versión se ordenan por `fecha_evaluacion` (la aplicable es la de mayor fecha); nunca se sobrescriben. El plan y el reporte citan `evaluacion.id` concreto, no «el E/V actual» (§3.3.3).

**Representación del corte manual P4 (06/12/2026; enmienda D.7 de la bitácora).** Sin modificar el esquema aprobado, `evaluacion.conflictos` admite también un objeto JSON identificado con `p4=1`. Su propiedad `conflicto` conserva la contradicción o ambigüedad; las demás propiedades conservan los insumos de la evaluación: clases de los respaldos, confirmaciones documentales de actualidad/cese, insuficiencia, revisión de independencia, razonamiento y UUID de las versiones de base. `huella_operacion` es SHA-256 de la entrada normalizada, entorno y operador; permite rechazar otro contenido que reutilice el UUID de operación (`afirmacion_version.id`). La causa E/V sigue siendo texto legible en `causa`. P3 interpreta este objeto y conserva la compatibilidad con el texto libre de la semilla. Las referencias de base se validan en PHP contra expediente y naturaleza DEMO; no se presupone una FK sobre el JSON. Esta representación no cambia las restricciones SQL ni habilita la etapa IA.

#### revision (dual-FK: propuesta o versión)
id, propuesta_id (FK, NULL), afirmacion_version_id (FK, NULL) — **exactamente uno NOT NULL** (misma regla §3.3.1), decision (enum: propuesto, aprobado, rechazado), operador (NOT NULL, autorizado), fecha, motivo (NOT NULL, no solo espacios, R-12-CA08). Transiciones permitidas únicamente propuesto→aprobado y propuesto→rechazado (R-12-CA07); la decisión vigente es la última aplicable, sin borrar las anteriores (ADR-002 §2.4). Las afirmaciones de ingreso manual nacen con revisión `aprobado` de operador y motivo «ingreso manual» (el operador único que ingresa es quien revisa, conforme al D0 D).

#### Aprobación atómica propuesta → afirmación (R-12-CA02)

Transacción única en MySQL, ejecutada solo por PHP:

1. Valida operador autorizado, propuesta en `propuesto`, motivo no vacío, expediente/entorno coincidentes y que la fuente siga existiendo.
2. Resuelve el sujeto: crea o reutiliza la entidad de destino indicada (p. ej. `cargo`), respetando las reglas del §4 (título original obligatorio, `codigo_demo` en toda fila simulada, etc.).
3. Crea `afirmacion` (identidad lógica) con la FK de sujeto correspondiente (exactamente una, regla §3.3.1) **o** añade `afirmacion_version` n+1 a la identidad existente si el operador corrige una afirmación ya registrada (con versión esperada, ADR-002 §2.2).
4. Inserta `afirmacion_version` (v1 o n+1) con `fuente_principal_id` = `propuesta.fuente_id`, fragmento, fechas, autor (operador), motivo (el de la aprobación) y `propuesta_origen_id` = id de la propuesta.
5. Inserta `afirmacion_fuente` (rol principal) y, si la propuesta trae respaldos adicionales validados, sus filas.
6. Inserta `revision` para la nueva versión (decision `aprobado`, operador, motivo) y `revision` para la propuesta (decision `aprobado`).
7. Actualiza `afirmacion.version_activa_id` a la nueva versión (bloqueo + verificación de identidad, §3.3.2).
8. Inserta `evaluacion` inicial: PHP calcula la clasificación definitiva (precedencia §4.1 y POL-VIG-01 §4.2) sobre los respaldos reales; el `estado_sugerido` de la propuesta se conserva visible como comparación, nunca se copia.
9. COMMIT. Ante cualquier fallo: revierte todo; no queda afirmación parcial, ni propuesta marcada como aprobada, ni puntero movido.

El vínculo propuesta↔afirmación es 1 a 1 (`afirmacion_version.propuesta_origen_id` ↔ `propuesta.afirmacion_version_id`), así la afirmación aprobada conserva su procedencia (operación IA o manual) y su texto propuesto original para auditoría. Si más adelante se corrige esa afirmación, la nueva versión n+2 nace de una revisión humana con su propio `propuesta_origen_id` NULL o de otra propuesta.

#### afirmacion_celda (asociación celda–afirmación explícita)

| Campo | Tipo | Nulidad | Restricciones |
| --- | --- | --- | --- |
| id, celda_id (FK), afirmacion_id (FK) | PK/FK | NOT NULL | `UNIQUE(celda_id, afirmacion_id)` |
| motivo | varchar | NOT NULL | Por qué la afirmación es pertinente a esa familia/nivel (p. ej. sujeto = cargo de compras_bienes/jefatura) |
| registrada_por | enum (operador, php_automatica) | NOT NULL | PHP la deriva del sujeto (familia/nivel del cargo) al aprobar; el operador puede registrar la suya con motivo |
| fecha | date | NOT NULL | |

La asociación es explícita y verificable: la fase 2 del auditor (§4.4) consulta `afirmacion_celda` + versión activa aprobada, en lugar de recalcular pertinencia por jerarquía. El borrado físico no existe; una asociación errónea se cierra con motivo (solo inserción de una corrección de asociación), conservando la anterior.

#### expediente / expediente_version
**expediente:** id, entorno (enum: demo, real), cliente (varchar; un expediente y un cliente por entorno en el D3, R-10-CA02), version_activa_id (FK). **expediente_version:** id, expediente_id, numero_version (`UNIQUE` por expediente), cliente, pais (texto obligatorio y no vacío, P1 del D3), oferta, ruta (R00→R01), objetivo, idiomas (por defecto español), decision_1_profundidad, decision_2_desde_cero, decision_3_reporte_html (las tres decisiones de B, NOT NULL), autor, fecha_creacion, motivo, version_anterior_id. La corrección de ficha sigue ADR-002 §2.2 y conserva el país de cada versión. El país de una sede sigue siendo opcional e independiente.

#### celda_matriz
| Campo | Tipo | Nulidad | Restricciones |
| --- | --- | --- | --- |
| id, expediente_id (FK) | PK/FK | NOT NULL | `UNIQUE(expediente_id, familia, nivel)`; exactamente nueve filas M1–M9 por expediente |
| familia, nivel | enum | NOT NULL | |
| aplica | boolean | NOT NULL | Distinto de prioridad; TRUE en las nueve inicialmente (M7 TRUE por P-01) |
| motivo_no_aplica | varchar | NULL | Obligatorio si `aplica=FALSE`; cambio con motivo registrado (R-03-CA08) |
| prioridad | enum (alta_critica, alta, media, baja) | NOT NULL | M4 y M7: baja |
| estado_investigacion | enum (sin_investigar, sin_evidencia_suficiente, en_conflicto, con_evidencia_util) | NULL | Calculado por PHP (§4.4); se persiste como snapshot con fecha o se deriva en consulta; una celda no aplicable con motivo sigue visible y no genera tarea |

#### busqueda_manual
id, celda_id (FK), consulta (varchar, las consultas manuales iniciales de D0 F u otras), idioma, fecha, resultado (resumen o «sin resultado»). Distingue «Sin investigar» (ni búsquedas ni registros) de «Sin evidencia suficiente».

#### autoridad_compra (autoridad documentada)
id, cargo_id (FK, NULL) o vinculo_id (FK, NULL) — exactamente uno NOT NULL, alcance (varchar), afirmacion_version_id (FK → la afirmación que documenta la autoridad, NOT NULL). La autoridad es un atributo documentado con evidencia; **nunca** se deriva del nivel jerárquico ni de la familia (regla 2; C3 exclusión). No existe regla «gerencia ⇒ autoridad».

#### canal
id, organizacion_id (FK), tipo (enum: portal, formulario, url_canal_generico), url (varchar), fuente_id (FK NOT NULL). Un canal real requiere fuente oficial. En el D3 los canales son simulados y citan una fuente simulada. El PMV excluye correos y teléfonos de las entradas.

#### plan_sugerido (respuesta del estratega, sin acciones — R-14-CA02)

La respuesta sugerida del estratega se persiste **separada** de las acciones del expediente. Guardarla no crea ni modifica ninguna `accion`:

| Campo | Tipo | Nulidad | Restricciones |
| --- | --- | --- | --- |
| id, expediente_id (FK) | PK/FK | NOT NULL | Mismo expediente/entorno |
| operacion_ia_id | FK → operacion_ia | NOT NULL | `UNIQUE`; una fila por operación C6; los pasos se leen del `resultado_json` validado, no se duplican aquí |
| estado | enum (guardado, descartado) | NOT NULL | Inicial `guardado`; `descartado` con motivo del operador; sin otros estados |
| fecha_registro | timestamp | NOT NULL | |
| motivo_descarte | varchar | NULL | Obligatorio si `estado=descartado` |

El plan sugerido es consultable y auditable, pero **no es** el plan de acciones: ningún listado, reporte ni estado de acción se alimenta de él sin incorporación expresa (§3.2, «Incorporación expresa de una acción»).

#### accion
| Campo | Tipo | Nulidad | Restricciones |
| --- | --- | --- | --- |
| id, expediente_id (FK) | PK/FK | NOT NULL | |
| origen | enum (manual, plan_c6) | NOT NULL | `manual`: creada por el operador; `plan_c6`: incorporada expresamente desde un `plan_sugerido` |
| plan_sugerido_id | FK → plan_sugerido | NULL | Obligatorio (y no nulo) si `origen=plan_c6`; NULL si `origen=manual` |
| paso | varchar | NOT NULL | Descripción de la acción |
| cargo_id | FK → cargo | NULL | Referencia existente o desconocido |
| canal_id | FK → canal | NULL | Referencia existente o desconocido |
| responsable, fecha_prevista | varchar/date | NULL | Desconocidos/pendientes con causa; se definen manualmente |
| responsable_causa | varchar | NULL | Causa del desconocido/pendiente cuando aplica |
| pertinencia_nivel | enum (alta, media, baja) | NOT NULL | Con justificación por relación con la oferta |
| pertinencia_justificacion | varchar | NOT NULL | |
| estado | enum (pendiente, en_gestion, completado, bloqueado, no_requerido) | NOT NULL | Exclusivo; transiciones solo manuales con autor, fecha y motivo (R-14-CA04/CA08), registradas en `accion_historial` |
| limitacion | varchar | NULL | Limitación explícita cuando carece de respaldo suficiente |

Una acción propuesta sin respaldo suficiente persiste con limitación explícita, cargo/canal desconocidos y **sin filas en `accion_respaldo`**; no crea afirmación ni fuente (ADR-001 §2.3). Toda fila de `accion` nace de la intervención expresa del operador (incorporación desde un plan sugerido o registro manual); no existe vía automática de creación (R-14-CA02).

#### Incorporación expresa de una acción (R-14-CA02)

Transacción individual por paso, disparada **solo** por el gesto del operador en la vista del plan sugerido (§8.6) o por el formulario de acción manual. El guardado de `plan_sugerido` no la dispara:

1. PHP valida sesión del operador autorizado y expediente/entorno del plan sugerido o de la solicitud manual.
2. Para origen `plan_c6`, valida contra el expediente cada referencia del paso (cargo_id, canal_id, `afirmacion_version_id`, `evaluacion_id`); una referencia inválida bloquea la incorporación de ese paso con causa, sin afectar a otros.
3. Inserta `accion` con `estado=pendiente`, `origen`, `plan_sugerido_id` (si aplica), responsable/fecha/canal desconocidos o pendientes con causa (R-14-CA04) y `limitacion` cuando `confianza.disponible=false`.
4. Si el paso tiene respaldos (`evaluaciones_por_afirmacion` no vacío), inserta las filas `accion_respaldo` correspondientes; si no las tiene, no inserta ninguna.
5. Inserta `accion_historial` inicial (creación, autor, fecha).
6. COMMIT; ante cualquier fallo, reversión total: no queda acción parcial ni respaldo huérfano.

Descartar un `plan_sugerido` no elimina acciones ya incorporadas: las acciones incorporadas pertenecen al expediente con su propio origen y trazabilidad.

#### accion_respaldo (respaldos múltiples de la acción)
| Campo | Tipo | Nulidad | Restricciones |
| --- | --- | --- | --- |
| id, accion_id (FK) | PK/FK | NOT NULL | |
| afirmacion_version_id | FK → afirmacion_version | NOT NULL | Referencia exacta a versión (R-11-CA07); el ID lógico solo no basta |
| evaluacion_id | FK → evaluacion | NULL | La evaluación E/V concreta citada (§3.3.3); NULL solo si la versión aún no tiene evaluación, con causa |
| justificacion | varchar | NOT NULL | Qué aporta ese respaldo al paso |
| orden | int | NOT NULL | Posición en la confianza del paso |

`UNIQUE(accion_id, afirmacion_version_id)`. La confianza del paso no es una columna JSON aislada: es la lectura de sus filas `accion_respaldo` (una evaluación por afirmación), conforme al contrato C6 (§5.3); con respaldo insuficiente, la lista queda vacía y el contrato devuelve `disponible=false` con causa. El plan persistido por PHP crea las filas al validar cada referencia; el operador puede añadir o retirar (retirar = cerrar con motivo, no borrar).

#### accion_historial (historial de la acción)
id, accion_id (FK NOT NULL), campo_modificado (enum: estado, responsable, fecha_prevista, canal_id, cargo_id, respaldos), valor_anterior, valor_nuevo, autor, fecha, motivo (todos NOT NULL). Solo inserción: toda transición o actualización manual conserva el estado anterior (R-14-CA08, INV-6 aplicado a acciones). R01 no se declara obtenido por marcar `completado` (ADR-002 §2.4).

#### reporte (documento generado)
id, expediente_id (FK NOT NULL), entorno (enum), fecha_generacion, fecha_evaluacion, version_ficha (FK → expediente_version), evaluaciones_citadas (lista de `evaluacion_id` incluidas), secciones_generadas (enum fijo: hechos, hipotesis, testimonios, limitaciones). Registro mínimo para identificar inequívocamente qué evaluaciones E/V respaldaron cada reporte impreso (§3.3.3); no guarda el HTML completo.

#### equivalencia_bilingue
cargo_id_a, cargo_id_b (FK), estado (enum: propuesta, confirmada), revisada por operador y fecha. La equivalencia es manual y revisable; el sistema no une cargos automáticamente.

#### presupuesto_ia, operacion_ia, intento_ia
Se detallan en la sección 7 (presupuesto). `presupuesto_ia`: expediente_id (PK, UNIQUE, uno por expediente), `intentos_consumidos` (int, 0–20), `intentos_reservados` (int, 0–20; tope conjunto `consumidos + reservados ≤ 20`). `operacion_ia`: id, expediente_id, componente (C4/C5/C6), estado (iniciada, completada, fallada, descartada), resultado_json (única persistencia aceptada; índice único). `intento_ia`: id, operacion_id (FK), numero_intento, proveedor (gemini/groq), modelo, estado (reservado, autorizado, en_vuelo, enviado_confirmado, fallado, sin_confirmacion, descartado, anulado), autorizacion_envio (hash del token), motivo, fecha, consumo. Restricciones: `UNIQUE(operacion_id, numero_intento)`; máximo una fila `groq` por operación; transacciones de reserva/consumo según §7.2.

### 3.3 Integridad, historial inmutable y referencias exactas

#### 3.3.1 Regla «exactamente uno» (sujetos y revisiones)

MySQL no puede expresar con una sola FK «la referencia pertenece a una de seis tablas y solo una». En vez de una referencia polimórfica `sujeto_tipo/sujeto_id` (sin integridad real), `afirmacion` lleva **una columna FK por tipo de sujeto** y la regla «exactamente una NOT NULL» se garantiza en dos capas:

- **PHP (autoridad):** el único mecanismo de escritura valida, antes de insertar, que exactamente una FK de sujeto esté definida, que exista y que pertenezca al mismo expediente y entorno.
- **Base de datos (respaldo):** restricción CHECK equivalente («exactamente una de las seis no NULL») en MySQL 8.0.16 o posterior; T-019 comprueba su aplicación efectiva junto con la validación PHP.

El mismo patrón dual-FK aplica a `revision` (propuesta_id o afirmacion_version_id, exactamente uno) y a `autoridad_compra` (cargo_id o vinculo_id, exactamente uno).

#### 3.3.2 Punteros de versión activa y pertenencia de referencias

- `afirmacion.version_activa_id` y `expediente.version_activa_id` se actualizan en la transacción de alta o corrección (ADR-002 §2.2). PHP bloquea la identidad y verifica la versión esperada antes de insertar la sucesora. En el D3, las FKs compuestas de esos punteros y de `version_anterior_id` exigen que las versiones pertenezcan a su identidad. MySQL comprueba también la secuencia al activar una versión.
- Toda referencia entre entidades (afirmacion→fuente, accion→afirmacion_version, autoridad_compra→afirmacion_version, propuesta→fuente/intento, afirmacion_celda→celda) es FK real: la base garantiza **existencia**. PHP garantiza además **coincidencia de expediente y entorno** (todas las tablas llevan `expediente_id` o descienden de una que lo lleva), rechazando cruces con `CRUCE_ENTORNO`. La FK no ve esa condición; el validador sí.
- Las referencias del plan y del reporte a una afirmación citan siempre `afirmacion_version.id` (nunca solo el ID lógico) y, para el E/V, `evaluacion.id` (§3.3.3).

#### 3.3.3 Evaluaciones E/V identificadas y citadas

Cada fila de `evaluacion` tiene `id` propio, versión, `fecha_evaluacion` y `evaluacion_tipo`. La evaluación aplicable a una versión es la de mayor `fecha_evaluacion`. El plan la cita en `accion_respaldo.evaluacion_id`; el reporte registra en `reporte.evaluaciones_citadas` la lista de evaluaciones que respaldaron sus secciones. Así, un reporte impreso puede reconstruir exactamente qué E/V lo sustentaron en su fecha, aunque después existan reevaluaciones o versiones nuevas.

#### 3.3.4 Reevaluación temporal vs corrección (dimensiones separadas)

| Situación | Mecanismo | Qué se crea | Qué NO ocurre |
| --- | --- | --- | --- |
| Reevaluación temporal (nueva `fecha_evaluacion`, mismo contenido y respaldos) | Nueva `evaluacion` de la **misma versión**, `evaluacion_tipo = reevaluacion_temporal` | Una fila nueva de evaluación | No se crea versión; no se modifica la evaluación anterior; no cambia revisión |
| Corrección de contenido (valor, fragmento, fechas, respaldos) | Nueva `afirmacion_version` n+1 con autor, fecha y motivo; puntero activo movido | Versión + evaluación inicial de la nueva versión | La versión anterior no se modifica (INV-6); la sustitución NO asigna V3 (R-11-CA06) |
| Corrección de clasificación (E/V mal asignada) | Nueva `afirmacion_version` con el mismo contenido y motivo de clasificación (ADR-002 §2.1) | Versión + evaluación corregida | No se reescribe la evaluación errónea; queda consultable como historial |
| Corrección de la ficha del expediente | Nueva `expediente_version` (mecanismo ADR-002 §2.2) | Versión de ficha | Ídem |

#### 3.3.5 Fuentes y respaldos históricos sin cambios retrospectivos

- `fuente` es de solo inserción tras su registro: sus campos (URL/documento, autor, sección, fechas) no se editan; una corrección de fuente se registra como nueva versión de fuente o como afirmación de corrección con su propia fuente, según decida el mecanismo de escritura, siempre conservando la original. **No se eliminan fuentes referenciadas** por afirmaciones, propuestas, canales, sedes o autoridad (la FK lo impide en la base).
- Los respaldos de una versión (`afirmacion_fuente`) son de solo inserción: los que avalaron una versión quedan congelados con ella; retirar un respaldo de una afirmación corriente exige nueva versión con motivo.
- Versiones, evaluaciones, revisiones y `accion_historial` no admiten UPDATE ni DELETE en el mecanismo de escritura PHP; la base lo respalda con el rol MySQL restringido a las operaciones controladas (ADR-001 §2.2).

#### 3.3.6 División de garantías: base de datos vs PHP

| Garantiza la base de datos (FK, UNIQUE, transacción) | Valida PHP (autoridad de negocio, única vía de escritura) |
| --- | --- |
| Existencia de toda referencia mediante FKs. El D3 exige un solo sujeto, una versión por revisión y un solo extremo de autoridad. | Validación previa de las mismas reglas y de los mensajes de error correspondientes. |
| `fuente_principal_id` NOT NULL y FK en cada versión. En el D3, los disparadores también validan que la fuente principal y las adicionales correspondan al expediente y a la naturaleza de la versión. | Contexto autorizado del expediente, procedencia y fidelidad al fragmento. |
| `UNIQUE(identidad, numero_version)`; unicidad de `presupuesto_ia` por expediente; `UNIQUE(operacion_id, numero_intento)`; `UNIQUE(celda, afirmacion)`; `UNIQUE(accion, afirmacion_version)` | Puntero activo pertenezca a la identidad; versión esperada en correcciones; idempotencia por `operacion_id` |
| Atomicidad y aislamiento de las transacciones (corrección, aprobación, reserva de presupuesto) | Precedencia E (§4.1), POL-VIG-01 (§4.2), precedencia de celdas (§4.4), fragmento localizable, independencia E3, minimización, DEMO-, revisión humana |
| No borrado de filas referenciadas | Solo inserción efectiva en versiones, evaluaciones, respaldos, revisiones e historial |

### 3.4 Esquema manual del Documento 3

El D3 cubre C1–C3 y los registros de matriz y acciones del conjunto semilla. El esquema incluye las nueve entidades obligatorias, las tablas de apoyo de ficha y evidencia (`sede`, `canal`, `autoridad_compra`, `expediente_version`, `afirmacion_version`, `afirmacion_fuente`, `evaluacion`, `revision`, `afirmacion_celda`) y el apoyo del registro manual de acciones (`accion_respaldo`, `accion_historial`). Las búsquedas anotadas, la equivalencia bilingüe entre cargos, el reporte persistido y las integraciones quedan para sus etapas. Las columnas aprobadas `afirmacion_version.propuesta_origen_id`, `revision.propuesta_id` y `accion.plan_sugerido_id` quedan reservadas en NULL y sus FKs se difieren. La revisión D3 se vincula a una versión y toda acción tiene origen manual.

| Tablas D3 | Aplicación de `codigo_demo` |
| --- | --- |
| `organizacion` | NULL. Contiene la organización real, también en la demostración. |
| `fuente` | NULL para fuente oficial real. Código obligatorio y `es_demo` verdadero para fuente simulada. El tipo de soporte simulado usa los tipos aprobados distintos de `oficial_cliente`, incluido `testimonio` cuando corresponda. |
| `cargo`, `persona`, `vinculo`, `sede`, `canal`, `autoridad_compra` | Código obligatorio. En el D3 estas filas son simuladas. El vínculo puede referirse a la organización real y la persona siempre es ficticia. Las sedes y canales simulados citan fuentes simuladas. |
| `afirmacion` | NULL para una afirmación real sobre la organización. Código obligatorio para cada afirmación simulada, incluidas las que tengan un sujeto real. |
| `afirmacion_version`, `afirmacion_fuente`, `evaluacion`, `revision`, `afirmacion_celda` | Heredan la naturaleza de la afirmación. Cada fila simulada tiene su propio código único dentro de su tabla. La fuente principal y todos los respaldos deben tener la misma naturaleza que la versión. |
| `expediente`, `celda_matriz`, `accion` | Código cuando la fila representa una simulación y NULL para un registro operativo sin datos simulados. El expediente de demostración puede alojar datos de ambas naturalezas. |
| `expediente_version`, `accion_respaldo`, `accion_historial` | Heredan la naturaleza de su ficha o acción. Una acción real solo puede citar versiones reales. Una acción simulada puede consultar hechos reales como contexto del ejercicio. |

En ambas bases, las FKs y los disparadores validan la existencia y compatibilidad del respaldo principal y de los adicionales. En DEMO, afirmar un hecho inventado requiere clasificarlo como simulado y respaldarlo con fuentes simuladas. PHP comprueba además la procedencia, la cita literal y el sentido de la evidencia. Ningún mecanismo estructural verifica por sí solo si un hecho es verdadero o si un nombre pertenece a una persona real. El D3 solo admite entradas de personas con nombres claramente ficticios y el tipo `no_publicada_demo`.

La transacción manual inserta identidad cuando haga falta, versión, respaldo principal y adicionales, evaluación inicial y revisión. Después mueve el puntero. El disparador rechaza activar una afirmación sin respaldo principal coincidente, evaluación inicial única o revisión. El identificador UUID de la operación de corrección es el `id` de la nueva versión. PHP usa esa clave existente para reconocer reintentos antes de aplicar el control de versión esperada. Las revisiones, versiones, fuentes, evaluaciones y respaldos se conservan con permisos de solo inserción para PHP.

La vista `v_afirmacion_version_historial` expone el número de versión, si es activa y si es histórica sustituida. Una versión anterior a la activa se muestra como histórica. Una versión pendiente de activar queda fuera de ese rótulo. La vista deriva ambos indicadores de los punteros y números existentes, sin una columna persistida adicional. V3 sigue siendo la vigencia del dato por antigüedad o cese documentado, y se conserva en `evaluacion` al reemplazar una versión.

El D3 usa una cuenta PHP distinta por base. Las pantallas requieren lectura de las tablas y la vista, inserción en identidades de expediente y afirmación, sus versiones, respaldos, evaluaciones, revisiones y asociaciones de celda cuando correspondan. La actualización se concede por columna solo sobre `version_activa_id` de ambas identidades. La cuenta de instalación conserva los permisos de definición y lectura que usan los disparadores. Al abrir la conexión, PHP fija el modo estricto y la zona UTC para las marcas de tiempo.

T-019 y las pruebas en vivo V1–V5 del D3 deben verificar el esquema ya instalado, las dos naturalezas en DEMO, el bloqueo cruzado de fuentes y el historial. La escritura de este diseño y del esquema no constituye evidencia de ejecución.

---

## 4. Reglas de negocio del núcleo PHP

### 4.1 Asignación del estado de evidencia E (precedencia)

Aplicada por PHP sobre los respaldos de la versión activa (reglas-preverix, «Selección del estado de evidencia»), materializada en `evaluacion.estado_e`:

1. Naturaleza hipótesis/recomendación → **E5**, siempre (R-04-CA06).
2. Afirmación factual con conflicto, ambigüedad o respaldo insuficiente → **E6** con motivo explícito. El testimonio identificable cuenta como respaldo tipo E7 sin sustituir la fuente oficial. Contradicciones entre hipótesis E5 se registran aparte como limitación.
3. Con fuente oficial del cliente → **E1** (previos 1 y 2; la oficialidad sola no basta, R-04-CA03). Corroboración adicional conservada sin sustituir el respaldo oficial.
4. Dos o más orígenes independientes con revisión documentada → **E3** (R-04-CA01/CA02: dominios distintos, revisión de independencia obligatoria; copias del mismo original rechazadas).
5. Declaración propia identificable del profesional → **E2**.
6. Fuente externa identificada y evaluada → **E4**.
7. Testimonio como único respaldo → **E7**; con evidencia pública, el estado principal sigue a la pública y el testimonio queda como respaldo adicional.

Un único estado principal por versión activa; todos los respaldos se conservan aunque el estado cambie. Nota: los hechos reales restringidos (organización, sede, canal, cargo, persona real, vínculo) requieren fuente oficial E1 para publicarse; E2/E3/E4 se conservan como evidencia adicional sin sustituir la oficial (R-14-CA10).

### 4.2 Vigencia V y fechas diferenciadas (POL-VIG-01)

Tres fechas con tres roles distintos e incompatibles entre sí (INV-4, R-06-CA07):

| Fecha | Vive en | Rol en el cálculo |
| --- | --- | --- |
| **Fecha de consulta** | `fuente.fecha_consulta` | Registra cuándo se accedió a la fuente. **Nunca** entra en el cálculo de antigüedad ni acredita actualidad del atributo. |
| **Fecha del documento** | `fuente.fecha_dato` + `fecha_tipo` (publicación o actualización) | Referencia temporal del contenido de la fuente. Puede usarse como base de antigüedad **únicamente** si el fragmento presenta el atributo como vigente a esa fecha (es decir, el fragmento respalda expresamente actualidad, no solo menciona el atributo). En ningún otro caso acredita actualidad. Nunca se copia a `fecha_efectiva_atributo`. |
| **Fecha efectiva del atributo** | `afirmacion_version.fecha_efectiva_atributo` (inicio) y `fecha_fin_atributo` (fin documentado) | Desde cuándo — y, si está documentado, hasta cuándo — el atributo o vínculo es cierto según la fuente. Es la base primaria del cálculo de antigüedad cuando existe. |

**Prioridad de la fecha base:** si existe `fecha_efectiva_atributo`, se usa para calcular antigüedad; si no existe y la fecha del documento está disponible y el fragmento respalda expresamente actualidad a esa fecha, se usa la fecha del documento como referencia; en cualquier otro caso, no hay fecha base y el resultado es V2 con causa «fecha no disponible» o «actualidad no respaldada» según corresponda.

La antigüedad se mide en meses calendario completos desde la fecha base hasta `fecha_evaluacion`. Se rechazan fechas de hecho o de consulta posteriores a `fecha_evaluacion` (R-06-CA05).

#### 4.2.1 Decisión ordenada (sin condiciones superpuestas)

PHP evalúa la vigencia de cada versión en pasos secuenciales; **la primera regla que aplica determina V y detiene el cálculo**. Las condiciones son disjuntas por construcción: cada regla se evalúa solo si las anteriores no se aplicaron. El orden fija la siguiente precedencia:

1. Cese documentado (termina el atributo) → V3, independientemente de antigüedad o conflicto.
2. Antigüedad > 24 meses (dato demasiado antiguo) → V3, independientemente de conflicto o respaldo.
3. Conflicto abierto (impide declarar vigencia) → V2, cuando no aplica ninguna de las dos anteriores.
4. Fecha base existe, antigüedad ≤ 12 meses y el fragmento respalda actualidad → V1.
5. Todos los demás casos → V2, con causa específica.

| Orden | Regla | Condición exacta | Resultado |
| --- | --- | --- | --- |
| 1 | **Cese documentado** | `fecha_fin_atributo` NOT NULL y documentada con fuente que expresa expresamente el fin del cargo o vínculo | **V3**, causa «cese documentado». Precede a todo lo demás, incluido el conflicto: el atributo terminó según fuente. |
| 2 | **Antigüedad > 24 meses** | (No aplica la regla 1.) Existe fecha base (§4.2: `fecha_efectiva_atributo`, o fecha del documento cuando el fragmento respalda actualidad) y `fecha_evaluacion − fecha_base` > 24 meses calendario. | **V3**, causa «antigüedad mayor a 24 meses». Una publicación reciente no revierte este resultado si la fecha base es la fecha efectiva del atributo. |
| 3 | **Conflicto abierto** | (No aplica ninguna de las reglas 1–2.) La versión tiene E6 cuyo motivo es contradicción o ambigüedad no resuelta. | **V2**, causa «conflicto abierto». El conflicto impide V1, pero no fabrica cese ni acorta la antigüedad. |
| 4 | **Vigente con evidencia** | (No aplica ninguna de las reglas 1–3.) Existe fecha base y `fecha_evaluacion − fecha_base` ≤ 12 meses calendario (exactamente 12 incluido) **y** el fragmento presenta el atributo como vigente a esa fecha. | **V1**, sin causa adicional. |
| 5 | **Resto** | (No aplica ninguna de las reglas 1–4.) Uno de tres subcasos, con causa distinta: (a) no hay fecha base porque no existe `fecha_efectiva_atributo` y tampoco hay fecha del documento que el fragmento respalde como expresión de actualidad → causa «fecha no disponible»; (b) no hay fecha base porque existe fecha del documento pero el fragmento solo menciona el atributo sin indicar que sigue vigente → causa «actualidad no respaldada»; (c) existe fecha base y antigüedad > 12 y ≤ 24 meses calendario (exactamente 24 incluido) → causa «antigüedad entre 12 y 24 meses». | **V2**, causa según el subcaso: «fecha no disponible» (a), «actualidad no respaldada» (b) o «antigüedad entre 12 y 24 meses» (c). |

**Garantías del diseño:** no existe cuarto estado de vigencia. La sustitución de una versión nunca asigna V3 por sí sola (R-11-CA06; ADR-002 §2.3). La fecha de consulta no participa en ninguna regla. La fecha del documento solo interviene como fecha base en la regla 2 o 4 cuando el fragmento respalda actualidad; en ningún otro caso.

#### 4.2.2 Casos verificables

Escenarios de comprobación para tasks.md (ninguno ejecutado en esta etapa). `fecha_evaluacion` = 2026-12-05 en todos. La columna «Regla» indica cuál de las cinco reglas de §4.2.1 se aplica primero.

| # | Datos | Regla | V esperada | Causa |
| --- | --- | --- | --- | --- |
| C1 | `fecha_efectiva_atributo` = 2025-12-05 (exactamente 12 meses); fragmento «ejerce actualmente el cargo»; sin cese, sin conflicto | 4 | **V1** | Fecha base existe; antigüedad 12 meses ≤ 12; fragmento respalda actualidad. |
| C2 | `fecha_efectiva_atributo` = 2024-12-05 (exactamente 24 meses); sin cese, sin conflicto, sin fragmento que respalde actualidad | 5(c) | **V2** | «antigüedad entre 12 y 24 meses» (antigüedad 24 meses > 12; la ausencia de respaldo de actualidad es irrelevante porque la antigüedad ya supera 12 meses). |
| C3 | `fecha_efectiva_atributo` = 2023-06-01 (42 meses); sin cese, sin conflicto | 2 | **V3** | «antigüedad mayor a 24 meses». |
| C4 | `fecha_efectiva_atributo` = 2026-07-05 (5 meses); dos fuentes oficiales contradictorias sobre el titular → E6 contradicción | 3 | **V2** | «conflicto abierto» (regla 1 no aplica: sin cese; regla 2 no aplica: 5 meses < 24; regla 3 aplica: E6 contradictorio). La antigüedad corta no habilita V1 mientras el conflicto esté abierto. |
| C5 | `fecha_fin_atributo` = 2026-01-31 documentada por fuente oficial; `fecha_dato` del mismo año | 1 | **V3** | «cese documentado» (la fecha reciente del documento no revierte el cese). |
| C6 | Sin `fecha_efectiva_atributo`; `fecha_dato` = 2026-03-01 (publicación, 9 meses antes); fragmento «es el actual Jefe de Abastecimiento»; sin conflicto | 4 | **V1** | Fecha base = fecha del documento (el fragmento respalda actualidad a esa fecha); antigüedad 9 meses ≤ 12. La fecha del documento no se copia a `fecha_efectiva_atributo`. |
| C7 | Sin `fecha_efectiva_atributo`; `fecha_dato` = 2026-03-01; fragmento solo menciona un vínculo de 2023 sin indicar continuidad | 5(b) | **V2** | «actualidad no respaldada»: hay fecha del documento pero el fragmento no presenta el atributo como vigente, por lo que la fecha del documento no es fecha base válida (§4.2). |
| C8 | `fecha_efectiva_atributo` = 2023-06-01 (42 meses); además E6 contradictorio sobre el titular | 2 | **V3** | «antigüedad mayor a 24 meses» (la regla 2 precede a la regla 3; el conflicto no modifica el resultado ya resuelto por antigüedad). |
| C9 | `fecha_efectiva_atributo` = 2023-06-01 (42 meses); `fecha_dato` = 2026-11-01 (documento reciente); fragmento «coordina actualmente el abastecimiento»; sin cese, sin conflicto | 2 | **V3** | «antigüedad mayor a 24 meses»: la fecha base es `fecha_efectiva_atributo` = 2023-06-01 (existe y tiene prioridad sobre la fecha del documento); la publicación reciente no revierte la antigüedad del atributo (§4.2, prioridad de la fecha base). |

#### 4.2.3 Ejemplo límite del D0, corregido

Un documento publicado en 2026 menciona un vínculo iniciado en 2023. La publicación reciente no acredita vigencia por sí sola (POL-VIG-01, §4.2). El resultado depende de los datos registrados:

- **Caso C3 / C9 — `fecha_efectiva_atributo` documentada en 2023:** si existe `fecha_efectiva_atributo` = 2023-06-01 y `fecha_evaluacion` = 2026-12-05, la antigüedad es 42 meses. La fecha base es `fecha_efectiva_atributo` (prioridad sobre la fecha del documento, §4.2). PHP aplica la regla 2 → **V3** («antigüedad mayor a 24 meses»). **No se asigna V2 automáticamente porque el documento sea reciente**: la regla 2 precede a cualquier consideración de respaldo de actualidad, y la fecha del documento no reemplaza ni corrige la fecha base cuando ya existe `fecha_efectiva_atributo`. Este resultado es el mismo tanto si el fragmento del documento de 2026 dice «coordina actualmente» (C9) como si no lo dice (C3): lo que determina la antigüedad es la fecha base del atributo, no la fecha de publicación.

- **Caso C7 — sin `fecha_efectiva_atributo`, fragmento no respalda continuidad:** si no existe `fecha_efectiva_atributo` y el fragmento solo menciona que el vínculo comenzó en 2023 sin indicar que sigue vigente, la fecha del documento no es una fecha base válida (§4.2). No hay fecha base → PHP aplica la regla 5(b) → **V2** «actualidad no respaldada».

- **Caso C6 — sin `fecha_efectiva_atributo`, fragmento respalda actualidad:** si no existe `fecha_efectiva_atributo` pero el fragmento del documento de 2026 dice explícitamente «es el actual Jefe de Abastecimiento», la fecha del documento (p. ej. 2026-03-01) se usa como fecha base. Antigüedad: 9 meses ≤ 12 → PHP aplica la regla 4 → **V1**. La fecha del documento no se copia a `fecha_efectiva_atributo`; la fecha de consulta no interviene en ningún caso.

### 4.3 Configuración completa M1–M9 (aplicabilidad y prioridad)

Las nueve celdas existen por expediente con `aplica=TRUE` inicialmente. Configuración completa conforme a product.md (Matriz) y D0 sección F:

| Celda | Familia | Nivel | Aplica | Prioridad | Hipótesis |
| --- | --- | --- | --- | --- | --- |
| M1 | Compras de bienes | Gerencia | Sí | media | Define políticas. |
| M2 | Compras de bienes | Jefatura | Sí | alta_critica | Coordina abastecimiento. |
| M3 | Compras de bienes | Profesional | Sí | alta_critica | Gestiona cotizaciones. |
| M4 | Materiales y almacenes | Gerencia | Sí | baja | Sin función directa acreditada en catálogo. |
| M5 | Materiales y almacenes | Jefatura | Sí | media | Supervisa catalogación. |
| M6 | Materiales y almacenes | Profesional | Sí | **alta** | Codifica materiales. |
| M7 | Usuario técnico | Gerencia | Sí (P-01, 05/12/2026) | baja | Lejos de la especificación según hipótesis inicial. |
| M8 | Usuario técnico | Jefatura | Sí | alta_critica | Especifica material. |
| M9 | Usuario técnico | Profesional | Sí | media | Ingeniería de confiabilidad. |

La prioridad baja (M4, M7) **conserva** el estado de investigación y genera tareas de prioridad baja (R-03-CA07); una celda no aplicable con motivo sigue visible sin tarea (R-03-CA08). Aplicabilidad ≠ prioridad ≠ existencia de cargos. La decisión M7 («Sí», baja) es la interpretación P-01 del D0 F; M6 mantiene prioridad alta conforme a product.md y D0 F.

### 4.4 Algoritmo del estado de investigación (resolución K-02)

Determinista, ejecutado solo por PHP/MySQL (R-03-CA06), mismo contrato con o sin IA:

**Fase 1 — Conflicto a nivel de celda.** Se reúnen todos los registros asociados a la celda vía `afirmacion_celda` (afirmaciones asociadas por pertinencia registrada), sus versiones activas, evaluaciones E/V y revisiones, más las búsquedas manuales anotadas, y se buscan E6 cuyo motivo sea contradicción o ambigüedad, o conflictos abiertos en cualquiera de ellos. Si existe al menos uno → estado **«En conflicto»** con el motivo y las referencias. Un E6 por insuficiencia sola NO es conflicto (R-03-CA04). Esta fase prevalece: ningún registro útil o insuficiente puede desplazar la contradicción (resolución de la precisión K-02).

**Fase 2 — Con evidencia útil.** Solo si la fase 1 no declaró conflicto: existe al menos un registro que cumple **conjuntamente**: versión activa aprobada; asociada a la celda en `afirmacion_celda` (familia/nivel pertinentes); respaldado por fuente oficial pública del cliente con fragmento (E1; corroboración adicional aparte); V1; sin conflicto abierto (en el registro o en la celda, ya garantizado por la fase 1) → **«Con evidencia útil»**. Significa cobertura documental; no exhaustividad ni autoridad de compra (R-03-CA09; el auditor y el reporte no usan esas palabras para describirla).

**Fase 3 — Sin evidencia suficiente.** Si hay búsquedas manuales anotadas o registros pero ninguno cumple la fase 2 → **«Sin evidencia suficiente»** con causa concreta (solo propuestas pendientes, solo E5, solo E7, solo V2/V3, falta de respaldo oficial…).

**Fase 4 — Sin investigar.** Solo si no hay ningún registro ni búsqueda manual anotada → **«Sin investigar»**.

### 4.5 Dónde se garantiza cada invariante

| Invariante | Garantía (capa/sitio) |
| --- | --- |
| INV-1 | `afirmacion_version.fuente_principal_id` y `propuesta.fuente_id` NOT NULL + FK (persistencia) **y** validador PHP previo a todo guardado, incluidas propuestas y E5 (aplicación) — ADR-001. |
| INV-2 | `cargo.titulo_original` / `idioma` / `traduccion` columnas independientes; PHP rechaza cargo sin título original. |
| INV-3 | Tablas `cargo`, `persona`, `vinculo` separadas; `vinculo.cargo_id` NULL; persona sin campo cargo. |
| INV-4 | `fuente.fecha_consulta` NOT NULL, `fecha_dato` NULL permitido, con `fecha_tipo`. |
| INV-5 | `evaluacion.estado_e` (dominio E1–E7) y `evaluacion.vigencia_v` (dominio V1–V3) obligatorios; presentación E5 rotulada «Sugerido por PREVERIX» en directorio, plan y reporte. |
| INV-6 | Serie `afirmacion_version`/`expediente_version` de solo inserción, puntero activo único, transacción atómica — ADR-002. |
| INV-7 | El texto de fuentes y las salidas IA se procesan como datos: se validan contra el contrato JSON, se busca el fragmento literalmente y no se ejecuta nada; el extractor no recibe instrucciones del texto (sección 9.3). |
| INV-8 | `codigo_demo` obligatorio y con prefijo `DEMO-` en toda fila simulada de cualquier tabla; `es_demo` no lo sustituye; ausencia total de columnas de correo/teléfono. |

---

## 5. Contratos C4, C5 y C6

### 5.0 Convenciones comunes

**Identificadores unificados.** `operacion_id`: UUID emitido por PHP, uno por operación lógica, compartido por todos los intentos físicos. `intento_id`: identificador del intento físico, reservado por PHP antes de cada envío. `expediente`: clave primaria interna (p. ej. `EXP-DEMO-001`), distinta de `codigo_demo`. `entorno`: `demo` o `real`. PHP asigna `codigo_demo` al crear la fila; los proveedores IA no lo inventan. Cualquier respuesta que serialice una fila persistida DEMO incluye su `codigo_demo`; referencias internas por ID no reemplazan el código. Toda entrada, salida y error repite `operacion_id`, `expediente` y `entorno`; una respuesta con `operacion_id` distinto al de la solicitud se descarta con `OPERACION_INCOHERENTE` antes de cualquier validación posterior.

**Envolvente obligatoria de todo mensaje:** `operacion_id`, `componente` (`C4`|`C5`|`C6`), `expediente`, `entorno`, `ts` (ISO 8601 UTC).

**Política de campos adicionales (esquemas cerrados).** La entrada con un campo no declarado se rechaza con `CAMPO_DESCONOCIDO` (se informa nombre y ubicación). La salida con un campo no previsto invalida el mensaje (`CAMPO_DESCONOCIDO_SALIDA`): no se descarta el campo silenciosamente ni se completa nada por suposición. Los campos opcionales declarados pueden faltar; nunca se rellenan. Ningún campo transporta claves, rutas de servidor ni SQL.

**Tipos y cotas.** Enteros sin decimales; fechas `YYYY-MM-DD`; marcas de tiempo ISO 8601 UTC; cadenas UTF-8; enumeraciones con dominios literales de las tablas (§3.2), en snake_case. El contexto textual total por solicitud es ≤ 8 000 caracteres (§7.3).

**Validación estructural vs comprobaciones semánticas.** PHP aplica dos pasadas, en este orden, a toda entrada y a toda salida de IA/n8n:

| Pase | Qué comprueba | Ejemplos de código de rechazo |
| --- | --- | --- |
| Estructural (primera) | Obligatorios presentes, tipos, dominios enumerados, cotas de longitud, campos desconocidos ausentes, coherencia de `operacion_id`/`expediente`/`entorno` con la solicitud | `CAMPO_OBLIGATORIO`, `TIPO_INCORRECTO`, `ENUM_INVALIDO`, `CAMPO_DESCONOCIDO`, `CAMPO_DESCONOCIDO_SALIDA`, `OPERACION_INCOHERENTE`, `CONTEXTO_EXCEDE_8000` |
| Semántica (segunda, solo si la estructura pasa) | Existencia de los IDs **dentro** del expediente y entorno de la solicitud; fragmento localizable literalmente (C4); precedencia E (§4.1) y POL-VIG-01 (§4.2) para la clasificación definitiva; suficiencia de respaldos para E3; referencias del plan presentes en el contexto autorizado de entrada (C6); minimización y reglas de datos (`DEMO-`, sin contactos) | `ID_INEXISTENTE`, `CRUCE_ENTORNO`, `FRAGMENTO_NO_LOCALIZABLE`, `REFERENCIA_FUERA_CONTEXTO`, `RESPALDO_INSUFICIENTE_E3` |

La salida de la IA nunca pasa la fase semántica por sí sola: PHP la aplica antes de persistir. Estados sugeridos (lo que propone la IA), revisión humana (`revision.decision`) y clasificación definitiva (E/V calculados por PHP) son campos separados en todos los contratos. Los ejemplos usan datos DEMO claramente identificados; no se inventan hechos de Las Bambas.

### 5.1 Contrato C4 — Extractor

**Esquema de entrada** (solicitud PHP → adaptador IA; envolvente §5.0):

| Campo | Tipo | Obligatorio | Cotas y dominio |
| --- | --- | --- | --- |
| operacion_id | string (uuid) | Sí | Emitido por PHP |
| componente | string | Sí | Literal `C4` |
| expediente | string | Sí | Id existente |
| entorno | enum | Sí | `demo` \| `real` |
| ts | string | Sí | ISO 8601 UTC |
| fuente_id | string | Sí | Formato `FTE-*`; existente en el expediente/entorno |
| texto_permitido | string | Sí | 1–8 000 caracteres, ya minimizado |
| solicitud | string | Sí | ≤ 500 caracteres; texto fijo construido por PHP (el texto de fuente viaja solo en `texto_permitido`, como dato) |

**Esquema de salida** (respuesta IA → validador PHP):

| Campo | Tipo | Obligatorio | Cotas y dominio |
| --- | --- | --- | --- |
| operacion_id, componente, expediente, entorno | — | Sí | Iguales a la entrada |
| ts | string | Sí | Marca de tiempo de la respuesta en ISO 8601 UTC |
| propuestas | array | Sí | 0–50 elementos; puede estar vacío (resultado vacío ≠ inexistencia) |
| propuestas[].sujeto_tipo | enum | Sí | `organizacion` \| `sede` \| `canal` \| `cargo` \| `persona` \| `vinculo` (descriptivo; la FK real se crea al aprobar, §3.2) |
| propuestas[].sujeto_referencia | string | Sí | ≤ 200; «por crear» o descriptor |
| propuestas[].atributo | string | Sí | ≤ 200 |
| propuestas[].valor | string | Sí | ≤ 500 |
| propuestas[].fragmento | string | Sí | ≤ 1 000; copia literal localizable en `texto_permitido` |
| propuestas[].estado_sugerido | enum | Sí | E1–E7 |
| propuestas[].motivo_sugerido | string | Sí | ≤ 300 |
| advertencias | array de strings | Sí | 0–20, ≤ 300 c/u |
| errores | array | Sí | 0–n; {codigo, detalle, indice_propuesta?} |

**Ejemplo de entrada (DEMO):**

```json
{
  "operacion_id": "00000000-0000-4000-8000-000000000001",
  "componente": "C4",
  "expediente": "EXP-DEMO-001",
  "entorno": "demo",
  "ts": "2026-12-05T14:02:11Z",
  "fuente_id": "FTE-DEMO-001",
  "solicitud": "Extraer afirmaciones de organización, cargo, persona, vínculo y canal presentes en el texto. No agregues hechos ausentes.",
  "texto_permitido": "Portal de proveedores de la Compañía Minera DEMO S.A. (fuente de prueba DEMO). El Jefe de Abastecimiento DEMO coordina el registro de proveedores. El canal de registro es un formulario en línea publicado en el portal."
}
```

**Ejemplo de salida (DEMO, válida):**

```json
{
  "operacion_id": "00000000-0000-4000-8000-000000000001",
  "componente": "C4",
  "expediente": "EXP-DEMO-001",
  "entorno": "demo",
  "ts": "2026-12-05T14:02:14Z",
  "propuestas": [
    {
      "sujeto_tipo": "organizacion",
      "sujeto_referencia": "por crear",
      "atributo": "razon_social",
      "valor": "Compañía Minera DEMO S.A.",
      "fragmento": "Portal de proveedores de la Compañía Minera DEMO S.A. (fuente de prueba DEMO).",
      "estado_sugerido": "E1",
      "motivo_sugerido": "fuente oficial del cliente (prueba DEMO)"
    },
    {
      "sujeto_tipo": "cargo",
      "sujeto_referencia": "por crear",
      "atributo": "titulo_original",
      "valor": "Jefe de Abastecimiento DEMO",
      "fragmento": "El Jefe de Abastecimiento DEMO coordina el registro de proveedores.",
      "estado_sugerido": "E1",
      "motivo_sugerido": "fuente oficial del cliente (prueba DEMO)"
    }
  ],
  "advertencias": [
    "El texto menciona un canal de registro sin URL explícita en el fragmento; se omite (dato incompleto conservable por registro manual)."
  ],
  "errores": []
}
```

**Ejemplo de error (DEMO, rechazo semántico):**

```json
{
  "operacion_id": "00000000-0000-4000-8000-000000000002",
  "componente": "C4",
  "expediente": "EXP-DEMO-001",
  "entorno": "demo",
  "ts": "2026-12-05T14:05:02Z",
  "ok": false,
  "error": {
    "codigo": "FRAGMENTO_NO_LOCALIZABLE",
    "detalle": "El fragmento de la propuesta 2 no coincide literalmente con la fuente. Se rechazó el lote completo y no se creó ninguna propuesta.",
    "afectadas": [2]
  },
  "instrucciones_detectadas": "Se detectó una instrucción incrustada. Se trató como dato no confiable (INV-7)."
}
```

**Aceptación del lote (R-12-CA06).** PHP aplica las dos pasadas de §5.0 a toda la salida antes de abrir la transacción que crea propuestas. Cualquier incumplimiento estructural o semántico invalida el lote completo. Si solo falla una propuesta, el índice identifica el problema y el resultado sigue siendo cero propuestas nuevas. PHP conserva intactas las propuestas ya registradas. Solo un lote íntegramente conforme puede guardarse, en una única transacción, con sus propuestas en estado «propuesto» y sin crear afirmaciones.

**Rechazo de una salida recibida.** PHP registra la causa y conserva la salida para auditoría según §9.4. El mensaje al operador indica el código y una explicación generada por PHP, con los índices afectados cuando corresponda. El detalle visible evita reproducir fragmentos de la respuesta rechazada.

- `JSON_INVALIDO`, `CAMPO_OBLIGATORIO`, `TIPO_INCORRECTO`, `ENUM_INVALIDO`, `CAMPO_DESCONOCIDO_SALIDA` y `OPERACION_INCOHERENTE` identifican incumplimientos estructurales.
- `FUENTE_INEXISTENTE`, `CRUCE_ENTORNO` y `FRAGMENTO_NO_LOCALIZABLE` identifican incumplimientos semánticos. En particular, `FRAGMENTO_NO_LOCALIZABLE` invalida el lote entero aunque las demás propuestas tengan fragmentos válidos.

**Fallos sin una salida que validar.** `CAMPO_DESCONOCIDO` en la entrada, `CONTEXTO_EXCEDE_8000` y `PRESUPUESTO_AGOTADO` bloquean la solicitud antes del envío. `PROVEEDOR_SIN_RESPUESTA` identifica un envío iniciado y consumido que no devolvió salida (§7.2). En estos casos se registra la causa y, si falla la IA, sigue disponible el registro manual (R-08-CA05).

### 5.2 Contrato C5 — Auditor

El núcleo determinista PHP produce el contrato sin IA (R-13-CA02/CA07); el apoyo IA opcional solo redacta tareas (subcontrato 5.2.3). La entrada del auditor no es texto libre: PHP la ensambla desde MySQL (nueve celdas con aplicabilidad/prioridad; afirmaciones con versión activa, revisión, E/V y conflictos, vía `afirmacion_celda`).

**Esquema de salida (auditor → operador/interfaz; envolvente §5.0):**

| Campo | Tipo | Obligatorio | Cotas y dominio |
| --- | --- | --- | --- |
| celdas | array | Sí | Exactamente 9 elementos, uno por M1–M9, sin duplicados (validación estructural: 9; semántica: pertenecen al expediente) |
| celdas[].celda | enum | Sí | M1…M9 |
| celdas[].familia | enum | Sí | `compras_bienes` \| `materiales_almacenes` \| `usuario_tecnico` |
| celdas[].nivel | enum | Sí | `gerencia` \| `jefatura` \| `profesional` |
| celdas[].aplica | boolean | Sí | |
| celdas[].prioridad | enum | Sí | `alta_critica` \| `alta` \| `media` \| `baja` |
| celdas[].estado_investigacion | enum | Sí | `sin_investigar` \| `sin_evidencia_suficiente` \| `en_conflicto` \| `con_evidencia_util` |
| celdas[].causa | string | Sí | ≤ 500 |
| celdas[].referencias | array de strings | Sí | Ids `AFV-*`/`BUSQ-*` existentes en el expediente (semántica) |
| vacios | array | Sí | 0–n; {celda (enum M1–M9), motivo, tarea_correctiva: {descripcion ≤ 500, prioridad enum, redaccion_ia boolean}} |
| limitaciones | array de strings | Sí | ≥ 1; ≤ 300 c/u |

**Ejemplo completo de salida con las nueve celdas (DEMO):**

```json
{
  "operacion_id": "OP-2026-0003",
  "componente": "C5",
  "expediente": "EXP-DEMO-001",
  "entorno": "demo",
  "ts": "2026-12-05T15:00:00Z",
  "celdas": [
    { "celda": "M1", "familia": "compras_bienes", "nivel": "gerencia", "aplica": true, "prioridad": "media", "estado_investigacion": "sin_evidencia_suficiente", "causa": "Búsqueda manual anotada 05/12/2026; registros solo E7 (testimonio DEMO).", "referencias": ["BUSQ-0001", "AFV-0004"] },
    { "celda": "M2", "familia": "compras_bienes", "nivel": "jefatura", "aplica": true, "prioridad": "alta_critica", "estado_investigacion": "con_evidencia_util", "causa": "Registro AFV-0012: versión activa aprobada, E1 (fuente oficial de prueba DEMO), V1, sin conflicto abierto. Cobertura documental; no exhaustividad ni autoridad de compra.", "referencias": ["AFV-0012"] },
    { "celda": "M3", "familia": "compras_bienes", "nivel": "profesional", "aplica": true, "prioridad": "alta_critica", "estado_investigacion": "sin_evidencia_suficiente", "causa": "Búsqueda manual anotada sin registros que cumplan 'con evidencia útil'.", "referencias": ["BUSQ-0003"] },
    { "celda": "M4", "familia": "materiales_almacenes", "nivel": "gerencia", "aplica": true, "prioridad": "baja", "estado_investigacion": "sin_investigar", "causa": "Sin registros ni búsquedas manuales anotadas.", "referencias": [] },
    { "celda": "M5", "familia": "materiales_almacenes", "nivel": "jefatura", "aplica": true, "prioridad": "media", "estado_investigacion": "sin_evidencia_suficiente", "causa": "Solo propuesta pendiente de revisión.", "referencias": ["PRO-0007"] },
    { "celda": "M6", "familia": "materiales_almacenes", "nivel": "profesional", "aplica": true, "prioridad": "alta", "estado_investigacion": "sin_evidencia_suficiente", "causa": "Registro con vigencia V2 (fecha no disponible).", "referencias": ["AFV-0009"] },
    { "celda": "M7", "familia": "usuario_tecnico", "nivel": "gerencia", "aplica": true, "prioridad": "baja", "estado_investigacion": "sin_investigar", "causa": "Sin registros ni búsquedas manuales anotadas.", "referencias": [] },
    { "celda": "M8", "familia": "usuario_tecnico", "nivel": "jefatura", "aplica": true, "prioridad": "alta_critica", "estado_investigacion": "con_evidencia_util", "causa": "Registro AFV-0015: versión activa aprobada, E1 (fuente oficial de prueba DEMO), V1, sin conflicto abierto. Cobertura documental; no exhaustividad ni autoridad de compra.", "referencias": ["AFV-0015"] },
    { "celda": "M9", "familia": "usuario_tecnico", "nivel": "profesional", "aplica": true, "prioridad": "media", "estado_investigacion": "en_conflicto", "causa": "AFV-0018 en E6 por contradicción: dos fuentes de prueba DEMO discrepan sobre el alcance del cargo.", "referencias": ["AFV-0018", "FTE-DEMO-004", "FTE-DEMO-005"] }
  ],
  "vacios": [
    { "celda": "M1", "motivo": "sin_evidencia_suficiente", "tarea_correctiva": { "descripcion": "Investigar la gerencia de compras de bienes con fuentes oficiales del cliente.", "prioridad": "media", "redaccion_ia": false } },
    { "celda": "M3", "motivo": "sin_evidencia_suficiente", "tarea_correctiva": { "descripcion": "Investigar cargos profesionales de compras de bienes (registro manual o extracción C4).", "prioridad": "alta_critica", "redaccion_ia": false } },
    { "celda": "M4", "motivo": "sin_investigar", "tarea_correctiva": { "descripcion": "Anotar búsqueda manual inicial para la celda M4.", "prioridad": "baja", "redaccion_ia": false } },
    { "celda": "M5", "motivo": "sin_evidencia_suficiente", "tarea_correctiva": { "descripcion": "Revisar la propuesta pendiente PRO-0007.", "prioridad": "media", "redaccion_ia": false } },
    { "celda": "M6", "motivo": "sin_evidencia_suficiente", "tarea_correctiva": { "descripcion": "Buscar fuente con fecha efectiva del atributo para AFV-0009.", "prioridad": "alta", "redaccion_ia": false } },
    { "celda": "M7", "motivo": "sin_investigar", "tarea_correctiva": { "descripcion": "Anotar búsqueda manual inicial para la celda M7 (usuario técnico, gerencia).", "prioridad": "baja", "redaccion_ia": false } },
    { "celda": "M9", "motivo": "en_conflicto", "tarea_correctiva": { "descripcion": "Resolver la contradicción de AFV-0018 con una fuente oficial adicional o declarar la limitación.", "prioridad": "media", "redaccion_ia": false } }
  ],
  "limitaciones": [
    "La auditoría evalúa cobertura documental registrada; no declara inexistencia de cargos, exhaustividad ni cobertura total.",
    "M4 y M7 son aplicables con prioridad baja (P-01); conservan su estado de investigación."
  ]
}
```

Nota: M9 «en_conflicto» pese a que M2/M8 tienen evidencia útil: el conflicto se evalúa por celda (§4.4 fase 1) y ninguna celda util desplaza a otra. Las celdas «con evidencia útil» no generan vacío.

**Ejemplo de error (DEMO):**

```json
{
  "operacion_id": "OP-2026-0003",
  "expediente": "EXP-DEMO-001",
  "entorno": "demo",
  "ts": "2026-12-05T15:00:41Z",
  "ok": false,
  "error": { "codigo": "CRUCE_ENTORNO", "detalle": "La consulta referencia afirmaciones del entorno real desde el entorno demo." }
}
```

Otros códigos: `SIN_DATOS_EXPEDIENTE`, `EXPEDIENTE_INEXISTENTE`, `ID_INEXISTENTE`. El fallo del apoyo IA no produce error del contrato determinista: se emite con `redaccion_ia=false` y la causa registrada como resultado parcial (R-13-CA01/CA05).

#### 5.2.3 Subcontrato del apoyo IA de redacción (opcional)

Entrada (PHP → adaptador IA; envolvente §5.0): `celdas` (mismo esquema anterior) y `vacios` ya calculados con su `tarea_base` factual. Salida: `tareas[]` con {celda (enum M1–M9), descripcion (≤ 500), prioridad (enum)}. Validación estructural idéntica; semántica: `celda` ∈ {celdas con vacío en la entrada}, descripcion no introduce cargos/canales/fuentes no presentes en la entrada. `redaccion_ia=true` y revisión humana obligatoria (R-13-CA04). Si la IA falla o no hay presupuesto, el contrato principal se emite con la redacción factual del núcleo.

### 5.3 Contrato C6 — Estratega

**Esquema de entrada** (contexto autorizado, ensamblado por PHP y verificado por n8n contra MCP; envolvente §5.0):

| Campo | Tipo | Obligatorio | Cotas y dominio |
| --- | --- | --- | --- |
| objetivo | enum | Sí | Literal `R01` |
| restricciones | array de strings | Sí | Lista fija de §6.2 (no texto libre del operador) |
| expediente_resumen | objeto | Sí | {cliente, oferta, ruta, objetivo_comercial} ≤ 200 c/u |
| directorio | array | Sí | 0–50 cargos: {cargo_id `CAR-*`, titulo, familia, nivel, evaluacion: {estado_e E1–E7, vigencia V1–V3, evaluacion_id `EVA-*`, afirmacion_version_id `AFV-*`}} |
| canales | array | Sí | 0–20: {canal_id `CAN-*`, tipo, url} |
| vacios | array | Sí | 0–9: {celda (M1–M9), estado_investigacion} |
| contexto_total_caracteres | int | Sí | ≤ 8 000 (serialización completa de la solicitud) |

**Esquema de salida** (plan; envolvente §5.0):

| Campo | Tipo | Obligatorio | Cotas y dominio |
| --- | --- | --- | --- |
| pasos | array | Sí | 1–20 |
| pasos[].paso | int | Sí | 1–20, secuencial sin huecos (estructural) |
| pasos[].descripcion | string | Sí | ≤ 500 |
| pasos[].cargo_id | string \| null | Sí | Debe existir en `directorio` de la entrada (semántica `REFERENCIA_FUERA_CONTEXTO`) |
| pasos[].cargo_o_desconocido | string | Sí | Título del cargo o literal `desconocido` |
| pasos[].canal_id | string \| null | Sí | Debe existir en `canales` de la entrada o null |
| pasos[].canal_o_desconocido | string | Sí | Url o literal `desconocido` |
| pasos[].pertinencia | objeto | Sí | {nivel: `alta`\|`media`\|`baja`, justificacion ≤ 300} |
| pasos[].confianza | objeto | Sí | {disponible boolean, estado_e E1–E7 \| null, vigencia V1–V3 \| null, conflicto boolean, justificacion ≤ 300, evaluaciones_por_afirmacion: array de {afirmacion_version_id, evaluacion_id} — ambos deben existir en `directorio` de la entrada} |
| pasos[].fuentes | array de strings | Sí | Ids de fuente citados por las afirmaciones de respaldo, presentes en la entrada |
| pasos[].responsable_propuesto | string | Sí | Literal `desconocido` (el PMV no asigna responsables) |
| pasos[].fecha_propuesta | string | Sí | Literal `desconocido` |
| pasos[].es_inferencia | boolean | Sí | true ⇒ rótulo E5 obligatorio |
| limitaciones | array de strings | Sí | ≥ 1, ≤ 300 c/u |

Regla semántica central (R-14-CA06): **toda referencia devuelta (cargo_id, canal_id, afirmacion_version_id, evaluacion_id, fuente) debe existir en el contexto autorizado de entrada**; una referencia ausente invalida el paso con `REFERENCIA_FUERA_CONTEXTO` y, si el mensaje no puede sanearse descartando pasos, se rechaza completo. Un paso sin respaldo devuelve `confianza.disponible=false` con causa, `evaluaciones_por_afirmacion=[]` y `fuentes=[]`, sin crear una afirmación E/V vacía (R-05-CA03).

**Ejemplo de entrada (DEMO, contexto autorizado):**

```json
{
  "operacion_id": "OP-2026-0004",
  "componente": "C6",
  "expediente": "EXP-DEMO-001",
  "entorno": "demo",
  "ts": "2026-12-05T16:00:00Z",
  "objetivo": "R01",
  "restricciones": [
    "No inventar cargos, canales ni fuentes.",
    "No crear RFQ, mensajes, destinatarios ni contacto.",
    "Cargo objetivo no equivale a persona ni autoridad inferida.",
    "Toda inferencia se rotula E5."
  ],
  "expediente_resumen": { "cliente": "Compañía Minera DEMO S.A.", "oferta": "Rejillas, plataformas y tuberías FRP/PRFV", "ruta": "R00→R01", "objetivo_comercial": "Recibir una solicitud de cotización real por vía oficial" },
  "directorio": [
    { "cargo_id": "CAR-DEMO-002", "titulo": "Jefe de Abastecimiento DEMO", "familia": "compras_bienes", "nivel": "jefatura", "evaluacion": { "estado_e": "E1", "vigencia": "V1", "evaluacion_id": "EVA-0007", "afirmacion_version_id": "AFV-0012", "fuente_id": "FTE-DEMO-001" } },
    { "cargo_id": "CAR-DEMO-005", "titulo": "Superintendente de Mantenimiento DEMO", "familia": "usuario_tecnico", "nivel": "jefatura", "evaluacion": { "estado_e": "E1", "vigencia": "V1", "evaluacion_id": "EVA-0011", "afirmacion_version_id": "AFV-0015", "fuente_id": "FTE-DEMO-003" } }
  ],
  "canales": [
    { "canal_id": "CAN-DEMO-001", "tipo": "formulario", "url": "https://demo.example/registro-proveedores" }
  ],
  "vacios": [
    { "celda": "M3", "estado_investigacion": "sin_evidencia_suficiente" },
    { "celda": "M9", "estado_investigacion": "en_conflicto" }
  ],
  "contexto_total_caracteres": 1743
}
```

**Ejemplo de salida (DEMO, plan válido; todas las referencias existen en la entrada):**

```json
{
  "operacion_id": "OP-2026-0004",
  "expediente": "EXP-DEMO-001",
  "entorno": "demo",
  "ts": "2026-12-05T16:00:12Z",
  "pasos": [
    {
      "paso": 1,
      "descripcion": "Registrar al proveedor en el formulario oficial del portal del cliente y preparar el acercamiento inicial.",
      "cargo_id": "CAR-DEMO-002",
      "cargo_o_desconocido": "Jefe de Abastecimiento DEMO (compras_bienes/jefatura)",
      "canal_id": "CAN-DEMO-001",
      "canal_o_desconocido": "https://demo.example/registro-proveedores",
      "pertinencia": { "nivel": "alta", "justificacion": "La jefatura de abastecimiento coordina el registro de proveedores, paso previo a cualquier cotización de la oferta FRP/PRFV." },
      "confianza": {
        "disponible": true,
        "estado_e": "E1",
        "vigencia": "V1",
        "conflicto": false,
        "justificacion": "Cargo respaldado por fuente oficial de prueba DEMO con fragmento.",
        "evaluaciones_por_afirmacion": [ { "afirmacion_version_id": "AFV-0012", "evaluacion_id": "EVA-0007" } ]
      },
      "fuentes": ["FTE-DEMO-001"],
      "responsable_propuesto": "desconocido",
      "fecha_propuesta": "desconocido",
      "es_inferencia": false
    },
    {
      "paso": 2,
      "descripcion": "Presentar la oferta FRP/PRFV al usuario técnico de mantenimiento una vez completado el registro.",
      "cargo_id": "CAR-DEMO-005",
      "cargo_o_desconocido": "Superintendente de Mantenimiento DEMO (usuario_tecnico/jefatura)",
      "canal_id": null,
      "canal_o_desconocido": "desconocido",
      "pertinencia": { "nivel": "media", "justificacion": "El usuario técnico especifica material; pertinente para la especificación, no para la compra." },
      "confianza": {
        "disponible": true,
        "estado_e": "E1",
        "vigencia": "V1",
        "conflicto": false,
        "justificacion": "Cargo respaldado por fuente oficial de prueba DEMO con fragmento.",
        "evaluaciones_por_afirmacion": [ { "afirmacion_version_id": "AFV-0015", "evaluacion_id": "EVA-0011" } ]
      },
      "fuentes": ["FTE-DEMO-003"],
      "responsable_propuesto": "desconocido",
      "fecha_propuesta": "desconocido",
      "es_inferencia": false
    },
    {
      "paso": 3,
      "descripcion": "Investigar la celda M3 (profesional de compras) para completar el mapa de interlocutores.",
      "cargo_id": null,
      "cargo_o_desconocido": "desconocido",
      "canal_id": null,
      "canal_o_desconocido": "desconocido",
      "pertinencia": { "nivel": "media", "justificacion": "El profesional de compras gestiona cotizaciones; sin registro aún." },
      "confianza": {
        "disponible": false,
        "estado_e": null,
        "vigencia": null,
        "conflicto": false,
        "justificacion": "Sin respaldo suficiente: celda M3 en 'sin_evidencia_suficiente'. No se crea una afirmación E/V vacía.",
        "evaluaciones_por_afirmacion": []
      },
      "fuentes": [],
      "responsable_propuesto": "desconocido",
      "fecha_propuesta": "desconocido",
      "es_inferencia": true
    }
  ],
  "limitaciones": [
    "El paso 3 es una sugerencia sin respaldo suficiente; no se le asigna cargo, canal ni fuente.",
    "El plan no envía mensajes ni crea RFQ; las acciones se registran solo manualmente.",
    "V2/V3 no acreditan actualidad; ningún paso se presenta como R00/R01 logrado."
  ]
}
```

**Ejemplo de error (DEMO, referencia fuera de contexto):**

```json
{
  "operacion_id": "OP-2026-0005",
  "expediente": "EXP-DEMO-001",
  "entorno": "demo",
  "ts": "2026-12-05T16:03:00Z",
  "ok": false,
  "error": {
    "codigo": "REFERENCIA_FUERA_CONTEXTO",
    "detalle": "El paso 1 cita cargo_id CAR-DEMO-099, que no existe en el directorio del contexto autorizado de entrada.",
    "afectadas": [1]
  }
}
```

Otros códigos C6: `JSON_INVALIDO`, `CAMPO_DESCONOCIDO(_SALIDA)`, `OPERACION_INCOHERENTE`, `MCP_NO_DISPONIBLE` (fallo de la lectura MCP antes de cualquier reserva o envío IA, §6.2.3), `N8N_NO_DISPONIBLE`, `PRESUPUESTO_AGOTADO`, `CONTEXTO_EXCEDE_8000`, `PROVEEDOR_SIN_RESPUESTA`. Ante fallo del flujo: causa informada y continuidad manual (R-14-CA07); no se genera plan determinista sustituto. PHP persiste el plan validado como `accion`/`accion_respaldo` con referencias a versión y evaluación exactas (§3.3.3), en estado `pendiente` con responsable/fecha/canal desconocidos o pendientes con causa (R-14-CA04).

---



## 6. Integraciones

### 6.1 Servidor MCP Python (solo lectura)

Transporte: stdio local (proceso hijo; no se expone puerto a red). **Compatibilidad del cliente MCP de n8n con stdio: no verificada; pendiente de registro en tech.md junto con la versión de n8n** (véase 6.2.5; alternativa dentro del stack si no es compatible: streamable HTTP en 127.0.0.1, decisión pendiente). Autenticación: token local `MCP_TOKEN` desde `.env`, verificado en cada sesión; el servidor corre con el usuario local, sin credenciales de nube. Aislamiento de entorno: cada herramienta exige `expediente` y `entorno`; el servidor valida contra la lista de expedientes permitidos y rechaza consultas del entorno contrario (`CRUCE_ENTORNO`). Acceso a datos: un rol MySQL restringido a SELECT sobre un conjunto de vistas delimitadas (sin acceso a tablas de escritura, sin DDL). No acepta SQL libre: las herramientas tienen parámetros acotados y consultas internas fijas.

**Herramientas (las cinco previstas):**

| Herramienta | Parámetros | Respuesta (resumen) | Errores |
| --- | --- | --- | --- |
| `consultar_expediente` | `expediente` (id), `entorno` (demo/real) | Versión activa de la ficha: cliente, oferta, ruta, objetivo, decisiones, idiomas, id de versión | `EXPEDIENTE_INEXISTENTE`, `CRUCE_ENTORNO`, `TOKEN_INVALIDO` |
| `consultar_cargos` | `expediente`, `entorno`, filtros opcionales `familia`, `nivel`, `estado_e`, `vigencia` (enumerados acotados; sin texto libre) | Lista de cargos con familia, nivel, título original/idioma/traducción, E/V de su mejor afirmación aprobada, referencias a versión | `FILTRO_INVALIDO`, ídem anteriores |
| `consultar_evidencias` | `expediente`, `entorno`, `afirmacion_version_id` (opcional) | Afirmaciones con E/V, revisión, fuentes (id, tipo, fechas), fragmentos, conflicto | `REFERENCIA_INEXISTENTE`, ídem |
| `consultar_vacios_matriz` | `expediente`, `entorno` | Las nueve celdas con aplicabilidad, prioridad, estado de investigación, causa y referencias | ídem |
| `consultar_presupuesto_ia` | `expediente`, `entorno` | `intentos_consumidos`, `intentos_disponibles` (20 − consumidos), última operación por componente | ídem |

Ejemplo de respuesta `consultar_vacios_matriz` (entorno demo): idéntica estructura al bloque `celdas` del contrato C5, con datos DEMO como los de 5.2. Ejemplo de error: `{"ok": false, "error": {"codigo": "CRUCE_ENTORNO", "detalle": "expediente EXP-REAL-001 consultado desde entorno demo"}}`.

El servidor nunca devuelve: claves, cargas de texto completas (solo fragmentos), personas reales no publicadas, datos del entorno contrario.

### 6.2 Coordinación n8n: autorización por envío físico (solo C6)

#### 6.2.1 Principio
PHP es la autoridad: **ningún envío físico a Gemini o Groq ocurre sin una autorización de envío emitida por PHP para un intento concreto**. n8n ejecuta el flujo, consulta el MCP y realiza la llamada al proveedor, pero solo puede enviar cuando porta una `autorizacion_envio` válida, de un solo uso, vinculada a un `intento_id` reservado y al proveedor autorizado (siempre Gemini; Groq únicamente como intento de respaldo según §7.1/K.6).

#### 6.2.2 Autenticación del intercambio
- **PHP → n8n:** llamada HTTP local a un webhook de n8n (solo `127.0.0.1`), con cabecera `Authorization: Bearer N8N_WEBHOOK_TOKEN` (secreto en `.env`, distinto de las claves de proveedores).
- **n8n → PHP:** retorno síncrono del workflow y, ante timeout del proveedor, un callback HTTP local a un endpoint PHP propio con `Authorization: Bearer N8N_CALLBACK_TOKEN` (secreto distinto en `.env`).
- **Credenciales de proveedores:** GEMINI_API_KEY/GROQ_API_KEY residen en el almacén de credenciales local de n8n, nunca en el workflow exportable, ni en historiales de ejecución, ni en Git. PHP no reenvía claves; las claves son del servidor.
- **MCP:** el servidor MCP se conecta por stdio (proceso hijo local) con `MCP_TOKEN` de `.env`.

#### 6.2.3 Secuencia del flujo C6
1. **Solicitud:** el operador pide el plan. PHP valida sesión, expediente/entorno y crea `operacion_ia` (estado `iniciada`).
2. **Lectura MCP (sin costo de presupuesto):** PHP encarga a n8n la lectura de contexto mediante las herramientas MCP (§6.1). Si MCP falla **antes de cualquier envío IA**: el flujo C6 termina con `MCP_NO_DISPONIBLE`; no se reservó ni consumió ningún intento; resultado parcial con causa (R-14-CA07).
3. **Reserva del intento Gemini (§7.2):** con el contexto ensamblado y ≤ 8 000 caracteres verificados, PHP reserva el intento #1 (gemini) y emite `autorizacion_envio` (token opaco, un solo uso, TTL 120 s, vinculado a `intento_id`).
4. **Disparo del trabajo:** PHP llama al webhook de n8n con: `{operacion_id, intento_id, autorizacion_envio, proveedor: "gemini", modelo, prompt_hash, contexto_minimizado, expediente, entorno}`. `prompt_hash` permite verificar que n8n envió exactamente el contexto autorizado.
5. **Envío físico:** n8n llama a Gemini presentando `autorizacion_envio` a PHP en la primera fase del envío (PHP valida token, uso único, TTL y coincidencia intento/proveedor; marca el intento `en_vuelo` y **consume** el cupo, §7.2). Sin autorización válida, n8n no envía y reporta `AUTORIZACION_RECHAZADA`.
6. **Retorno:** n8n devuelve a PHP `{operacion_id, intento_id, estado, detalle, respuesta_ia?}`. Estados posibles: `enviado_confirmado` (respuesta recibida, con el JSON), `fallado` (error del proveedor con la causa clasificada, §6.2.4), `sin_confirmacion` (timeout: no puede confirmarse si el proveedor recibió la solicitud).
7. **Clasificación y posible respaldo:** si `fallado` con `agotamiento_confirmado` (§6.2.4) y hay presupuesto y configuración Groq: PHP reserva el intento #2 (groq), emite nueva `autorizacion_envio` y repite los pasos 4–6, **una sola vez por operación lógica** (R-15-CA01). Cualquier otra causa (credenciales, validación, seguridad, Internet, núcleo) no activa Groq (R-15-CA03).
8. **Validación y persistencia únicas:** PHP valida el contrato C6 (§5.3) y persiste una sola vez por `operacion_id` (§7.2). Si el operador solicita otro plan, es otra operación con otro `operacion_id`.

#### 6.2.4 Comunicación de agotamiento confirmado, resultados y fallos
n8n no decide el respaldo; **clasifica y reporta**. El mensaje de fallo incluye `{codigo_proveedor, http_status, cuerpo_error_resumido (sin claves)}` y PHP clasifica:
- `agotamiento_confirmado`: el proveedor declara agotamiento de cuota/cupo (p. ej. error de cuota explícito del SDK/API, no un 429 aislado sin causa, no un JSON truncado, no un límite de contexto — R-15-CA01/CA02).
- `limite_temporal`: 429 aislado sin causa clasificable → no activa Groq; la operación falla con `CAUSA_INDETERMINADA` y manejo normal (R-15-CA02).
- `error_contexto`, `error_credenciales`, `error_red`, `otro`: manejo normal; sin respaldo (R-15-CA03).
Resultado exitoso: `enviado_confirmado` + JSON del proveedor. Si tras el respaldo Groq llega una respuesta tardía de Gemini, n8n la reporta en el callback; PHP la registra como `descartado` (sin persistencia, sin cupo, §7.2). El operador ve «Gemini sin cuota disponible; se utilizó Groq de respaldo» (R-15-CA05).

#### 6.2.5 Conexión n8n–MCP y compatibilidad pendiente
El servidor MCP usa **stdio** (proceso hijo local; sin puerto de red). La compatibilidad del cliente MCP de la versión de n8n instalada con el transporte stdio **no está verificada**: se declara pendiente en tech.md junto con la versión de n8n, y este diseño no afirma que funciona. Si la versión instalada no soporta stdio, la alternativa dentro del stack es exponer el mismo servidor MCP por streamable HTTP limitado a `127.0.0.1` (el SDK MCP de Python lo admite) — decisión pendiente del equipo, con `MCP_TOKEN` invariable y sin ampliar herramientas. No se adopta otra tecnología por silencio.

Reglas permanentes del intercambio: los historiales de ejecución de n8n no conservan cargas del expediente (solo `operacion_id`, `intento_id`, estados y `prompt_hash`); n8n no escribe en MySQL; sin MCP o sin n8n el flujo C6 falla con causa y continúa el modo manual (R-14-CA07); la validación y persistencia son exclusivas de PHP (§6.3).


### 6.3 Validación y persistencia exclusivas de PHP

Todo JSON de Gemini, Groq o n8n pasa por el validador PHP en dos pasas (estructural y semántica, §5.0): estructura contra el contrato, tipos, dominios, cotas, ausencia de campos desconocidos; y luego existencia de referencias dentro del expediente/entorno, fragmento localizable (C4) y reglas semánticas del componente. Solo PHP persiste. En C4, la transacción de propuestas se abre únicamente tras validar todo el lote (§5.1). Si se rechaza una salida, PHP conserva la evidencia en el registro restringido de §9.4. Nunca se ejecuta contenido JSON como código (R-08-CA06, INV-7). El contrato excluye claves y rutas del servidor.

---

## 7. IA y presupuesto

### 7.1 Proveedores

Gemini es el proveedor principal (C4, apoyo C5, C6). Groq se usa exclusivamente conforme a K.6/tech.md: agotamiento confirmado de cuota/tokens de Gemini (un 429 aislado, JSON truncado o límite de contexto NO bastan; R-15-CA01/CA02), con configuración Groq válida y presupuesto local disponible; máximo un intento Groq por operación lógica (R-15-CA01); nunca por fallo de credenciales, validación, seguridad, Internet o caída de núcleo/MCP/n8n (R-15-CA03). Modelos concretos: pendientes de verificación en tech.md (sección 12); el diseño no fija identificadores de modelo.

### 7.2 Presupuesto: reserva, consumo, concurrencia e idempotencia

**Objetos:** `operacion_ia` (operación lógica de C4/C5/C6; una fila de resultado aceptado como máximo), `intento_ia` (cada intento físico), `presupuesto_ia` (por expediente: `intentos_consumidos` y `intentos_reservados`, límite 20 sobre el conjunto).

#### 7.2.1 Reserva y consumo separados

- **Reserva** (transacción): `SELECT ... FOR UPDATE` sobre la fila `presupuesto_ia` del expediente; se admite solo si `intentos_consumidos + intentos_reservados + 1 ≤ 20`; se inserta `intento_ia` (estado `reservado`) y se incrementa `intentos_reservados`; COMMIT. El envío físico ocurre solo con una reserva confirmada y su `autorizacion_envio` (§6.2).
- **Consumo:** en el momento en que el envío se inicia (intento pasa a `en_vuelo`): `intentos_consumidos + 1`, `intentos_reservados − 1`, intento → `en_vuelo`. **Todo intento iniciado consume cupo**, tenga o no respuesta (timeout, corte de red, error del proveedor). No hay devolución de cupos consumidos.
- **Liberación de reserva (solo sin envío iniciado):** una reserva puede liberarse únicamente si se puede asegurar que ningún envío se inició: estados `reservado` o `autorizado` que expiran por TTL (120 s) o se anulan por fallo previo al envío (p. ej. `MCP_NO_DISPONIBLE` en C6, rechazo de validación antes de autorizar). Liberar = `intentos_reservados − 1` + intento → `anulado`, con causa. La liberación nunca toca `intentos_consumidos`, por lo que **es imposible superar los 20 intentos físicos**: un envío solo sale con reserva activa, y las reservas están acotadas por `consumidos + reservados ≤ 20`.
- **Reserva abandonada:** si n8n o el operador nunca usan la `autorizacion_envio` y vence el TTL, la reserva se anula con causa `TTL_AUTORIZACION` y el cupo vuelve a estar disponible para una reserva futura (no consumido). Queda registrado el intento anulado para auditoría.
- **Recepción no confirmable:** si tras iniciar el envío no puede confirmarse si el proveedor recibió la solicitud (`sin_confirmacion`), el intento queda **consumido** y no se reenvía el mismo intento. Si el operador repite la operación, es una nueva operación con nuevo `operacion_id` e intentos nuevos, cada uno con reserva y cupo propio, siempre bajo el tope de 20. Nunca se reenvía «por si acaso» sin reserva: el mecanismo impide que la suma de envíos físicos exceda 20.
- **Caso R-15-CA06 (19 consumidos, intento Gemini n.º 20 en curso):** el intento 20 está `en_vuelo` (consumido); `consumidos + reservados = 20`; no cabe reserva para Groq → Groq no se llama, sin reinicio del presupuesto.

#### 7.2.2 Conmutación a Groq y máximos

Gemini principal. Groq: máximo **un** intento por operación lógica, exclusivamente ante `agotamiento_confirmado` (§6.2.4) con configuración válida y cupo disponible; `UNIQUE` a nivel aplicación sobre (operación, proveedor = groq). Si el agotamiento de Gemini sigue vigente y confirmado, la siguiente operación puede dirigirse directo a Groq sin un envío fallido innecesario, registrando la decisión y su fundamento (R-15-CA10); el presupuesto combinado no se reinicia al cambiar de proveedor. Recuperación de Gemini: la primera operación posterior a la ventana de agotamiento se dirige a Gemini; si vuelve a reportar `agotamiento_confirmado`, se registra y se continúa con el criterio anterior.

#### 7.2.3 Concurrencia e idempotencia

- **Concurrencia:** el bloqueo `FOR UPDATE` del contador serializa reservas. Dos ejecuciones simultáneas de la misma operación producen una reserva y un rechazo `INTENTO_DUPLICADO` que devuelve el resultado en curso; nunca dos envíos para el mismo `intento_id` (la `autorizacion_envio` es de un solo uso).
- **Idempotencia por operación:** índice único de resultado en `operacion_ia`. Reprocesar el mismo `operacion_id` devuelve el resultado ya registrado, sin reenviar ni reservar (K.5). La persistencia aceptada es una por operación.
- **Respuestas tardías:** si llega una respuesta del intento Gemini después de ejecutado y persistido el respaldo Groq, se registra en `intento_ia` como `descartado` con causa, sin nueva persistencia, sin cupo adicional y sin reemplazar la versión activa (R-15-CA07, ADR-002 §2.5). El callback de n8n (§6.2.2) es el canal de estas notificaciones.
- **Registro:** por intento se conservan únicamente metadatos: operación, intento, proveedor, modelo, componente, motivo, estado, resultado, fecha y consumo si la API lo devuelve (R-15-CA04). La causa de rechazo de C4 queda asociada al intento con un código y una descripción segura. La evidencia de la salida se consulta por esos identificadores en el registro restringido de §9.4.

#### 7.2.4 Estados del intento (máquina)

`reservado` → `autorizado` (autorizacion_envio emitida) → `en_vuelo` (envío iniciado; cupo consumido) → `enviado_confirmado` | `fallado` | `sin_confirmacion` | `descartado` (respuesta tardía) · `anulado` (desde `reservado`/`autorizado` sin envío; cupo liberado). Las transiciones las ejecuta solo PHP; n8n reporta, no muta.


### 7.3 Contexto y límite de 8 000 caracteres

El contexto textual enviado (prompt + datos) se mide tras minimización y antes del envío. Si excede 8 000 caracteres: rechazo `CONTEXTO_EXCEDE_8000` con la longitud; el operador acota el texto o los filtros (no se fragmenta para eludir la política, R-15-CA01). La medición es sobre la serialización completa por solicitud, sumando todas las partes. Minimización previa: PHP construye el contexto con solo los campos autorizados del contrato (sin fragmentos innecesarios, sin datos del otro entorno, sin personas reales no publicadas, sin cargas completas de fuentes).

---

---

## 8. Pantallas y operación

Todas las pantallas son HTML/CSS/JS sin frameworks servidas por PHP, con sesión autenticada del operador único. Estilos comunes: separación visual real/DEMO (banda y rótulo «DEMO» en entorno demo), E5 rotulado «Sugerido por PREVERIX» distinguible de los hechos, E/V visibles y separados, estados vacíos con causa, y resultado vacío sin declaración de inexistencia (R-09-CA02).

### 8.1 Ficha e historial del expediente (R-10, R-11)
Muestra la versión activa (cliente, país, oferta, ruta, objetivo, idiomas, tres decisiones) con acceso al historial completo de versiones. P1 valida cliente, país, oferta y objetivo obligatorios. Edición: formulario que exige autor, motivo no vacío y versión esperada. El guardado usa la corrección atómica de ADR-002. Errores: campos obligatorios faltantes (se conservan los datos introducidos, R-10-CA05), conflicto de versión (R-11-CA03), segundo cliente rechazado (R-10-CA02). Estado vacío: expediente sin versiones muestra guía de creación. Núcleo caído (PHP/MySQL): pantalla de indisponibilidad sin simular persistencia (R-10-CA04).

### 8.2 Fuentes y evidencias (R-01, R-02, R-04, R-07)
Registro de fuente (URL/documento, tipo, autor/sección o «desconocido» explícito, fecha de consulta obligatoria, fecha del dato opcional) y de afirmaciones (sujeto, atributo, valor, fragmento, fuente principal, respaldos adicionales, naturaleza). Validaciones en línea: rechazo de afirmación sin fuente (INV-1), cargo sin título original y de cualquier fila simulada sin `codigo_demo` válido. Panel de corroboración E3: selección de dos fuentes de dominios distintos y registro de la revisión de independencia (autor y fecha, R-04-CA01). Estados vacíos: «sin fuentes registradas»; «sin afirmaciones para esta fuente». Errores con causa específica por código de validación.

### 8.3 Directorio y mapa (R-06, R-09)
Agrupación por familia/nivel con filtros por intersección (familia, nivel, E1–E7, V1–V3). Cada cargo muestra título original/idioma/traducción, titular o «titular no registrado», vínculos, respaldos y E/V. Filtro inválido: rechazo con causa y vista previa sin aplicar (R-09-CA06). Aislamiento bidireccional demo/real (R-09-CA04). Sin filtros: todos los cargos del entorno activo (R-09-CA07). Resultado vacío: filtros aplicados + «la ausencia de resultados no implica inexistencia». MySQL caído: indisponibilidad informada sin directorio parcial (R-09-CA08). No hay organigrama interactivo ni pertinencia/autoridad derivadas de jerarquía (exclusión C3).

### 8.4 Extracción y revisión de propuestas (R-08, R-12)
Paso 1: selección de fuente registrada y pegado del texto permitido (contador de caracteres; >8 000 bloquea con causa). Paso 2: envío al adaptador IA (o registro manual). **Paso 3:** lista de propuestas (persistidas en `propuesta`) con fragmento resaltado en el texto, estado sugerido, motivo, procedencia (operación/intento IA o manual) y advertencias; botones aprobar/rechazar con motivo obligatorio (no solo espacios, R-12-CA08). Al aprobar, PHP calcula la clasificación definitiva E/V y la muestra junto al estado sugerido, con las diferencias explicadas. Propuestas rechazadas quedan íntegras en historial (R-12-CA03). Instrucciones detectadas en el texto: aviso «tratado como dato no confiable» (R-08-CA01).

### 8.5 Matriz y auditoría (R-03, R-13)
Las nueve celdas con aplicabilidad, prioridad, estado de investigación y causa; las de prioridad baja (M4, M7) visibles con su rótulo. Botón «Auditar» ejecuta el cálculo determinista PHP; muestra referencias por celda (versiones) y las tareas correctivas con su prioridad. Apoyo IA de redacción opcional, marcado `redaccion_ia` y revisable. Resultado parcial: banner con la causa (sin IA/MCP/n8n/presupuesto) y confirmación de que la auditoría es determinista (R-13-CA01/CA02). Leyenda fija: «Con evidencia útil = cobertura documental; no exhaustividad ni autoridad de compra».

### 8.6 Plan R01 (R-05, R-14)

La pantalla tiene dos paneles separados que corresponden a dos entidades distintas del modelo: el **plan sugerido** (`plan_sugerido`, respuesta del estratega C6) y las **acciones del expediente** (`accion`, registradas por el operador).

**Panel A — Respuesta sugerida del estratega (plan_sugerido)**

Muestra el plan guardado por PHP tras validar el contrato C6: lista de pasos propuestos con cargo o «desconocido», canal o «desconocido», pertinencia (alta/media/baja + justificación), objeto de confianza por afirmación, fuentes con versión e inferencias rotuladas E5. El plan sugerido se muestra en estado «guardado» o «descartado» (con motivo). **Guardar o visualizar esta respuesta no registra ninguna acción ni actualiza ningún estado de acción** (R-14-CA02): la respuesta sugerida es una propuesta consultable, no un registro de acciones. Para descartar el plan, el operador actúa con motivo; descartar no elimina acciones ya incorporadas.

Contexto enviado visible para revisión del operador (qué se envió al proveedor y cuántos caracteres). Fallo del flujo C6 (MCP/n8n/IA): causa informada + modo manual disponible (R-14-CA07); sin plan determinista sustituto.

**Panel B — Acciones del expediente (accion)**

Muestra las acciones registradas en el expediente, creadas exclusivamente por intervención expresa del operador: (a) incorporadas desde un plan sugerido paso a paso mediante el botón «Incorporar como acción» de cada paso del Panel A, o (b) registradas manualmente desde el formulario de acción. **Ninguna acción se crea de forma automática**; el gesto del operador es obligatorio en cada caso (§3.2, «Incorporación expresa de una acción»).

Cada acción muestra: paso, cargo o «desconocido», canal o «desconocido», pertinencia (alta/media/baja + justificación), objeto de confianza (respaldos por afirmación con versión y evaluación citada), inferencias rotuladas E5, origen (`manual` o `plan_c6`), y estado actual (pendiente, en gestión, completado, bloqueado, no requerido). Las transiciones de estado son manuales, con autor, fecha y motivo obligatorios; el historial de transiciones se conserva íntegro sin borrar el estado anterior (R-14-CA04/CA08). R01 no se declara obtenido por marcar `completado` (ADR-002 §2.4).

### 8.7 Reporte HTML imprimible (R-14)
Generado por PHP, impreso a PDF desde el navegador (Decisión 3). Entorno real: secciones separadas hechos (E1 factuales), hipótesis (E5 rotuladas), testimonios (E7, rotulados como testimonio) y limitaciones (E6 con motivo, vacíos, conflictos, datos restringidos sin fuente oficial excluidos, R-14-CA03/CA10); advertencia visible junto a toda afirmación V2/V3 de que no acredita actualidad (R-14-CA09); exclusión total de DEMO (R-14-CA11). Entorno demo: reporte con marca de agua/banda «DEMO» en cada página. Cabecera: fecha de evaluación, versión de ficha, presupuesto IA consumido. Sin envíos, sin destinatarios, sin RFQ (R-14-CA02).

---

## 9. Seguridad y continuidad

### 9.1 Acceso del operador
Un único operador autorizado. Autenticación PHP: usuario + verificación de contraseña con algoritmo de hash moderno, sesión con cookie HttpOnly/Secure (HTTPS local), bloqueo tras reintentos y registro de accesos. Sin funciones de registro público. Las credenciales del operador viven en MySQL; las de integraciones en `.env`. No se exige separación de roles en este PMV (D0 D), pero toda aprobación queda registrada con operador, fecha y motivo.

**Corte manual D3, P1.** El esquema aprobado de D3 no incluye una tabla de operadores. P1 lee el usuario y el hash desde el `.env` local, verifica la contraseña en PHP y protege cada POST con sesión y CSRF. Aplica un límite de intentos por sesión y registra el resultado del acceso. Usa cookie Secure en HTTPS y admite HTTP para pruebas únicamente por loopback. La persistencia del operador en MySQL y el cierre de T-012 corresponden al diseño integral.

### 9.2 Secretos y configuración
`.env` (fuera de Git, en `.gitignore` desde el inicio) contiene `GEMINI_API_KEY`, `GROQ_API_KEY`, `GEMINI_MODEL`, `GROQ_MODEL`, credenciales MySQL (por entorno), `MCP_TOKEN`, `N8N_WEBHOOK_TOKEN` y `N8N_CALLBACK_TOKEN` (§6.2.2; los tres tokens son secretos locales distintos). Las claves de proveedores residen además, para su uso en n8n, en el almacén de credenciales local de n8n, nunca en el workflow exportable. Las claves son del servidor: nunca se envían al navegador, ni aparecen en logs, ni en historiales de ejecución de n8n. `properties.ini`-style de XAMPP u otros artefactos con credenciales no se suben al repositorio (ya detectado `passwords.txt` en el XAMPP local: no copiar su contenido a ninguna entrega).

### 9.3 Protección ante instrucciones incrustadas (INV-7)
El texto de fuentes y toda salida IA son **datos**: (a) el prompt del extractor/estratega es fijo, construido por PHP, y el texto de fuente viaja como campo de datos, no como instrucción; (b) las respuestas se validan contra el contrato JSON y el fragmento se busca literalmente; (c) ninguna herramienta, archivo o comando se ejecuta a partir de contenido externo; (d) contenido con patrones de instrucción se reporta como advertencia, sin obedecerse (R-08-CA01, R-14-CA05); (e) el MCP no acepta SQL libre y sus parámetros son enumerados acotados. Los desconocidos no se completan por suposición.

### 9.4 Minimización
Antes de guardar, PHP valida las restricciones de datos (sin redes sociales, sin correos/teléfonos, sin personas reales no publicadas, DEMO rotulado). Antes de enviar a IA, PHP minimiza el contexto a los campos del contrato (IDs, títulos, E/V y fragmentos acotados) y aplica el límite de 8 000 caracteres a la serialización total.

**Registros operativos.** Los historiales de n8n y los registros de aplicación, proveedor e intento contienen exclusivamente los metadatos autorizados en §§6.2.5 y 7.2.3. La causa visible se registra como código y detalle seguro generado por PHP. El cuerpo de la respuesta, el contexto enviado, las cabeceras y las credenciales quedan fuera de estos registros.

**Evidencia de una salida C4 rechazada (R-12-CA06).** PHP guarda una copia de auditoría del cuerpo de la respuesta en un registro restringido de MySQL, separado de los registros operativos y de las tablas de propuestas y afirmaciones. La vincula con la operación y el intento ya registrados por PHP, dentro de su expediente y base DEMO o real, y anota fecha, código de rechazo e índice o campo afectado cuando pueda determinarlo. Usa los identificadores de la solicitud registrada para asignar el entorno incluso si la respuesta contiene identificadores erróneos o carece de JSON válido.

La copia conserva la salida como texto no ejecutable, incluido el JSON malformado que explica el rechazo. Antes de guardarla, PHP enmascara secretos, datos prohibidos y cargas completas de fuentes o del expediente que el proveedor haya devuelto. Marca las omisiones sin incluir su valor original y, si no puede separar con seguridad un segmento, omite ese segmento completo dejando constancia. La copia no incorpora el prompt, el contexto enviado, las cabeceras ni el texto original de la fuente como anexos. La consulta exige sesión PHP del operador autorizado y coincidencia con el expediente y entorno activos. Una entrega repetida del mismo intento mantiene una sola copia y el rechazo registrado.

### 9.5 Continuidad
Matriz de disponibilidad (con PHP/MySQL operativos, R-13-CA01):

| Escenario | Efecto | Alternativa |
| --- | --- | --- |
| Gemini sin cuota (confirmado) | C4/C6 usan Groq un intento, con aviso visible | Manual si Groq también falla |
| Gemini/Groq sin Internet o fallidos | Extracción y estratega IA caídos con causa | Registro manual, auditoría PHP, reporte |
| MCP caído | Flujo C6 caído con causa, **antes de reservar/consumar presupuesto IA** | Registro manual del plan (R-14-CA07) |
| n8n caído | Flujo C6 caído con causa | Ídem; C4/C5 no dependen de n8n (sección 2.4, flujo B/C) |
| Presupuesto 20 agotado | Sin envíos a ningún proveedor | Manual + auditoría determinista + reporte |
| PHP o MySQL caídos | Núcleo indisponible | Comunicar error; sin persistencia aparente (R-10-CA04) |

Las funciones manuales con PHP/MySQL (ficha, registro, revisión, correcciones versionadas, directorio, auditoría determinista, plan manual, reporte) permanecen en todos los escenarios de IA/MCP/n8n. No se agrega generación determinista automática del plan (ampliación pendiente de decisión, no incorporada).

### 9.6 Arranque local (pendiente de versión)
Secuencia documental propuesta (a concretar en tasks.md tras verificar versiones): XAMPP/Apache, MySQL Server (instancia requerida, independiente del MariaDB detectado en XAMPP), servidor MCP Python (entorno virtual con SDK MCP, stdio), n8n local, importación del flujo C6, `.env` configurado y creación de bases `preverix_demo`/`preverix_real` en MySQL.

---

## 10. Verificación y trazabilidad

Escenarios de comprobación por elemento: **no se afirma que se hayan ejecutado**; son las pruebas previstas para tasks.md.

### 10.1 Requisito → elementos de diseño

| Requisito | Elementos concretos de este diseño | Escenario de comprobación |
| --- | --- | --- |
| R-01 | `afirmacion_version.fuente_principal_id` NOT NULL + FK; validador PHP (§4, ADR-001); `afirmacion_fuente` con garantía de ≥1 asociación | Guardar afirmación sin fuente → 0 inserciones + error; ID inexistente/otro entorno → rechazo |
| R-02 | Tablas `cargo`/`persona`/`vinculo`; `vinculo.cargo_id` NULL; campos `titulo_original/idioma/traduccion` | Cargo sin titular guardado; persona sin campo cargo; traducir no altera el original; vacante solo con E1 oficial |
| R-03 | Algoritmo §4.4 (fases 1–4); `celda_matriz` con UNIQUE(expediente, familia, nivel); `afirmacion_celda` como asociación explícita; cálculo PHP determinista | Celda con un registro E1/V1 útil y otro en conflicto → «En conflicto»; celda vacía → «Sin investigar»; M7 genera tarea baja |
| R-04 | `afirmacion_fuente.revisada_independencia`; detección de dominios/origen común; precedencia §4.1 | Dos copias del mismo original → E3 denegado; fuentes oficiales contradictorias → E6 con motivo; hipótesis con fuente oficial → E5 |
| R-05 | Contrato C6 `confianza` por afirmación; `es_inferencia`/rótulo E5; `pertinencia` separada | Paso sin respaldo → `disponible=false` con causa y fuentes vacías; E5 visible y separado en plan/reporte |
| R-06 | `fuente.fecha_consulta/fecha_dato/fecha_tipo`; `afirmacion_version.fecha_efectiva_atributo`; `evaluacion.vigencia_v`; cálculo §4.2 | Sin fecha → V2 «fecha no disponible»; publicación 2026/vínculo 2023 → V2; fecha futura → rechazo; 12/24 meses exactos |
| R-07 | `codigo_demo` con prefijo `DEMO-` en toda fila simulada, en todas las tablas; sin columnas de contacto; bases separadas; reporte excluye DEMO | Fila sin código, con prefijo inválido o marcada solo por `es_demo` → rechazo; filtros sin cruce de entorno; reporte real sin datos DEMO |
| R-08 | Validador de contrato C4; fragmento localizable; texto como dato (§9.3) | Instrucción incrustada ignorada y reportada; JSON inválido → 0 propuestas con causa |
| R-09 | Pantalla 8.3; filtros por intersección; aislamiento bidireccional | Filtro combinado solo coincidencias; vacío con filtros visibles; MySQL caído sin directorio parcial |
| R-10 | `expediente`/`expediente_version`; cliente único por entorno | Segundo cliente rechazado; ficha consultable tras guardar; núcleo caído sin versión fantasma |
| R-11 | Series versionadas + puntero activo verificado por identidad (§3.3.2) + transacción atómica + `operacion_id` idempotente (ADR-002) | Corrección conserva la anterior íntegra; dos correcciones simultáneas → 1 confirmación y 1 conflicto; repetición sin nueva versión |
| R-12 | Tabla `propuesta` y aprobación atómica §3.2; aceptación de lote §5.1; evidencia restringida de salidas rechazadas §9.4 | Lote mixto DEMO con un fragmento inválido después de uno válido → cero propuestas nuevas, causa visible y copia de auditoría consultable solo en el expediente/entorno autorizado; verificar enmascaramiento y ausencia del cuerpo en registros operativos. Propuesta válida → persistencia sin afirmación; aprobación con vínculo y E/V recalculados; rechazo humano en historial; motivo vacío bloquea. |
| R-13 | Núcleo determinista §4.4; contrato C5 sin IA; presupuesto §7.2 | Auditoría sin IA produce el mismo contrato; presupuesto agotado sin envíos; parcialidad con causa registrada |
| R-14 | Contrato C6; `accion` con cinco estados; `accion_respaldo` (versión + evaluación citada por afirmación) y `accion_historial` (solo inserción); `reporte.evaluaciones_citadas`; reporte 8.7 | Plan cita versiones exactas y `evaluacion_id`; fallo MCP/n8n → modo manual sin plan determinista; reporte separa hechos/hipótesis/testimonios/limitaciones |
| R-15 | `intento_ia`/`presupuesto_ia` (reserva y consumo separados)/`operacion_ia`; `autorizacion_envio` un solo uso (§6.2); clasificación de agotamiento (§6.2.4); respuesta tardía descartada | Agotamiento confirmado → 1 envío Groq + aviso; 429 aislado → sin respaldo; 19+1 → sin Groq (tope `consumidos + reservados ≤ 20`); reserva abandonada sin consumo; respuesta tardía sin duplicado |

### 10.2 Invariante → elemento y escenario

| Invariante | Elemento de diseño | Escenario |
| --- | --- | --- |
| INV-1 | `fuente_principal_id` y `propuesta.fuente_id` NOT NULL + FK + validador PHP (§4, ADR-001) | Intento de guardado sin fuente por cualquier vía (manual, C4, C6) → rechazo en ambas capas |
| INV-2 | `cargo.titulo_original/idioma/traduccion` | Editar traducción no cambia el original; cargo sin título original rechazado |
| INV-3 | Entidades separadas; `vinculo.cargo_id` NULL | Cargo sin titular persiste; persona sin cargo persiste |
| INV-4 | `fuente.fecha_consulta` NOT NULL, `fecha_dato` NULL | Fuente sin fecha de consulta rechazada; con fecha_dato vacía aceptada |
| INV-5 | `evaluacion.estado_e`/`vigencia_v` dominios, con `id` identificado | Toda afirmación lista con E y V; E5 rotulado en directorio/plan/reporte |
| INV-6 | Series inmutables, puntero único verificado por identidad (§3.3.2), transacción atómica, `accion_historial` de solo inserción | UPDATE directo de una versión imposible por el mecanismo de escritura; conflicto de versión ante edición concurrente; transición de acción conserva el estado anterior |
| INV-7 | Prompts fijos, validación JSON, fragmento literal, MCP sin SQL libre | Instrucción en fuente/JSON no altera reglas ni ejecuta herramientas |
| INV-8 | `codigo_demo` obligatorio y con prefijo `DEMO-` en toda fila simulada de cualquier tabla; ausencia de columnas de contacto | Rechazo de toda fila simulada sin código o con `es_demo` como único marcador; no existe campo donde persistir un teléfono |

---

## 11. Decisiones de diseño registradas

1. **MySQL Server como único motor admitido:** ambas bases, `preverix_demo` y `preverix_real`, se crean y operan en MySQL; MariaDB incluido con el XAMPP detectado no satisface la decisión.
2. **Extractor directo en PHP** (sección 2.4 flujo B): C4 y apoyo C5 usan el adaptador IA del núcleo, sin n8n/MCP; n8n solo para C6. Reduce puntos de fallo de la extracción y mantiene a PHP como autoridad.
3. **Evaluación E/V como snapshot inmutable identificado** (`evaluacion` con `id` y `evaluacion_tipo`), no como columna mutable de la versión: separa historial de vigencia (ADR-002 §2.3) y permite reevaluar sin sobrescribir; plan y reporte citan `evaluacion_id` concreto.
4. **Propuestas persistidas sin afirmación** (`propuesta`): fuente y fragmento obligatorios desde la llegada (ADR-001), procedencia (operación/intento IA o manual), revisión propia y vínculo 1 a 1 con la versión creada al aprobar (transacción atómica §3.2).
5. **Sujeto no polimórfico:** una FK por tipo de sujeto con regla «exactamente uno» validada por PHP y respaldada por CHECK en MySQL 8.0.16 o posterior (§1.2).
6. **Asociación celda–afirmación explícita** (`afirmacion_celda` con motivo), en lugar de recalcular pertinencia por jerarquía en cada auditoría.
7. **Conflicto evaluado a nivel de celda antes que la utilidad** (resolución K-02, §4.4 fase 1).
8. **Autoridad de compra como entidad documentada** (`autoridad_compra`) ligada a una afirmación versión, jamás derivada de jerarquía.
9. **Canal como entidad propia** (`canal`) con fuente oficial, sin correos/teléfonos en ninguna parte del modelo.
10. **Respaldos de acción normalizados** (`accion_respaldo`: versión + evaluación citada + justificación) e **historial de acción de solo inserción** (`accion_historial`), en lugar de una columna JSON opaca.
11. **Reporte con evaluaciones citadas** (`reporte.evaluaciones_citadas`) para reconstruir el sustento E/V exacto de cada salida impresa.
12. **Búsqueda manual anotada** (`busqueda_manual`) para distinguir «Sin investigar» de «Sin evidencia suficiente».
13. **Transporte MCP stdio local** con token de `.env`; sin puerto expuesto a red.
14. **Reserva de presupuesto con bloqueo transaccional del contador** por expediente (serializa concurrencia).

## 12. Pendientes y datos técnicos no verificados

| Pendiente | Estado | Destino |
| --- | --- | --- |
| Motor D3: MySQL Community Server 8.4.13 con InnoDB (§1.2) | Pendientes la conexión autenticada de PHP y la comprobación de las restricciones después de instalar el esquema. | T-005, T-019 y tech.md |
| Versiones de PHP, Python, SDK MCP, n8n, XAMPP (panel) | Por verificar con los métodos de tech.md | tech.md |
| Modelos Gemini y Groq exactos y verificación del contrato JSON de cada uno; **compatibilidad del cliente MCP de n8n con stdio** (§6.2.5) y versión de n8n | Pendiente; no se fijan identificadores ni se afirma que funciona | tech.md |
| Equipo, integrantes y responsabilidades | Pendiente, no bloquea el diseño | README |
| Nombre del D0 (`D0_PREVERIX.md` vs `D0.md`) en steering/validación | Diferencia documental detectada | Revisión editorial del equipo |
| Instalación/despliegue del flujo n8n (no se generó workflow importable) | Pendiente por diseño; a planificar en tasks.md | tasks.md |
| Evidencia real de Las Bambas | Ninguna inventada; se registrará con fuentes y fechas durante la investigación autorizada | Entorno `preverix_real` |

## 13. Verificación del alcance de este documento

- Se generó únicamente `.kiro/specs/preverix-pmv/design.md`; no se modificaron requirements.md, steering, ADR ni validacion.md.
- No se escribió código de implementación, SQL ejecutable ni workflows importables.
- No se inventaron fuentes, hechos de Las Bambas, versiones, modelos ni resultados.
- No se agregó generación determinista automática del plan (ampliación pendiente de decisión del equipo).
- Stack y exclusiones vigentes conservados; Groq solo como respaldo por agotamiento confirmado.

### 13.1 Registro de revisión del modelo (correcciones de esta iteración)

Revisión documental; ninguna comprobación se ha ejecutado. Sin contradicciones que exijan modificar requisitos o ADR: la persistencia pre-aprobación de propuestas ya estaba exigida por R-12-CA01 y la identidad del sujeto por FK es materialización del ADR-001 (no basta una tabla intermedia que permita cero filas); ambos se implementan dentro del alcance aprobado.

| Cambio | Sección |
| --- | --- |
| Tabla `propuesta` con fuente obligatoria, fragmento, estado sugerido, procedencia, revisión y vínculo 1 a 1 con la versión creada al aprobar | 3.2 |
| Transacción atómica de aprobación propuesta → afirmación (9 pasos, con E/V recalculados por PHP) | 3.2 |
| Referencia polimórfica eliminada: una FK por tipo de sujeto + regla «exactamente uno» (PHP + CHECK en MySQL 8.0.16+) | 3.2, 3.3.1 |
| `afirmacion_celda` como asociación explícita celda–afirmación con motivo | 3.2 |
| `accion_respaldo` (respaldos múltiples con versión y evaluación citada) y `accion_historial` (solo inserción) | 3.2 |
| `reporte` con `evaluaciones_citadas` | 3.2, 3.3.3 |
| Pertenencia del puntero activo a la identidad, y coincidencia expediente/entorno en toda referencia | 3.3.2 |
| Evaluaciones E/V identificadas y citadas; reevaluación temporal vs corrección de contenido/clasificación | 3.3.3, 3.3.4 |
| Fuentes y respaldos históricos inmutables (solo inserción; sin borrado de referenciadas) | 3.3.5 |
| División explícita de garantías base de datos vs PHP | 3.3.6 |
| ER actualizado con las nuevas entidades y relaciones | 3.1 |
| Trazabilidad actualizada (R-03, R-11, R-12, R-14; INV-1, INV-5, INV-6) | 10.1, 10.2 |

### 13.2 Registro de revisión de contratos, autorización n8n y presupuesto (correcciones de esta iteración)

Revisión documental; ninguna comprobación se ha ejecutado. Sin cambios en requirements.md, steering ni ADR.

| Cambio | Sección |
| --- | --- |
| Convenciones comunes de contratos: identificadores unificados, envolvente obligatoria, política de campos adicionales cerrada, tipos/cotas, y separación explícita validación estructural vs comprobaciones semánticas de PHP | 5.0 |
| C4: esquemas, ejemplos DEMO y catálogo de errores; rechazo íntegro del lote antes de persistir propuestas y conservación de la salida con acceso restringido y datos minimizados | 5.1, 6.3, 7.2.3, 9.4 y 10.1 |
| C5: salida con las **nueve celdas M1–M9** completas (ejemplo DEMO coherente, M9 en conflicto y M2/M8 con evidencia útil), subcontrato del apoyo IA de redacción y ejemplos de error | 5.2 |
| C6: esquemas con contexto autorizado de entrada; regla semántica de que **toda referencia devuelta existe en la entrada** (`REFERENCIA_FUERA_CONTEXTO`); ejemplos DEMO de entrada, salida (3 pasos con referencias existentes) y error | 5.3 |
| Autorización PHP–n8n por envío físico: `autorizacion_envio` de un solo uso con TTL, webhook local con `N8N_WEBHOOK_TOKEN`, callback con `N8N_CALLBACK_TOKEN`, `prompt_hash`, secuencia de 8 pasos, clasificación de fallos y comunicación de agotamiento confirmado | 6.2 |
| Conexión n8n–MCP por stdio con compatibilidad **declarada pendiente** y alternativa dentro del stack sujeta a decisión | 6.1, 6.2.5 |
| Separación reserva/consumo del presupuesto (dos contadores, tope conjunto 20), reserva abandonada (TTL/anulación sin consumo), recepción no confirmable (consumo sin reenvío), caso 19+1 sin Groq, máquina de estados del intento | 7.2, 3.2 |
| Orden del flujo C6 corregido: lectura MCP antes de reservar; fallo de MCP sin costo de presupuesto | 2.4, 6.2.3 |
| Idempotencia, concurrencia y respuestas tardías consolidadas (resultado único por `operacion_id`, `descartado` sin cupo ni persistencia) | 7.2.3 |

### 13.3 Registro de revisión de vigencia, acciones y coherencia documental (correcciones de esta iteración)

Revisión documental; ninguna comprobación se ha ejecutado. Sin cambios en requirements.md, steering ni ADR.

| Cambio | Sección | Evidencia en el diseño |
| --- | --- | --- |
| §4.2 reescrito: tabla de tres fechas con columna «Rol en el cálculo» separada; párrafo de «Prioridad de la fecha base» que explicita cuándo se usa fecha efectiva, cuándo fecha del documento y cuándo no hay fecha base | 4.2 | Tabla «Fecha / Vive en / Rol en el cálculo»; párrafo «Prioridad de la fecha base» |
| §4.2.1 reescrito como decisión ordenada con párrafo introductorio de precedencia; condiciones de cada regla reformuladas con «(No aplica ninguna de las reglas 1–N)» para disjunción explícita; regla 5 desglosa tres subcasos (a)(b)(c) con causas distintas, eliminando la superposición con la regla 4 | 4.2.1 | Tabla de 5 reglas con columnas Orden / Regla / Condición exacta / Resultado; párrafo «Garantías del diseño» |
| §4.2.2 ampliado a 9 casos con columna «Regla»; C2 precisa «sin fragmento que respalde actualidad»; C4 añade fecha base explícita (5 meses); C7 reclasificado a subcaso 5(b) «actualidad no respaldada»; C8 actualiza causa; C9 añadido: fecha_efectiva=2023 + fecha_dato=2026 → V3 por regla 2 | 4.2.2 | Tabla de 9 casos C1–C9 |
| §4.2.3 reescrito: referencia errónea «regla 6 de reglas-preverix» corregida a «POL-VIG-01, §4.2»; ejemplo ampliado a tres casos explícitamente referenciados (C3/C9, C7, C6); se explicita que C9 produce V3 con o sin fragmento de actualidad porque la fecha base es la fecha efectiva del atributo | 4.2.3 | Tres viñetas con etiquetas «Caso C3/C9», «Caso C7», «Caso C6» |
| §4.3 verificado sin cambios: M6 prioridad alta y M7 aplica=Sí (P-01) prioridad baja ya presentes y correctos | 4.3 | Tabla M1–M9; párrafo de cierre |
| §8.6 reescrito con dos paneles separados: Panel A (plan_sugerido, respuesta del estratega) y Panel B (accion, acciones del expediente); Panel A declara explícitamente que guardar o visualizar la respuesta no registra ninguna acción ni actualiza estados de acción (R-14-CA02); Panel B describe la intervención expresa del operador como única vía de creación de acciones | 8.6 | Encabezados «Panel A» y «Panel B»; frase «Guardar o visualizar esta respuesta no registra ninguna acción» |
| Referencias de sección `3.3.X` sin `§` corregidas a `§3.3.X` en 12 ubicaciones: tablas de entidades, transacción de aprobación atómica, §10.1 (R-11), §10.2 (INV-6), §13.1 | 3.2, 3.3.2, 10.1, 10.2, 13.1 | Instancias de `§3.3.1`–`§3.3.6` en contexto de referencia |

**Pendientes reales (no resueltos en esta iteración, sin modificar requirements.md ni ADR):**

| Pendiente | Estado | Destino |
| --- | --- | --- |
| Motor de BD: MySQL Server definido; el XAMPP local solo acredita MariaDB 10.4.32 | Provisionar y verificar conexión MySQL efectiva; MariaDB no satisface la decisión | T-001, T-005 y tech.md |
| Versiones de PHP, Python, SDK MCP, n8n, XAMPP | Por verificar con los métodos de tech.md | tech.md |
| Modelos Gemini y Groq; compatibilidad cliente MCP de n8n con stdio (§6.2.5) | Pendiente; no se fijan identificadores ni se afirma que funciona | tech.md |
| Equipo e integrantes | Pendiente, no bloquea el diseño | README |
| Nombre del D0 (`D0_PREVERIX.md` vs `D0.md`) en steering/validación | Diferencia documental detectada (§1.4) | Revisión editorial del equipo |
| Instalación/despliegue del flujo n8n | Pendiente por diseño | tasks.md |
| Evidencia real de Las Bambas | Ninguna inventada | Entorno `preverix_real` |

---

La revisión original de design.md terminó aquí; la sección siguiente registra decisiones posteriores.

### 13.4 Actualización de decisiones de motor y código DEMO

Esta actualización fijó MySQL Server como único motor admitido y amplió R-07/INV-8 a toda fila simulada. El D3 precisó la separación entre entorno y naturaleza de la fila, y aprobó la versión objetivo en §1.2.

### 13.5 Enmiendas del Documento 3

§3.4 delimita el esquema manual, la mezcla de filas reales y simuladas en DEMO, el origen obligatorio de la evidencia y el historial derivado. §3.2 y §8.1 incorporan el país obligatorio de la ficha. La bitácora registra el antes, el ahora y el motivo de cada cambio en su bloque D.

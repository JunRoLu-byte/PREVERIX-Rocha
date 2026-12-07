# Implementation Plan: PREVERIX PMV

## Alcance

El plan conserva C1 Expediente, C2 Evidencias, C3 Directorio y mapa, C4 Extractor, C5 Auditor y C6 Estratega con reporte HTML imprimible, conforme a R-01–R-15 e INV-1–INV-8. Los grupos ordenan el contenido por función. Para ejecutar el plan, la programación sigue las oleadas, las dependencias y los bloqueos de cada tarea. Todas las comprobaciones documentadas son previstas.

Fuentes de contexto: `requirements.md`, `design.md`, [D0](../../../docs/D0.md), [product.md](../../steering/product.md), [reglas-preverix.md](../../steering/reglas-preverix.md), [structure.md](../../steering/structure.md), [tech.md](../../steering/tech.md), [ADR-001](../../../docs/adr/ADR-001-fuente-obligatoria.md), [ADR-002](../../../docs/adr/ADR-002-historial-inmutable.md) y [validacion.md](../../../docs/validacion.md).

## Grafo de dependencias y oleadas

Cada flecha va del prerrequisito a la tarea que lo consume. Una tarea puede comenzar cuando sus prerrequisitos terminaron y sus bloqueos se cerraron. Las oleadas indican el primer orden posible según el grafo.

```mermaid
graph TD
  T001["T-001 Inventario de motor BD, XAMPP y PHP"]
  T002["T-002 Verificar Python y SDK MCP"]
  T003["T-003 Decisión y comprobación del transporte n8n–MCP"]
  T004["T-004 Calificación real de Gemini y Groq para C4"]
  T005["T-005 Decisión del equipo sobre el motor exigido"]
  T006["T-006 Configuración local de MCP y n8n"]
  T007["T-007 Configuración de credenciales y modelos candidatos de IA"]
  T008["T-008 Calificación real de Gemini y Groq para C6"]
  T009["T-009 Calificación y verificación real del apoyo opcional de C5"]
  T010["T-010 Bases DEMO/real y permisos iniciales de PHP"]
  T011["T-011 Configuración básica PHP/base de datos"]
  T012["T-012 Autenticación del operador (PHP)"]
  T013["T-013 Esquema grupo 1: expediente, expediente_version, fuente, organizacion, sede, canal"]
  T014["T-014 Esquema grupo 2: cargo, persona, vinculo, equivalencia_bilingue"]
  T015["T-015 Esquema grupo 3: afirmaciones, versiones, respaldos, revisiones y evaluaciones"]
  T016["T-016 Esquema grupo 4: celda_matriz, afirmacion_celda, busqueda_manual, autoridad_compra"]
  T017["T-017 Esquema grupo 5: ingesta, propuesta, descarte, identidad e IA"]
  T018["T-018 Esquema grupo 6: accion, accion_respaldo, accion_historial, plan_sugerido, reporte"]
  T019["T-019 Cierre de FKs diferidas, integridad y permisos por tabla"]
  T020["T-020 C1 Expediente — CRUD de ficha y corrección atómica (ADR-002 §2.2)"]
  T021["T-021 C2 Fuentes y fechas diferenciadas"]
  T022["T-022 C2 Cargo, Persona y Vínculo separados"]
  T023["T-023 C2 Afirmaciones — registro manual con evaluación E/V"]
  T024["T-024 Correcciones versionadas (ADR-002)"]
  T025["T-025 Corroboración E3 — panel de revisión de independencia"]
  T026["T-026 Búsquedas manuales anotadas y asociación afirmacion_celda"]
  T027["T-027 Plan manual y recomendaciones sin respaldo suficiente"]
  T028["T-028 Declaración de vacancia documentada"]
  T030["T-030 Algoritmo E/V en PHP — precedencia §4.1 y POL-VIG-01 §4.2.1"]
  T031["T-031 Algoritmo estado de celda §4.4 — fases 1–4 deterministas"]
  T032["T-032 Configuración inicial M1–M9"]
  T033["T-033 C3 Directorio y mapa"]
  T034["T-034 Autoridad de compra y equivalencia bilingüe"]
  T035["T-035 Aislamiento y minimización compartidos en PHP"]
  T040["T-040 Adaptador PHP para envío directo a Groq"]
  T041["T-041 Contrato C4 local con rechazo íntegro de la salida"]
  T042["T-042 Propuestas pre-aprobación (§3.2)"]
  T043["T-043 Aprobación atómica propuesta → afirmación"]
  T044["T-044 Revisión humana de propuestas (pantalla §8.4)"]
  T045["T-045 Contrato C5 determinista sin IA"]
  T046["T-046 Apoyo IA opcional de C5 y validación local"]
  T047["T-047 Política y conexión de respaldo Gemini"]
  T048["T-048 Recorrido directo C4"]
  T050["T-050 Servidor MCP Python — 5 herramientas de solo lectura"]
  T051["T-051 Coordinación n8n C6 — autorización por envío físico"]
  T052["T-052 Flujo C6 integrado con MCP, n8n y ambos proveedores"]
  T053["T-053 Presupuesto compartido, transición atómica de envío y liberación segura"]
  T055["T-055 Continuidad y registro consultable de parcialidad"]
  T060["T-060 Validación local del contrato C6 en dos pasadas"]
  T061["T-061 plan_sugerido separado de accion"]
  T062["T-062 Incorporación expresa de acción (§3.2)"]
  T063["T-063 Historial de acciones (accion_historial de solo inserción)"]
  T064["T-064 Reporte HTML imprimible (§8.7)"]
  T070["T-070 Verificación por criterio R-01 a R-15"]
  T071["T-071 Comprobaciones de INV-1 a INV-8 (escenarios de §10.2)"]
  T072["T-072 Continuidad ante fallos (escenarios §9.5)"]
  T073["T-073 Actualización de trazabilidad, README y validacion.md"]

  T002 --> T003
  T006 --> T003
  T007 --> T004
  T040 --> T004
  T041 --> T004
  T001 --> T005
  T011 --> T006
  T011 --> T007
  T007 --> T008
  T053 --> T008
  T060 --> T008
  T007 --> T009
  T046 --> T009
  T055 --> T009
  T005 --> T010
  T011 --> T010
  T001 --> T012
  T010 --> T012
  T011 --> T012
  T010 --> T013
  T013 --> T014
  T014 --> T015
  T015 --> T016
  T015 --> T017
  T016 --> T018
  T017 --> T018
  T013 --> T019
  T016 --> T019
  T017 --> T019
  T018 --> T019
  T012 --> T020
  T019 --> T020
  T032 --> T020
  T035 --> T020
  T019 --> T021
  T020 --> T021
  T030 --> T021
  T035 --> T021
  T014 --> T022
  T021 --> T022
  T035 --> T022
  T019 --> T023
  T021 --> T023
  T022 --> T023
  T026 --> T023
  T027 --> T023
  T030 --> T023
  T035 --> T023
  T023 --> T024
  T030 --> T024
  T024 --> T025
  T030 --> T025
  T016 --> T026
  T019 --> T026
  T020 --> T026
  T035 --> T026
  T018 --> T027
  T019 --> T027
  T020 --> T027
  T035 --> T027
  T022 --> T028
  T023 --> T028
  T030 --> T028
  T001 --> T030
  T024 --> T031
  T025 --> T031
  T026 --> T031
  T030 --> T031
  T016 --> T032
  T019 --> T032
  T035 --> T032
  T024 --> T033
  T028 --> T033
  T034 --> T033
  T035 --> T033
  T019 --> T034
  T023 --> T034
  T035 --> T034
  T001 --> T035
  T010 --> T035
  T011 --> T035
  T035 --> T040
  T053 --> T040
  T019 --> T041
  T035 --> T041
  T017 --> T042
  T019 --> T042
  T041 --> T042
  T053 --> T042
  T022 --> T043
  T024 --> T043
  T026 --> T043
  T030 --> T043
  T042 --> T043
  T012 --> T044
  T043 --> T044
  T031 --> T045
  T032 --> T045
  T040 --> T046
  T045 --> T046
  T047 --> T046
  T040 --> T047
  T041 --> T047
  T053 --> T047
  T060 --> T047
  T004 --> T048
  T044 --> T048
  T047 --> T048
  T055 --> T048
  T002 --> T050
  T006 --> T050
  T033 --> T050
  T045 --> T050
  T053 --> T050
  T003 --> T051
  T006 --> T051
  T050 --> T051
  T053 --> T051
  T008 --> T052
  T047 --> T052
  T051 --> T052
  T053 --> T052
  T055 --> T052
  T060 --> T052
  T061 --> T052
  T017 --> T053
  T019 --> T053
  T035 --> T053
  T027 --> T055
  T033 --> T055
  T045 --> T055
  T053 --> T055
  T064 --> T055
  T035 --> T060
  T018 --> T061
  T019 --> T061
  T053 --> T061
  T060 --> T061
  T027 --> T062
  T061 --> T062
  T027 --> T063
  T018 --> T064
  T024 --> T064
  T033 --> T064
  T045 --> T064
  T063 --> T064
  T047 --> T070
  T052 --> T070
  T062 --> T070
  T072 --> T070
  T033 --> T071
  T044 --> T071
  T062 --> T071
  T064 --> T071
  T027 --> T072
  T040 --> T072
  T045 --> T072
  T046 --> T072
  T047 --> T072
  T048 --> T072
  T050 --> T072
  T051 --> T072
  T052 --> T072
  T053 --> T072
  T055 --> T072
  T064 --> T072
  T070 --> T073
  T071 --> T073
  T072 --> T073
```

```json
{
  "waves": [
    {"wave":1,"tasks":["T-001","T-002","T-011"]},
    {"wave":2,"tasks":["T-005","T-006","T-007","T-030"]},
    {"wave":3,"tasks":["T-003","T-010"]},
    {"wave":4,"tasks":["T-012","T-013","T-035"]},
    {"wave":5,"tasks":["T-014","T-060"]},
    {"wave":6,"tasks":["T-015"]},
    {"wave":7,"tasks":["T-016","T-017"]},
    {"wave":8,"tasks":["T-018"]},
    {"wave":9,"tasks":["T-019"]},
    {"wave":10,"tasks":["T-032","T-041","T-053"]},
    {"wave":11,"tasks":["T-008","T-020","T-040","T-042","T-061"]},
    {"wave":12,"tasks":["T-004","T-021","T-026","T-027","T-047"]},
    {"wave":13,"tasks":["T-022","T-062","T-063"]},
    {"wave":14,"tasks":["T-023"]},
    {"wave":15,"tasks":["T-024","T-028","T-034"]},
    {"wave":16,"tasks":["T-025","T-033","T-043"]},
    {"wave":17,"tasks":["T-031","T-044"]},
    {"wave":18,"tasks":["T-045"]},
    {"wave":19,"tasks":["T-046","T-050","T-064"]},
    {"wave":20,"tasks":["T-051","T-055","T-071"]},
    {"wave":21,"tasks":["T-009","T-048","T-052"]},
    {"wave":22,"tasks":["T-072"]},
    {"wave":23,"tasks":["T-070"]},
    {"wave":24,"tasks":["T-073"]}
  ]
}
```

## Bloqueos del plan

| ID | Situación y condición de cierre | Alcance |
| --- | --- | --- |
| BLQ-01 | **Verificado para el núcleo manual (06/12/2026).** T-005 comprobó por PDO una instancia aislada de MySQL Community Server 8.4.13 y las restricciones CHECK del esquema. No se crean bases ni se ejecutan migraciones en MariaDB. T-019 aún debe probar los casos de integridad de la aplicación. | Creación y uso de las bases MySQL. El `.env` persistente se configura localmente; el evaluador de T-030 puede comprobar E/V con datos DEMO autocontenidos antes de las migraciones. |
| BLQ-02 | T-001 verifica PHP. T-002 verifica Python y SDK MCP de forma independiente. | PHP para sus consumidores. Python/SDK MCP para diagnóstico MCP, servidor MCP y verificaciones que usan la integración. |
| BLQ-03 | T-003 registra la decisión sobre el transporte y evidencia el intercambio n8n–MCP autenticado en las versiones objetivo, incluida una lectura DEMO y la denegación sin token válido. Una alternativa pendiente o una prueba fallida mantienen abierto el bloqueo. | T-051 y los recorridos que requieren la conexión n8n–MCP. T-050 comprueba las herramientas con el SDK de forma local. |
| BLQ-04 | La compatibilidad se cierra por componente con modelos, modo de salida y evidencia DEMO de ambos proveedores. T-004 cierra C4, T-008 cierra C6 y T-009 califica el apoyo opcional de C5. | T-048 requiere la calificación de C4 y T-052 la de C6. Si se habilita el apoyo real de C5, requiere su propia calificación. El núcleo manual, las comprobaciones locales de contratos y la conexión n8n–MCP se programan independientemente de los modelos. |

## Tareas

## Grupo 1 — Preparación del entorno

El inventario y la configuración se pueden preparar por separado. Las oleadas sitúan T-004, T-008 y T-009 tras su contrato local; T-009 se ejecuta si se habilita el apoyo real de C5.

### T-001: Inventario de motor BD, XAMPP y PHP

**Entregable:** Ficha de versiones locales con evidencia reproducible.

- [ ] Registrar la versión del panel XAMPP, la salida de versión del ejecutable y la identidad del motor y versión devueltos por la conexión objetivo. Distinguir la distribución instalada del motor efectivamente utilizado.
- [ ] Registrar la salida de `php -v` para el entorno del proyecto. Confirmar que la conexión objetivo reporta MySQL Server; una conexión a MariaDB no cumple el stack y debe corregirse antes de continuar.

**Dependencias:** ninguna

**Bloqueos:** ninguno

**Ref:** `design.md` §§1.2, 9.6, 12 y `tech.md` §Versiones.

**Terminado cuando:** La ficha registra versión del panel XAMPP, ejecutable de motor, motor efectivo de la conexión objetivo y versión de PHP; PHP queda identificado para BLQ-02 (PHP).

---

### T-002: Verificar Python y SDK MCP

**Entregable:** Inventario de Python y del SDK MCP en el entorno que usará el servidor.

- [ ] Ejecutar `python --version` en el entorno del servidor MCP y registrar la versión en `tech.md`
- [ ] Ejecutar `pip show mcp` (o equivalente) y registrar la versión del SDK MCP instalado
- [ ] Documentar si existe un entorno virtual activo para el servidor MCP

**Dependencias:** ninguna

**Bloqueos:** ninguno

**Ref:** `design.md` §§6.1, 12 y `tech.md` §Versiones.

**Terminado cuando:** Constan las versiones efectivas de Python y SDK MCP instalados, y el entorno virtual que los contiene. Esta evidencia cierra BLQ-02 (Python/SDK MCP).

---

### T-003: Decisión y comprobación del transporte n8n–MCP

**Entregable:** Decisión del equipo con evidencia reproducible del transporte elegido en la combinación objetivo de n8n y SDK MCP.

- [ ] Registrar versión exacta de n8n, cliente o nodo MCP, SDK de T-002 y configuración sin secretos. Usar un servidor MCP de diagnóstico con una herramienta de lectura y respuesta DEMO conocida, sin usar las herramientas del producto de T-050.
- [ ] Comprobar stdio, incluido el arranque local del proceso hijo. Si la combinación probada no funciona, registrar qué falló y someter a decisión streamable HTTP limitado a `127.0.0.1`. Obtener y registrar la decisión explícita del equipo sobre el transporte, incluido el arranque y la autenticación que se usarán.
- [ ] Ejecutar el diagnóstico en el transporte elegido. Desde el mismo cliente de n8n previsto para C6, autenticar la conexión, listar e invocar la herramienta, comparar la respuesta DEMO esperada y verificar la denegación con token ausente o inválido. Para HTTP, comprobar también que el servicio escucha solo en loopback. Registrar pasos, versiones y resultados en `tech.md`.

**Dependencias:** T-002, T-006

**Bloqueos:** BLQ-02 (Python/SDK MCP)

**Ref:** `design.md` §§6.1, 6.2.2, 6.2.5, 9.6 y 12. `tech.md` §Integraciones y contratos por diseñar.

**Terminado cuando:** BLQ-03 se cierra con la decisión vigente y evidencia de arranque, autenticación, lectura DEMO y denegación sin token válido sobre el transporte elegido y las versiones objetivo. Una alternativa pendiente, una prueba fallida o evidencia de otro cliente/transporte mantienen BLQ-03 abierto.

---

### T-004: Calificación real de Gemini y Groq para C4

**Entregable:** Evidencia DEMO de compatibilidad por proveedor y modo de salida para el contrato C4.

- [ ] Calificar con solicitudes DEMO a los modelos candidatos de T-007 usando el contrato local de T-041 y el transporte directo de T-040. Registrar modelo exacto, modo de salida, método y resultado en `tech.md`, sin claves ni cargas del expediente.
- [ ] Confirmar que el modelo y modo elegidos para Groq aceptan JSON Schema estructurado conforme al contrato. Con ambos proveedores, pasar la respuesta por el mismo validador PHP estructural y semántico de C4. Calificar la ruta de respaldo con agotamiento confirmado y HTTP 503 simulados en DEMO, bajo el control de T-053. Distinguir la compatibilidad observada de la causa simulada.

**Dependencias:** T-007, T-040, T-041

**Bloqueos:** ninguno

**Ref:** `design.md` §§5.0–5.1, 7.1 y 12. `tech.md` §Política Groq → Gemini del D0. R-15-CA08.

**Terminado cuando:** Hay evidencia conforme de ambos modelos y su modo de salida para C4. Esto cierra BLQ-04 para C4; la calificación de C6 y el apoyo opcional de C5 tienen sus propias tareas.

---

### T-005: Provisionar y verificar MySQL Server

**Entregable:** Conexión efectiva a MySQL Server y versión/configuración verificadas. La decisión de motor está cerrada: MariaDB no es alternativa.

- [x] Provisionar MySQL Server y configurar la conexión de la aplicación y las herramientas. Registrar la salida de `SELECT VERSION(), @@version_comment;` y comprobar que identifica MySQL, no MariaDB.
- [x] Usar una versión MySQL 8.0.16 o posterior que aplique restricciones `CHECK`; registrar la versión y confirmar que las restricciones estén habilitadas. T-019 prueba los casos cero, una y varias referencias junto con la validación PHP. [Manual de MySQL 8.0](https://dev.mysql.com/doc/refman/8.0/en/create-table-check-constraints.html).

**Evidencia (06/12/2026):** `tech.md`, verificación PDO de la instancia temporal MySQL Community Server 8.4.13; `information_schema` mostró 53 CHECK en DEMO y 59 en real. Las pruebas de comportamiento permanecen en T-019.

**Dependencias:** T-001

**Bloqueos:** BLQ-01

**Ref:** `design.md` §1.2 (motor definido), §3.2 (código DEMO), §3.3.1 (exactamente uno), §3.3.6 (garantías), §11 (decisiones) y §12 (provisión pendiente). `tech.md` §Stack exigido.

**Terminado cuando:** La conexión objetivo se identifica como MySQL Server con versión compatible y restricciones `CHECK` activas; la evidencia queda en `tech.md`. No se acepta MariaDB como cierre de BLQ-01.

---

### T-006: Configuración local de MCP y n8n

**Entregable:** Tokens y configuración local de integraciones con documentación de arranque.

- [ ] Configurar `MCP_TOKEN`, `N8N_WEBHOOK_TOKEN` y `N8N_CALLBACK_TOKEN` como secretos distintos fuera de Git. Documentar puntos locales de intercambio y mantener el mecanismo de transporte sujeto a T-003.

**Dependencias:** T-011

**Bloqueos:** ninguno

**Ref:** `design.md` §§6.1, 6.2.2, 6.2.5 y 9.2.

**Terminado cuando:** Tokens distintos en el entorno local, configuración de prueba disponible para T-003 y ausencia de secretos en artefactos rastreados.

---

### T-007: Configuración de credenciales y modelos candidatos de IA

**Entregable:** Configuración local del adaptador PHP y candidatos para verificación real.

- [ ] Configurar `GEMINI_API_KEY`, `GROQ_API_KEY`, `GEMINI_MODEL` y `GROQ_MODEL` fuera de Git y del navegador, con valores de modelo tratados como candidatos hasta su calificación por contrato en T-004, T-008 o T-009.
- [ ] Documentar que T-052 carga las claves en el almacén local de credenciales de n8n cuando se prepare el recorrido C6. Mantener las claves fuera de los workflows exportados y de sus historiales.

**Dependencias:** T-011

**Bloqueos:** ninguno

**Ref:** `design.md` §§6.2.2, 7.1, 9.2 y 12.

**Terminado cuando:** La configuración de prueba está disponible sin exponer secretos y distingue modelos candidatos de los calificados por contrato.

---

### T-008: Calificación real de Gemini y Groq para C6

**Entregable:** Evidencia DEMO de compatibilidad con el esquema C6 por proveedor.

- [ ] Usar un contexto DEMO autorizado y el contrato de T-060 para comprobar la compatibilidad de los modelos candidatos con la API y el modo estructurado que usará C6. Usar datos preparados localmente para aislar la prueba de contrato de la integración MCP/n8n de T-052.
- [ ] Verificar que Groq admite el JSON Schema elegido y pasar las dos respuestas por el mismo validador PHP, incluidas referencias de versión y evaluación. Registrar en `tech.md` resultado, modelo, modo y método por proveedor; la compatibilidad del nodo y el flujo se comprueba en T-052. Para la ruta de respaldo, usar agotamiento confirmado y HTTP 503 simulados en DEMO y el control de T-053, sin agotar la cuota real.

**Dependencias:** T-007, T-053, T-060

**Bloqueos:** ninguno

**Ref:** `design.md` §§5.0, 5.3, 6.2.3, 7.1 y 12. `tech.md` §Política Groq → Gemini del D0. R-15-CA08.

**Terminado cuando:** Ambos modelos tienen evidencia conforme para C6 con el mismo contrato PHP. Esto cierra BLQ-04 para C6, sin afirmar que el flujo integrado ya fue comprobado.

---

### T-009: Calificación y verificación real del apoyo opcional de C5

**Entregable:** Evidencia DEMO de compatibilidad y del recorrido directo cuando se habilite el apoyo IA de C5.

- [ ] Calificar los modelos de T-007 con el subcontrato de T-046. Comprobar soporte estructurado y validación PHP para ambos proveedores y registrar resultados, modelos y modo de salida en `tech.md`.
- [ ] Comprobar que el apoyo directo respeta la autorización, el presupuesto, la revisión humana y los estados deterministas. Usar agotamiento confirmado simulado en DEMO para ensayar el respaldo, en vez de agotar cuota real. Ante fallo o falta de compatibilidad, conservar la salida determinista con causa, sin habilitar el apoyo real.

**Dependencias:** T-007, T-046, T-055

**Bloqueos:** ninguno

**Ref:** `design.md` §§5.2, 5.2.3, 7 y 8.5. `tech.md` §§Operación, presupuesto y fallos, Política Gemini → Groq del D0. R-13-CA04 y R-15-CA08.

**Terminado cuando:** La evidencia por proveedor cierra BLQ-04 para habilitar el apoyo real de C5. Si el apoyo permanece deshabilitado, la verificación local de T-046 y la auditoría determinista siguen disponibles.

---

## Grupo 2 — Persistencia y acceso

T-013 a T-018 crean las tablas en las dos bases. Cada tabla persistente, incluidas las tablas de relación, versiones, auditoría, propuestas, operaciones e intentos de IA, incorpora `codigo_demo`: obligatorio y `DEMO-`-prefijado en cada fila de la base DEMO, NULL en real, con unicidad por tabla. `es_demo` no sustituye este código. T-019 valida la integridad y permisos.

### T-010: Bases DEMO/real y permisos iniciales de PHP

**Entregable:** Dos bases aisladas y cuentas locales de acceso controlado.

- [x] Preparar `preverix_demo` y `preverix_real` con las credenciales de PHP por entorno preparadas en T-011 y una cuenta separada para migraciones. Restringir la cuenta de aplicación a su entorno y delegar permisos por tabla a T-019, tras crear el esquema.

**Evidencia (06/12/2026):** esquema y semilla instalados con la cuenta de migración en instancia temporal; dos usuarios PHP distintos tuvieron solo `SELECT` sobre su base y se comprobó denegación de DDL y acceso cruzado. Los permisos de escritura continúan en T-019.

**Dependencias:** T-005, T-011

**Bloqueos:** BLQ-01

**Ref:** `design.md` §§2.2, 3.3.5, 9.1 y 9.2. ADR-001 §2.2.

**Terminado cuando:** Se identifican ambas bases y sus cuentas; PHP carece de DDL y cada entorno se limita a su propia base. Los permisos sobre tablas y vistas se completan en T-019 y T-050.

---

### T-011: Configuración básica PHP/base de datos

**Entregable:** Configuración local del núcleo y exclusión de secretos del repositorio.

- [x] Preparar `.env` y `.gitignore` para PHP y credenciales de conexión separadas de DEMO y real. Comprobar que los archivos de secretos se ignoran y que sus valores no están rastreados.
- [x] Mantener la configuración de PHP/base como único requisito de configuración para cargar el núcleo. T-006 agrega los secretos de integración local y T-007 agrega claves/modelos IA. Verificar la carga de configuración básica con esas variables ausentes y dejar la comprobación de la sesión y escritura a las tareas del núcleo.

**Evidencia (06/12/2026):** con un `.env` temporal ignorado, solo con variables MySQL (sin claves IA ni tokens), ambos comandos CLI conectaron y completaron las verificaciones. `.gitignore` excluye `.env` y `git ls-files` no lo registra. El archivo temporal se retiró; el usuario configura sus credenciales locales según README.

**Dependencias:** ninguna

**Bloqueos:** ninguno

**Ref:** `design.md` §§9.1, 9.2 y 9.6. `tech.md` §Operación, presupuesto y fallos.

**Terminado cuando:** PHP puede cargar la configuración de la base del entorno activo aunque no existan claves, modelos ni tokens externos. Los archivos de secretos constan como ignorados y ausentes del índice.

---

### T-012: Autenticación del operador (PHP)

**Entregable:** Acceso PHP de un operador con sesión protegida.

- [ ] Implementar el formulario de login con verificación de contraseña mediante algoritmo de hash moderno
- [ ] Configurar cookie de sesión con atributos HttpOnly y Secure
- [ ] Implementar bloqueo de acceso tras N intentos incorrectos y registrar los intentos
- [ ] Proteger todas las rutas del operador con redirección a login cuando no hay sesión activa.
- [ ] Verificar que no existe ninguna ruta de registro público
- [ ] Persistir las credenciales del operador único con hash en la base y validar el uso de HTTPS local; aplicar el control de sesión a las rutas del operador. Verificar el inicio de sesión con la configuración PHP/base de T-011 y con claves, modelos y tokens externos ausentes.

**Dependencias:** T-001, T-010, T-011

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** `design.md` §9.1. R-12-CA04 en conjunto con T-043/T-044.

**Terminado cuando:** acceso sin sesión → redirección a login; N logins incorrectos → bloqueo con registro; cookie con HttpOnly y Secure; sin registro público. Las credenciales del operador quedan bajo permisos restringidos en la base.

---

### T-013: Esquema grupo 1: `expediente`, `expediente_version`, `fuente`, `organizacion`, `sede`, `canal`

**Entregable:** Esquema base de expediente y directorio aplicado en las dos bases.

- [ ] Crear `expediente` con `id` PK, `entorno` (`demo`/`real`), `cliente` y `version_activa_id` nullable. T-019 cierra la FK del puntero.
- [ ] Crear `expediente_version` con PK `id`, FK `expediente_id`, `numero_version` con `UNIQUE(expediente_id, numero_version)`, `cliente`, `oferta`, `ruta`, `objetivo`, `idiomas` con español por defecto, `decision_1_profundidad`, `decision_2_desde_cero`, `decision_3_reporte_html` obligatorias, `autor`, `fecha_creacion`, `motivo` y FK nullable `version_anterior_id`.
- [ ] Crear `fuente` con PK `id`, FK obligatoria `expediente_id`, `tipo` (`oficial_cliente`, `externa`, `testimonio`, `prueba_demo`), `clase_evidencia` nullable e independiente (`oficial_cliente`, `declaracion_profesional`, `tercero`, `testimonio`, `insuficiente`), `url_o_documento` y `fecha_consulta` obligatorios, `autor`, `seccion`, `fecha_dato` y `fecha_tipo` (`publicacion`/`actualizacion`) nullable, y `es_demo` obligatorio. Las fuentes históricas no se clasifican por inferencia ni se reevaluan.
- [ ] Crear `organizacion` con PK `id`, FK obligatoria `expediente_id`, `razon_social`, `nombre_comercial` y `dominio_oficial` obligatorios, `alias_es` y `alias_en` nullable, `es_matriz` obligatorio con valor inicial falso y FK autorreferente nullable `organizacion_matriz_id`. PHP comprueba respaldo oficial de la identidad real y de la relación con la matriz; la matriz se registra como vinculada.
- [ ] Crear `sede` con PK `id`, FK obligatorias a organización y fuente, `nombre` y `tipo` (`operativa`, `corporativa`, `otro`) obligatorios, `pais` y `region` nullable; PHP comprueba el respaldo oficial.
- [ ] Crear `canal` con PK `id`, FK obligatorias a organización y fuente, `tipo` (`portal`, `formulario`, `url_canal_generico`) y `url`. Excluir columnas de contacto y exigir fuente oficial en PHP.
- [ ] Aplicar en ambas bases (`preverix_demo` y `preverix_real`)

**Dependencias:** T-010

**Bloqueos:** BLQ-01

**Ref:** R-10-CA01/CA02; R-06-CA01; INV-4; `design.md` §3.2

**Terminado cuando:** Las seis tablas, dominios, FKs disponibles y valores por defecto se inspeccionan en ambas bases. Una fuente sin `fecha_consulta` es rechazada. La FK del puntero se comprueba en T-019.

---

### T-014: Esquema grupo 2: `cargo`, `persona`, `vinculo`, `equivalencia_bilingue`

**Entregable:** Esquema de cargo, persona, vínculo y equivalencia bilingüe.

- [ ] Crear `cargo` con PK `id`, FK obligatoria `expediente_id`, `titulo_original`, `idioma`, familia nullable (`compras_bienes`, `materiales_almacenes`, `usuario_tecnico`, `contratos`), nivel nullable (`gerencia`, `jefatura`, `profesional`) y `es_demo` obligatorios, y `traduccion` nullable.
- [ ] Crear `persona` con PK `id`, FK obligatoria `expediente_id`, `identificador`, `nombre`, `es_demo` y `tipo_publicacion` (`publicada_por_organizacion`, `no_publicada_demo`) obligatorios. Excluir cargo textual y columnas de contacto.
- [ ] Crear `unidad_organizativa` con PK `id`, FKs obligatorias a expediente, organización y fuente, nombre literal y código DEMO.
- [ ] Crear `vinculo` con PK `id`, FKs obligatorias a persona y organización, FKs nullable a cargo y unidad organizativa, fechas de inicio y fin nullable y `es_demo` obligatorio.
- [ ] Crear `equivalencia_bilingue` con FKs a ambos cargos, `estado` (`propuesta`, `confirmada`) y operador/fecha de revisión.
- [ ] Verificar ausencia total de columnas de contacto en `persona` mediante inspección de esquema

**Dependencias:** T-013

**Bloqueos:** BLQ-01

**Ref:** R-02-CA01/CA02/CA03/CA04/CA05; R-07-CA01/CA02; INV-2, INV-3, INV-8; `design.md` §§3.2, 3.3.2.

**Terminado cuando:** `cargo.titulo_original` NOT NULL; `persona` sin columnas email/teléfono/contacto; `vinculo.cargo_id` NULL permitido; INSERT `cargo` sin `titulo_original` → error NOT NULL; INSERT `vinculo` sin `cargo_id` → éxito

---

### T-015: Esquema grupo 3: afirmaciones, versiones, respaldos, revisiones y evaluaciones

**Entregable:** Cinco tablas de evidencia con garantías locales y columnas preparadas para las FKs diferidas.

- [ ] Crear `afirmacion` con PK `id`, FK obligatoria a expediente, las siete FKs de sujeto nullable (`organizacion_id`, `unidad_organizativa_id`, `sede_id`, `canal_id`, `cargo_id`, `persona_id`, `vinculo_id`), `atributo` y `naturaleza` (`afirmacion`, `hipotesis`, `recomendacion`) obligatorios y `version_activa_id` nullable, cuya FK añade T-019.
- [ ] Crear `afirmacion_version` con PK `id`, FK obligatoria `afirmacion_id`, `numero_version` obligatorio y único por identidad, `valor` (`TEXT NOT NULL`), `fuente_principal_id` (`NOT NULL`, FK), `fragmento`, `autor`, `fecha_creacion` y `motivo` obligatorios; idioma y `traduccion_es` nullable para títulos de persona. `fecha_efectiva_atributo`, `fecha_fin_atributo`, FK autorreferente `version_anterior_id` y `propuesta_origen_id` son nullable. T-019 agrega la FK de procedencia.
- [ ] Crear `afirmacion_fuente` con FKs obligatorias a versión y fuente, `rol` (`principal`, `adicional`, `testimonio`), `revisada_independencia` booleana, `autor_revision` y `fecha_revision` opcionales hasta registrar la revisión, y `fecha_registro`. PHP garantiza al menos el respaldo principal coincidente y registra autor y fecha al documentar independencia.
- [ ] Crear `evaluacion` con PK propia, FK obligatoria a versión, `fecha_evaluacion`, `estado_e` (E1–E7), `vigencia_v` (V1–V3), `causa` y `evaluacion_tipo` (`inicial`, `reevaluacion_temporal`) obligatorios, y `conflictos` nullable. PHP rechaza evaluación posterior a hoy.
- [ ] Crear `revision` con PK `id`, `propuesta_id` nullable (FK en T-019), FK nullable `afirmacion_version_id`, `decision` (`propuesto`, `aprobado`, `rechazado`), operador, fecha y motivo obligatorios. T-019 incorpora el respaldo de base a la regla de exactamente una referencia; las decisiones son append-only.

**Dependencias:** T-014

**Bloqueos:** BLQ-01

**Ref:** `design.md` §§3.2, 3.3.1–3.3.6. R-01-CA04, R-06-CA07, INV-1, INV-4–INV-6, ADR-001 y ADR-002.

**Terminado cuando:** En ambas bases se rechaza una versión sin fuente principal o con versión duplicada. `valor` es obligatorio, las fechas del atributo son independientes, cada evaluación tiene E y V dentro de sus dominios, y exactamente un sujeto puede incluir unidad organizativa. T-019 verifica las FKs diferidas.

---

### T-016: Esquema grupo 4: `celda_matriz`, `afirmacion_celda`, `busqueda_manual`, `autoridad_compra`

**Entregable:** Esquema de matriz, búsquedas, asociaciones y autoridad documentada.

- [ ] Crear `celda_matriz` con PK `id`, FK a expediente, `familia`, `nivel`, `aplica` y `prioridad` (`alta_critica`, `alta`, `media`, `baja`) obligatorios, `motivo_no_aplica` y `estado_investigacion` nullable. Aplicar `UNIQUE(expediente_id, familia, nivel)`. PHP requiere motivo cuando la celda deja de aplicar.
- [ ] Crear `afirmacion_celda` con PK `id`, FKs a celda y afirmación, `motivo`, `registrada_por` (`operador`/`php_automatica`) y `fecha` obligatorios. Aplicar `UNIQUE(celda_id, afirmacion_id)` y conservar asociaciones históricas según §3.2.
- [ ] Crear tabla `busqueda_manual` con id, celda_id (FK), consulta (varchar NOT NULL), idioma (varchar), fecha (date NOT NULL), resultado (varchar NOT NULL)
- [ ] Crear `autoridad_compra` con PK `id`, FKs nullable `cargo_id` y `vinculo_id`, `alcance` y FK obligatoria `afirmacion_version_id`. T-019 agrega la comprobación de exactamente uno de los dos extremos.
- [ ] Verificar que duplicar (expediente_id, familia, nivel) en `celda_matriz` produce error UNIQUE
- [ ] Verificar que INSERT `afirmacion_celda` sin `motivo` produce error NOT NULL

**Dependencias:** T-015

**Bloqueos:** BLQ-01

**Ref:** R-03-CA01/CA07/CA08; R-09-CA05; `design.md` §§3.2, 4.3

**Terminado cuando:** UNIQUE(expediente_id, familia, nivel) activo en `celda_matriz`; `afirmacion_celda.motivo` NOT NULL; UNIQUE(celda_id, afirmacion_id) activo; `autoridad_compra` dual-FK cargo_id/vinculo_id con NULL

---

### T-017: Esquema grupo 5: ingesta, propuesta, descarte, identidad e IA

**Entregable:** Persistencia de propuestas e intentos con unicidad por identidad y operación.

- [ ] Crear `ingesta` con FKs a expediente, fuente, operación e intento; hash SHA-256 del texto, versión/hash del prompt, proveedor/modelo, fecha, resultado y contadores. Conservar referencia inmutable al texto, no su copia en logs.
- [ ] Crear `descarte` con ingesta/fuente, regla, motivo, payload enmascarado y `codigo_demo`; admitir un registro de salida completa rechazada por VR-1 sin crear propuestas.
- [ ] Crear `extraccion_identidad` con UNIQUE por fuente y huella SHA-256 determinista de tipo/sujeto/atributo/valor literales; no eliminar acentos ni fusionar entidades por similitud.
- [ ] Crear `presupuesto_ia` con `expediente_id` PK y FK, `intentos_consumidos` e `intentos_reservados` inicializados en cero, con valores 0–20 y tope conjunto 20. T-053 aplica y verifica el límite en transacciones.
- [ ] Crear `operacion_ia` con PK UUID, FK `expediente_id`, `componente` C4/C5/C6, `estado` (`iniciada`, `completada`, `fallada`, `descartada`) y `resultado_json` para un único resultado aceptado por `operacion_id`. La unicidad corresponde a la operación; dos operaciones pueden producir el mismo JSON.
- [ ] Crear `intento_ia` con PK, FK obligatoria `operacion_id`, `numero_intento` obligatorio, `proveedor` (`gemini`, `groq`), `modelo`, `estado` (`reservado`, `autorizado`, `en_vuelo`, `enviado_confirmado`, `fallado`, `sin_confirmacion`, `descartado`, `anulado`), `autorizacion_envio` como hash, `motivo`, `fecha` y `consumo`. Aplicar `UNIQUE(operacion_id, numero_intento)`; PHP serializa el máximo de un intento Groq por operación.
- [ ] Crear `propuesta` con los nueve campos exactos de C4 y el JSON recibido, FKs obligatorias a ingesta/fuente/expediente, hash de identidad y `codigo_demo`; no guardar E/V ni estado IA. Su revisión inicial `propuesto` y transiciones posteriores son filas append-only en `revision`; no crear afirmación hasta aprobación humana.
- [ ] Crear `afirmacion_version.propuesta_origen_id` y `propuesta.afirmacion_version_id` con FKs únicas de ida y vuelta; permitir ambas nulas antes de aprobar y cerrarlas dentro de la transacción humana.
- [ ] Toda tabla nueva conserva integridad de expediente y naturaleza: `codigo_demo` obligatorio con `DEMO-` en DEMO y NULL en real; el usuario web no recibe DDL, DELETE ni UPDATE sobre historial.

**Dependencias:** T-015

**Bloqueos:** BLQ-01

**Ref:** `design.md` §§3.2, 3.3.2, 7.2. R-12-CA01, R-13-CA03, R-15-CA01, R-15-CA04, R-15-CA06 y R-15-CA07.

**Terminado cuando:** Ambas bases rechazan presupuesto, intento e identidad duplicados y propuesta sin fuente; salida aceptada no crea afirmaciones/E/V y las decisiones humanas cierran la procedencia dentro de una transacción. La instalación limpia aplica D3 y luego la misma migración D4.

---

### T-018: Esquema grupo 6: `accion`, `accion_respaldo`, `accion_historial`, `plan_sugerido`, `reporte`

**Entregable:** Esquema de planes, acciones, historial, respaldos y reportes.

- [ ] Crear tabla `plan_sugerido` con id, expediente_id (FK), operacion_ia_id (FK NOT NULL, UNIQUE), estado (enum: guardado/descartado NOT NULL), fecha_registro (timestamp NOT NULL), motivo_descarte (nullable). Los pasos se leen del resultado validado; motivo obligatorio para descarte.
- [ ] Crear tabla `accion` con id, expediente_id (FK), origen (enum: manual/plan_c6 NOT NULL), plan_sugerido_id (FK nullable), paso (varchar NOT NULL), cargo_id (FK nullable), canal_id (FK nullable), responsable (nullable), fecha_prevista (date nullable), responsable_causa (nullable), pertinencia_nivel (enum: alta/media/baja NOT NULL), pertinencia_justificacion (varchar NOT NULL), estado (enum: pendiente/en_gestion/completado/bloqueado/no_requerido NOT NULL), limitacion (nullable). `plan_sugerido_id` obligatorio solo para origen `plan_c6`. Aplicar actualización manual a los cinco estados de D0 K.2 y del diseño
- [ ] Crear tabla `accion_respaldo` con id, accion_id (FK NOT NULL), afirmacion_version_id (FK NOT NULL), evaluacion_id (FK nullable), justificacion (varchar NOT NULL), orden (int NOT NULL); UNIQUE(accion_id, afirmacion_version_id). `evaluacion_id` solo admite NULL si aún falta evaluación y se informa la causa; PHP verifica su pertenencia a la versión.
- [ ] Crear tabla `accion_historial` con id, accion_id (FK NOT NULL), campo_modificado (enum: estado, responsable, fecha_prevista, canal_id, cargo_id, respaldos; NOT NULL), valor_anterior (text NOT NULL), valor_nuevo (text NOT NULL), autor (NOT NULL), fecha (timestamp NOT NULL), motivo (NOT NULL)
- [ ] Crear tabla `reporte` con id, expediente_id (FK NOT NULL), entorno (enum NOT NULL), fecha_generacion (timestamp NOT NULL), fecha_evaluacion (date NOT NULL), version_ficha (FK → expediente_version), evaluaciones_citadas (lista de IDs concretos) y secciones_generadas (dominio fijo: hechos, hipotesis, testimonios, limitaciones). El registro conserva metadatos del reporte impreso.
- [ ] Verificar que estado fuera del enum en `accion` → rechazo del motor
- [ ] Verificar que duplicar UNIQUE en `accion_respaldo` → error

**Dependencias:** T-016, T-017

**Bloqueos:** BLQ-01

**Ref:** R-14-CA02/CA04/CA08/CA11; INV-6; `design.md` §3.2, §8.6, §8.7

**Terminado cuando:** `accion.estado` enum 5 valores conforme a D0 K.2 y §8.6; `accion.origen` enum 2 valores; UNIQUE(accion_id, afirmacion_version_id) en `accion_respaldo`; `plan_sugerido.estado` enum guardado/descartado; `reporte.evaluaciones_citadas` existe; estado fuera de enum → rechazo

---

### T-019: Cierre de FKs diferidas, integridad y permisos por tabla

**Entregable:** Migración final de relaciones y restricciones aplicadas en DEMO y real.

- [ ] Tras crear las tablas, cerrar las FKs de `expediente.version_activa_id`, `afirmacion.version_activa_id`, `afirmacion_version.propuesta_origen_id` y `revision.propuesta_id`. Completar la unicidad nullable de `propuesta_origen_id` para conservar la relación 1 a 1 junto con `propuesta.afirmacion_version_id`.
- [ ] Mantener FKs restrictivas ante borrado de fuentes/respaldos referenciados y aplicar `CHECK` para exactamente una FK de sujeto, de revisión y de autoridad de compra, conforme al motor y condiciones de T-005. PHP verifica además pertenencia de identidad, expediente y entorno (T-035 y tareas consumidoras).
- [ ] Inspeccionar todas las tablas persistentes en ambas bases: cada tabla contiene `codigo_demo`; la base DEMO rechaza NULL, código sin prefijo `DEMO-` y duplicados dentro de la tabla; la base real rechaza códigos DEMO. Verificarlo también en tablas de relación, versiones, propuestas, auditoría y registros IA. `es_demo` sin código no puede persistir una fila simulada.
- [ ] Asignar permisos por tabla y operación a PHP: inserción para registros históricos y actualización controlada donde se necesite (p. ej. punteros y estado operativo); eliminar permisos de DDL y modificación/borrado de históricos. T-050 configura las vistas y el rol restringido de MCP.
- [ ] Verificar esquema limpio y ciclo de creación de identidad → primera versión → activación, y propuesta → versión → enlace de aprobación, con FKs activas. Comprobar con datos preparados. T-020, T-024 y T-043 prueban después el rechazo en PHP de FKs válidas que pertenezcan a otra identidad.

**Dependencias:** T-013, T-016, T-017, T-018

**Bloqueos:** BLQ-01

**Ref:** `design.md` §§3.2, 3.3.1–3.3.6. R-01-CA04, R-11-CA04, INV-1 e INV-6. ADR-001 §2.2 y ADR-002 §2.2.

**Terminado cuando:** En ambas bases, la inspección del esquema confirma las FKs y la sesión MySQL usa las restricciones activas. Los casos de exactamente una FK de sujeto, revisión y autoridad aceptan una referencia válida y rechazan cero o varias. Cada tabla satisface las reglas de `codigo_demo`; se rechazan referencias inexistentes, códigos DEMO nulos/sin prefijo/duplicados, versiones/procedencias duplicadas y borrado de filas referenciadas. Los permisos PHP de históricos solo permiten las operaciones previstas.

---

## Grupo 3 — Núcleo manual

El registro y las correcciones consumen el evaluador DEMO de T-030. El modo manual tiene configuración propia.

### T-030: Algoritmo E/V en PHP — precedencia §4.1 y POL-VIG-01 §4.2.1

**Entregable:** Evaluador PHP de E/V con comprobaciones DEMO propias.

- [ ] Calcular E con entradas explícitas preparadas: naturaleza, respaldos, fragmento, conflictos y revisión de independencia. Aplicar precedencia: hipótesis/recomendación E5; factual contradictoria, ambigua o insuficiente E6 con causa; oficial E1; corroboración revisada e independiente E3; declaración propia E2; externa E4; testimonio E7. Conservar respaldos adicionales y razonamiento como insumos.
- [ ] Implementar las 5 reglas ordenadas de POL-VIG-01 (design.md §4.2.1) de forma secuencial, con la primera regla que aplica determinando V y deteniendo el cálculo: R1 cese documentado → V3; R2 antigüedad >24 meses → V3; R3 conflicto abierto → V2; R4 ≤12 meses + fragmento actualidad → V1; R5 resto → V2 con causa específica (subcasos a/b/c)
- [ ] Implementar las tres fechas con sus roles diferenciados: fecha_consulta nunca entra en el cálculo; fecha_dato solo como fecha base cuando el fragmento respalda actualidad; fecha_efectiva_atributo como base primaria cuando existe
- [ ] Verificar los 9 casos C1–C9 de design.md §4.2.2 con fecha_evaluacion = 2026-12-05
- [ ] Verificar que la fecha de consulta no interviene en ninguna regla del cálculo
- [ ] Evaluar con datos DEMO autocontenidos y fecha de evaluación fija, antes de integrar escrituras. Comparar dos fuentes oficiales contradictorias, fuente oficial con corroboración, hipótesis con fuente oficial e independencia revisada. Rechazar fechas de hecho/consulta futuras y evaluación posterior a hoy.
- [ ] Cuando ninguna fecha base esté disponible y no aplique una regla anterior, devolver V2 «fecha no disponible». Si hay mención sin respaldo de actualidad y ninguna regla anterior aplica, devolver V2 «actualidad no respaldada», incluso si se conoce la fecha efectiva reciente. Registrar en el cierre la tensión de R-06-CA02 con R-06-CA03.

**Dependencias:** T-001

**Bloqueos:** BLQ-02 (PHP)

**Ref:** `design.md` §§4.1–4.2.3. R-04-CA01 a R-04-CA06, R-06-CA02 a R-06-CA05, R-06-CA07, INV-4 e INV-5.

**[Comprobación 6 — R-06-CA03]:** verificar C1 (12 meses exactos + fragmento actualidad → V1), C2 (24 meses → V2 «antigüedad 12-24»), C3 (42 meses → V3), C4 (5 meses + E6 contradictorio → V2 «conflicto abierto»), C5 (cese documentado → V3), C6 (sin fecha_efectiva + doc 2026 con fragmento actualidad → V1), C7 (sin fecha_efectiva + fragmento no respalda continuidad → V2 «actualidad no respaldada»), C8 (42 meses + E6 → V3 por regla 2 precede a regla 3), C9 (fecha_efectiva 2023 + doc 2026 «coordina actualmente» → V3 por regla 2 sobre fecha_efectiva). Ninguna fecha de consulta interviene en ninguna regla.

**Terminado cuando:** Los casos DEMO de precedencia E y C1–C9 de vigencia devuelven estado y causa esperados con fecha fija. Cambiar solo la fecha de consulta dentro del rango válido conserva V. El evaluador se puede invocar sin registro, correcciones ni servicios de integración.

---

### T-020: C1 Expediente — CRUD de ficha y corrección atómica (ADR-002 §2.2)

**Entregable:** Ficha del expediente con historial y corrección atómica.

- [x] Crear ficha con cliente, país, oferta, ruta R00→R01, objetivo y las tres decisiones obligatorias de D0 B. Los idiomas son opcionales, con español por defecto. Crear la identidad, la versión inicial, su puntero y las nueve celdas de T-032 en la misma transacción.
- [x] Rechazar el alta de un segundo cliente en el entorno e informar la causa, conservando los datos originales (R-10-CA02).
- [x] Mostrar la ficha activa y sus versiones históricas íntegras solo en el expediente y entorno activos. Aplicar la validación y selección de conexión de T-035 para P1.
- [x] Corregir la ficha según ADR-002 §2.2. Validar identidad, versión esperada, nuevos datos, autor, motivo y operación. Bloquear la identidad con `SELECT … FOR UPDATE`, insertar la sucesora y activar el puntero en una misma transacción.
- [x] Rechazar los cambios si el motivo o el autor están vacíos (R-11-CA02).
- [x] Devolver el resultado ya registrado al repetir el identificador de operación (R-11-CA08).
- [x] Informar la indisponibilidad de MySQL sin simular persistencia (R-10-CA04).
- [ ] Verificar la respuesta del servidor web cuando PHP no está disponible (R-10-CA04).
- [x] Verificar que los campos obligatorios faltantes conservan los datos introducidos (R-10-CA05).

**Evidencia D3.** P1 pasó en Chrome y MySQL aislado con cuentas separadas. El diagnóstico del entorno local persistente quedó bloqueado. El inicializador de T-032 se verificó desde P1. [Bitácora con reproducción y líneas](../../../docs/bitacora-dia3.md#c3-p1--ficha-del-expediente-t-020)

**Dependencias:** T-012, T-019, T-032, T-035

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** `design.md` §§3.2, 3.3.2, 8.1 y 9.5. ADR-002 §2.2. R-10-CA01 a R-10-CA06; R-11-CA01 a R-11-CA05 y R-11-CA08; INV-6.

**Terminado cuando:** ficha creada → v1 con version_activa_id apuntando a v1; segundo cliente → rechazo; corrección → v2 creada, v1 histórica «versión histórica sustituida»; versión esperada incorrecta → conflicto, 0 inserciones; misma operacion_id → resultado ya registrado; PHP/MySQL caídos → pantalla de indisponibilidad

---

### T-021: C2 Fuentes y fechas diferenciadas

**Entregable:** Registro de fuentes con fechas separadas, desconocidos visibles e historial conservado.

- [ ] Registrar tipo y URL/documento identificable con `fecha_consulta` obligatoria. Persistir como `NULL` `autor`, `seccion`, `fecha_dato` y `fecha_tipo` cuando no se conozcan o no correspondan; `fecha_tipo` califica a `fecha_dato` cuando se conoce. Mostrar «desconocido» únicamente como presentación del valor ausente. Los valores conocidos se conservan y se muestran tal como fueron registrados.
- [ ] En la comprobación DEMO, omitir esos cuatro campos, releer la fuente persistida y verificar `NULL` en cada uno y «desconocido» en la interfaz. Contrastar con otra fuente que tenga datos conocidos y con una entrada sin fecha de consulta, que se rechaza.
- [ ] Usar T-030 para las reglas de fecha y T-035 para el aislamiento. Rechazar una fuente de prueba fuera de DEMO.
- [ ] Conservar la fuente original al corregir sus datos. Referir la corrección a un nuevo registro permitido por §3.3.5 y preservar las referencias históricas.

**Dependencias:** T-019, T-020, T-030, T-035

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** `design.md` §§3.2 (tabla `fuente`), 3.3.5 (fuentes históricas), 4.2 (fechas) y 8.2 (pantalla). R-06-CA01, R-06-CA05, R-07-CA05 e INV-4.

**Terminado cuando:** Al releer una fuente con datos desconocidos, la base devuelve `NULL` y la interfaz muestra «desconocido»; los datos conocidos se conservan. La ausencia de `fecha_consulta` o las fechas de consulta/hecho posteriores a la evaluación provocan rechazo con causa. La fuente original permanece consultable y una fuente DEMO queda confinada a su entorno.

---

### T-022: C2 Cargo, Persona y Vínculo separados

**Entregable:** Formularios y servicios separados para cargo, persona y vínculo.

- [ ] Implementar registro de cargo: titulo_original obligatorio (rechazo «título original obligatorio» si falta, R-02-CA05); idioma y traduccion en campos independientes (traducir no modifica titulo_original, R-02-CA03); sin titular obligatorio; mostrar «titular no registrado» cuando sin vínculo a persona (R-02-CA01)
- [ ] Incluir familia `contratos`; permitir familia/nivel NULL y mostrar «No determinado». No inferir ni persistir familia/nivel por texto; cualquier sugerencia E5 queda separada de cargo y autoridad.
- [ ] Implementar registro de persona: sin campo textual «cargo» (R-02-CA02); sin campos de correo/teléfono/contacto (INV-8, R-07-CA02); persona simulada requiere `codigo_demo` con prefijo `DEMO-` y nombre evidentemente ficticio (R-07-CA01); `es_demo` sin código → rechazo con causa
- [ ] Implementar registro de vínculo: cargo_id opcional (INV-3); fechas inicio/fin opcionales (R-02-CA04); ausencia de fecha_fin no implica continuidad (no mostrar como vigente automáticamente)
- [ ] Implementar `unidad_organizativa` ligada a organización y fuente, con código DEMO obligatorio; permitir vínculo persona–unidad con `cargo_id=NULL`. Mantener «Almacenes e Inventarios» y «Superintendencia de Contratos» literalmente, sin inventar el título «Superintendente de Contratos».
- [ ] Guardar el título de una persona como afirmación versionada con idioma/traducción en la versión; la traducción ausente queda NULL hasta que el operador la aporte y apruebe.
- [ ] Verificar que el formulario no ofrece campos de contacto en ninguna entidad
- [ ] Verificar que persona, organización y vínculo son entidades distintas. Permitir persona sin cargo y vínculo con `cargo_id=NULL`. Aplicar T-035 a referencias y datos; una vacancia documentada se implementa en T-028.

**Dependencias:** T-014, T-021, T-035

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** `design.md` §§3.2, 8.2 y 9.4. R-02-CA01 a R-02-CA05, R-07-CA01, R-07-CA02; INV-2, INV-3 e INV-8.

**Terminado cuando:** sin titulo_original → rechazo; cargo sin titular → «titular no registrado»; familia/nivel desconocidos → NULL y «No determinado»; persona simulada sin `codigo_demo` `DEMO-` → rechazo; unidad y vínculo conservan nombres literales; formulario sin campos de contacto; vínculo sin fecha_fin no implica continuidad; traducir no modifica el original

---

### T-023: C2 Afirmaciones — registro manual con evaluación E/V

**Entregable:** Registro manual transaccional de afirmaciones.

- [ ] Implementar validación «exactamente un sujeto» en PHP: exactamente una de las siete FK de sujeto NOT NULL, incluida unidad organizativa; rechazo con causa si se intenta cero o más de una (§3.3.1 y T-019)
- [ ] Implementar validación INV-1: sin fuente_id → rechazo «fuente obligatoria», 0 inserciones (R-01-CA01)
- [ ] Implementar validación de fuente por expediente/entorno: fuente de otro entorno → rechazo CRUCE_ENTORNO (R-01-CA02)
- [ ] Derivar la recomendación sin respaldo al registro manual expreso de T-027, con limitación y sin crear afirmación ni fuente.
- [ ] Insertar en una transacción identidad y versión v1 con valor, respaldo principal y adicionales validados, evaluación inicial calculada por T-030, revisión aprobada y puntero activo de la misma identidad. Asociar la celda pertinente mediante T-026 cuando corresponda; deshacer todas las escrituras ante un fallo.
- [ ] Implementar INSERT `revision` (decision aprobado, operador, motivo «ingreso manual») para afirmaciones de ingreso manual
- [ ] Verificar éxito y fallo inducido por cada rama transaccional; aplicar T-035 a todos los IDs. Una hipótesis con fuente oficial conserva E5 y el razonamiento registrado. La persistencia explícita de una inferencia originada en el plan usa el mismo flujo manual y fuente registrada.

**Dependencias:** T-019, T-021, T-022, T-026, T-027, T-030, T-035

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** R-01-CA01/CA02/CA03/CA04; R-06-CA02/CA03; INV-1, INV-5; `design.md` §§3.2, 4.1, 4.2, 8.2; R-04-CA03/CA05/CA06 y R-05-CA05.

**Terminado cuando:** Una entrada válida deja versión activa, fuente principal y demás respaldos, evaluación inicial, revisión y asociación pertinente coherentes; un fallo deja cero escrituras parciales. Una recomendación sin respaldo sigue el cierre de T-027.

---

### T-024: Correcciones versionadas (ADR-002)

**Entregable:** Correcciones y reevaluaciones con historial inmutable.

- [ ] Implementar corrección de afirmación: recibir identidad, versión esperada, nuevos datos, autor, motivo, operacion_id; verificar autor+motivo no vacíos; bloquear fila del puntero activo (SELECT FOR UPDATE); comprobar que versión activa coincide con la esperada; insertar afirmacion_version n+1 con version_anterior_id apuntando a n; actualizar version_activa_id a n+1; COMMIT o rollback total
- [ ] Implementar rechazo si motivo o autor están vacíos: 0 inserciones, versión activa sin cambios (R-11-CA02)
- [ ] Implementar rechazo por conflicto de versión: si versión esperada ≠ versión activa → conflicto, 0 inserciones, una sola versión activa sin estados parciales (R-11-CA03)
- [ ] Implementar idempotencia por operacion_id: misma operacion_id → resultado ya registrado, sin nueva versión (R-11-CA08)
- [ ] Implementar que la sustitución NO asigna V3 automáticamente a la nueva versión (R-11-CA06)
- [ ] Verificar que la versión anterior (v n) no es modificada en ningún campo tras crear v n+1
- [ ] En la misma transacción guardar el nuevo valor y fragmento, respaldos, revisión, evaluación inicial de T-030 y, si corresponde, asociación a celda por T-026. Verificar que la versión anterior y su evaluación, respaldos y fuentes siguen consultables sin cambios.
- [ ] Para reevaluación temporal con mismos datos y respaldos, añadir una evaluación identificada a la misma versión con nueva fecha y conservar todas las anteriores. La corrección de contenido o clasificación sigue el flujo versionado.

**Dependencias:** T-023, T-030

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** `design.md` §§3.3.2–3.3.6 y 8.2. R-11-CA01 a R-11-CA06, R-11-CA08 e INV-6. ADR-002 §§2.1–2.3.

**Terminado cuando:** corrección con autor+motivo+versión esperada → v n+1, puntero a n+1, v n íntegra histórica; sin motivo → rechazo sin nueva versión; versión esperada incorrecta → conflicto, 0 inserciones; misma operacion_id → idempotente; v n no modificada

---

### T-025: Corroboración E3 — panel de revisión de independencia

**Entregable:** Panel y registro de revisión de independencia.

- [ ] Implementar panel de corroboración E3 en el formulario de afirmaciones: selección de dos o más fuentes
- [ ] Implementar validación de dominios distintos: si dos fuentes provienen del mismo dominio/origen → E3 denegado con causa (R-04-CA02)
- [ ] Implementar validación de copias del mismo original: comparar URL/documento y origen; si son copias → E3 denegado con causa
- [ ] Implementar registro de revisión de independencia obligatoria: autor, fecha (R-04-CA01); si no se proporciona → rechazo con causa (R-04-CA04)
- [ ] Verificar que E3 solo se habilita con dos fuentes de dominios distintos + revisada_independencia documentada
- [ ] Usar el evaluador T-030. Para una afirmación ya activa, incorporar respaldos/revisión mediante la corrección de T-024 y conservar el estado previo si la revisión de independencia falta. Dos fuentes oficiales contradictorias se conservan juntas y el conflicto se muestra con motivo.

**Dependencias:** T-024, T-030

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** R-04-CA01/CA02/CA04; `design.md` §3.2 (afirmacion_fuente), §4.1 (E3), §8.2; R-04-CA03/CA05/CA06.

**Terminado cuando:** dos fuentes dominios distintos + revisada_independencia documentada (autor+fecha) → E3 habilitado; dos fuentes mismo dominio/origen → E3 rechazado con causa; sin revisión de independencia → rechazo R-04-CA04

---

### T-026: Búsquedas manuales anotadas y asociación `afirmacion_celda`

**Entregable:** Búsquedas anotadas y asociación verificable de celda y afirmación.

- [ ] Implementar registro de `busqueda_manual`: celda_id, consulta, idioma, fecha, resultado («sin resultado» cuando no hay hallazgos)
- [ ] Preparar el servicio que asocia afirmación a celda por familia/nivel al aprobar un cargo, con motivo y `php_automatica`. T-023, T-024 y T-043 lo utilizan en sus transacciones; probar la asociación con registros DEMO preparados.
- [ ] Implementar que el operador puede registrar `afirmacion_celda` manualmente con motivo explícito
- [ ] Entregar búsquedas y asociaciones con causa y trazabilidad al algoritmo de T-031. Acordar la entrada del auditor para identificar propuestas pendientes pertinentes sin crear una afirmación ni una asociación factual anticipada. Mantener registrada la brecha de §4.4.

**Dependencias:** T-016, T-019, T-020, T-035

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** R-03-CA01/CA02/CA03; `design.md` §§3.2 (busqueda_manual, afirmacion_celda), §4.4

**Terminado cuando:** Una búsqueda sin resultado y una asociación manual o automática son consultables con motivo y procedencia; toda asociación se limita a la celda/expediente correctos y prueba su integración posterior en T-023, T-024 y T-043.

---

### T-027: Plan manual y recomendaciones sin respaldo suficiente

**Entregable:** Formulario y servicio PHP para crear acciones manuales y mostrar sus limitaciones.

- [ ] Implementar el Panel B para acciones manuales, con sesión, expediente/entorno y referencias validadas por PHP. Guardar la acción, sus respaldos permitidos y el primer evento de historial en la misma transacción.
- [ ] Para una recomendación sin respaldo suficiente, conservar cargo/canal desconocidos, limitación y lista de respaldos vacía. Conservar responsable, fecha o canal desconocidos/pendientes con causa. Usar el formulario manual aun sin IA, Python, MCP o n8n.

**Dependencias:** T-018, T-019, T-020, T-035

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** `design.md` §§3.2 (accion e incorporación expresa), 8.6 y 9.5. R-01-CA03, R-14-CA02/CA04/CA07 y ADR-001 §2.3.

**Terminado cuando:** Un gesto expreso crea acción `pendiente` con origen manual, datos desconocidos y causa cuando proceda, junto con su historial inicial. Una recomendación sin respaldo queda como acción limitada, con cero afirmaciones, fuentes o respaldos nuevos.

---

### T-028: Declaración de vacancia documentada

**Entregable:** Regla PHP de vacancia consumida por el directorio.

- [ ] Integrar la declaración de vacancia con T-023 y el evaluador T-030. Rechazar una declaración basada únicamente en ausencia de titular, texto ambiguo, fuente externa o inferencia.

**Dependencias:** T-022, T-023, T-030

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** `design.md` §§3.2 (cargo), 4.1 y 8.3. R-02-CA01, R-02-CA06, R-02-CA07; INV-3.

**Terminado cuando:** Un cargo sin vínculo muestra «titular no registrado». Solo una versión factual aprobada con fuente oficial pública del cliente y cita expresa de vacancia permite mostrarla como confirmada; un reporte de tercero permanece E4 como vacancia reportada.

---

## Grupo 4 — Reglas y consultas

T-035 entrega las validaciones compartidas de entorno y minimización. T-031 consume los registros manuales y presenta sus resultados a través de T-045.

### T-031: Algoritmo estado de celda §4.4 — fases 1–4 deterministas

**Entregable:** Cálculo determinista del estado de investigación por celda.

- [ ] Implementar Fase 1 (conflicto): reunir todos los registros de la celda vía afirmacion_celda + búsquedas manuales; si existe al menos un E6 cuyo motivo sea contradicción o ambigüedad → estado «en_conflicto» con motivo y referencias; esta fase prevalece sobre todas las demás (resolución K-02, design.md §1.1)
- [ ] Implementar Fase 2 (evidencia útil): solo si Fase 1 no declaró conflicto; verificar que existe al menos un registro que cumple conjuntamente: versión activa aprobada, afirmacion_celda con familia/nivel pertinentes, fuente oficial del cliente con fragmento (E1), V1, sin conflicto abierto → estado «con_evidencia_util»; sin usar las palabras «exhaustividad» ni «autoridad de compra» para describirla
- [ ] Implementar Fase 3 (sin evidencia suficiente): si hay búsquedas o registros pero ninguno cumple Fase 2 → estado «sin_evidencia_suficiente» con causa concreta
- [ ] Implementar Fase 4 (sin investigar): solo si no hay ningún registro ni búsqueda manual anotada → estado «sin_investigar»
- [ ] Implementar que E6 por insuficiencia sin contradicción/ambigüedad NO es conflicto (R-03-CA04)
- [ ] Verificar resultado idéntico en ejecuciones repetidas con los mismos datos (R-03-CA06)
- [ ] Cubrir la celda con solo propuestas pendientes pertinentes, E5, E7, V2/V3 o falta de respaldo oficial. Mostrar la causa de cada caso. T-045 presenta exactamente nueve celdas y genera tareas correctivas de acuerdo con aplicabilidad y prioridad.

**Dependencias:** T-024, T-025, T-026, T-030

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** R-03-CA01/CA02/CA03/CA04/CA05/CA06/CA07/CA08/CA09; `design.md` §4.4

**Terminado cuando:** Fase 1 prevalece (K-02); E6 por insuficiencia sin contradicción NO es conflicto; «sin_investigar» solo si sin registros ni búsquedas; resultado idéntico en ejecuciones repetidas

---

### T-032: Configuración inicial M1–M9

**Entregable:** Inicializador M1–M9 y control de aplicabilidad.

- [ ] Preparar el inicializador de las 9 filas de `celda_matriz` para la transacción de creación de T-020, con los valores de design.md §4.3: M1 (compras_bienes/gerencia, media), M2 (compras_bienes/jefatura, alta_critica), M3 (compras_bienes/profesional, alta_critica), M4 (materiales_almacenes/gerencia, baja), M5 (materiales_almacenes/jefatura, media), M6 (materiales_almacenes/profesional, alta), M7 (usuario_tecnico/gerencia, baja, aplica=TRUE por P-01), M8 (usuario_tecnico/jefatura, alta_critica), M9 (usuario_tecnico/profesional, media)
- [ ] Implementar cambio manual de aplicabilidad con motivo obligatorio. Conservar la celda y su estado, mantener M7 aplicable y de prioridad baja por defecto y mantener M6 con prioridad alta.
- [ ] Verificar el inicializador con una identidad DEMO preparada, y dejar la comprobación de la creación integrada en T-020.

**Dependencias:** T-016, T-019, T-035

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** R-03-CA07/CA08; `design.md` §4.3; `product.md` §Matriz

**Terminado cuando:** El inicializador devuelve nueve celdas únicas con las prioridades de §4.3, M6 alta y M7 aplicable de prioridad baja; los cambios de aplicabilidad exigen motivo y conservan la celda.

---

### T-033: C3 Directorio y mapa

**Entregable:** Directorio y mapa filtrable con evidencia y vigencia visibles.

**Avance P2/P3 (06/12/2026):** directorio manual implementado en `app/directorio.php` y `app/directorio-data.php`. Se verificaron agrupación, intersección, E1/E5, V3/V5, filtros inválidos y aislamiento con MySQL DEMO y Edge. P3 está implementada en `app/detalle.php` y `app/detalle-data.php`: V2 desde P2, historial de DEMO-AFI-006 con fuentes y E/V por versión, navegación con filtros, persona E7 y respaldos adicionales verificados en Edge; 45 comprobaciones de integración de solo lectura. Véase `docs/bitacora-dia3.md` §§C.4–C.5. No se cierra la tarea integral: declaración documentada de vacancia (T-028), autoridad/equivalencia (T-034) y escritura de P4 siguen pendientes. T-035 se aplica al contexto y las lecturas de P2/P3; sus consumidores de escritura e IA siguen pendientes.

- [ ] Implementar agrupación de cargos por familia/nivel con filtros por intersección: familia, nivel, estado E (E1–E7), estado V (V1–V3) (R-09-CA01)
- [ ] Implementar que E5 se muestra rotulado «Sugerido por PREVERIX» distinguible de los hechos (R-09-CA03)
- [ ] Implementar aislamiento bidireccional real/DEMO: filtros en entorno real no devuelven datos demo y viceversa (R-09-CA04)
- [ ] Implementar que cargo sin vínculo a persona muestra «titular no registrado»; pertinencia y autoridad no se derivan de jerarquía (R-09-CA05)
- [ ] Implementar rechazo de filtro inválido: rechazar con causa, conservar vista previa vigente sin aplicar el filtro inválido (R-09-CA06)
- [ ] Implementar vista sin filtros: todos los cargos del entorno activo (R-09-CA07)
- [ ] Implementar resultado vacío: mostrar filtros aplicados + mensaje «la ausencia de resultados no implica inexistencia» sin declarar inexistencia de cargos (R-09-CA02)
- [ ] Implementar pantalla de indisponibilidad cuando MySQL está caído: informar sin mostrar directorio parcial ni datos en memoria (R-09-CA08)
- [ ] Mostrar fuentes, fragmentos, familia, nivel y vínculos con estados E y V separados; junto a V2/V3 advertir que no acredita actualidad ni R00 actual. Aplicar la regla de vacancia de T-028.

**Dependencias:** T-024, T-028, T-034, T-035

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** R-09-CA01/CA02/CA03/CA04/CA05/CA06/CA07/CA08; `design.md` §8.3; R-02-CA01/CA06 y R-06-CA06.

**[Comprobación 4 — R-07-CA04/CA05 (parcial)]:** filtros en entorno real no devuelven datos demo y viceversa.

**Terminado cuando:** filtros por familia/nivel/E/V con intersección; E5 rotulado; aislamiento real/DEMO bidireccional; «titular no registrado» cuando sin vínculo; resultado vacío sin declarar inexistencia; filtro inválido rechazado con causa y vista previa sin aplicar; sin filtros → todos los cargos; MySQL caído → indisponibilidad sin directorio parcial

---

### T-034: Autoridad de compra y equivalencia bilingüe

**Entregable:** Registro de autoridad respaldada y de equivalencias revisables.

- [ ] Implementar `autoridad_compra` ligada siempre a una `afirmacion_version_id` NOT NULL específica: la autoridad es un atributo documentado con evidencia, nunca derivada de nivel jerárquico
- [ ] Verificar que no existe ninguna regla «gerencia ⇒ autoridad» ni «nivel jerárquico ⇒ autoridad» en ningún código PHP
- [ ] Implementar `equivalencia_bilingue` como registro manual y revisable por el operador; el sistema no une cargos automáticamente
- [ ] Validar exactamente un cargo o vínculo y su pertenencia al mismo expediente/entorno antes de registrar alcance y versión de respaldo.

**Dependencias:** T-019, T-023, T-035

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** `design.md` §3.2 (autoridad_compra, equivalencia_bilingue); R-09-CA05 y R-14-CA06; `product.md` §C3

**Terminado cuando:** `autoridad_compra` ligada a afirmacion_version_id NOT NULL (evidencia); no existe regla «gerencia ⇒ autoridad» en ningún código PHP; `equivalencia_bilingue` manual y revisable

---

### T-035: Aislamiento y minimización compartidos en PHP

**Entregable:** Selector de conexión y validadores reutilizables de pertenencia y datos permitidos.

- [ ] Implementar selección de conexión por expediente/entorno y verificar pertenencia de referencias antes de consultar o escribir. Distinguir referencia inexistente de `CRUCE_ENTORNO`, incluso si coinciden los identificadores de ambas bases.
- [ ] Aplicar minimización al validar guardado y al construir el contexto de IA: solo campos permitidos, sin contactos, redes sociales, datos reales no autorizados ni adivinación de direcciones. Reutilizar los validadores en los consumidores de PHP; usar datos DEMO preparados para validar la tarea base.

**Dependencias:** T-001, T-010, T-011

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** `design.md` §§2.2, 3.3.2, 5.0, 9.3 y 9.4. R-01-CA02, R-07-CA02/CA05/CA06 e INV-8.

**Terminado cuando:** Casos DEMO de conexión, ID inexistente, ID de otro expediente/entorno y datos prohibidos identifican la causa esperada. Los puntos de consumo verifican aplicación efectiva en sus propias tareas.

---

## Grupo 5 — Contratos e IA

T-041, T-046 y T-060 comprueban contratos con datos DEMO locales. T-048 y T-052 requieren evidencia real previa de su contrato. La política común conserva Groq como principal, Gemini conforme a `tech.md`, 20 intentos físicos combinados por expediente y contexto de hasta 8 000 caracteres por solicitud, sin fragmentación.

### T-040: Adaptador PHP para envío directo a Groq

**Entregable:** Adaptador C4 y apoyo C5 que usa el presupuesto compartido de PHP.

- [ ] Preparar el cliente HTTPS directo y su frontera de transporte con las variables de IA documentadas en T-007 y valores ficticios para la prueba local. Usar T-035 para minimización y T-053 para autorización, inicio y contabilización de cada envío físico.
- [ ] Verificar el límite sobre la serialización completa de la solicitud (≤8 000 caracteres) con casos límite DEMO y sin fragmentar el contexto para eludir el tope. Probar localmente la clasificación de resultados y el bloqueo antes de enviar con contexto inválido o sin presupuesto.

**Dependencias:** T-035, T-053

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** `design.md` §§1.3, 6.3 y 7.1–7.3. R-07-CA06 y R-13-CA03.

**Terminado cuando:** Con respuestas DEMO locales, el adaptador solo llega al transporte si T-053 autoriza el inicio, respeta el contexto máximo y devuelve un resultado tipado para validación PHP. T-004 y T-048 verifican compatibilidad y recorrido real de C4. T-009 verifica el apoyo real de C5 si se habilita.

---

### T-041: Contrato C4 local con rechazo íntegro de la salida

**Entregable:** Validador PHP de lotes C4 y registro consultable de salidas rechazadas.

- [ ] Validar el cuerpo C4 exacto: raíz con solo `afirmaciones` e `instrucciones_detectadas`; nueve campos por afirmación, tipos estrictos, enums y límites. La respuesta no lleva envolvente, IDs, fuente, estado, E/V ni metadatos de operación; PHP los asocia internamente. Validar que la fuente pertenece al expediente/entorno y cada literal es localizable.
- [ ] Resolver el resultado para **toda la salida** antes de escribir propuestas. Cualquier incumplimiento, incluso en una sola propuesta de un lote mixto, devuelve error y causa específica al operador, con índice si corresponde. Conservar la salida rechazada para auditoría conforme a R-12-CA06, en el registro restringido de MySQL de §9.4, identificado por el intento guardado en PHP y por el expediente/entorno de la solicitud. Enmascarar secretos, datos prohibidos y cargas completas reflejadas en la respuesta. Los registros operativos conservan solo metadatos. Entregar el lote a T-042 solo después de superar todas las comprobaciones.
- [ ] Comprobar localmente con datos DEMO un lote válido y variantes con JSON malformado, tipo/campo inválido, fuente inexistente o cruzada y fragmento no localizable. En el caso mixto, colocar primero una propuesta válida y después la inválida. Verificar que quedan cero propuestas nuevas, las existentes permanecen intactas y el operador del expediente y entorno activos puede consultar la causa y la copia de auditoría. Comprobar denegación al consultar desde otro expediente o entorno, enmascaramiento, conservación idempotente y ausencia del cuerpo en los registros operativos. Tratar el contenido externo como datos y advertir sobre instrucciones incrustadas.

**Dependencias:** T-019, T-035

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** `design.md` §§5.0–5.1 (dos pasadas y rechazo íntegro), 6.3 (persistencia PHP), 7.2.3 (metadatos operativos) y 9.3–9.4 (datos no confiables y evidencia restringida). R-08-CA01 a R-08-CA04, R-08-CA06, R-12-CA06 e INV-7.

**Terminado cuando:** Una salida inválida, incluso un lote mixto, deja cero propuestas nuevas y muestra causa al operador. La copia restringida conserva la evidencia minimizada y cada intento tiene como máximo una copia consultable solo en el expediente y entorno autorizados. Una salida conforme se entrega íntegra a T-042.

---

### T-042: Propuestas pre-aprobación (§3.2)

**Entregable:** Persistencia de lotes C4 aptos para revisión.

- [ ] Implementar persistencia de propuesta en tabla `propuesta` con los nueve campos originales, JSON de afirmación, fuente/ingesta/operación/intento internos, fragmento literal validado y hash de identidad; sin estado sugerido E/V ni campo de revisión mutable.
- [ ] Insertar decisión inicial `propuesto` en `revision`; mostrar la propuesta sin crear afirmación, versión o evaluación.
- [ ] Verificar que la propuesta persiste SIN crear fila en `afirmacion` ni en `afirmacion_version`
- [ ] Verificar que `propuesta.afirmacion_version_id` = NULL hasta la aprobación
- [ ] Consumir solo lotes con validación íntegra exitosa de T-041. Si el validador rechaza la salida, queda fuera de la transacción de propuestas y se conserva únicamente su registro de auditoría. Persistir todas las propuestas y revisiones iniciales en una transacción PHP, con cero registros ante fallo. Una respuesta duplicada devuelve el resultado de la misma operación mediante T-053.

**Dependencias:** T-017, T-019, T-041, T-053

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** `design.md` §§3.2 y 5.1. R-01-CA01, R-08-CA03, R-12-CA01, R-12-CA06 e INV-1. ADR-001.

**Terminado cuando:** El lote conforme queda íntegro como propuesto, con fuente, fragmento y procedencia, y cero afirmaciones, evaluaciones o entradas de directorio. El lote inválido, incluso si contiene elementos válidos, o el guardado fallido dejan cero propuestas nuevas; una entrega repetida no duplica filas.

---

### T-043: Aprobación atómica propuesta → afirmación

**Entregable:** Servicio de aprobación atómica y trazabilidad de procedimientos de revisión.

- [ ] Implementar la transacción de aprobación de 9 pasos (design.md §3.2): (1) validar operador, propuesta pendiente, motivo, expediente/entorno y fuente; (2) resolver entidad por coincidencia literal; (3) crear identidad o comprobar versión esperada; (4) insertar versión con fuente/fragmento/procedencia e idioma/traducción; (5) insertar respaldo principal; (6) calcular E/V en PHP e insertar evaluación inicial y revisiones append-only; (7) enlazar propuesta↔versión; (8) activar la versión al final; (9) COMMIT o rollback total.
- [ ] Verificar que no existe estado sugerido del modelo y que E/V solo se muestran tras aprobación humana; inferencia E5, vacancia de tercero E4 y falta de fecha del dato en B V2 se prueban explícitamente.
- [ ] Implementar rechazo de aprobación sin operador autorizado: impedir la transición y registrar el intento (R-12-CA04)
- [ ] Guardar `valor`, respaldos, evaluación y revisiones; enlazar ambos sentidos de propuesta↔versión y asociar celda cuando corresponda, todo en la misma transacción. Para corregir, usar el control de versión esperada de T-024.

**Dependencias:** T-022, T-024, T-026, T-030, T-042

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** R-12-CA02/CA05; INV-1; ADR-001; ADR-002; `design.md` §3.2 (Aprobación atómica); R-11-CA03, R-12-CA04 y R-12-CA08.

**Terminado cuando:** transacción completa con los 9 pasos o rollback total; propuesta sin E/V antes de revisión; aprobación humana calcula E/V y enlaza propuesta↔versión; aprobación sin operador autorizado → rechazo y registro del intento

---

### T-044: Revisión humana de propuestas (pantalla §8.4)

**Entregable:** Pantalla e historial de revisión humana de propuestas.

- [ ] Implementar lista de propuestas con los nueve campos de salida, fragmento resaltado, fuente/clase e instrucciones detectadas; no presentar E/V antes de revisión humana.
- [ ] Implementar aprobación con motivo no vacío (no solo espacios): si motivo vacío → rechazo del intento con mensaje (R-12-CA08)
- [ ] Implementar rechazo con motivo no vacío: propuesta rechazada conservada íntegra en historial de revision (R-12-CA03)
- [ ] Implementar que solo existen las transiciones propuesto→aprobado y propuesto→rechazado (R-12-CA07)
- [ ] Implementar aviso «tratado como dato no confiable» cuando el texto de fuente contiene instrucciones incrustadas (R-08-CA01, INV-7)
- [ ] Verificar que una propuesta rechazada no puede reincorporarse sin extracción y revisión nuevas (R-12-CA07)
- [ ] Registrar también el intento de rechazo sin operador autorizado. Mostrar causa al rechazar una transición inválida o un motivo compuesto solo de espacios, sin alterar la revisión vigente.

**Dependencias:** T-012, T-043

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** R-12-CA03/CA07/CA08; R-08-CA01; `design.md` §8.4

**Terminado cuando:** lista con fragmento literal e instrucciones detectadas; E/V se calculan y muestran solo al aprobar; motivo vacío → rechazo; propuesta rechazada íntegra en historial; solo dos transiciones permitidas

---

### T-045: Contrato C5 determinista sin IA

**Entregable:** Respuesta JSON de auditoría determinista y vista de vacíos.

- [ ] Implementar producción del contrato C5 por PHP usando el algoritmo §4.4: exactamente 9 celdas con estado_investigacion, causa y referencias; sin depender de Gemini, Groq, MCP ni n8n (R-03-CA06)
- [ ] Verificar que el contrato tiene exactamente 9 elementos (M1–M9) sin duplicados
- [ ] Verificar que el resultado es idéntico en ejecuciones repetidas con los mismos datos (R-13-CA07)
- [ ] Implementar que redaccion_ia=false por defecto; contrato válido cuando IA no disponible
- [ ] Implementar que el auditor no usa «exhaustividad» ni «autoridad de compra» para describir «con_evidencia_util» (R-03-CA09)
- [ ] Producir vacíos, causas, referencias de versión exactas y tareas de investigación siguiendo aplicabilidad y prioridad. Mostrar M7 aplicable con prioridad baja. Una celda no aplicable se conserva con estado y motivo, sin tarea. Mantener el contrato C5 con o sin apoyo IA y evitar declaraciones de inexistencia o cobertura total.

**Dependencias:** T-031, T-032

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** R-03-CA06; R-13-CA02/CA07; `design.md` §§5.2, 4.4

**Terminado cuando:** PHP produce exactamente 9 celdas en contrato C5; resultado idéntico en ejecuciones repetidas; sin IA disponible → contrato emitido con redaccion_ia=false y la causa (R-13-CA01/CA02)

---

### T-046: Apoyo IA opcional de C5 y validación local

**Entregable:** Subcontrato de redacción comprobado localmente y conectado al auditor determinista.

- [ ] Validar localmente el subcontrato §5.2.3 con entrada limitada a celdas y vacíos ya calculados por PHP y salida de tareas con descripción ≤500 y prioridad. Tratar el apoyo como redacción revisable, con presupuesto T-053.
- [ ] Usar el adaptador directo T-040 y la política compartida T-047. Al fallar el apoyo, entregar el contrato C5 con `redaccion_ia=false`, causa y detalle de partes completadas y omitidas para que T-055 los registre y muestre. T-009 califica y comprueba el apoyo real cuando se habilite.

**Dependencias:** T-040, T-045, T-047

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** `design.md` §§5.2, 5.2.3, 8.5 y 9.5. R-13-CA02/CA04/CA05/CA06 y R-15-CA08.

**Terminado cuando:** Dos respuestas DEMO simuladas equivalentes de Gemini/Groq pasan únicamente por el mismo validador; una salida inválida o un fallo deja el resultado determinista con causa y sin cambios de estado. El apoyo conforme se muestra sujeto a revisión humana.

---

### T-047: Política y conexión de respaldo Gemini

**Entregable:** Decisión de respaldo centralizada en PHP y reutilizable por C4, C5 opcional y C6.

- [ ] Usar Groq como principal según `tech.md`. Distinguir confirmación explícita de cuota/tokens de 429 aislado, JSON truncado, límite de contexto u otras causas; un HTTP 503 de Groq también habilita respaldo. No respaldar por credenciales, validación, seguridad, falta de Internet o caída de núcleo/MCP/n8n.
- [ ] Si el agotamiento está confirmado o Groq responde HTTP 503 en el primer intento, y Gemini está configurado, hay cupo y espacio bajo el máximo de envíos por operación, usar la reserva compartida de T-053 y el mismo contexto mínimo (≤8 000 caracteres), esquema y validador PHP del componente. Permitir un único intento Gemini por operación con identificador físico propio, sin ciclos ni reenvíos automáticos. Si Groq no está configurado, usar Gemini directamente y registrar el proveedor seleccionado. El cambio de proveedor conserva el presupuesto acumulado.
- [ ] Registrar operación, intento, proveedor, modelo, componente, motivo, resultado, fecha y consumo, excluyendo claves y cargas completas. Mostrar «Groq no disponible; se utilizó Gemini de respaldo» al ejecutar el respaldo. Si Gemini falla, no está configurado o se agota el presupuesto, devolver causa y estado parcial a T-048, T-052 y al apoyo de C5 si se habilita para presentar el modo manual de T-055.

**Dependencias:** T-040, T-041, T-053, T-060

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** `design.md` §§6.2.4, 7.1, 7.2.2 y 7.2.3. R-15-CA01 a R-15-CA10.

**Terminado cuando:** Con respuestas DEMO controladas, un agotamiento confirmado o HTTP 503 de Groq habilitan un único intento Gemini; un 429 aislado, contexto y demás causas excluidas conservan el manejo normal. El uso directo de Gemini si Groq no está configurado se registra. El resultado tardío no duplica persistencia o consumo. T-048 y T-052 verifican las rutas reales de C4 y C6. T-009 comprueba el apoyo real de C5 cuando se habilite.

---

### T-048: Recorrido directo C4

**Entregable:** Extractor C4 conectado al transporte calificado; evidencia DEMO de extremo a extremo.

- [ ] Conectar solicitud C4 a T-040/T-047, a las dos pasadas T-041 y a la persistencia T-042.
- [ ] Verificar el recorrido real con los modelos calificados en T-004 y datos DEMO. Para agotamiento, respuestas tardías o errores específicos usar respuestas controladas y distinguirlas en el registro de la evidencia de compatibilidad real. Verificar opciones manuales aun si no existe extracción.

**Dependencias:** T-004, T-044, T-047, T-055

**Bloqueos:** BLQ-04 (C4)

**Ref:** `design.md` §§1.3, 5.1, 7.3, 8.4 y 9.5. R-08-CA03/CA05, R-12-CA01/CA06 y R-15-CA01/CA08/CA09.

**Terminado cuando:** El recorrido directo entrega un lote conforme a revisión y conserva el registro manual ante fallo; los registros muestran el uso del mismo validador para ambos proveedores. La ruta directa funciona con n8n y MCP indisponibles.

---

## Grupo 6 — Integraciones

T-050 comprueba las herramientas de lectura localmente. T-051 conecta n8n al servidor después de que T-003 cierre BLQ-03. T-053 entrega el mecanismo de presupuesto compartido antes de conectarlo al adaptador PHP o al flujo C6.

### T-050: Servidor MCP Python — 5 herramientas de solo lectura

**Entregable:** Servidor MCP con cinco herramientas y cuenta de lectura restringida.

- [ ] Implementar el servidor MCP en Python con las 5 herramientas (design.md §6.1): `consultar_expediente`, `consultar_cargos`, `consultar_evidencias`, `consultar_vacios_matriz`, `consultar_presupuesto_ia`
- [ ] Exigir `MCP_TOKEN` de `.env` en las herramientas y verificarlas localmente con el SDK. La conexión desde n8n por el transporte elegido se integra en T-051
- [ ] Implementar que cada herramienta exige `expediente` y `entorno`; rechazar consultas del entorno contrario con CRUCE_ENTORNO
- [ ] Crear vistas de solo lectura para ficha, cargos, evidencias con versión/evaluación, vacíos y presupuesto. Otorgar acceso MCP únicamente a esas vistas en la base del entorno correspondiente y verificar rechazo de escritura, lectura directa de tablas y SQL libre.
- [ ] Verificar que el servidor nunca devuelve claves, cargas de texto completas ni datos del entorno contrario
- [ ] Implementar rechazo con TOKEN_INVALIDO ante llamada sin MCP_TOKEN válido

**Dependencias:** T-002, T-006, T-033, T-045, T-053

**Bloqueos:** BLQ-01, BLQ-02 (PHP), BLQ-02 (Python/SDK MCP)

**Ref:** `design.md` §§6.1, 6.2.5 y 9.3. R-07-CA05, R-14-CA01 y R-14-CA05.

**Terminado cuando:** Las cinco herramientas responden en la comprobación local del servidor con JSON normalizado; sin escritura posible; CRUCE_ENTORNO rechazado; TOKEN_INVALIDO rechazado; sin datos del entorno contrario; llamar sin token → TOKEN_INVALIDO; intentar escritura desde MCP → rechazo de permisos

---

### T-051: Coordinación n8n C6 — autorización por envío físico

**Entregable:** Intercambio local autenticado y coordinado por PHP.

- [ ] Conectar n8n con el servidor de T-050 usando el transporte elegido y demostrado por T-003. Comprobar lectura autenticada en C6 antes de conectar un proveedor real.
- [ ] Implementar webhook PHP→n8n (solo 127.0.0.1) con cabecera `Authorization: Bearer N8N_WEBHOOK_TOKEN`
- [ ] Implementar callback n8n→PHP con `Authorization: Bearer N8N_CALLBACK_TOKEN`
- [ ] Conectar webhook, callback e inicio único del envío a T-053. Validar token, TTL, intento, proveedor y contexto. Solo después de la transición atómica a `en_vuelo` puede salir la solicitud.
- [ ] Verificar que el contexto autorizado coincide con `prompt_hash`. Probar rechazo de token, intento o proveedor incorrectos y establecer que los callbacks duplicados o tardíos usan el identificador físico original.
- [ ] Implementar que la lectura MCP ocurre antes de reservar presupuesto; si MCP falla durante la lectura previa → 0 reservas y 0 intentos consumidos para esa operación, flujo C6 termina con causa MCP_NO_DISPONIBLE
- [ ] Verificar que historiales de n8n no conservan cargas del expediente (solo operacion_id, intento_id, estados y prompt_hash)

**Dependencias:** T-003, T-006, T-050, T-053

**Bloqueos:** BLQ-03

**Ref:** `design.md` §§6.2.1–6.2.5; R-14-CA01

**Terminado cuando:** Webhook y callback autentican por separado. El transporte decidido y demostrado por T-003 devuelve el contexto de prueba antes de reservar. Una autorización inválida o repetida no habilita envíos; un fallo de lectura MCP deja cero reservas y consumos nuevos. Verificar con un emisor controlado.

---

### T-053: Presupuesto compartido, transición atómica de envío y liberación segura

**Entregable:** Servicio PHP de reservas y consumo con autorización de un solo uso por intento.

- [ ] Serializar la reserva por expediente. Admitir un nuevo intento solo si `intentos_consumidos + intentos_reservados + 1 ≤ 20` para Gemini y Groq combinados. Vincular la autorización al intento, operación, proveedor y contexto, con TTL de 120 s y solo el hash persistido.
- [ ] Antes de enviar, PHP adquiere el derecho de envío en una transacción que valida la autorización vigente y de un solo uso. En esa misma transición `autorizado → en_vuelo`, invalida la autorización usada, decrementa reservas e incrementa consumidos. PHP directo y n8n pueden iniciar el envío únicamente al recibir la confirmación de esa transición por primera vez. Repetir la solicitud de autorización devuelve el estado previo sin conceder otro derecho de envío.
- [ ] Tratar el vencimiento o un fallo previo como disparadores para revisar la reserva. Con los mismos bloqueos sobre intento y contador que usa el inicio, comprobar que el intento sigue `reservado` o `autorizado` y que nunca se concedió el inicio. Solo en esa transacción se puede invalidar la autorización, pasar a `anulado`, decrementar reservas una vez y registrar la causa. Si gana la anulación, la autorización ya no permite ningún envío.
- [ ] Si gana el inicio o no se puede confirmar la recepción, conservar el consumo, incluso ante pérdida de confirmación, caída del emisor o callback tardío. Impedir el reenvío con el mismo `intento_id`. T-047 puede reservar un único intento Gemini con un nuevo `intento_id` en la misma operación únicamente si hay agotamiento confirmado o HTTP 503 de Groq, configuración válida, presupuesto y espacio bajo el máximo de envíos por operación. Reprocesar la operación con el mismo `operacion_id` no abre nuevos intentos; una nueva solicitud expresa obtiene otro identificador de operación.
- [ ] Comprobar localmente ambos órdenes de la carrera entre inicio y anulación, vencimiento previo, consumo preservado tras inicio o timeout, duplicados y reenvío con el mismo identificador. Mantener un resultado aceptado por operación y descartar el tardío sin duplicar resultado, reserva ni consumo.

**Dependencias:** T-017, T-019, T-035

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** `design.md` §§6.2.1–6.2.4 y 7.2.1–7.2.4. `tech.md` §§Operación, presupuesto y fallos, Política Groq → Gemini del D0. R-13-CA03, R-15-CA01/CA04/CA06/CA07 y ADR-002 §2.5.

**Terminado cuando:** Si gana la anulación se libera una reserva y el contador de consumidos queda igual; si gana el inicio se consume un cupo y la anulación queda bloqueada. En ambos casos se modifica el contador una sola vez. Un intento en vuelo o de recepción incierta conserva el consumo y nunca se reenvía con el mismo ID. Con 19 consumidos y el intento 20 ya en vuelo no cabe Gemini. Una respuesta tardía no cambia el resultado aceptado ni el consumo.

---

### T-055: Continuidad y registro consultable de parcialidad

**Entregable:** Presentación y consulta de fallos y resultados parciales sin dependencia de servicios externos.

- [ ] Implementar el tratamiento PHP compartido de causas y el registro observable y consultable de causa, partes completadas y partes omitidas, con el expediente/entorno correspondiente.
- [ ] Mantener el acceso a ficha, evidencias, directorio, auditoría determinista, plan manual y reporte. Informar fallo de C6 con su causa; las acciones siguen dependiendo del operador. Conectar el tratamiento en las fronteras reales mediante T-048 y T-052, y en T-009 si se habilita el apoyo de C5.

**Dependencias:** T-027, T-033, T-045, T-053, T-064

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** `design.md` §§5.2, 8.5–8.7 y 9.5. R-08-CA05, R-13-CA01/CA03/CA05/CA06 y R-14-CA07.

**Terminado cuando:** Con señales DEMO de Internet, MCP, n8n, cuota o presupuesto indisponibles, la interfaz identifica la causa y muestra en historial qué se completó y qué se omitió. El núcleo conserva datos y permite registro, auditoría y reporte manual.

---

## Grupo 7 — Plan y reporte

T-060 valida el contrato y T-061 guarda el plan sugerido antes de T-052. El reporte y el historial manual pueden construirse con datos locales.

### T-060: Validación local del contrato C6 en dos pasadas

**Entregable:** Validador PHP estructural y semántico probado con entradas y salidas DEMO preparadas.

- [ ] Implementar dos pasadas sobre la entrada y salida: envolvente, tipos, estructura cerrada, enumeraciones, límites y hasta 20 pasos consecutivos; validar el máximo de 8 000 caracteres de la solicitud serializada, sin fragmentación para eludirlo. Usar datos preparados localmente, sin MCP, n8n ni proveedores.
- [ ] Validar cargo/canal existentes o desconocidos y fuentes con versión exacta de la afirmación y evaluación concreta; confirmar que cada referencia y pareja versión/evaluación existe en el contexto autorizado. Tratar las instrucciones externas como datos y comprobar las exclusiones de RFQ, destinatarios, contacto y autoridad inferida.
- [ ] Exponer nivel y justificación de pertinencia separados de E/V y explicar la confianza por afirmación. Con respaldo insuficiente, `disponible=false`, causa y listas vacías. Rotular inferencias E5 con respaldo y razonamiento conservados. Documentar en el cierre la discrepancia del nombre del estado y las referencias de fuente en §5.3.

**Dependencias:** T-035

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** `design.md` §§5.0, 5.3, 6.3 y 8.6. R-05-CA01 a R-05-CA04, R-11-CA07, R-14-CA01/CA05/CA06 e INV-7.

**Terminado cuando:** Los ejemplos DEMO del validador muestran confianza real por afirmación y referencias exactas. Fuera del contexto se rechaza con causa. Si falta respaldo, aparece una limitación con causa y listas vacías. La verificación ocurre antes de T-052 y de cualquier ensayo real de proveedor de C6.

---

### T-061: `plan_sugerido` separado de `accion`

**Entregable:** Almacenamiento idempotente y vista del plan sugerido.

- [ ] Implementar guardado de `plan_sugerido` (Panel A, design.md §8.6): PHP persiste la respuesta DEMO validada localmente o recibida del flujo integrado del estratega como `plan_sugerido`, sin crear ninguna fila en `accion`. Verificar el servicio con datos preparados sin esperar T-052.
- [ ] Verificar que guardar o visualizar un `plan_sugerido` → 0 filas nuevas en `accion`
- [ ] Implementar que el descarte de `plan_sugerido` con motivo → estado=descartado; las acciones ya incorporadas permanecen intactas
- [ ] Implementar que `plan_sugerido.estado` solo puede ser guardado o descartado
- [ ] Guardar idempotentemente por operación conforme a T-053. Mostrar datos del plan, versiones y evaluaciones citadas según el contrato validado.

**Dependencias:** T-018, T-019, T-053, T-060

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** R-14-CA02; `design.md` §§3.2 (plan_sugerido), 8.6

**Terminado cuando:** guardar plan_sugerido → 0 filas en accion; descarte → acciones previas intactas; plan_sugerido.estado solo guardado/descartado

---

### T-052: Flujo C6 integrado con MCP, n8n y ambos proveedores

**Entregable:** Recorrido C6 completo con evidencia DEMO de integración y fallo.

- [ ] Orquestar consulta MCP antes de reservar, autorización y envío por n8n (T-051/T-053), clasificación y posible Groq (T-047), validación PHP (T-060) y guardado de una única respuesta como `plan_sugerido` (T-061). Cargar en el almacén de credenciales de n8n los valores locales de T-007 para los modelos calificados en T-008.
- [ ] Comprobar salida DEMO integrada por cada proveedor calificado. Con respuestas controladas, verificar falta de MCP antes de la reserva, fallo de n8n tras reservar y antes de conceder el inicio, con anulación atómica si se confirma que nunca se concedió, y fallo o incertidumbre tras concederlo, con consumo preservado y sin reenvío del ID físico. Reutilizar T-055 para causa y modo manual.
- [ ] Comprobar que el contenido MCP, las fuentes y las respuestas externas se tratan como datos. El flujo no envía mensajes, no crea destinatarios ni RFQ, y carece de acceso de escritura a la base; guardar el plan deja las acciones sin cambios.

**Dependencias:** T-008, T-047, T-051, T-053, T-055, T-060, T-061

**Bloqueos:** BLQ-04 (C6)

**Ref:** `design.md` §§5.3, 6.2.1–6.2.5, 6.3, 7.2 y 8.6. R-14-CA01/CA02/CA05/CA06/CA07 y R-15.

**Terminado cuando:** El recorrido registra la operación, consulta MCP, reserva, autoriza el inicio una vez y envía el intento, clasifica la respuesta, aplica el respaldo cuando procede y persiste un único plan validado por PHP. La falla deja causa consultable y conserva el acceso manual.

---

### T-062: Incorporación expresa de acción (§3.2)

**Entregable:** Intervención expresa para incorporar un paso y sus respaldos.

- [ ] Añadir la incorporación por paso mediante el botón «Incorporar como acción» en el Panel A. Reutilizar el registro manual independiente de T-027.
- [ ] Implementar la transacción de incorporación (design.md §3.2 «Incorporación expresa»): (1) validar sesión y expediente/entorno; (2) validar referencias del paso; (3) insertar `accion` (estado=pendiente, origen, plan_sugerido_id si aplica, responsable/fecha/canal desconocidos o pendientes con causa, limitacion si disponible=false); (4) insertar `accion_respaldo` si hay evaluaciones; (5) insertar `accion_historial` inicial; (6) confirmar o revertir todo
- [ ] Implementar que referencia inválida en un paso → bloquea ese paso con causa, sin afectar la incorporación de otros pasos
- [ ] Verificar que accion sin cargo/canal conocidos persiste con limitacion explícita (R-14-CA04)

**Dependencias:** T-027, T-061

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** R-14-CA02/CA04; `design.md` §3.2 (Incorporación expresa)

**Terminado cuando:** Solo el gesto expreso incorpora un paso válido. Acción, respaldos e historial inicial se confirman juntos o se revierten juntos; una referencia inválida bloquea el paso afectado.

---

### T-063: Historial de acciones (`accion_historial` de solo inserción)

**Entregable:** Historial de cambios de acción de solo inserción.

- [ ] Implementar que toda transición de estado de `accion` inserta una fila en `accion_historial` con: campo_modificado, valor_anterior, valor_nuevo, autor, fecha, motivo (todos NOT NULL)
- [ ] Implementar que no existe UPDATE ni DELETE en `accion_historial` por mecanismo PHP (solo inserción efectiva)
- [ ] Implementar que R01 no se declara obtenido en ninguna parte de la interfaz por marcar una acción como completado (ADR-002 §2.4)
- [ ] Verificar que cambio de estado → fila insertada en accion_historial con estado_anterior correcto
- [ ] Aplicar el historial a actualizaciones manuales de responsable, fecha, cargo, canal y respaldos, además del estado. Conservar valor anterior y nuevo, autor, fecha y motivo, sin sobrescritura del historial.

**Dependencias:** T-027

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** R-14-CA04/CA08; INV-6; ADR-002 §2.4; `design.md` §3.2 (accion_historial)

**Terminado cuando:** toda transición de estado inserta fila en accion_historial; UPDATE/DELETE en accion_historial imposible por mecanismo PHP; accion completado → R01 no declarado en ninguna parte de la interfaz

---

### T-064: Reporte HTML imprimible (§8.7)

**Entregable:** Reporte HTML imprimible y registro de versiones/evaluaciones citadas.

- [ ] Implementar reporte generado por PHP en HTML: secciones separadas hechos (E1 factuales), hipótesis (E5 rotuladas «Sugerido por PREVERIX»), testimonios (E7 en sección separada rotulados como testimonio), limitaciones (E6 con motivo + vacíos + datos restringidos sin fuente oficial excluidos)
- [ ] Implementar advertencia visible junto a toda afirmación V2/V3 de que no acredita actualidad, sin excluirla de su sección (R-14-CA09)
- [ ] Implementar exclusión total de datos DEMO en el reporte del entorno real (R-14-CA11)
- [ ] Implementar que datos con solo E2/E3/E4 sin fuente oficial no se publican como hechos reales (R-14-CA10)
- [ ] Implementar cabecera con fecha_evaluacion, versión_ficha y presupuesto IA consumido
- [ ] Implementar que el reporte no contiene envíos, destinatarios ni RFQ (R-14-CA02)
- [ ] Implementar registro de `reporte.evaluaciones_citadas` con la lista de evaluacion_id que respaldaron las secciones
- [ ] Verificar impresión a PDF desde el navegador sin biblioteca adicional (Decisión 3 de la ficha)
- [ ] Exigir para datos reales restringidos una fuente oficial pública E1, versión activa y revisión aprobada. Conservar testimonios y limitaciones separados de hechos y mostrar junto a cada V2/V3 su advertencia. Registrar evaluaciones exactas y mostrar banda DEMO en cada página de ese entorno.

**Dependencias:** T-018, T-024, T-033, T-045, T-063

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** R-14-CA03/CA09/CA10/CA11; R-07-CA04; `design.md` §8.7

**Terminado cuando:** secciones separadas hechos/hipótesis/testimonios/limitaciones; advertencia V2/V3 visible sin excluir de sección; DEMO ausente; datos solo E2/E3/E4 no publicados como hechos reales; cabecera con fecha_evaluacion + versión_ficha + presupuesto; reporte.evaluaciones_citadas registrada

---

## Grupo 8 — Verificación y documentación

T-071 puede cotejar invariantes localmente con datos DEMO preparados. T-072 comprueba continuidad en los recorridos integrados mediante fallos controlados y T-070 documenta la evidencia por criterio. T-073 reúne sus resultados.

### T-070: Verificación por criterio R-01 a R-15

**Entregable:** Evidencia verificable por criterio de aceptación.

- [ ] Ejecutar y documentar **[Comprobación 1]** R-01-CA01/CA02: sin fuente → rechazo; fuente otro entorno → CRUCE_ENTORNO
- [ ] Ejecutar y documentar **[Comprobación 2]** R-12-CA01: propuesta persiste sin afirmación; afirmacion_version_id=NULL
- [ ] Para R-12-CA06, comprobar que un lote mixto produce cero propuestas nuevas, conserva la salida rechazada para auditoría e informa al operador la causa. Reutilizar la evidencia local de T-041/T-042 y distinguirla de las pruebas con proveedor real.
- [ ] Ejecutar y documentar **[Comprobación 3]** R-11-CA04/CA05 INV-6: corrección sin sobrescritura; v n íntegra tras v n+1
- [ ] Ejecutar y documentar **[Comprobación 4]** R-07-CA04/CA05: aislamiento real/DEMO bidireccional; reporte real sin DEMO
- [ ] Ejecutar y documentar **[Comprobación 5]** R-03-CA01/CA04: precedencia conflicto en celda; E6 insuficiencia sin conflicto
- [ ] Ejecutar y documentar **[Comprobación 6]** R-06-CA03: límites 12/24 meses exactos; 9 casos C1–C9
- [ ] Ejecutar y documentar **[Comprobación 7]** R-08-CA01 INV-7: instrucciones como datos; sin obediencia; advertencia reportada
- [ ] Ejecutar y documentar **[Comprobación 8]** R-15-CA01/CA04/CA05: agotamiento o HTTP 503 de Groq + único Gemini + aviso
- [ ] Ejecutar y documentar **[Comprobación 9]** R-15-CA02: 429 aislado → Gemini NO activado; CAUSA_INDETERMINADA
- [ ] Ejecutar y documentar **[Comprobación 10]** R-15-CA06: 19+1 → sin Gemini; tope consumidos + reservados ≤ 20
- [ ] Ejecutar y documentar **[Comprobación 11]** R-15-CA07: sin duplicados ante respuesta tardía
- [ ] Reutilizar la evidencia de T-072 para la Comprobación 12 (R-13-CA01 y R-14-CA07).
- [ ] Completar cada fila de la matriz con evidencia de todos los resultados observables. Reutilizar las comprobaciones numeradas, los cierres locales y T-072 solo cuando cubran la misma condición; ejecutar los casos complementarios de la fila. La comprobación local de T-046 para el apoyo de C5 es obligatoria. La habilitación real de ese apoyo exige evidencia de T-009. Registrar por ID todo caso pendiente de definición o evidencia, sin darlo por aceptado.

**Dependencias:** T-047, T-052, T-062, T-072

**Bloqueos:** ninguno adicional a sus dependencias

**Ref:** R-01 a R-15, matriz de cobertura por criterio de este plan y `design.md` §10.1.

**Terminado cuando:** Los 107 criterios de aceptación tienen evidencia conforme para todos sus casos previstos. Los doce escenarios generales aportan evidencia reutilizable a las filas aplicables. Si hay una brecha documental, de comportamiento o de evidencia, el criterio y el cierre de aceptación siguen pendientes.

---

### T-071: Comprobaciones de INV-1 a INV-8 (escenarios de §10.2)

**Entregable:** Evidencia local por cada uno de los ocho invariantes, con casos DEMO preparados en PHP/base.

- [ ] Verificar INV-1: entradas manuales y C4 sin fuente se rechazan en PHP y la base rechaza inserciones sin FK válida. Una sugerencia C6 sin respaldo solo puede convertirse en una acción limitada por gesto expreso del operador.
- [ ] Verificar INV-2: editar traducción no cambia titulo_original; cargo sin título original rechazado
- [ ] Verificar INV-3: cargo sin titular persiste; persona sin cargo persiste; vinculo.cargo_id=NULL es posible
- [ ] Verificar INV-4: fuente sin fecha de consulta rechazada; fuente con fecha del dato desconocida se recupera desde MySQL con `NULL` y se muestra como «desconocido» en la interfaz
- [ ] Verificar INV-5: toda afirmación listada muestra un E válido y un V válido; rechazar evaluaciones fuera de los dominios y comprobar E5 rotulado «Sugerido por PREVERIX» en directorio, plan y reporte
- [ ] Verificar INV-6: UPDATE directo en afirmacion_version imposible por mecanismo PHP; conflicto de versión ante edición concurrente; toda transición de accion conserva estado anterior
- [ ] Verificar INV-7: usar texto de fuente y salidas DEMO para C4 y C6; la instrucción incrustada no modifica reglas ni provoca ejecución de herramientas. Verificar la advertencia con los casos locales; la evidencia de MCP/n8n integrado se recoge aparte en T-070, comprobación 7
- [ ] Verificar INV-8: para cada tabla persistente, probar una fila DEMO válida y rechazar la misma fila sin `codigo_demo`, con prefijo distinto de `DEMO-`, con código duplicado o con solo `es_demo`; comprobar `codigo_demo=NULL` en real. Sin campos de correo/teléfono en ninguna tabla.

**Dependencias:** T-033, T-044, T-062, T-064

**Bloqueos:** BLQ-01, BLQ-02 (PHP)

**Ref:** INV-1 a INV-8. `design.md` §§4.5, 9.3 y 10.2; matriz de invariantes de este plan.

**Terminado cuando:** Los casos locales de las ocho filas tienen evidencia conforme. La verificación integral de INV-7 añade la evidencia de C6 recogida en T-070; ambas se cotejan en el cierre de T-073.

---

### T-072: Continuidad ante fallos (escenarios §9.5)

**Entregable:** Evidencia de continuidad en los recorridos integrados mediante respuestas y fallos controlados. La calificación real se demuestra en las tareas de integración correspondientes.

- [ ] Verificar escenario Groq agotado confirmado → Gemini + aviso visible; alternativa manual si Gemini también falla
- [ ] Verificar escenario red caída → extracción y estratega caídos con causa; registro manual disponible
- [ ] Verificar escenario MCP caído → flujo C6 fallido con causa; 0 intentos consumidos; registro manual del plan disponible (R-14-CA07)
- [ ] Verificar escenario n8n caído → flujo C6 fallido con causa; C4/C5 no dependen de n8n (design.md §2.4)
- [ ] Verificar escenario presupuesto 20 agotado → sin envíos a ningún proveedor; manual + auditoría determinista + reporte disponibles
- [ ] Verificar escenario PHP/MySQL caídos → error claro; sin persistencia aparente (R-10-CA04)
- [ ] Comprobar cada fallo por separado y un fallo combinado. En cada caso, verificar causa concreta, partes completadas/omitidas, datos previos, registro manual de evidencias y plan, consulta de ficha/directorio, auditoría y reporte si el núcleo está disponible. Comprobar que no se crean acciones ni planes sustitutos automáticos. Para una reserva de n8n abandonada, distinguir anulación antes de conceder el inicio de pérdida de confirmación después de concederlo. Verificar los contadores y el rechazo del reenvío con el mismo identificador físico.

**Dependencias:** T-027, T-040, T-045, T-046, T-047, T-048, T-050, T-051, T-052, T-053, T-055, T-064

**Bloqueos:** ninguno adicional a sus dependencias

**Ref:** R-08-CA05, R-09-CA08, R-10-CA04, R-13-CA01/CA03/CA05/CA06, R-14-CA07, R-15-CA03/CA06/CA09 y `design.md` §9.5.

**Terminado cuando:** Cada escenario de §9.5 tiene evidencia propia de causa, consumo o liberación según el estado del envío, efecto sobre operaciones en curso y disponibilidad del núcleo manual.

---

### T-073: Actualización de trazabilidad, README y `validacion.md`

**Entregable:** Trazabilidad de validación y documentación respaldada por evidencia.

- [ ] Completar la tabla A de `validacion.md` con el ID de criterio R-NN-CANN que existe en `requirements.md` para cada requisito del D0
- [ ] Completar la tabla B de `validacion.md`: cada fila cita el criterio R-NN-CANN que existe en `requirements.md` y el elemento (entidad/campo/componente) que existe en `design.md`; sin referencias supuestas
- [ ] Actualizar `validacion.md` §D con los resultados reales de las tareas ejecutadas (herramienta, uso y estado)
- [ ] Actualizar `README.md` con: equipo e integrantes, versiones verificadas (PHP, Python, SDK MCP, n8n, motor BD, modelos Gemini/Groq), estado del proyecto
- [ ] Verificar que ningún ID de criterio o elemento en `validacion.md` apunta a algo inexistente en `requirements.md` o `design.md`
- [ ] Registrar las brechas de diseño y la evidencia por criterio de la matriz. Vincular el transporte demostrado por T-003, la verificación de la conexión MySQL de T-005 y la calificación de modelos por componente. Cotejar conjuntamente la evidencia local de T-071 y el caso integrado de C6 de T-070 para INV-7. Identificar el apoyo real de C5 como deshabilitado o citar su evidencia cuando se habilite. Mantener pendiente toda comprobación sin evidencia.

**Dependencias:** T-070, T-071, T-072

**Bloqueos:** ninguno adicional a sus dependencias

**Ref:** `design.md` §§10.1–10.2 (trazabilidad), 12 (pendientes técnicos), 13.1–13.3 (revisión); `validacion.md` §§A, B y D; `structure.md` §Repositorio obligatorio.

**Terminado cuando:** tablas A/B de `validacion.md` citadas con ID de criterio y encabezado/campo realmente presentes; README con evidencia del equipo y versiones verificadas; `validacion.md` §D actualizado con resultados reales; ninguna referencia supuesta

---

## Cobertura por criterio de aceptación

Cada criterio tiene tareas de implementación, una verificación asignada y un resultado observable. T-070 consolida la evidencia de las 111 filas. Las comprobaciones numeradas 1–12 de T-070 se reutilizan solo para los casos que demuestran. Cuando una fila añade un caso complementario, ese caso también es obligatorio. T-072 ejecuta los casos integrados de continuidad identificados en la matriz. La tabla final distingue casos previstos de casos cuyo cierre depende de una precisión externa.

| Criterio | Implementación | Tarea o comprobación de verificación | Resultado observable previsto |
| --- | --- | --- | --- |
| R-01-CA01 | T-023, T-041, T-042 | T-070 · comprobación 1 y caso C4 | Omitir fuente en entrada manual y propuesta; mensaje «fuente obligatoria» y cero registros. |
| R-01-CA02 | T-023, T-035 | T-070 · comprobación 1 y referencias inexistentes | Probar ID inexistente, de otro expediente y del otro entorno; causa específica y cero escrituras. |
| R-01-CA03 | T-023, T-027 | T-070 · caso de esta fila | Registrar recomendación sin respaldo; solo una acción con limitación, cero afirmaciones, fuentes y respaldos nuevos. |
| R-01-CA04 | T-015, T-019, T-023, T-027, T-043, T-062 | T-070 · comprobación 1 y cierre de T-019 | Comprobar entrada manual, C4 y persistencia expresa de una inferencia C6 sin fuente. PHP rechaza la afirmación; la base rechaza una fuente nula o inexistente. Una acción limitada sin respaldo sigue el caso R-01-CA03 y no crea afirmación. |
| R-02-CA01 | T-022, T-028, T-033 | T-070 · cierre de T-033 | Registrar cargo sin persona; directorio muestra «titular no registrado» y ausencia de declaración de vacancia. |
| R-02-CA02 | T-014, T-022 | T-070 · caso de esta fila | Guardar persona sin cargo textual y vínculo sin cargo; inspeccionar los campos y navegar la relación solo por vínculo. |
| R-02-CA03 | T-022 | T-070 · caso de esta fila | Añadir o corregir traducción; releer título original, idioma y traducción como valores independientes. |
| R-02-CA04 | T-022, T-030 | T-070 · caso de esta fila | Guardar vínculo con fechas opcionales; sin fin no se infiere continuidad ni se rotula como vigente por tal ausencia. |
| R-02-CA05 | T-022, T-023, T-043 | T-070 · caso de esta fila | Intentar registrar un cargo traducido sin título original por entrada manual y por aprobación C4. Ver causa «título original obligatorio» en ambos casos y cero afirmaciones nuevas. |
| R-02-CA06 | T-028, T-033 | T-070 · caso de esta fila | Intentar declarar vacante con y sin fuente oficial que la documente expresamente; solo el caso E1 respaldado muestra la vacancia. |
| R-02-CA07 | T-023, T-028, T-030, T-043 | T-070 · caso de esta fila | Registrar «vacante» desde fuente de terceros; conservar E4 y rótulo de vacancia reportada, sin mostrar confirmación E1 ni convertir la falta de titular en vacancia. |
| R-02-CA08 | T-015, T-022, T-023, T-043 | T-070 · caso de esta fila | Guardar el título de Carla como afirmación de persona con idioma `en`; `traduccion_es` queda NULL sin traducción aportada y aprobada, sin crear un cargo. |
| R-03-CA01 | T-031, T-045 | T-070 · comprobación 5 y auditoría M1–M9 | Auditar M1–M9; una causa y un estado por celda, y un E6 contradictorio prevalece sobre E1/V1 útil en la misma celda. |
| R-03-CA02 | T-026, T-031 | T-070 · caso de esta fila | Quitar búsquedas y registros del caso DEMO; la celda queda «sin investigar» y muestra la causa. |
| R-03-CA03 | T-026, T-031, T-042 | T-070 · caso de esta fila | Comparar búsqueda sin resultado y casos solo con E5, E7, V2/V3 o sin fuente oficial. Ver «sin evidencia suficiente» y causa específica. El mismo resultado es obligatorio para una celda con solo una propuesta pendiente pertinente; falta definir en §3.2/§4.4 cómo se asocia esa propuesta a la celda sin crear una afirmación. |
| R-03-CA04 | T-031 | T-070 · comprobación 5 | Contrastar E6 por contradicción o ambigüedad con E6 solo insuficiente; observar estado y causa diferentes. |
| R-03-CA05 | T-026, T-031 | T-070 · caso de esta fila | Probar caso oficial E1/V1, activo, aprobado, pertinente y sin conflicto; retirar por separado cada condición y comprobar que pierde «con evidencia útil». |
| R-03-CA06 | T-031, T-045 | T-070 · caso de esta fila | Repetir cálculo con los mismos datos y fecha fija, con IA/MCP/n8n indisponibles; mismo resultado. |
| R-03-CA07 | T-032, T-045 | T-070 · caso de esta fila | Ver M7 aplicable, con estado calculado propio y tarea de prioridad baja ante vacío o conflicto. Verificar M6 alta en la inicialización. |
| R-03-CA08 | T-032, T-045 | T-070 · caso de esta fila | Cambiar aplicabilidad con y sin motivo; el cambio válido conserva celda y estado, y suspende su tarea. |
| R-03-CA09 | T-031, T-045, T-046 | T-070 · caso de esta fila | Revisar leyendas y tareas PHP/IA; describen cobertura documental y excluyen declaraciones de inexistencia, exhaustividad, cobertura total o autoridad inferida. |
| R-04-CA01 | T-025, T-030 | T-070 · caso de esta fila | Registrar dos fuentes de dominios distintos, independencia revisada, autor y fecha; verificar E3 al aplicar precedencia. |
| R-04-CA02 | T-025, T-030 | T-070 · caso de esta fila | Probar copias del mismo documento, incluso en dominios distintos; E3 denegado y causa registrada. |
| R-04-CA03 | T-023, T-025, T-030 | T-070 · caso de esta fila | Comparar factual suficiente y oficial con factual contradictoria, ambigua o insuficiente y con una hipótesis respaldada por fuente oficial. Solo el caso factual suficiente recibe E1, y la corroboración se conserva como respaldo adicional. |
| R-04-CA04 | T-024, T-025 | T-070 · caso de esta fila | Intentar pasar una afirmación activa a E3 sin revisión; causa y estado E anterior íntegro. |
| R-04-CA05 | T-023, T-025, T-030 | T-070 · caso de esta fila | Dos fuentes oficiales contradictorias del mismo atributo dan E6 con motivo visible, ambas fuentes quedan registradas y V1 se impide. |
| R-04-CA06 | T-023, T-030 | T-070 · caso de esta fila | Registrar hipótesis o recomendación con fuente oficial; E5 con rótulo, fuentes y razonamiento conservados. |
| R-05-CA01 | T-060, T-061 | T-070 · caso de esta fila | Consultar pasos con inferencias y hechos; identificar E5 rotulado y comprobar que muestra justificación y fuentes. |
| R-05-CA02 | T-060, T-061 | T-070 · caso de esta fila | Un paso con dos respaldos conserva las versiones y evaluaciones concretas, con estado de evidencia, vigencia, conflicto y justificación. Un E/V combinado ficticio hace fallar el caso. Queda pendiente conciliar el nombre `estado_evidencia` y la representación por afirmación con `design.md` §5.3. |
| R-05-CA03 | T-060, T-061, T-062 | T-070 · caso de esta fila | Paso insuficiente muestra causa, evaluación no disponible y fuentes vacías; al incorporarlo queda limitado y no crea afirmación vacía. |
| R-05-CA04 | T-060, T-061, T-062 | T-070 · caso de esta fila | Comparar pasos con igual respaldo y distinta pertinencia; la justificación se relaciona con la oferta y su confianza permanece igual. |
| R-05-CA05 | T-023, T-060, T-062 | T-070 · caso de esta fila | Intentar persistir como afirmación una inferencia del plan con y sin fuente; caso válido E5 con razonamiento y caso inválido sin afirmación. |
| R-06-CA01 | T-013, T-021 | T-070 · cierre de T-021 | Caso DEMO sin autor, sección, fecha del dato ni tipo conocido: al releer la base, los cuatro campos conservan `NULL`; la interfaz muestra «desconocido». Contrastar una fuente completa y otra sin `fecha_consulta`, que se rechaza. |
| R-06-CA02 | T-030, T-023 | T-070 · caso de esta fila | Sin fecha del dato ni fecha efectiva, cese o conflicto, comprobar V2 «fecha no disponible» y solo tres estados. Cruzar la falta de `fecha_dato` con fecha efectiva reciente/antigua y con cese. La aceptación de esas combinaciones requiere conciliar el resultado entre R-06-CA02, R-06-CA03 y §4.2.1. |
| R-06-CA03 | T-030 | T-070 · comprobación 6 | Usar los nueve casos DEMO de §4.2.2, incluidos límites exactos de 12/24 meses, prevalencia de cese/antigüedad sobre conflicto y fecha efectiva sobre documento. |
| R-06-CA04 | T-030 | T-070 · comprobación 6, casos C6/C7 | Con solo fecha del documento, comparar fragmento de actualidad y mera mención; V1 cuando corresponda o V2 «actualidad no respaldada». |
| R-06-CA05 | T-021, T-023, T-024, T-030 | T-070 · cierre de T-021/T-030 y corrección | En registros, correcciones y evaluación, poner fecha de hecho o consulta posterior al día de evaluación; cada caso rechaza con causa. |
| R-06-CA06 | T-033, T-064 | T-070 · caso de esta fila | Mostrar E y V separados en directorio y reporte; V2/V3 con advertencia visible y sin acreditar actualidad o R00. |
| R-06-CA07 | T-015, T-023, T-030 | T-070 · comprobación 6 y persistencia | Inspeccionar fecha efectiva, fecha del documento y consulta en campos separados. Cambiar solo la consulta válida y verificar mismo V. |
| R-07-CA01 | T-014, T-019, T-022 | T-070 · caso de esta fila | Probar filas simuladas en entidades distintas, con código `DEMO-` válido, ausente, sin prefijo y duplicado; `es_demo` solo no basta. En personas, comprobar también el nombre ficticio. |
| R-07-CA02 | T-014, T-022, T-035 | T-070 · caso de esta fila | Inspeccionar ausencia de campos de teléfono/correo en tablas y pantallas; intentar persistir esos datos y comprobar rechazo. |
| R-07-CA03 | T-035, T-064 | T-070 · caso de esta fila | Preparar datos restringidos con respaldo no oficial; validar que se excluyen de publicación como hechos y se conserva el respaldo sujeto a sus restricciones. |
| R-07-CA04 | T-035, T-064 | T-070 · comprobación 4 | Demostrar aislamiento con datos de ambos entornos y revisar HTML/PDF real sin personas, fuentes o afirmaciones DEMO. |
| R-07-CA05 | T-010, T-035, T-050 | T-070 · comprobación 4 y consulta MCP | Consultar y escribir con IDs presentes en ambos entornos y probar credenciales separadas; verificar aislamiento incluso por MCP. |
| R-07-CA06 | T-035, T-040, T-052 | T-070 · caso de esta fila | Antes de persistir y antes de enviar a IA, probar datos prohibidos, redes sociales, adivinación de correos y contacto. Verificar el filtrado o rechazo según las reglas de datos, el contexto serializado mínimo y el bloqueo al superar 8 000 caracteres. |
| R-07-CA07 | T-013, T-021, T-030, T-070 | T-070 · caso de esta fila | Crear fuente D3 histórica sin clase y verificar que sigue NULL y sus evaluaciones no cambian; registrar A/B/C como `prueba_demo` con clase manual independiente. |
| R-08-CA01 | T-041, T-044 | T-070 · comprobación 7 | Introducir texto DEMO con una instrucción incrustada y observar advertencia, sin cambiar reglas ni herramientas. |
| R-08-CA02 | T-041, T-042 | T-070 · cierre de T-041/T-042 | Enviar JSON inválido al validador: causa JSON_INVALIDO y cero propuestas. |
| R-08-CA03 | T-041, T-042, T-048 | T-070 · caso de esta fila | Comparar contrato conforme y salida con campo extra, tipo incorrecto o referencia inválida; solo lote íntegro se guarda como propuesto, sin aprobación. |
| R-08-CA04 | T-041, T-042 | T-070 · caso mixto de R-12-CA06 | Mezclar fragmentos literales y uno ausente; registrar FRAGMENTO_NO_LOCALIZABLE y cero propuestas nuevas. |
| R-08-CA05 | T-021, T-023, T-055, T-048 | T-072 · comprobación 12 | Interrumpir Gemini, Groq, MCP y n8n por separado y comprobar que el registro manual de evidencias funciona. Reutilizar T-072. |
| R-08-CA06 | T-041, T-042, T-048 | T-070 · comprobación 7 y persistencia | Enviar JSON DEMO con contenido tratado como texto y verificar que solo PHP valida y persiste, sin ejecución. |
| R-08-CA07 | T-041, T-042, T-048 | T-070 · caso de esta fila | Validar respuesta con las dos claves exactas y nueve campos; probar clave extra, campo faltante, enum/bool inválido, ID/E/V/estado añadido y lista vacía. Solo la forma válida persiste como propuesta sin evaluación. |
| R-09-CA01 | T-033 | T-070 · caso de esta fila | Aplicar cuatro filtros de intersección a registros con coincidencias parciales y completas; revisar agrupación, fuentes y E/V. |
| R-09-CA02 | T-033 | T-070 · caso de esta fila | Filtrar sin coincidencias; la vista muestra los filtros aplicados y un mensaje de resultado vacío sin afirmar inexistencia ni cobertura total. |
| R-09-CA03 | T-033 | T-070 · caso de esta fila | Abrir lista y detalle de E5; ver rótulo «Sugerido por PREVERIX» distinguible. |
| R-09-CA04 | T-033, T-035 | T-070 · comprobación 4 y filtros C3 | Filtrar en real y DEMO con datos testigo de ambos; cada dirección excluye el otro entorno. |
| R-09-CA05 | T-033, T-034 | T-070 · caso de esta fila | Abrir un cargo con y sin respaldo/vínculo/autoridad; mostrar familia, nivel y respaldos sin inferencias por jerarquía. |
| R-09-CA06 | T-033 | T-070 · caso de esta fila | Introducir valor o combinación inválida; causa y conservación de la vista anterior. |
| R-09-CA07 | T-033 | T-070 · caso de esta fila | Quitar todos los filtros; cotejar salida con el inventario completo del entorno activo. |
| R-09-CA08 | T-033, T-055 | T-072 · caída del motor y consulta C3 | Interrumpir la base; ver aviso sin directorio parcial ni caché aparente. |
| R-10-CA01 | T-013, T-020 | T-070 · caso de esta fila | Crear ficha con los campos de D0 B, omitir idiomas, verificar español por defecto y consulta en el mismo entorno. |
| R-10-CA02 | T-020 | T-070 · caso de esta fila | Intentar registrar segundo cliente en el mismo expediente/entorno; rechazar y comparar ficha original intacta. |
| R-10-CA03 | T-020 | T-070 · caso de esta fila | Abrir una ficha con versiones 1 y 2; ver activa y enlace a historial. |
| R-10-CA04 | T-020, T-055 | T-072 · caída de PHP y del motor | Simular PHP y motor indisponibles por separado; informar causa y comprobar que no nace versión. |
| R-10-CA05 | T-020 | T-070 · caso de esta fila | Omitir sucesivamente campos obligatorios; listar faltantes y retener el resto de los valores. |
| R-10-CA06 | T-010, T-020, T-035 | T-070 · comprobación 4 y ficha | Guardar y consultar fichas en DEMO/real de forma bidireccional y verificar que no hubo cruce/migración. |
| R-11-CA01 | T-020, T-024 | T-070 · caso de esta fila | Corregir ficha y afirmación; registrar versión nueva, autor, fecha y motivo; consultar anterior rotulada. |
| R-11-CA02 | T-020, T-024 | T-070 · caso de esta fila | Omitir motivo, luego autor; ver campo faltante, cero inserciones y puntero intacto. |
| R-11-CA03 | T-020, T-024, T-043 | T-070 · comprobación 3 y conflicto | Repetir versión esperada ya sustituida, incluso al aprobar una corrección; conflicto, cero versiones adicionales y un puntero. |
| R-11-CA04 | T-019, T-020, T-024 | T-070 · comprobación 3 con ficha y afirmación | Tras corrección concurrente, comprobar una activa y contenido histórico íntegro con respaldo/evaluación exactos. |
| R-11-CA05 | T-019, T-020, T-024 | T-070 · comprobación 3 y permisos | Comparar original y snapshot después de corregir; valor, autor, fecha, motivo, E/V, fuente y fragmento sin cambios. Intentar modificar un histórico con cuenta de PHP. |
| R-11-CA06 | T-024, T-030 | T-070 · caso de esta fila | Sustituir versión con respaldo vigente; comprobar que no pasa a V3 automáticamente y que permanece la evaluación histórica fechada. |
| R-11-CA07 | T-060, T-061, T-062 | T-070 · caso de esta fila | Referir versión histórica y activa de la misma identidad; mostrar y verificar la versión/evaluación exacta, y rechazar ID lógico solo. |
| R-11-CA08 | T-020, T-024 | T-070 · caso de esta fila | Repetir la misma corrección con idéntico ID de operación; mismo resultado y un único incremento del historial. |
| R-12-CA01 | T-041, T-042, T-048 | T-070 · comprobación 2 | Tras lote conforme, observar propuestas, fuente, cita literal y estado propuesto; cero afirmaciones, E/V definitivo o entradas de directorio. |
| R-12-CA02 | T-043, T-044 | T-070 · caso de esta fila | Aprobar con operador/motivo y provocar fallo a mitad de transacción; éxito con registros, E/V calculado y reversión completa al fallar. |
| R-12-CA03 | T-044 | T-070 · caso de esta fila | Rechazar con motivo; consultar fecha, autor, motivo y propuesta íntegra sin afirmación. |
| R-12-CA04 | T-012, T-043, T-044 | T-070 · caso de esta fila | Intentar aprobar y rechazar sin usuario autorizado; registrar ambos intentos y verificar estado previo intacto. |
| R-12-CA05 | T-030, T-043 | T-070 · caso de esta fila | Aprobar entrada insuficiente con sugerencia E1; PHP asigna E6 y vigencia por POL-VIG-01, sin respaldos inventados. |
| R-12-CA06 | T-041, T-042, T-048 | T-070 · cierre de T-041/T-042 y recorrido T-048 | Probar JSON inválido, fuente inexistente o cruzada y lote mixto con un fragmento inválido. Ver cero propuestas nuevas, anteriores intactas, causa visible y copia de auditoría consultable solo en el expediente/entorno autorizados. Repetir el intento para comprobar copia única; verificar enmascaramiento y ausencia del cuerpo en los registros operativos conforme a §9.4. |
| R-12-CA07 | T-043, T-044 | T-070 · caso de esta fila | Comprobar que el operador autorizado puede pasar de propuesto a aprobado o rechazado. Las demás transiciones se rechazan, y una rechazada exige extracción y revisión nuevas. |
| R-12-CA08 | T-043, T-044 | T-070 · caso de esta fila | Probar motivo vacío o en espacios al aprobar y rechazar; solicitud de motivo y estado propuesto conservado. |
| R-13-CA01 | T-045, T-055 | T-072 · comprobación 12 | Inducir falta de red, MCP, n8n, cupo local o cuota de ambos; observar causa, datos conservados, registro, auditoría y reporte. |
| R-13-CA02 | T-045, T-046 | T-070 · caso de esta fila | Comparar JSON con y sin redacción IA; nueve celdas/vacíos y mismo contrato; sin redacción inventada al desactivar apoyo. |
| R-13-CA03 | T-040, T-053, T-055 | T-072 · presupuesto agotado; T-070 · comprobación 10 | Agotar 20 intentos y contar envíos externos; cero nuevos, aviso y entrada manual disponible. |
| R-13-CA04 | T-046, T-047 (apoyo DEMO); T-009 (habilitación real) | T-070 · verificación DEMO de T-046; T-009 para habilitación real | Con respuestas DEMO de ambos proveedores, verificar presupuesto y revisión humana y comparar los estados deterministas antes y después. La comprobación DEMO es obligatoria. T-009 aporta evidencia adicional obligatoria antes de habilitar el apoyo real. |
| R-13-CA05 | T-046, T-055 | T-072 · comprobación 12 y parcialidad | Forzar falta de servicios o cupo; parte útil conservada, causa y datos omitidos sin completar por suposición. |
| R-13-CA06 | T-046, T-055 | T-070 · caso de esta fila | Consultar el historial del expediente tras un parcial; causa y listas de partes completadas y omitidas visibles tras recarga. |
| R-13-CA07 | T-031, T-045 | T-070 · caso de esta fila | Ejecutar dos veces con datos/fecha fijos y comparar salida normalizada y fuentes exclusivamente registradas. |
| R-14-CA01 | T-050, T-052, T-060, T-061 | T-070 · recorrido T-052 y contrato C6 | Solicitar plan y verificar lectura MCP del expediente/directorio del entorno activo, cargo y canal existentes o desconocidos, pertinencia justificada, confianza por afirmación y fuentes con versión. El cierre de confianza y fuentes depende de las precisiones de §5.3 indicadas en el cierre. |
| R-14-CA02 | T-052, T-061, T-062 | T-070 · caso de esta fila | Guardar y visualizar plan sin acciones nuevas o modificadas; comprobar ausencia de efectos de envío/contacto/RFQ y que la escritura requiere gesto expreso en PHP. |
| R-14-CA03 | T-064 | T-070 · caso de esta fila | Imprimir HTML real con E1/E5/E6/E7, vacíos y conflictos; distinguir cuatro secciones y rótulos, E/V y limitaciones visibles. |
| R-14-CA04 | T-027, T-062, T-063 | T-070 · caso de esta fila | Crear acción con responsable, fecha o canal sin definir y verificar «desconocido» o pendiente con causa. Probar cada estado de D0 K.2 y que solo el operador cambia el estado con autor, fecha y motivo. Queda pendiente aclarar la redacción de «actualizado manualmente» en el requisito. |
| R-14-CA05 | T-050, T-052, T-060 | T-070 · comprobación 7 con el recorrido T-052 | Incluir instrucciones como datos en MCP, fuentes y salida; comprobar que no controlan reglas, herramientas ni efectos. |
| R-14-CA06 | T-034, T-052, T-060 | T-070 · caso de esta fila | Probar cargo/canal dentro y fuera del contexto. Las referencias existentes deben identificar su versión según el requisito; se excluyen RFQ, persona y autoridad inferida. Falta concretar en §5.3 la referencia versionada de cargo/canal, además de las versiones de afirmación ya previstas. |
| R-14-CA07 | T-027, T-045, T-052, T-055, T-064 | T-072 · comprobación 12 | Inducir cada fallo C6; comprobar causa y continuidad de consulta, plan manual, auditoría y reporte sin plan sustituto ni acciones inventadas. |
| R-14-CA08 | T-063 | T-070 · caso de esta fila | Editar manualmente estado y demás campos de una acción; historial mantiene valor anterior/nuevo, autor, fecha y motivo. |
| R-14-CA09 | T-064 | T-070 · caso de esta fila | Incluir E1 y otros E con V2/V3; conservar sección y respaldo, advertencia adyacente y exclusión de actualidad R00/R01. |
| R-14-CA10 | T-064 | T-070 · caso de esta fila | Comparar dato restringido respaldado solo E2/E3/E4 contra E1 oficial con/sin versión activa aprobada; solo el último resulta publicable como hecho y se conservan apoyos adicionales. |
| R-14-CA11 | T-010, T-035, T-064 | T-070 · comprobación 4 | Revisar reporte real y ambas bases con datos DEMO testigo; ninguna persona, fuente o afirmación DEMO aparece en real. |
| R-15-CA01 | T-047, T-048, T-052, T-053 | T-070 · comprobación 8, con T-048 y T-052 | Agotamiento confirmado y HTTP 503 de Groq con cupo; contar un único envío Gemini por operación, mismo esquema y ≤8 000 caracteres. Comparar aislados no confirmatorios. |
| R-15-CA02 | T-047, T-055 | T-070 · comprobación 9 y causas no confirmatorias | Probar 429 aislado, JSON truncado y límite de contexto; informar causa indeterminada y aplicar el manejo normal de R-13 sin enviar a Gemini por suposición. HTTP 503 de Groq se trata como elegible, no como causa indeterminada. |
| R-15-CA03 | T-047, T-052 | T-070 · escenarios de exclusión; T-072 · fallos controlados | Inyectar credenciales inválidas, fallo de validación, seguridad, red y caída del núcleo/MCP/n8n; cero respaldos en cada caso. |
| R-15-CA04 | T-047, T-053 | T-070 · comprobación 8 y metadatos | Inspeccionar registro del intento Gemini con operación, intento, proveedor, modelo, componente, motivo, resultado, fecha y consumo, sin claves ni cargas completas. |
| R-15-CA05 | T-047, T-048, T-052 | T-070 · comprobación 8 | Ejecutar respaldo por cuota y por HTTP 503; observar texto exacto «Groq no disponible; se utilizó Gemini de respaldo». |
| R-15-CA06 | T-047, T-053 | T-070 · comprobación 10; T-072 · presupuesto agotado | Con 19 consumidos, iniciar Groq n.º 20; Gemini rechazado sin reservar ni enviar. Repetir con tope ya agotado. |
| R-15-CA07 | T-047, T-051, T-053 | T-070 · comprobación 11 y reenvío | Entregar respuesta tardía de Groq tras ejecutar Gemini y repetir el callback. Verificar descarte sin duplicar resultado ni consumo. Tras una recepción incierta, repetir el ID físico y comprobar que el cupo original permanece consumido y no sale otro envío. |
| R-15-CA08 | T-004, T-008, T-041, T-046, T-048, T-052, T-060; T-009 (habilitación real de C5) | T-070 · paridad local e integración por componente; T-009 para habilitación real | Validar cargas equivalentes de ambos proveedores con el mismo contrato, reglas semánticas, fuente, E/V, aislamiento DEMO y revisión humana, sin aprobar ni editar estados. Guardar evidencia real separada por componente; el cierre C6 depende de precisar §5.3. |
| R-15-CA09 | T-047, T-055 | T-072 · fallo o falta de configuración/cuota de Gemini | Probar Gemini fallido, sin configuración o sin cuota; parcial con causa consultable y continuidad manual. |
| R-15-CA10 | T-047, T-048, T-052 | T-070 · caso de esta fila | Con Groq sin configurar y Gemini disponible, iniciar operación directa en Gemini y registrar el proveedor seleccionado. |

### Invariantes

T-071 verifica los casos locales. «Reutiliza» remite al procedimiento de otra fila; se puede ejecutar localmente antes de T-070. Para INV-7 se exige además la comprobación de C6 en T-070. T-073 coteja ambas evidencias. Los invariantes requieren evidencia conforme de todos los casos aplicables de su fila.

| Invariante | Implementación | Tarea o comprobación de verificación | Resultado observable previsto |
| --- | --- | --- | --- |
| INV-1 | T-015, T-017, T-019, T-023, T-027, T-041, T-042, T-043, T-060, T-062 | T-071 · INV-1; reutiliza R-01-CA03/CA04 de T-070 | Confirmar rechazo PHP y de base de afirmaciones sin fuente o con fuente inexistente en los caminos pertinentes. Probar propuesta C4 sin fuente. Una acción C6 sin respaldo requiere gesto manual, muestra limitación y no crea afirmación. |
| INV-2 | T-014, T-022, T-043 | T-071 · INV-2; reutiliza R-02-CA03/CA05 | Comparar el título con el literal de la fuente y mantener idioma y traducción en campos distintos. Editar la traducción conserva el original; intentar alta o aprobación sin título original se rechaza. |
| INV-3 | T-014, T-022, T-028, T-033 | T-071 · INV-3; reutiliza R-02-CA01/CA02 | Inspeccionar entidades separadas, persistir cargo sin titular y persona sin cargo, y comprobar que el vínculo puede tener `cargo_id=NULL`. La falta de titular no declara vacancia. |
| INV-4 | T-013, T-015, T-021, T-030 | T-071 · INV-4; reutiliza el cierre de T-021 | Omitir la fecha de consulta y comprobar rechazo. Omitir la fecha del dato con consulta válida: los campos permanecen separados, la base devuelve `NULL` y la interfaz muestra «desconocido». |
| INV-5 | T-015, T-023, T-030, T-033, T-060, T-061, T-064 | T-071 · INV-5; reutiliza R-05-CA01 y R-06-CA06 | Toda afirmación lleva un estado E de E1–E7 y un V de V1–V3. Rechazar valores fuera de dominio y ver E5 distinguible con el rótulo «Sugerido por PREVERIX» en directorio, plan y reporte. |
| INV-6 | T-019, T-020, T-024, T-043, T-063 | T-071 · INV-6; reutiliza comprobación 3 de T-070 | Corregir ficha y afirmación; ver versión nueva, activa única e histórica sustituida íntegra. Probar conflicto concurrente, rechazar cambios directos del histórico con la cuenta PHP y comprobar autor, fecha y motivo en el historial de acciones. |
| INV-7 | T-041, T-044, T-050, T-052, T-060 | T-071 · INV-7 (local); T-070 · comprobación 7 (integración C6) | Introducir una instrucción inocua como dato de fuente, salida de IA y contexto MCP. Ver que se advierte al operador, permanece el contrato y no cambian reglas ni se invocan herramientas por la instrucción. |
| INV-8 | T-014, T-019, T-022, T-035 | T-071 · INV-8; reutiliza R-07-CA01/CA02 | En cada tabla, aceptar una fila simulada con `codigo_demo` `DEMO-` y rechazar ausencia, prefijo inválido, duplicado o `es_demo` sin código. En personas comprobar nombre ficticio. Inspeccionar formularios y verificar rechazo de correo o teléfono personal. |

## Cierre de la revisión documental

| Punto | Corrección o estado en el plan | Pendientes de cobertura o contradicciones externas |
| --- | --- | --- |
| Fuentes (T-021) | `autor`, `seccion`, `fecha_dato` y `fecha_tipo` desconocidos se conservan como `NULL`. La comprobación de R-06-CA01 e INV-4 coteja base e interfaz. | Comprobaciones del producto pendientes de ejecución. |
| Motor y código DEMO (T-005, T-019 y BLQ-01) | MySQL Server es el motor definido; T-005 provisionará y verificará la conexión efectiva. T-019 comprobará `CHECK` y `codigo_demo` en todas las tablas persistentes, sin tratar `es_demo` como identificador suficiente. | BLQ-01 sigue pendiente solo hasta la provisión/verificación de MySQL; no hay decisión alternativa abierta. Las pruebas de integridad y códigos requieren ejecución sobre el esquema en MySQL. |
| C4 (R-12-CA06) | T-041 y T-042 siguen `design.md` §§5.1, 6.3, 7.2.3 y 9.4 actualizados: rechazo de todo el lote y evidencia restringida, separada de los registros operativos. La matriz contempla enmascaramiento, aislamiento e idempotencia. | La contradicción de aceptación parcial ya fue corregida en el diseño. Queda comprobar el comportamiento del producto. |
| R-03-CA03 | La comprobación exige «sin evidencia suficiente» con causa para una celda con solo propuesta pendiente pertinente. | `design.md` §4.4 considera ese caso y §3.2 solo define la asociación con afirmaciones persistidas. Falta definir la asociación de la propuesta pendiente a una celda para cerrar ese caso. |
| R-05-CA02, R-14-CA01, R-14-CA06 y R-15-CA08 (C6) | T-060 y T-052 prevén comprobar confianza, fuentes, versiones y paridad entre proveedores. | `design.md` §5.3 usa `estado_e` y referencias de evaluación, mientras R-05-CA02 requiere `estado_evidencia` y evaluación por afirmación. El esquema de entrada omite `fuente_id` que sí aparece en el ejemplo. Falta precisar cómo se representa la versión de cargo/canal. Los ejemplos de §§5.2–5.3 aún muestran IDs `OP-...` frente al UUID de §5.0. |
| R-06-CA02 y R-06-CA03 | Se prevén comprobaciones de ausencia de fecha y de precedencia E/V, incluidos límites de vigencia. | Conciliar el V2 de R-06-CA02 cuando falta `fecha_dato` con una fecha efectiva o cese en R-06-CA03 y `design.md` §4.2.1. En §10.1, el resumen del vínculo 2023/documento 2026 debe distinguir los casos V2 y V3 de §4.2.3. |
| R-14-CA04 | El plan verifica los cinco estados de D0 K.2 y `design.md` §§3.2 y 8.6, y exige autor, fecha y motivo en la actualización manual. | Aclarar en `requirements.md` si «actualizado manualmente» modifica la regla de actualización o pertenece a la enumeración. La interpretación del plan sigue D0 y el diseño vigente. |
| Integraciones | T-003 exige transporte n8n–MCP decidido y demostrado. T-004, T-008 y T-009 califican por componente. T-053 prevé verificar las transiciones de inicio/anulación y el consumo ante recepción incierta. | BLQ-03 sigue abierto hasta obtener evidencia y actualizar el transporte efectivo en `design.md` §§6.2.2, 6.2.5, 9.6 y 12. BLQ-04 sigue pendiente para cada componente sin calificación real. |
| Trazabilidad y dependencias | Los 107 criterios y los ocho invariantes tienen implementación y verificación asignadas. Las listas de dependencias, las flechas y las oleadas se cotejaron documentalmente. | Los casos afectados por las precisiones externas figuran arriba. Todas las verificaciones de producto siguen pendientes y las casillas permanecen sin marcar. |

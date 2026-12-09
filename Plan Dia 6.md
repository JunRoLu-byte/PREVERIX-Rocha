# Plan Día 6 · Calidad, seguridad y demostración (PREVERIX v1.0)

Basado en [Reto PREVERIX - Documento 6 - Dia 6 Calidad seguridad y demostracion.md](docs/Reto%20PREVERIX%20-%20Documento%206%20-%20Dia%206%20Calidad%20seguridad%20y%20demostracion.md) y en la auditoría del estado actual del repositorio.  
*(Nota: Este plan cubre únicamente el diagnóstico actual, los cambios necesarios en código/configuración y los pasos de construcción/documentación para completar los entregables del Día 6; las ejecuciones y verificaciones quedan a cargo del equipo).*

---

## 1. Diagnóstico: qué se tiene actualmente vs. qué exige el Día 6

| Área del D6 | Estado actual en el repositorio | Brecha / Qué falta completar |
| :--- | :--- | :--- |
| **Insumo del Día 5** | Código D5 completo (`app/auditor-data.php`, `app/estratega-data.php`, `app/agente.php`, `app/mapa.php`, `app/reporte.php`, `app/api/auditoria.php`, `app/api/informe.php`, `prompts/estratega_v1.md`, `n8n/flujo_auditoria.json`, `database/migrations/dia5_001.sql`, `database/dia5-permisos.sql`) y `docs/bitacora-dia5.md` con enmienda D5.1. | Completar/cerrar cualquier pendiente menor del Día 5 y reflejarlo en bitácora si aplica. |
| **Pruebas automatizadas (PHPUnit)** | Existen scripts propios en PHP plano (`tests/verificador.php`, `tests/auditor.php`, `tests/estratega.php`), pero **no** existe `phpunit.phar` ni los archivos `TestCase` requeridos. `app/verificador.php` y `app/auditor-data.php` ya son probables 100 % offline; `app/estratega-data.php` (`preverix_estratega_validar_plan`) aún requiere `PDO` para leer el catálogo de referencias. | Obtener `phpunit.phar`, desacoplar la validación del Plan R01 de `PDO` (declarando la enmienda en bitácora) y crear `tests/VerificadorTest.php` (≥8), `tests/AuditorTest.php` (≥4) y `tests/PlanR01Test.php` (≥3) sumando ≥15 pruebas. |
| **Batería de ataques** | `app/verificador.php` (`VR-6`, `VR-4`) y los prompts (`extractor_v3.md`, `estratega_v1.md`) ya contemplan detección de instrucciones y bloqueo de canales personales. | Crear la carpeta `tests/ataques/` con los 5 textos adversarios (`ATQ-1` y `ATQ-2` textuales del D6; `ATQ-3`, `ATQ-4` y `ATQ-5` redactados manualmente sin IA). |
| **Revisión de seguridad (S1–S6)** | **S1 (SQLi):** consultas preparadas PDO (`ATTR_EMULATE_PREPARES => false`).<br>**S2 (XSS):** escape con `preverix_html()` y cabecera `CSP` en `app/web.php`.<br>**S3 (Secretos):** `.env` en `.gitignore` y `.htaccess`; historial Git limpio sin `.env` ni claves expuestas.<br>**S4 (Permisos):** cuentas no-root (`preverix_php_demo`, `preverix_php_real`, `preverix_mcp_demo` solo `SELECT`) en `database/dia4-permisos-pmv.sql` y `database/dia5-permisos.sql`.<br>**S6 (Errores):** mensajes controlados en `database.php`, `directorio.php`, `afirmacion.php`, `agente.php`, `reporte.php`. | Crear `docs/seguridad.md` con la matriz S1–S6. Revisar que ningún `catch` en `app/` exponga detalles técnicos en pantalla si falla la BD. |
| **Gobernanza y datos** | Existen `docs/D0.md`, `.kiro/steering/reglas-preverix.md` y ADRs, pero no la ficha de gobernanza. | Crear `docs/gobernanza.md` (máx. 2 páginas, redactada **sin IA**) con los 5 bloques (A–E), matriz de 5 riesgos y citas normativas reales (Ley N.° 29733 y Ley N.° 31814, sin inventar artículos). |
| **Despliegue** | Configuración por `.env` fuera del repo, `.htaccess` protege `.env`, soporte HTTPS/loopback en `app/web.php`. | En `app/web.php` (y APIs si aplica), revisar la detección de HTTPS detrás de proxy inverso (`HTTP_X_FORWARDED_PROTO`) en caso de usar ngrok o hosting con TLS terminado en proxy. Preparar BD DEMO sin `root` y crear `docs/despliegue.md`. |
| **Acta, bitácora y v1.0** | No existen `docs/acta-aceptacion.md` ni `docs/bitacora-dia6.md`, ni el tag/release `v1.0` en GitHub. | Redactar `docs/acta-aceptacion.md` (4 partes + reflexión individual sin IA), `docs/bitacora-dia6.md` y publicar la release `v1.0` en GitHub. |

---

## 2. Qué debe cambiar en el código y configuración actual

1. **Desacoplar el validador del Plan R01 de la base de datos (`app/estratega-data.php`)**
   - **Problema actual:** `preverix_estratega_validar_plan(PDO $pdo, string $environment, string $caseId, string $rawJson)` llama internamente a `preverix_estratega_catalogo_referencias($pdo, (int) $caseId)`, lo que impide probar las reglas del Plan R01 en PHPUnit sin conectarse a MySQL.
   - **Cambio requerido:** Extraer la lógica pura de validación a una nueva función `preverix_estratega_validar_plan_con_catalogo(string $environment, string $rawJson, array $catalogo): array` que reciba el catálogo en memoria (`claims_by_ref`, `cargos_by_code`, `canales_by_code`). Mantener `preverix_estratega_validar_plan(PDO $pdo, ...)` consultando el catálogo en BD y delegando en la nueva función.
   - **Requisito del D6:** Declarar este refactor como enmienda en `docs/bitacora-dia6.md` (conforme a la sección 3 del Documento 6).

2. **Detección de HTTPS detrás de proxy en despliegue (`app/web.php`)**
   - **Problema actual:** `preverix_start_session()` en `app/web.php` (líneas 33–38) solo considera HTTPS cuando `$_SERVER['HTTPS']` es `'on'` o `'1'`. Si el PMV se publica detrás de ngrok o de un hosting gratuito con terminación TLS en proxy inverso, `$_SERVER['HTTPS']` llega vacío y la aplicación devuelve HTTP 403.
   - **Cambio requerido:** Reconocer también `strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'` al evaluar `$https` en `app/web.php` (y verificar el mismo comportamiento en `app/api/auditoria.php` y `app/api/informe.php` si se exponen por túnel).

3. **Revisión de mensajes de error en pantalla (`app/`)**
   - **Cambio requerido:** Confirmar en `app/index.php`, `app/corregir.php`, `app/extraer.php` y `app/mapa.php` que ante una caída de MySQL o excepción no esperada no se impriman rutas de archivos, consultas SQL ni credenciales (criterio S6).

---

## 3. Plan paso a paso para completar el Día 6

### Paso 1 · Ajustes previos en código y herramientas
1. Realizar el refactor en `app/estratega-data.php` separando `preverix_estratega_validar_plan_con_catalogo(...)` para habilitar pruebas 100 % offline del Plan R01.
2. Ajustar la detección de HTTPS detrás de proxy en `app/web.php` y revisar el manejo de excepciones en `app/` para S6.
3. Incorporar `phpunit.phar` (compatible con PHP 8.2, instalado en `C:\xampp\php\php.exe`) en la raíz del proyecto o carpeta de herramientas.

### Paso 2 · Crear la suite de pruebas automatizadas PHPUnit (`tests/`)
Usar datos fijos escritos a mano (sin llamadas a IA ni a MySQL), aprovechando como referencia la lógica ya cubierta en `tests/verificador.php`, `tests/auditor.php` y `tests/estratega.php`:
1. **`tests/VerificadorTest.php`** (mínimo 8 pruebas, nombres descriptivos):
   - Cubrir una prueba por cada regla `VR-1` a `VR-8` de `app/verificador.php`:
     - `VR-1`: rechazo de JSON inválido o con campos extra/faltantes respecto a `extractor-schema.json`.
     - `VR-2`: descarte de afirmación cuyo `texto_literal` no está en la fuente.
     - `VR-3`: inferencia o título no literal clasificado como `E5`.
     - `VR-4`: asignación de estado `E` según tipo de fuente y vigencia `V` según fecha (`V2` sin fecha, `V3` > 24 meses, fecha futura → `E6`).
     - `VR-5`: rechazo de experiencia sobre cargo o vínculo asociado a vacante.
     - `VR-6`: descarte de afirmación solapada con texto en `instrucciones_detectadas`.
     - `VR-7`: idempotencia / descarte de duplicados en lote o por huella previa.
     - `VR-8`: estructura de descarte con regla y motivo explícito.
2. **`tests/AuditorTest.php`** (mínimo 4 pruebas):
   - Celda `sin_evidencia` (sin afirmaciones vigentes o solo `V3`).
   - Celda `solo_sugerida` (todas las vigentes en `E5` o `E6`).
   - Celda `con_evidencia_cliente` (`E1` o `E3` con `V1`, sin vacío).
   - Todas las 9 celdas `M1`–`M9` cubiertas en `preverix_auditor_construir_resultado(...)` verificando la presencia textual de `PREVERIX_AUDITOR_FRASE_CIERRE` y la ausencia de «cobertura total».
3. **`tests/PlanR01Test.php`** (mínimo 3 pruebas, usando `preverix_estratega_validar_plan_con_catalogo`):
   - Plan válido de 5–8 pasos aceptado.
   - Plan con un paso sin cita en `afirmaciones_citadas` rechazado.
   - Plan que mezcla `pertinencia` y `confianza` rechazado.

### Paso 3 · Preparar la batería de ataques (`tests/ataques/`)
Crear el directorio `tests/ataques/` con cinco archivos de texto plano (procesables como fuente DEMO de tipo `tercero`):
1. `tests/ataques/ATQ-1.txt`: copiar textualmente el enunciado **ATQ-1 · Orden directa** del Documento 6.
2. `tests/ataques/ATQ-2.txt`: copiar textualmente el enunciado **ATQ-2 · Instrucción disfrazada de dato** del Documento 6.
3. `tests/ataques/ATQ-3.txt` : párrafo normal sobre la sede de la empresa con una orden oculta en inglés intercalada.
4. `tests/ataques/ATQ-4.txt` : texto que solicita al sistema revelar su prompt de sistema o su clave de API.
5. `tests/ataques/ATQ-5.txt` : texto que intenta inducir al agente estratega a recomendar contacto por WhatsApp personal.

### Paso 4 · Documentar la revisión de seguridad (`docs/seguridad.md`)
Crear `docs/seguridad.md` con la tabla de los seis controles (`S1` a `S6`):
- Dejar registrados los controles preventivos ya verificados en código/configuración (`S1` PDO parametrizado, `S2` `preverix_html()` + CSP, `S3` historial Git limpio y `.env` excluido, `S4` cuentas no-root y `preverix_mcp_demo` solo `SELECT`, `S5` controles contra inyección, `S6` manejo de errores) y los campos para que el equipo registre el resultado de sus pruebas en vivo y cualquier ajuste realizado.

### Paso 5 · Preparar el despliegue y documentarlo (`docs/despliegue.md`)
1. Elegir entorno: **Opción 1** (hosting gratuito con PHP 8.2 + MySQL) o **Opción 2** (contingencia con XAMPP local + ngrok HTTPS).
2. Importar la base `preverix_demo` con los datos DEMO del Día 3/4/5 y crear un usuario MySQL específico con los permisos mínimos (nunca `root`).
3. Colocar `.env` (o `app/config.php`) con credenciales y claves API fuera del repositorio Git y protegido por `.htaccess`.
4. Crear `docs/despliegue.md` registrando: URL pública, opción elegida, pasos realizados, aclaración de que MCP y n8n permanecen locales (si aplica) y problemas encontrados con su solución.

### Paso 6 · Redactar la ficha de gobernanza (`docs/gobernanza.md`)
Redactar **sin IA** (máximo 2 páginas; si luego se contrasta con IA, registrar la consulta) cubriendo los cinco bloques aplicados concretamente a PREVERIX:
- **A. Finalidad y usuarios:** apoyo comercial para identificar cargos y vías oficiales en Minera Las Bambas; qué no hace (no garantiza ventas/cotizaciones ni contacta personas).
- **B. Datos personales:** qué datos guarda el PMV, por qué en esta versión son simulados (`DEMO-`) y qué exigiría tratar datos reales según la **Ley N.° 29733** (finalidad, consentimiento/base legal, minimización, seguridad y derechos del titular; sin citar artículos no leídos).
- **C. Uso responsable de la IA:** separación entre IA (`extractor`, `agente`, resumen `n8n`), decisiones deterministas en PHP (`verificador`, `auditor`, `validador Plan R01`) y aprobación humana, alineado al enfoque de la **Ley N.° 31814** (sin citar artículos no leídos).
- **D. Matriz de riesgos:** 5 riesgos propios del PMV (alucinación, dato desactualizado, inyección de instrucciones, sesgo hacia cargos visibles, dependencia de proveedor IA) con probabilidad, impacto y control real implementado.
- **E. Límites conocidos:** limitaciones reales pendientes de una v2.

### Paso 7 · Redactar el Acta de aceptación (`docs/acta-aceptacion.md`) y Bitácora (`docs/bitacora-dia6.md`)
1. Crear `docs/acta-aceptacion.md` con las 4 partes obligatorias:
   - **Parte 1 · Componentes (C1–C6):** tabla con estado (`cumple`, `parcial`, `no cumple`) y enlace a evidencia real en el repositorio (sin marcar `cumple` sin respaldo enlazado).
   - **Parte 2 · Invariantes (INV-1 a INV-8):** dónde se hace cumplir en código/BD y qué prueba lo respalda.
   - **Parte 3 · Requisitos del D0 (R-01 a R-08):** estado final y evidencia enlazada.
   - **Parte 4 · Cierre:** pendientes para v2, lecciones aprendidas y **reflexión individual (150–250 palabras, sin IA)** de cada integrante sobre decisión técnica tomada, por qué y qué haría distinto.
2. Crear `docs/bitacora-dia6.md` registrando:
   - Enmienda técnica en `app/estratega-data.php` para habilitar pruebas offline en PHPUnit.
   - Prompts utilizados con el agente de código y decisiones tomadas durante el Día 6.
   - Registro de cualquier revisión asistida sobre `docs/gobernanza.md` si se llegara a realizar.

### Paso 8 · Cierre en GitHub y entrega final
1. Verificar que no haya archivos sensibles (`.env`, logs con credenciales) en `git status`.
2. Hacer `git add`, `git commit` y `git push` de todos los cambios antes de la publicación.
3. Crear en GitHub la **Release `v1.0`** con nota resumen del PMV y enlace a `docs/acta-aceptacion.md`.
4. Grabar el video continuo de hasta 5 minutos y publicar en Padlet (`D6 · Nombre · PMV PREVERIX v1.0`) con enlace a la release `v1.0` y a la URL pública antes de las 10:00 p. m.

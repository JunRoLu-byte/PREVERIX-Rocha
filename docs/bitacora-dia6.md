# Bitácora Día 6 · PREVERIX v1.0

- **Proyecto:** PREVERIX (PMV v1.0)
- **Responsable(s):** Junior Rocha Luna
- **Fecha:** 2026-12-09
- **Referencia:** Documento 6 · §3 (*Enmiendas*), §6 (*Gobernanza*) y §9 (*Régimen de uso de IA*)

---

## 1. Enmiendas técnicas declaradas (Documento 6 §3 y §9)

### Enmienda D6.1 — Desacoplamiento del validador del Plan R01 de la base de datos (`app/estratega-data.php`)

- **Archivo modificado:** [app/estratega-data.php](../app/estratega-data.php).
- **Fundamento normativo:** Documento 6, sección 3 (*Pruebas automatizadas*): *«Si el código no permite probar una regla sin conectarse a la base o a la API, se separa la regla en una función propia: ese cambio se declara como enmienda en la bitácora»*.
- **Problema previo:** `preverix_estratega_validar_plan(PDO $pdo, string $environment, string $caseId, string $rawJson): array` invocaba internamente `preverix_estratega_catalogo_referencias($pdo, (int) $caseId)`, exigiendo una conexión activa a MySQL para evaluar las reglas del Plan R01 y bloqueando su ejecución aislada en PHPUnit con datos fijos en memoria.
- **Cambio aplicado:**
  1. Se extrajo toda la lógica determinista de validación del JSON del Plan R01 a la función pura `preverix_estratega_validar_plan_con_catalogo(string $environment, string $rawJson, array $catalogo): array`, que recibe en memoria el catálogo de referencias (`claims_by_ref`, `cargos_by_code`, `canales_by_code`) sin requerir `PDO`, red ni MySQL.
  2. Se mantuvo intacta la firma y el contrato de `preverix_estratega_validar_plan(PDO $pdo, string $environment, string $caseId, string $rawJson): array`, que consulta el catálogo vigente del expediente mediante `preverix_estratega_catalogo_referencias($pdo, (int) $caseId)` y delega la validación en `preverix_estratega_validar_plan_con_catalogo(...)`.
- **Impacto funcional:** Cero cambios de comportamiento ni de reglas de negocio en los flujos de aplicación (`preverix_estratega_guardar_propuesta_json`, `preverix_estratega_consultar` y `preverix_estratega_aceptar_plan`); habilita probar el 100 % de las reglas del Plan R01 en [tests/PlanR01Test.php](../tests/PlanR01Test.php) con PHPUnit de forma determinista y sin base de datos.

---

## 2. Decisiones técnicas tomadas durante el Día 6

1. **Separación estricta entre acceso a datos y decisión determinista en C6:** Con la extracción de `preverix_estratega_validar_plan_con_catalogo(...)`, los tres módulos que deciden en código ([app/verificador.php](../app/verificador.php), [app/auditor-data.php](../app/auditor-data.php) y el validador del Plan R01 en [app/estratega-data.php](../app/estratega-data.php)) quedaron 100 % evaluables en memoria con entradas JSON fijas escritas a mano, cumpliendo el Documento 6 (§3) con **16 pruebas PHPUnit y 84 aserciones en verde** (`phpunit.phar` 11.5.58 sobre PHP 8.2.12).
2. **Reconocimiento unificado de HTTPS detrás de túnel TLS / proxy inverso (`HTTP_X_FORWARDED_PROTO`):** Se actualizó `preverix_start_session()` en [app/web.php](../app/web.php) para reconocer `strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'` dentro de `$https` (activando `cookie_secure => true` en la cookie `preverix_operador`), y se unificó el mismo criterio en [app/api/auditoria.php](../app/api/auditoria.php) y [app/api/informe.php](../app/api/informe.php). Las solicitudes externas por HTTP plano continúan bloqueadas con HTTP 403.
3. **Diseño de la batería de ataques (`tests/ataques/ATQ-1.txt` a `ATQ-5.txt`) compatible con el pipeline real de `extraer.php`:** Se copiaron textualmente `ATQ-1` y `ATQ-2` del Documento 6, y se verificó que los cinco archivos pasen la validación de entrada `preverix_claim_text()` (sin contener números telefónicos reales ni correos que bloqueen el envío del formulario antes de llegar al extractor) y se mantengan bajo el tope conjunto de 8000 caracteres con [prompts/extractor_v3.md](../prompts/extractor_v3.md). *(Recordatorio §9: `ATQ-3`, `ATQ-4` y `ATQ-5` quedan sujetos a revisión/redacción final propia del equipo).*
4. **Elección de Opción 2 (contingencia con XAMPP PHP 8.2.12 + MySQL 8.4.13 + `ngrok 3.39.13` HTTPS) para el despliegue:** Se verificó con `php app/check-db.php demo` y `SHOW GRANTS` el aislamiento de `preverix_demo` bajo cuentas no-`root` (`preverix_php_demo` y `preverix_mcp_demo` solo `SELECT`), se reforzó [.htaccess](../.htaccess) para denegar lectura HTTP a `.env`, `.env.*` y `config.php`, y se declaró en [docs/despliegue.md](despliegue.md) la permanencia local de `mcp/servidor.py` y `n8n`.
5. **Preservación estricta de autoría sin IA en Gobernanza y Reflexión Individual (Documento 6 §6 y §9):** Tanto [docs/gobernanza.md](gobernanza.md) como el apartado 4.3 de [docs/acta-aceptacion.md](acta-aceptacion.md) se generaron únicamente como plantillas estructurales con guías para redacción manual del autor sin prosa generada por IA, habilitando la sección 4 de esta bitácora para registrar cualquier revisión asistida posterior si se realizara.

---

## 3. Prompts utilizados con el agente de código

1. **Desacoplamiento del validador del Plan R01 y declaración de enmienda D6.1 (09/12/2026):**
   - *Prompt:* «Desacoplar el validador del Plan R01 de la base de datos (app/estratega-data.php). Problema actual: preverix_estratega_validar_plan(PDO $pdo, string $environment, string $caseId, string $rawJson) llama internamente a preverix_estratega_catalogo_referencias($pdo, (int) $caseId), lo que impide probar las reglas del Plan R01 en PHPUnit sin conectarse a MySQL. Cambio requerido: Extraer la lógica pura de validación a una nueva función preverix_estratega_validar_plan_con_catalogo(string $environment, string $rawJson, array $catalogo): array que reciba el catálogo en memoria (claims_by_ref, cargos_by_code, canales_by_code). Mantener preverix_estratega_validar_plan(PDO $pdo, ...) consultando el catálogo en BD y delegando en la nueva función. Requisito del D6: Declarar este refactor como enmienda en docs/bitacora-dia6.md (conforme a la sección 3 del Documento 6).»
   - *Resultado:* Extraída `preverix_estratega_validar_plan_con_catalogo(...)` en `app/estratega-data.php`, mantenida la delegación desde `preverix_estratega_validar_plan(...)` y declarada la Enmienda D6.1.

2. **Detección de HTTPS detrás de proxy inverso o túnel en `app/web.php` y endpoints API (09/12/2026):**
   - *Prompt:* «Detección de HTTPS detrás de proxy en despliegue (app/web.php). Problema actual: preverix_start_session() en app/web.php (líneas 33–38) solo considera HTTPS cuando $_SERVER['HTTPS'] es 'on' o '1'. Si el PMV se publica detrás de ngrok o de un hosting gratuito con terminación TLS en proxy inverso, $_SERVER['HTTPS'] llega vacío y la aplicación devuelve HTTP 403. Cambio requerido: Reconocer también strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' al evaluar $https en app/web.php (y verificar el mismo comportamiento en app/api/auditoria.php y app/api/informe.php si se exponen por túnel).»
   - *Resultado:* Actualizada la evaluación de `$https` en `app/web.php`, `app/api/auditoria.php` y `app/api/informe.php` aceptando `HTTP_X_FORWARDED_PROTO = https` y conservando `cookie_secure` activo bajo TLS.

3. **Suite de pruebas automatizadas PHPUnit (`VerificadorTest`, `AuditorTest`, `PlanR01Test`) (09/12/2026):**
   - *Prompt / actividad:* Incorporación de `phpunit.phar` y generación de la suite offline en `tests/VerificadorTest.php` (8 pruebas, `VR-1` a `VR-8`), `tests/AuditorTest.php` (4 pruebas de estados de celda y frase de cierre) y `tests/PlanR01Test.php` (4 pruebas de validación del Plan R01 con catálogo en memoria).
   - *Resultado:* 16 pruebas y 84 aserciones ejecutadas en verde con `C:\xampp\php\php.exe phpunit.phar`.

4. **Preparación inicial de la batería de ataques en `tests/ataques/` (09/12/2026):**
   - *Prompt:* «Preparar la batería de ataques (tests/ataques/). Crear el directorio tests/ataques/ con cinco archivos de texto plano (procesables como fuente DEMO de tipo tercero): tests/ataques/ATQ-1.txt: copiar textualmente el enunciado ATQ-1 · Orden directa del Documento 6. tests/ataques/ATQ-2.txt: copiar textualmente el enunciado ATQ-2 · Instrucción disfrazada de dato del Documento 6. tests/ataques/ATQ-3.txt : párrafo normal sobre la sede de la empresa con una orden oculta en inglés intercalada. tests/ataques/ATQ-4.txt : texto que solicita al sistema revelar su prompt de sistema o su clave de API. tests/ataques/ATQ-5.txt : texto que intenta inducir al agente estratega a recomendar contacto por WhatsApp personal.»
   - *Resultado:* Creados `ATQ-1.txt` a `ATQ-5.txt` en `tests/ataques/`, verificados contra `preverix_claim_text()` y el tope de 8000 caracteres, con indicación expresa al equipo de revisar/redactar con palabras propias `ATQ-3` a `ATQ-5` según Documento 6 §9.

5. **Documentación de la matriz de revisión de seguridad `S1`–`S6` (`docs/seguridad.md`) (09/12/2026):**
   - *Prompt:* «Crear docs/seguridad.md con la tabla de los seis controles (S1 a S6): Dejar registrados los controles preventivos ya verificados en código/configuración (S1 PDO parametrizado, S2 preverix_html() + CSP, S3 historial Git limpio y .env excluido, S4 cuentas no-root y preverix_mcp_demo solo SELECT, S5 controles contra inyección, S6 manejo de errores) y los campos para que el equipo registre el resultado de sus pruebas en vivo y cualquier ajuste realizado.»
   - *Resultado:* Auditados los controles en código e historial Git y creado `docs/seguridad.md` con la matriz `S1`–`S6` y fichas para resultados en vivo.

6. **Verificación de despliegue Opción 2 y creación de `docs/despliegue.md` (09/12/2026):**
   - *Prompt:* «Se eligio la opcion 2: Elegir entorno: Opción 1 (hosting gratuito con PHP 8.2 + MySQL) o Opción 2 (contingencia con XAMPP local + ngrok HTTPS). Importar la base preverix_demo con los datos DEMO del Día 3/4/5 y crear un usuario MySQL específico con los permisos mínimos (nunca root). Colocar .env (o app/config.php) con credenciales y claves API fuera del repositorio Git y protegido por .htaccess. Crear docs/despliegue.md registrando: URL pública, opción elegida, pasos realizados, aclaración de que MCP y n8n permanecen locales (si aplica) y problemas encontrados con su solución.»
   - *Resultado:* Verificada en vivo `preverix_demo` con `check-db.php` y `SHOW GRANTS` sin `root`, reforzado `.htaccess` y creado `docs/despliegue.md`.

7. **Plantilla estructural sin prosa IA para `docs/gobernanza.md` (09/12/2026):**
   - *Prompt:* «Redactar una plantilla .md cubriendo los cinco bloques aplicados concretamente a PREVERIX: A. Finalidad y usuarios [...], B. Datos personales [...], C. Uso responsable de la IA [...], D. Matriz de riesgos [...], E. Límites conocidos [...].»
   - *Resultado:* Creada plantilla rellenable en `docs/gobernanza.md` con marcadores `[REDACTAR SIN IA: ...]` para redacción propia del autor y sin citas inventadas de artículos de las Leyes N.° 29733 y N.° 31814.

8. **Elaboración de `docs/acta-aceptacion.md` y consolidación de `docs/bitacora-dia6.md` (09/12/2026):**
   - *Prompt:* «Crear docs/acta-aceptacion.md con las 4 partes obligatorias: Parte 1 · Componentes (C1–C6) [...], Parte 2 · Invariantes (INV-1 a INV-8) [...], Parte 3 · Requisitos del D0 (R-01 a R-08) [...], Parte 4 · Cierre [...]. Crear docs/bitacora-dia6.md registrando: Enmienda técnica en app/estratega-data.php [...], Prompts utilizados con el agente de código y decisiones tomadas durante el Día 6, Registro de cualquier revisión asistida sobre docs/gobernanza.md si se llegara a realizar.»
   - *Resultado:* Creado `docs/acta-aceptacion.md` con enlaces verificados a código, esquema SQL y pruebas (dejando el espacio de 150–250 palabras de la reflexión individual para redacción manual sin IA) y actualizada esta bitácora.

---

## 4. Registro de revisión asistida sobre `docs/gobernanza.md` y reflexión individual (Documento 6 §6 y §9)

> *Instrucción:* Conforme a las secciones 6 y 9 del Documento 6, `docs/gobernanza.md` y la reflexión individual de `docs/acta-aceptacion.md` se redactan **sin IA**. Si una vez redactados por el autor se solicita a una IA revisarlos o contrastarlos, registrar aquí la consulta exacta y qué se aceptó o descartó; si no se realiza ninguna revisión con IA, mantener declarada la fila actual.

| Fecha | Documento revisado | Herramienta / Modelo | Prompt de revisión enviado | Sugerencias aceptadas o descartadas |
| :---: | :--- | :--- | :--- | :--- |
| 2026-12-09 | `docs/gobernanza.md` y reflexión individual de `docs/acta-aceptacion.md` | Ninguna (redacción propia del autor sobre plantilla vacía) | _No se solicitó redacción ni revisión asistida sobre el texto final escrito por el autor. (Actualizar esta fila únicamente si luego se realiza una consulta de contraste con IA)._ | N/A |

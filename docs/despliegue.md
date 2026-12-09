# Despliegue del PMV · PREVERIX v1.0 (Día 6)

- **Proyecto:** PREVERIX (PMV v1.0)
- **Responsable(s):** Rocha Luna Junior
- **Fecha:** 2026-12-09
- **Referencia:** Documento 6 · §7 (*Despliegue*) y §10 (*Prueba F4*)

---

## 1. Modalidad elegida y dirección pública

- **Opción elegida:** **Opción 2 (contingencia)** — Servidor local con runtime PHP 8.2.12 de XAMPP + MySQL Community Server 8.4.13 expuesto públicamente por HTTPS mediante **ngrok 3.39.13** durante la evaluación y demostración.
- **Dirección pública HTTPS (túnel ngrok activo):**
  - **URL pública:** `https://[REEMPLAZAR-CON-SUBDOMINIO-ACTIVO].ngrok-free.app/index.php?entorno=demo`
  - **Panel local de inspección del túnel:** `http://127.0.0.1:4040`
  - *(Nota: en el plan gratuito de ngrok el subdominio HTTPS se asigna al abrir el túnel; actualizar la línea anterior con la URL exacta activa antes del commit/video final y colocar esa misma URL en la descripción de Padlet).*

---

## 2. Base de datos `preverix_demo` y cuentas MySQL sin `root`

La instancia publicada utiliza exclusivamente la base `preverix_demo` sobre **MySQL Community Server 8.4.13** (`127.0.0.1:3306`) con los datos simulados (`DEMO-`) acumulados de los Días 3, 4 y 5, sin emplear en ningún momento la cuenta `root` desde la aplicación:

1. **Esquema, semilla y migraciones aplicadas:**
   - Día 3 (base de evidencias): `database/schema.sql`, `database/seed.sql` y `database/p4-permisos.sql`.
   - Día 4 (motor de extracción IA y vistas MCP): `database/migrations/dia4_001.sql`, `database/migrations/dia4_002_mcp.sql` y `database/dia4-permisos-pmv.sql`.
   - Día 5 (planes sugeridos, acciones R01, informes n8n y vistas extendidas): `database/migrations/dia5_001.sql` y `database/dia5-permisos.sql`.
2. **Estado verificado de `preverix_demo` (`php app/check-db.php demo`):**
   - Expediente activo: `Minera Las Bambas` (`id = 1`, `entorno = demo`, `foreign_key_checks = 1`, `time_zone = '+00:00'`).
   - Datos DEMO cargados: `1` expediente, `11` cargos, `11` personas, `38` afirmaciones, `9` fuentes, `4` ingestas IA, `2` planes sugeridos, `3` informes de auditoría y `19` acciones R01.
   - Aislamiento confirmado: acceso desde la cuenta DEMO hacia `preverix_real` denegado por MySQL.
3. **Principio de mínimo privilegio (cuentas dedicadas no-`root`):**
   - **Aplicación web PHP (`PREVERIX_DB_DEMO_USER = preverix_php_demo`):** cuenta `'preverix_php_demo'@'127.0.0.1'` con permisos únicamente de `SELECT`, `INSERT` sobre tablas operativas y `UPDATE` restringido a columnas específicas de puntero/estado (`afirmacion.version_activa_id`, `expediente.version_activa_id`, `propuesta.afirmacion_version_id`, `presupuesto_ia`, `operacion_ia`, `intento_ia`). No posee `DELETE`, `DROP`, `ALTER` ni acceso a otras bases.
   - **Agente Estratega y servidor MCP (`PREVERIX_MCP_DEMO_USER = preverix_mcp_demo`):** cuenta `'preverix_mcp_demo'@'127.0.0.1'` con permiso **exclusivo `SELECT`** sobre las cinco vistas de lectura (`v_preverix_mcp_cargos`, `v_preverix_mcp_unidades`, `v_preverix_mcp_afirmaciones`, `v_preverix_mcp_expediente` y `v_preverix_mcp_celdas`), reforzado con `SET SESSION TRANSACTION READ ONLY`.

---

## 3. Protección de credenciales y claves de API fuera del repositorio

- **Archivo `.env` fuera de Git:** Todas las contraseñas MySQL (`PREVERIX_DB_DEMO_PASSWORD`, `PREVERIX_MCP_DEMO_PASSWORD`), el hash de autenticación del operador (`PREVERIX_OPERATOR_PASSWORD_HASH`), las claves de proveedores de IA (`GROQ_API_KEY`, `GEMINI_API_KEY`) y el secreto Bearer (`PREVERIX_N8N_TOKEN`) residen únicamente en el archivo local `.env` en la raíz de la instalación.
- **Exclusión verificada en Git:** `.gitignore` excluye `.env`, `.env.*` y `app/config.php` (`git check-ignore -v .env` confirmado; el repositorio solo publica las plantillas vacías `.env.example` y `app/config.example.php`).
- **Doble protección frente a lectura HTTP:**
  1. Al servir la aplicación con `Iniciar.bat` (`php.exe -S 127.0.0.1:8000 -t app`), la raíz pública del servidor web es exclusivamente la carpeta `app/`, dejando `.env` fuera del árbol accesible por HTTP.
  2. El archivo `.htaccess` incluye bloqueo explícito (`Require all denied` para `.env`, `.env.*` y `config.php`) en caso de servirse el directorio bajo Apache de XAMPP.

---

## 4. Declaración sobre el servidor MCP y el flujo de n8n

Conforme a lo permitido en la sección 7 del Documento 6:

- **Servidor MCP (`mcp/servidor.py`):** permanece en **ejecución local** sobre transporte `stdio`, conectado localmente a `preverix_demo` mediante el usuario de solo lectura `preverix_mcp_demo`. *(Nota: la interfaz web publicada `app/agente.php` sigue siendo completamente funcional desde la URL pública de ngrok, ya que ejecuta en el servidor las cuatro herramientas de solo lectura sobre la misma cuenta `preverix_mcp_demo` e invoca a Groq/Gemini desde el backend PHP).*
- **Flujo de automatización n8n (`n8n/flujo_auditoria.json`):** permanece en **ejecución local**, consumiendo `GET /api/auditoria.php` y `POST /api/informe.php` por loopback (`http://127.0.0.1:8000/api/...`) con autenticación `Bearer` (`PREVERIX_N8N_TOKEN`), cuyos informes quedan persistidos en `preverix_demo.informe` y son visibles desde `app/mapa.php` en la dirección pública.

---

## 5. Pasos seguidos para publicar y verificar el despliegue

1. **Comprobación de la base de datos DEMO y usuarios sin `root`:**
   ```powershell
   C:\xampp\php\php.exe app/check-db.php demo
   ```
   Se verificó conexión exitosa a `preverix_demo` en MySQL 8.4.13 con `preverix_php_demo`, aislamiento frente a `preverix_real` y expediente `Minera Las Bambas` activo.
2. **Verificación de secretos y exclusión de Git:**
   ```powershell
   git check-ignore -v .env
   git status
   ```
   Se confirmó que `.env` no aparece como archivo rastreado ni pendiente de commit.
3. **Arranque del servidor web local con PHP 8.2 de XAMPP (en una primera terminal):**
   ```powershell
   .\Iniciar.bat
   ```
   Levanta `C:\xampp\php\php.exe -S 127.0.0.1:8000 -t app` con almacenamiento local de sesiones en `.local\sessions`.
4. **Apertura del túnel público HTTPS con `ngrok` (en una segunda terminal):**
   ```powershell
   C:\Users\rolu1\OneDrive\Escritorio\Proyecto4DW\ngrok.exe http 8000
   ```
   `ngrok` establece un túnel TLS público (`https://<subdominio>.ngrok-free.app` → `http://127.0.0.1:8000`) e inyecta `X-Forwarded-Proto: https`.
5. **Comprobación de acceso externo en ventana de incógnito (Prueba F4):**
   - Abrir una ventana de incógnito en el navegador (o desde otro dispositivo/red) e ingresar a `https://<subdominio>.ngrok-free.app/index.php?entorno=demo`.
   - Confirmar el aviso inicial de cortesía de `ngrok` (*Visit Site*), verificar la carga de la pantalla de acceso de PREVERIX bajo HTTPS, iniciar sesión con el operador configurado en `.env` y comprobar el banner `Entorno DEMO — Datos simulados` junto con los módulos Expediente, Directorio, Mapa y Auditor, Estratega R01, Reporte R01 y Extraer afirmaciones.

---

## 6. Problemas encontrados y soluciones aplicadas

| N.° | Problema encontrado | Causa técnica | Solución aplicada |
| :---: | :--- | :--- | :--- |
| **1** | **Rechazo HTTP 403 (*«Abra PREVERIX por HTTPS o desde el servidor local»*) al acceder por la URL HTTPS de `ngrok`.** | `ngrok` termina el cifrado TLS en su borde y reenvía la petición en HTTP local a `127.0.0.1:8000` conservando `HTTP_HOST = <subdominio>.ngrok-free.app`. Por ello, `$_SERVER['HTTPS']` llegaba vacío y la validación `$loopback` daba `false` (al no ser `Host: localhost`). | Se actualizó `preverix_start_session()` en `app/web.php` (y de forma consistente `app/api/auditoria.php` y `app/api/informe.php`) para reconocer `strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'`, activando `cookie_secure => true` en la sesión bajo TLS y manteniendo bloqueado con HTTP 403 cualquier acceso externo por HTTP sin cifrar. |
| **2** | **Incompatibilidad con el servicio MariaDB incluido por defecto en XAMPP.** | El paquete XAMPP local instala MariaDB 10.4.32, que difiere del comportamiento de `CHECK`, disparadores e `IDENTIFIED BY RANDOM PASSWORD` requerido por el esquema de PREVERIX en MySQL 8.x. | Se mantiene detenido el servicio MariaDB de XAMPP y se utiliza el ejecutable PHP 8.2.12 de XAMPP conectado a **MySQL Community Server 8.4.13** en `127.0.0.1:3306` con la cuenta `preverix_php_demo`. |
| **3** | **Pantalla intersticial de bienvenida de `ngrok` gratuito en ventanas de incógnito.** | El plan gratuito de `ngrok` interpone por única vez por sesión una página informativa (*Visit Site*) ante navegadores nuevos, y bloquea clientes HTTP automatizados que no envíen cabecera de confirmación. | En navegador (prueba F4) basta con pulsar *Visit Site* al abrir la ventana de incógnito; para `n8n` se mantiene el consumo directo local en `http://127.0.0.1:8000/api/...` (o se envía la cabecera `ngrok-skip-browser-warning: 1` si se prueba a través del túnel). |

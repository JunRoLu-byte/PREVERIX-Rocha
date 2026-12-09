# PREVERIX · Rocha Luna

## Motor de IA D4

El PMV incorpora [Extraer afirmaciones](http://127.0.0.1:8000/extraer.php?entorno=demo): registro/selección de fuentes, ejemplos A/B/C, biblioteca versionada del prompt del equipo, Gemini con JSON estructurado, verificador PHP, descartes y aprobación humana antes de incorporar al directorio. La vista previa de JSON no usa API ni guarda propuestas.

Para usarlo, inicie sesión y abra «Extraer afirmaciones» en el menú. Guarde el prompt escrito por el equipo y configure `GROQ_API_KEY` y `GROQ_MODEL` en el `.env` existente, según [.env.example](.env.example). Groq es el proveedor principal; Gemini se usa como respaldo ante agotamiento confirmado de cuota o HTTP 503 de Groq. Si Groq no está configurado, Gemini se usa directamente. Las claves se usan solo en el servidor. El presupuesto compartido es de 20 envíos físicos por expediente; cada operación permite hasta dos envíos, incluido el reintento de esquema o la contingencia.

Una instalación D3 necesita `database/migrations/dia4_001.sql` una sola vez por base y los permisos D4 correspondientes. Para el PMV DEMO, [dia4-permisos-pmv.sql](database/dia4-permisos-pmv.sql) habilita las escrituras específicas de la cuenta PHP existente. [dia4_002_mcp.sql](database/migrations/dia4_002_mcp.sql) extiende únicamente las vistas de lectura DEMO. No importar otra vez la semilla sobre una instalación con datos. Los scripts se ejecutan con la cuenta de migración, no con PHP.

Las propuestas válidas quedan pendientes de revisión. «Aceptar e incorporar» crea fuente vinculada, versión, evaluación E/V y revisión de forma atómica; el botón de rechazo conserva la propuesta. Para vínculos, el operador identifica persona y cargo/unidad a partir del fragmento. Las inferencias requieren bases versionadas y razonamiento. La ausencia de fecha conserva V2; una fecha reciente por sí sola no acredita actualidad.

El servidor MCP se instala y conecta siguiendo [mcp/README.md](mcp/README.md); su configuración para Antigravity está en [.mcp.json](.mcp.json) y para VS Code en `.vscode/mcp.json`. Usa una cuenta propia con `SELECT` sobre tres vistas (`v_preverix_mcp_cargos`, `v_preverix_mcp_unidades` y `v_preverix_mcp_afirmaciones`), distinta de PHP. [scripts/d4-activar-mcp.php](scripts/d4-activar-mcp.php) prepara las vistas/cuenta local con el perfil administrativo existente y guarda el secreto solo en `.env`; no usarlo para migrar D3.

### API de auditoría e informes para n8n

`GET /api/auditoria.php` ejecuta el auditor determinista en DEMO y devuelve las nueve celdas (`M1`–`M9`), sus conteos, los vacíos con motivo y tarea correctiva, y `frase_cierre` cuando no hay vacíos. `?entorno=real` selecciona la base real; se aceptan únicamente `demo` y `real`. La conexión es de solo lectura y la respuesta omite afirmaciones y datos personales detallados.

`POST /api/informe.php` recibe el resumen generado por n8n, valida y sanitiza el texto plano (`≤ 1000` caracteres, sin HTML, código embebido, correos ni redes sociales) y lo guarda como dato en la tabla `informe` con marca de tiempo actual (`PREVERIX_N8N_TOKEN` obligatorio). El flujo exportado de 5 nodos sin credenciales está en [n8n/flujo_auditoria.json](n8n/flujo_auditoria.json).

Configura un token aleatorio en `PREVERIX_N8N_TOKEN` dentro del `.env` local (genera uno con `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`; no lo guardes en Git ni en el flujo n8n). Envía la cabecera `Authorization: Bearer <token>`. Sin token configurado la API responde `503`; una cabecera ausente o inválida responde `401`. La variable vacía de [.env.example](.env.example) es solo una plantilla. Por HTTP solo acepta conexiones loopback; para n8n remoto usa HTTPS (p. ej. túnel temporal con ngrok).

Las comprobaciones rápidas y las pruebas académicas aún pendientes se distinguen en [pruebas-dia4.md](docs/pruebas-dia4.md) y [pruebas-dia5.md](docs/pruebas-dia5.md). El prompt del equipo (`prompts/extractor_v3.md` para extracción y `prompts/estratega_v1.md` para el Agente Estratega R01) y la configuración Groq/Gemini son necesarios para demostrar las corridas IA reales.

**Estado del proyecto.** P1–P5, el **Auditor de vacíos y Mapa 3×3** (`app/mapa.php`), el **Agente Estratega R01 — Ruta A** (`app/agente.php`), el **Reporte R01 imprimible** (`app/reporte.php`), los **endpoints y flujo n8n** (`app/api/auditoria.php`, `app/api/informe.php`, `n8n/flujo_auditoria.json`) y el servidor **MCP de 4 herramientas** (`mcp/servidor.py`) están implementados. P4 conserva el historial y controla reenvíos y conflictos; P5 incorpora propuestas verificadas con aprobación humana previa; el Agente Estratega R01 opera estrictamente en solo lectura y requiere confirmación humana («Aceptar plan») para persistir acciones `plan_c6` en estado `pendiente`. Para levantar toda la aplicación desde cero, sigue [Instalación reproducible](#instalación-reproducible). Si ya tienes una instalación con datos, aplica las migraciones y permisos descritos en [P4](#p4--registrar-o-corregir-afirmaciones), [Paso 3b](#3b-migrar-d4-y-conceder-permisos-de-p5-y-mcp) y [Paso 3c](#3c-migrar-d5-y-conceder-permisos-del-auditor-estratega-y-n8n).

El plan contiene **57 tareas en 24 oleadas**, con implementación y verificación previstas para **107 criterios y 8 invariantes**. El progreso verificado y los casos que necesitan aclaración están en el [plan de tareas](.kiro/specs/preverix-pmv/tasks.md) y el [cierre de la revisión documental](.kiro/specs/preverix-pmv/tasks.md#cierre-de-la-revisión-documental).

| Integrante | Responsabilidad |
| --- | --- |
| Junior Rocha Luna | Autor del D0 y responsable de la organización y revisión documental del proyecto. |

## Descripción del PMV en cinco líneas

- PREVERIX organiza evidencia permitida de Las Bambas para un proveedor de rejillas, plataformas y tuberías FRP/PRFV.
- El responsable comercial registra fuentes y revisa propuestas antes de publicarlas.
- El modelo separa organización, sede, cargo, persona, vínculo y autoridad documentada, y conserva fechas e historial.
- El PMV contempla expediente, evidencias, directorio y mapa, extractor, auditor y estratega con reporte HTML imprimible.
- Identifica cargos o canales pertinentes para R00 y propone pasos hacia R01. El contacto comercial, la creación de RFQ y las promesas de ventas quedan fuera del alcance.

## Documentos del repositorio

| Documento | Enlace | Estado |
| --- | --- | --- |
| D0 académico compacto | [D0.pdf](docs/D0.pdf) | Requiere reexportarse para reflejar la decisión MySQL y el código obligatorio `DEMO-`; usar por ahora la versión Markdown actualizada. |
| D0 Markdown ampliado | [D0.md](docs/D0.md) | Actualizado con MySQL Server y `codigo_demo` obligatorio para todo registro simulado. |
| Producto y alcance | [product.md](.kiro/steering/product.md) | Preparado e incorporado como contexto de la especificación. |
| Stack y políticas técnicas | [tech.md](.kiro/steering/tech.md) | Registra PHP 8.2.12 y MySQL Community Server 8.4.13; quedan pendientes las verificaciones de otras integraciones. |
| Estructura y convenciones | [structure.md](.kiro/steering/structure.md) | Preparado e incorporado como contexto del diseño. |
| Reglas e invariantes | [reglas-preverix.md](.kiro/steering/reglas-preverix.md) | Preparado; INV-1 a INV-8 trazados en el plan de tareas. |
| Requisitos | [requirements.md](.kiro/specs/preverix-pmv/requirements.md) | Generado y revisado; correcciones documentadas. Cierre integral de trazabilidad y precisiones pendientes. |
| Diseño | [design.md](.kiro/specs/preverix-pmv/design.md) | Arquitectura, modelo y contratos. Define el rechazo íntegro de lotes C4 inválidos y la auditoría restringida de sus salidas. |
| Tareas | [tasks.md](.kiro/specs/preverix-pmv/tasks.md) | Orden de ejecución, bloqueos y matriz de verificación; T-005, T-010 y T-011 tienen evidencia parcial registrada. |
| Fuente obligatoria | [ADR-001](docs/adr/ADR-001-fuente-obligatoria.md) | Preparado e incorporado al diseño y al plan de tareas; cumplimiento en ejecución pendiente. |
| Historial inmutable | [ADR-002](docs/adr/ADR-002-historial-inmutable.md) | Preparado e incorporado al diseño y al plan de tareas; cumplimiento en ejecución pendiente. |
| Validación y registro IA | [validacion.md](docs/validacion.md) | Historial conservado; decisión de MySQL y regla general de `codigo_demo` documentadas en la actualización E. |
| Exclusiones de Git | [.gitignore](.gitignore) | Configuración con secretos, archivos locales de XAMPP, datos locales, estado de n8n y artefactos de Python. |

## Entorno previsto y pendientes

El núcleo manual requiere PHP y MySQL; MySQL es el motor definido para el proyecto. La conexión PDO se verificó con una instancia temporal de MySQL Community Server 8.4.13; configura y comprueba el `.env` de tu instalación antes de ejecutar el PMV. El XAMPP local detectado también incorpora MariaDB 10.4.32, que no es equivalente ni se acepta como sustituto de MySQL. Las credenciales de DEMO y real se configuran por separado en `.env`. Todo registro simulado debe tener `codigo_demo` con prefijo `DEMO-`; `es_demo` por sí solo no lo identifica. La configuración de MCP, n8n y los proveedores de IA solo se requiere en los recorridos que los usan. Groq es el proveedor principal y Gemini el respaldo ante agotamiento confirmado de cuota o HTTP 503 de Groq. [Configuración y políticas técnicas](.kiro/steering/tech.md).

- Confirmar las versiones de MySQL, PHP, Python y SDK MCP, comprobar el transporte n8n–MCP y calificar los modelos por componente. [Bloqueos del plan](.kiro/specs/preverix-pmv/tasks.md#bloqueos-del-plan).
- Resolver las precisiones de diseño pendientes y actualizar las tablas A y B de validación con evidencia verificable. [Cierre de la revisión documental](.kiro/specs/preverix-pmv/tasks.md#cierre-de-la-revisión-documental) · [Registro de validación](docs/validacion.md).
- Ejecutar el plan según sus oleadas y registrar la evidencia de funcionamiento de cada criterio e invariante. [Matriz de verificación](.kiro/specs/preverix-pmv/tasks.md#cobertura-por-criterio-de-aceptación).

Mantén los respaldos de bases, exportaciones con datos reales y demás material local fuera de Git. Si se guardan dentro del proyecto, usa `.local/`. Guarda los secretos de n8n en su almacén local de credenciales.

## Instalación reproducible

Este procedimiento instala el PMV completo en Windows con PowerShell: núcleo manual P1–P4, extensiones D4/P5 (esquema, permisos y claves IA) y servidor MCP de solo lectura en Python. No requiere Composer ni Node.js; Python y las claves IA solo son necesarios para el servidor MCP y la extracción real en P5. Ejecuta los comandos de terminal desde la raíz del repositorio; los bloques `sql` se ejecutan dentro del cliente `mysql`.

La carga inicial requiere una instancia MySQL donde **no existan `preverix_demo` ni `preverix_real`**. El esquema y la semilla son para una instalación nueva y no constituyen una migración. Si ya existen datos, conserva esa instalación y prepara otra instancia para reproducir la carga y las pruebas; no vuelvas a importar estos archivos sobre ella.

### 1. Preparar los requisitos y descargar el proyecto

- Git para clonar, o una copia ZIP del repositorio descomprimida.
- PHP **8.2 o posterior**, con `PDO`, `pdo_mysql`, `mbstring`, `curl` (para llamadas a Groq/Gemini en P5) y `session` habilitados. El entorno registrado usa PHP CLI 8.2.12 de XAMPP.
- MySQL Community Server **8.0.16 o posterior** y su cliente `mysql`, capaz de interpretar `DELIMITER`. El entorno registrado usa MySQL 8.4.13. La cuenta administradora debe poder crear bases, tablas, vistas, disparadores y usuarios, y conceder permisos.
- Python **3.11 o posterior** (opcional para P1–P4; obligatorio para el servidor MCP en `mcp/`).
- Un navegador y los puertos locales 3306 para MySQL y 8000 para PHP, o los puertos alternativos que configures.

XAMPP puede proporcionar PHP. Su servicio de base de datos puede ser MariaDB: **MariaDB no es compatible con esta instalación**. Inicia el servicio de MySQL Community Server instalado por separado y comprueba su puerto. Para el servidor PHP incluido no necesitas iniciar Apache.

```powershell
git clone https://github.com/JunRoLu-byte/PREVERIX-Rocha.git preverix
Set-Location preverix
```

Si `php` o `mysql` no están en el PATH, agrega sus carpetas solo a la sesión actual de PowerShell; adapta las rutas a tu equipo:

```powershell
$env:Path = 'C:\xampp\php;C:\Program Files\MySQL\MySQL Server 8.4\bin;' + $env:Path
php --version
php --ini
php -m
mysql --version
```

`php --ini` identifica el `php.ini` que debes editar. Habilita `extension=pdo_mysql` y `extension=mbstring` si faltan en `php -m`; vuelve a comprobar los módulos y reinicia el servidor PHP si ya estaba abierto. Usa ese mismo ejecutable PHP para los diagnósticos y para servir la aplicación.

### 2. Crear las bases y cargar la semilla DEMO

Abre el cliente con una cuenta administradora o de migración, distinta de las cuentas PHP. `--password` solicita su contraseña sin incluirla en el comando. Si el servidor usa otro puerto, reemplaza `3306` aquí y en el `.env` del paso 4.

```powershell
mysql --host=127.0.0.1 --port=3306 --user=root --password --default-character-set=utf8mb4
```

Primero comprueba el servidor y la ausencia de las dos bases:

```sql
SELECT VERSION(), @@version_comment, @@port;
SELECT SCHEMA_NAME FROM information_schema.SCHEMATA
WHERE SCHEMA_NAME IN ('preverix_demo', 'preverix_real');
```

La primera consulta debe identificar MySQL y la segunda devolver cero filas. Si aparecen las bases, detén la instalación en esa instancia. En una instancia nueva, ejecuta **en este orden** y comprueba que no haya errores antes de continuar:

```sql
SOURCE database/schema.sql;
SOURCE database/seed.sql;
```

`schema.sql` crea las dos bases, sus tablas, vistas, restricciones y disparadores. `seed.sql` inserta únicamente en `preverix_demo`; `preverix_real` queda con su esquema y sin filas. Mantén activas las claves foráneas y las restricciones. Si una importación falla, corrige la causa y repite en una instancia nueva: una importación parcial no equivale a una instalación completa.

`SOURCE` resuelve estas rutas desde la carpeta donde abriste `mysql`. Si el cliente no encuentra los archivos, usa la ruta absoluta con `/`, por ejemplo `SOURCE C:/proyectos/preverix/database/schema.sql;`.

### 3. Crear las cuentas PHP y conceder los permisos de P1–P4

En la misma sesión administradora, sustituye los dos valores `CAMBIAR_...` por contraseñas locales distintas. Conserva los usuarios y el host del ejemplo para que coincidan con el archivo de permisos P4 y con el `.env`:

```sql
CREATE USER 'preverix_php_demo'@'127.0.0.1'
    IDENTIFIED BY 'CAMBIAR_POR_SECRETO_DEMO';
CREATE USER 'preverix_php_real'@'127.0.0.1'
    IDENTIFIED BY 'CAMBIAR_POR_SECRETO_REAL';

GRANT SELECT ON preverix_demo.* TO 'preverix_php_demo'@'127.0.0.1';
GRANT INSERT ON preverix_demo.expediente TO 'preverix_php_demo'@'127.0.0.1';
GRANT INSERT ON preverix_demo.expediente_version TO 'preverix_php_demo'@'127.0.0.1';
GRANT INSERT ON preverix_demo.celda_matriz TO 'preverix_php_demo'@'127.0.0.1';
GRANT UPDATE (version_activa_id) ON preverix_demo.expediente TO 'preverix_php_demo'@'127.0.0.1';

GRANT SELECT ON preverix_real.* TO 'preverix_php_real'@'127.0.0.1';
GRANT INSERT ON preverix_real.expediente TO 'preverix_php_real'@'127.0.0.1';
GRANT INSERT ON preverix_real.expediente_version TO 'preverix_php_real'@'127.0.0.1';
GRANT INSERT ON preverix_real.celda_matriz TO 'preverix_php_real'@'127.0.0.1';
GRANT UPDATE (version_activa_id) ON preverix_real.expediente TO 'preverix_php_real'@'127.0.0.1';

SOURCE database/p4-permisos.sql;

SHOW GRANTS FOR 'preverix_php_demo'@'127.0.0.1';
SHOW GRANTS FOR 'preverix_php_real'@'127.0.0.1';
```

Cada cuenta lee solo su base y escribe únicamente en las tablas/columnas autorizadas. P4 agrega inserción en sus seis tablas y actualización del puntero de `afirmacion`; no concede modificación ni eliminación del historial. Si eliges otros usuarios o hosts, adapta también [p4-permisos.sql](database/p4-permisos.sql) antes de ejecutarlo.

### 3b. Migrar D4 y conceder permisos de P5 y MCP

En la misma sesión administradora (sin cerrar `mysql`), aplica la migración D4 en ambas bases, las vistas MCP en `preverix_demo` y los permisos D4 para PHP y la cuenta MCP de solo lectura:

```sql
USE preverix_demo;
SOURCE database/migrations/dia4_001.sql;
SOURCE database/migrations/dia4_002_mcp.sql;

USE preverix_real;
SOURCE database/migrations/dia4_001.sql;

SOURCE database/dia4-permisos.sql;
EXIT;
```

> [!IMPORTANT]
> [dia4-permisos.sql](database/dia4-permisos.sql) ejecuta `CREATE USER IF NOT EXISTS 'preverix_mcp_demo'@'127.0.0.1' IDENTIFIED BY RANDOM PASSWORD;` y muestra la contraseña generada **una sola vez**. Cópiala en ese momento para guardarla en `.env` (paso 4). Si prefieres definirla manualmente o ya tienes una base D3 migrada, puedes usar [dia4-permisos-pmv.sql](database/dia4-permisos-pmv.sql) para PHP y crear `preverix_mcp_demo` con `SELECT` únicamente sobre `v_preverix_mcp_cargos`, `v_preverix_mcp_unidades` y `v_preverix_mcp_afirmaciones`. No importes `schema.sql` ni `seed.sql` otra vez sobre una base con datos.

### 3c. Migrar D5 y conceder permisos del Auditor, Estratega y n8n

En la misma sesión administradora, aplica [database/migrations/dia5_001.sql](database/migrations/dia5_001.sql) en `preverix_demo` y `preverix_real` (habilita `origen = 'plan_c6'` en `accion`, crea las tablas `plan_sugerido` e `informe`, y publica las vistas MCP `v_preverix_mcp_expediente` y `v_preverix_mcp_celdas`) y concede los permisos de [database/dia5-permisos.sql](database/dia5-permisos.sql):

```sql
USE preverix_demo;
SOURCE database/migrations/dia5_001.sql;

USE preverix_real;
SOURCE database/migrations/dia5_001.sql;

SOURCE database/dia5-permisos.sql;
EXIT;
```

### 4. Configurar la base y el operador en `.env`

De vuelta en PowerShell, genera el hash de la contraseña que usarás para entrar a PREVERIX. Ejecuta el comando, escribe la contraseña y pulsa Enter:

```powershell
php -r 'echo password_hash(rtrim(fgets(STDIN), PHP_EOL), PASSWORD_DEFAULT), PHP_EOL;'
```

Crea un archivo llamado exactamente `.env` en la raíz, junto a `README.md`, guardado como UTF-8 sin BOM (puedes partir de [.env.example](.env.example)). Copia la plantilla completa y reemplaza las contraseñas por las creadas en el paso 3, el hash por la salida del comando anterior y, si usarás P5 y MCP, las claves de IA y la contraseña MCP del paso 3b. `admin` es el usuario de la interfaz; su contraseña es la que acabas de convertir en hash, independiente de las cuentas MySQL.

```dotenv
PREVERIX_DB_DEMO_HOST=127.0.0.1
PREVERIX_DB_DEMO_PORT=3306
PREVERIX_DB_DEMO_USER=preverix_php_demo
PREVERIX_DB_DEMO_PASSWORD=CAMBIAR_POR_SECRETO_DEMO
PREVERIX_DB_REAL_HOST=127.0.0.1
PREVERIX_DB_REAL_PORT=3306
PREVERIX_DB_REAL_USER=preverix_php_real
PREVERIX_DB_REAL_PASSWORD=CAMBIAR_POR_SECRETO_REAL
PREVERIX_OPERATOR_USER=admin
PREVERIX_OPERATOR_PASSWORD_HASH=PEGAR_AQUI_EL_HASH_COMPLETO

# Proveedores IA para P5 (Groq principal; Gemini respaldo o directo si Groq está vacío)
GEMINI_API_KEY=
GEMINI_MODEL=gemini-2.5-flash
GROQ_API_KEY=
GROQ_MODEL=openai/gpt-oss-120b

# Cuenta MCP de solo lectura sobre vistas DEMO
PREVERIX_MCP_DEMO_HOST=127.0.0.1
PREVERIX_MCP_DEMO_PORT=3306
PREVERIX_MCP_DEMO_USER=preverix_mcp_demo
PREVERIX_MCP_DEMO_PASSWORD=
PREVERIX_N8N_TOKEN=
```

Usa una clave por línea y sin comentarios al final del valor. Conserva el hash completo, incluidos sus signos `$`; no guardes la contraseña del operador en texto plano. `.env` y `.local/` están excluidos de Git. La aplicación lee directamente este archivo; no necesitas copiar ni renombrar [config.example.php](app/config.example.php). Las bases están fijadas allí: `demo` selecciona `preverix_demo` y `real` selecciona `preverix_real`.

### 4b. Instalar el entorno Python del servidor MCP (opcional para P1–P5, obligatorio para MCP)

Desde la raíz del repositorio en PowerShell:

```powershell
python -m venv mcp/.venv
mcp/.venv/Scripts/python.exe -m pip install -r mcp/requirements.txt
```

Para conectarlo en Antigravity, verifica que [.mcp.json](.mcp.json) apunte al ejecutable `mcp/.venv/Scripts/python.exe` y a `mcp/servidor.py` de tu carpeta local. Para VS Code, configura `.vscode/mcp.json` siguiendo [mcp/README.md](mcp/README.md). Si ya tienes el perfil administrativo local configurado y solo necesitas regenerar vistas y cuenta MCP en DEMO, puedes ejecutar `php scripts/d4-activar-mcp.php` en lugar de crear el usuario manualmente.

### 5. Comprobar la instalación antes de usarla

```powershell
php app/check-db.php demo
php app/check-db.php real
php tests/evaluacion.php
php tests/directorio.php
php tests/detalle.php
php tests/verificador.php
php tests/llm.php
php tests/pmv-d4.php
php tests/auditor.php
php tests/estratega.php
php tests/api-auditoria.php
php tests/api-informe.php
mcp/.venv/Scripts/python.exe tests/mcp_smoke.py
```

Ejecuta cada comando por separado y verifica su código de salida con `$LASTEXITCODE`: debe ser `0`. Los diagnósticos de base deben terminar con `Comprobación de solo lectura completada.` y las pruebas, con su mensaje de comprobaciones correctas. Las pruebas de D4/P5 (`verificador.php`, `llm.php` y `pmv-d4.php`) y `mcp_smoke.py` son offline o revierten sus filas al terminar, sin consumir cuota de IA ni alterar la semilla.

El diagnóstico verifica MySQL, la base seleccionada, UTC, claves foráneas, consultas preparadas y que cada cuenta tenga denegado el acceso a la otra base. En DEMO debe encontrar el expediente activo de **Minera Las Bambas, Perú**; en real debe confirmar **20 tablas sin filas**. El directorio inicial contiene **10 cargos y 8 personas**.

Estas comprobaciones no escriben datos. Las pruebas de directorio y detalle presuponen la semilla original y la base real vacía: ejecútalas antes de registrar o corregir datos desde la interfaz. Si después cambias una evaluación DEMO, sus resultados esperados pueden dejar de coincidir. El diagnóstico de real también dejará de indicar una base limpia cuando crees allí el primer expediente; no borres datos para hacer pasar esa comprobación.

### 6. Iniciar la aplicación e ingresar

Desde la raíz, ejecuta:

```powershell
.\Iniciar.bat
```

[Iniciar.bat](Iniciar.bat) busca PHP primero en `C:\xampp\php\php.exe` y luego en el PATH, comprueba PHP 8.2 y sus extensiones, crea `.local/sessions`, sirve únicamente `app/` y abre la ficha DEMO. Requiere que MySQL ya esté iniciado y configurado. Pulsa Ctrl+C en la consola para detener PHP.

Para elegir explícitamente el PHP de tu PATH e iniciar manualmente, usa como alternativa:

```powershell
New-Item -ItemType Directory -Force -Path .local/sessions | Out-Null
$preverixSessionPath = Join-Path (Get-Location).Path '.local/sessions'
php -d "session.save_path=$preverixSessionPath" -S 127.0.0.1:8000 -t app
```

No ejecutes ambos arranques a la vez. Abre [Ficha DEMO](http://127.0.0.1:8000/index.php?entorno=demo) e inicia sesión con `PREVERIX_OPERATOR_USER` y la contraseña del operador. Debe aparecer la ficha sembrada; desde la navegación abre [Directorio DEMO](http://127.0.0.1:8000/directorio.php?entorno=demo) y luego el detalle de un registro. [Ficha real](http://127.0.0.1:8000/index.php?entorno=real) debe permitir crear su primer expediente cuando decidas comenzar a usar ese entorno.

El servidor PHP integrado se usa para desarrollo local. Si configuras Apache, establece el `DocumentRoot` en `app/` para que `.env` y los archivos del repositorio queden fuera de la raíz pública. La sesión acepta HTTP solo en loopback; para acceder por otro host se requiere HTTPS.

### Problemas frecuentes

- **`php` o `mysql` no se reconoce:** revisa el PATH del paso 1 o usa la ruta completa del ejecutable precedida por `&` en PowerShell.
- **`could not find driver` o falta `mbstring`:** consulta `php --ini`, habilita las extensiones en ese archivo y vuelve a comprobar `php -m`.
- **No conecta o `Access denied`:** verifica que MySQL esté iniciado, que host/puerto coincidan con `.env` y que cada cuenta use su propia contraseña. El host de una cuenta MySQL forma parte de su identidad; los ejemplos usan `127.0.0.1`.
- **`Unknown collation: utf8mb4_0900_ai_ci` o servidor no identificado como MySQL:** comprueba `SELECT VERSION(), @@version_comment;`; usa MySQL compatible con el esquema en vez del servicio MariaDB de XAMPP.
- **Tabla existente, clave duplicada o fallo durante `SOURCE`:** confirma si se importó antes o quedó una instalación parcial. No continúes sobre datos existentes; reproduce la carga en una instancia nueva.
- **No permite iniciar sesión:** revisa ambas claves `PREVERIX_OPERATOR_...`, que el hash esté completo y que uses la contraseña original del operador. Comprueba que el archivo sea `.env`, no `.env.txt`.
- **Advertencia `session_start()` o acceso que se pierde:** usa el arranque del paso 6 y comprueba que PHP pueda escribir en `.local/sessions`.
- **Puerto 8000 ocupado:** detén el servidor local anterior o elige otro puerto en el arranque manual y en la URL del navegador.
- **Falla una prueba después de usar P4:** las pruebas de semilla esperan sus evaluaciones originales. Repítelas sobre una instalación de prueba limpia, sin reimportar ni borrar la instalación que ya contiene cambios.

## P1 · Ficha del expediente

Con la instalación y la sesión de operador listas, abre la ficha DEMO o real. P1 permite crear la ficha y corregirla mediante nuevas versiones, conservando su historial. La configuración de cuentas, permisos, operador y arranque está completa en [Instalación reproducible](#instalación-reproducible).

La reproducción de carga inicial, alta, validación, segundo cliente, corrección, conflicto y caída de MySQL está en la [bitácora del Día 3](docs/bitacora-dia3.md#c3-p1--ficha-del-expediente-t-020).

## P2 · Directorio

Con el mismo servidor y la sesión de operador de P1, abre «Directorio» en la navegación o [P2 DEMO](http://127.0.0.1:8000/directorio.php?entorno=demo). Conserva el entorno al navegar entre pantallas. Solo necesita lectura sobre las tablas del núcleo manual de su propia base.

Combina familia, nivel, situación, evidencia E y vigencia V. Con JavaScript habilitado, los resultados se actualizan al cambiar una opción; también puedes pulsar «Aplicar filtros». El resumen muestra los criterios aplicados y la cantidad de resultados, y «Limpiar filtros» restaura la vista completa. En «Situación» puedes filtrar cargos sin titular registrado o personas con vínculo pero sin cargo registrado; cada opción muestra únicamente su sección correspondiente. La ausencia de titular no confirma una vacante y las personas sin ningún vínculo no se incluyen en «Persona sin cargo». Los filtros seleccionan registros; sus otras afirmaciones activas siguen visibles como contexto. E y V deben coincidir en la evaluación más reciente de una misma versión activa. Los estados de una persona no se heredan del cargo: se consultan sus afirmaciones y las de sus vínculos. «Evidencia disponible» contiene los estados E y «Vigencia» muestra V1, V2 o V3 según cada evaluación.

- Para V3, usa [vigencia V2](http://127.0.0.1:8000/directorio.php?entorno=demo&v=V2): aparecen DEMO-CAR-004 sin titular y DEMO-PER-007 sin cargo.
- Para V5, usa [compras / profesional / E1 / V1](http://127.0.0.1:8000/directorio.php?entorno=demo&familia=compras_bienes&nivel=profesional&e=E1&v=V1): DEMO-AFI-006 y DEMO-AFI-014 se ven juntas con etiquetas y estilos distintos.
- «Respaldos y fragmento» despliega fuentes y fechas. «Abrir ficha con evidencia» y «Ver afirmación en P3» abren el detalle y conservan entorno, expediente, sujeto, filtros y referencias exactas de versión/evaluación.
- Ejecuta `php tests/directorio.php` con la semilla DEMO y real vacío para repetir las comprobaciones de solo lectura. El detalle de las pruebas y sus controles está en la bitácora.

## P3 · Detalle con evidencia

Desde P2, abre DEMO-CAR-003 con [compras / profesional / E1 / V1](http://127.0.0.1:8000/directorio.php?entorno=demo&familia=compras_bienes&nivel=profesional&e=E1&v=V1) y pulsa «Ver afirmación en P3». También puedes abrir [el detalle del cargo](http://127.0.0.1:8000/detalle.php?entorno=demo&expediente=1&tipo=cargo&id=3). Requiere la misma sesión de operador y lectura de las tablas y de `v_afirmacion_version_historial` en la base del entorno seleccionado.

Para V2 se muestran «Procurement Buyer», idioma `en` y «Comprador de bienes» en campos distintos. En `titulo_original`, DEMO-AFI-006 conserva v2 activa con «Procurement Buyer», fuente DEMO-FUE-004 y E1/V1, y v1 histórica sustituida con «Buyer», fuente DEMO-FUE-005 y E4/V2. Las afirmaciones se agrupan por atributo e incluyen los vínculos del sujeto, con fuentes, fragmentos, fechas, evaluaciones y revisiones propios de cada versión. Las fechas opcionales nulas dicen «Desconocido»; las marcas de tiempo se muestran en Lima. Las referencias documentales se muestran como texto y solo las URL HTTP/HTTPS válidas generan enlaces.

«Volver al directorio con los filtros» y el enlace «Directorio» conservan el contexto recibido desde P2. El selector de otro entorno abre su directorio y resuelve su expediente de nuevo, sin trasladar IDs de sujeto. Una referencia inválida devuelve 400; una referencia inexistente o ajena al sujeto, 404; la falta de sesión, 403; la indisponibilidad de MySQL, 503 sin datos parciales.

Ejecuta `php tests/detalle.php` sobre la semilla DEMO y real vacío: 45 comprobaciones de solo lectura. Las rutas verificadas en Edge y las líneas de aislamiento e historial están en [la bitácora, §C.5](docs/bitacora-dia3.md#c5-p3--detalle-con-evidencia).

## P4 · Registrar o corregir afirmaciones

Desde P3, pulsa «Registrar afirmación en P4» o «Corregir afirmación en P4». P4 reutiliza sesión, CSRF, PDO y estilos de P1. Permite seleccionar un único sujeto entre organización, sede, canal, cargo, persona y vínculo; P3 también permite consultar estos seis tipos para comprobar el resultado.

En una instalación nueva, los permisos P4 ya se aplican en el paso 3. Para actualizar una instalación existente que ya tiene los permisos P1, el administrador debe ejecutar [database/p4-permisos.sql](database/p4-permisos.sql). El archivo usa las cuentas locales `preverix_php_demo` y `preverix_php_real` en `127.0.0.1`; adapta solo esos nombres/hosts si tu configuración difiere. Agrega INSERT en las seis tablas de afirmaciones y UPDATE únicamente sobre su puntero activo. Mantiene las restricciones y no concede UPDATE/DELETE del historial. No vuelvas a importar el esquema ni la semilla en una instalación con datos.

Completa sujeto, atributo, naturaleza, valor, fragmento, autor, motivo y fuente principal registrada. Marca solo las fuentes adicionales pertinentes, sin repetir la principal. Cada fuente tiene una clasificación de respaldo revisable; `prueba_demo` puede representar un supuesto oficial dentro de DEMO, siempre visible como simulado. Un dato simulado exige fuentes simuladas. E5 exige razonamiento y UUID de versiones de base del mismo expediente y naturaleza. E3 exige revisión documentada de independencia y dominios distintos. Las confirmaciones de actualidad y cese deben estar respaldadas por el fragmento; la consulta nunca determina V.

El alta manual queda aprobada. Una corrección conserva sujeto, atributo y naturaleza, exige versión esperada y crea una sucesora propuesta. Tras guardar, P3 muestra la versión activa, su estado de revisión y el historial íntegro. Ante un conflicto, conserva tus valores: consulta P3 y abre una nueva corrección. Ante un fallo de conexión o un reenvío, conserva el mismo identificador de operación para recuperar un guardado confirmado sin duplicarlo.

Verificación sin escrituras: `php tests/evaluacion.php`, `php tests/directorio.php` y `php tests/detalle.php`, con las condiciones del paso 5. Las pruebas [p4-prepare.php](tests/p4-prepare.php), [afirmacion.php](tests/afirmacion.php) y [p4-http.php](tests/p4-http.php) realizan preparación o escrituras y quedan fuera del arranque normal. Requieren una instancia MySQL desechable separada y configuración explícita `PREVERIX_P4_TEST_*`; HTTP requiere además `PREVERIX_P4_HTTP_PORT` y la copia `.local/p4-app`. Revisa sus controles antes de ejecutarlas: la preparación rechaza los puertos de ambas bases configuradas y exige que las dos bases de prueba estén ausentes.

## P5 · Extraer afirmaciones

Con la sesión de operador iniciada, abre «Extraer afirmaciones» en la navegación o visita [Extraer afirmaciones DEMO](http://127.0.0.1:8000/extraer.php?entorno=demo). P5 permite registrar o seleccionar una fuente, cargar los textos de prueba A/B/C ([tests/fuentes/](tests/fuentes)), elegir una versión del prompt del equipo y ejecutar la extracción estructurada mediante IA antes de incorporar afirmaciones al directorio.

- **Biblioteca versionada de prompts ([prompts/README.md](prompts/README.md)):** guarda nuevas versiones (`extractor_v1.md`, `extractor_v2.md`, `extractor_v3.md`, etc.) sin sobrescribir las anteriores. `extractor_v3.md` es la versión vigente (5 098 caracteres, dejando hasta 2 902 caracteres para el texto fuente bajo el tope conjunto de 8 000 caracteres).
- **Vista previa y proveedores IA:** «Vista previa de JSON» valida el formato esperado sin consumir cuota ni guardar propuestas. Al extraer, Groq (`GROQ_API_KEY`, `GROQ_MODEL`) actúa como proveedor principal y Gemini (`GEMINI_API_KEY`, `GEMINI_MODEL`) como respaldo ante agotamiento confirmado de cuota o HTTP 503 de Groq (o directamente si Groq no está configurado). El presupuesto compartido es de 20 envíos físicos por expediente, con hasta 2 envíos por operación.
- **Verificación y aprobación humana:** el verificador PHP ([app/verificador.php](app/verificador.php)) filtra salidas contra [app/extractor-schema.json](app/extractor-schema.json) y registra los descartes con su regla (`VR-*`). Las propuestas válidas quedan pendientes: «Aceptar e incorporar» crea fuente vinculada, versión, evaluación E/V y revisión de forma atómica; el rechazo conserva la propuesta descartada sin incorporarla. La ausencia de fecha mantiene `V2` y las inferencias se conservan como sugerencias (`E5`) que requieren razonamiento y versiones base del mismo expediente.

## Servidor MCP PREVERIX

El servidor MCP ([mcp/servidor.py](mcp/servidor.py)) expone acceso Python `stdio` de solo lectura sobre `preverix_demo`, utilizando una cuenta MySQL dedicada (`preverix_mcp_demo`) con `SELECT` únicamente sobre vistas MCP (`v_preverix_mcp_cargos`, `v_preverix_mcp_unidades`, `v_preverix_mcp_afirmaciones`, `v_preverix_mcp_expediente` y `v_preverix_mcp_celdas`) y transacciones `READ ONLY`.

- **`buscar_cargos(familia, nivel, solo_sin_titular)`:** devuelve hasta 100 cargos DEMO filtrables por `familia` (`compras_bienes`, `materiales_almacenes`, `usuario_tecnico`, `contratos`), `nivel` (`gerencia`, `jefatura`, `profesional`) o `solo_sin_titular`.
- **`ver_afirmaciones(codigo)`:** devuelve hasta 100 afirmaciones activas aprobadas para un código `DEMO-` de cargo o persona, incluyendo `estado_e`, `vigencia_v`, fuente, fechas y `evaluacion_causa`.
- **`ver_vacios()`:** evalúa las 9 celdas (`M1`–`M9`) con los 5 estados deterministas del Documento 5 (§3), lista vacíos con motivo y tarea correctiva, y devuelve `frase_cierre` cuando no hay vacíos.
- **`ver_expediente()`:** devuelve la ficha del expediente DEMO activo y las acciones/hitos R01 registrados con su estado.

El detalle de configuración y las pruebas académicas E1–E5 se encuentran en [mcp/README.md](mcp/README.md) y [docs/pruebas-dia4.md](docs/pruebas-dia4.md).

## Día 5 · Auditor, Agente Estratega R01, Reporte y n8n

- **Auditor determinista y Mapa 3×3 ([app/auditor-data.php](app/auditor-data.php), [app/mapa.php](app/mapa.php)):** calcula sin IA los 5 estados del Documento 5 (§3: `No aplica`, `Sin evidencia`, `Solo sugerida`, `Evidencia parcial`, `Con evidencia del cliente`), genera motivo y tarea correctiva (con consultas de la sección F de [docs/D0.md](docs/D0.md)), incluye la simulación de cobertura en memoria solo para DEMO (Prueba A2) con la frase textual de cierre obligatoria y muestra los últimos informes guardados por n8n.
- **Agente Estratega R01 — Ruta A ([app/agente.php](app/agente.php), [app/estratega-data.php](app/estratega-data.php), [prompts/estratega_v1.md](prompts/estratega_v1.md)):** el agente dentro de PHP consulta únicamente las 4 herramientas de solo lectura (`buscar_cargos`, `ver_afirmaciones`, `ver_vacios`, `ver_expediente`). Al solicitar el Plan R01, el validador en código (`preverix_estratega_validar_plan`) exige 5 a 8 pasos, citas reales en BD, separación entre `pertinencia` y `confianza`, tareas de verificación para `E5`/`E6`, canal oficial único, rotulado `simulado` y la advertencia obligatoria. La persistencia en `accion` (`origen = 'plan_c6'`, estado `pendiente`) ocurre únicamente tras la confirmación humana («Aceptar plan»).
- **Reporte R01 imprimible ([app/reporte.php](app/reporte.php)):** reúne en una vista de solo lectura la ficha del expediente, el mapa 3×3, los vacíos detectados, el Plan R01 aceptado y la advertencia obligatoria, exportable a PDF desde el navegador (ejemplo en [docs/Reporte R01 _ PREVERIX.pdf](docs/Reporte%20R01%20_%20PREVERIX.pdf)).
- **Orquestación n8n ([n8n/flujo_auditoria.json](n8n/flujo_auditoria.json)):** flujo de 5 nodos (`1. Disparador Manual` → `2. GET Auditoria PREVERIX` → `3. IF Hay Vacios` → `4. Gemini Resumen Vacios` → `5. POST Informe PREVERIX`) ejecutado localmente contra `127.0.0.1:8000` (o ngrok como fallback temporal), sin credenciales en el JSON exportado.
- **Bitácora y pruebas Día 5:** decisiones y trazabilidad en [docs/bitacora-dia5.md](docs/bitacora-dia5.md); línea base automatizada (`11/11` auditor, `33/33` estratega, `9/9` API auditoría, `54/54` API informe y flujo n8n) y plantilla de registro A1–A5 en [docs/pruebas-dia5.md](docs/pruebas-dia5.md).

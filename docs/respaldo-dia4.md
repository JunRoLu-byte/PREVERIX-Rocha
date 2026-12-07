# Respaldo D4: desbloqueo y verificación

**Estado vigente: ejecutado y verificado el 07/12/2026 a las 08:52:54 (America/Lima, UTC−05:00). Paso 0 cerrado con las comprobaciones complementarias de las 08:57.** Los respaldos completos de ambas bases de trabajo están en `.local/backups/d4-20261207-084600/`; se restauraron en una instancia nueva del puerto 3321 y sus estructuras, relaciones, filas e historial coincidieron con el origen. Evidencia: [verificacion.json](../.local/backups/d4-20261207-084600/verificacion.json) y [cierre de la bitácora](bitacora-dia4.md#cierre-del-paso-0--respaldo-de-trabajo-verificado). El perfil autorizado `preverix_backup_d4` ya está configurado; no hace falta reemplazarlo para este cierre.

Los párrafos siguientes conservan el diagnóstico anterior y la receta preparada para repetir el procedimiento en una carpeta nueva. Los mensajes de bloqueo de las 08:30 son antecedentes; los SQL parciales siguen sin ser respaldos válidos. El respaldo verificado no equivale a migrar las bases de trabajo: Paso 1 en trabajo y Paso 2 siguen pendientes.

## Antecedentes anteriores al respaldo verificado

Procedimiento preparado el 7 de diciembre de 2026. **Pendiente de ejecutar contra las bases de trabajo con acceso administrativo.** No ejecutar migraciones D4, `schema.sql`, `seed.sql` ni scripts de permisos sobre esas bases para resolver este bloqueo.

**Revalidación del 07/12/2026, 08:30 America/Lima:** el usuario confirmó que aún no hay acceso administrativo. El almacén local solo muestra `preverix_d3_check`, con usuario vacío; `preverix_backup_d4` no existe. Ambas cuentas PHP siguen fallando con error 1142 al obtener la definición de la vista de historial. Los nuevos archivos `.partial.sql` son diagnósticos sin datos y no constituyen respaldos. No se ejecutó una restauración de trabajo ni se repitió el ensayo con semilla. Véase la nueva evidencia en la [bitácora](bitacora-dia4.md).

La siguiente acción corresponde al administrador: preparar el perfil separado con los comandos siguientes, o ejecutar personalmente la captura y entregar los dos SQL completos, sus hashes y los inventarios de origen antes/después. Basta comunicar «perfil listo» o las rutas locales de esos archivos; nunca enviar la contraseña por chat. La restauración aislada y la comparación siguen pendientes en ambos casos.

## Acceso que debe preparar el administrador

Desde PowerShell, en este equipo y con el mismo usuario de Windows que ejecutará el respaldo, configurar un perfil nuevo con una **cuenta administradora existente y autorizada**. Sustituir `CUENTA_ADMIN_AUTORIZADA` por su nombre real. La contraseña se introduce únicamente en el diálogo local del cliente; no se guarda en comandos, `.env`, documentos ni chat:

```powershell
$bin = 'C:/Program Files/MySQL/MySQL Server 8.4/bin'
& "$bin/mysql_config_editor.exe" set --login-path=preverix_backup_d4 --host=127.0.0.1 --port=3306 --user=CUENTA_ADMIN_AUTORIZADA --password
if ($LASTEXITCODE -ne 0) { throw 'No se configuró el perfil' }
& "$bin/mysql.exe" --no-defaults --login-path=preverix_backup_d4 --protocol=TCP --host=127.0.0.1 --port=3306 --batch '--execute=SELECT CURRENT_USER(), CURRENT_ROLE(), @@version, @@server_uuid, @@port; SHOW GRANTS;'
if ($LASTEXITCODE -ne 0) { throw 'Perfil sin acceso' }
```

Avisar únicamente que el perfil está listo, sin compartir su contraseña. `mysql_config_editor print --all` oculta la contraseña. El perfil anterior `preverix_d3_check` tiene usuario vacío y falla al autenticar; no sustituirlo ni adivinar credenciales. Si no existe una cuenta administrativa conocida, su recuperación corresponde al administrador por su procedimiento autorizado; este documento no indica reiniciar la instancia ni eludir autenticación.

El inventario incluido exige privilegios globales directos `SELECT`, `SHOW VIEW`, `TRIGGER` y `EVENT`, propios de la cuenta administrativa elegida, para evitar interpretar metadatos invisibles como objetos inexistentes. También acepta `ALL PRIVILEGES`. Falla de forma conservadora con permisos indirectos o más restringidos, aunque pudieran ser suficientes para otro procedimiento. El administrador puede realizar el respaldo con su propia cuenta y entregar los archivos y el inventario, sin dejar su perfil disponible después.

No ejecutar `GRANT` sobre las cuentas PHP o MCP. El error `SHOW VIEW` no se resuelve omitiendo vistas o disparadores: hacen falta también definiciones de disparadores, rutinas y eventos. `--routines` en MySQL 8.4 requiere lectura global; usar aquí la cuenta administrativa existente evita ampliar las cuentas del producto. Referencia: [manual oficial de mysqldump 8.4](https://dev.mysql.com/doc/refman/8.4/en/mysqldump.html).

## Captura consistente fuera de Git

Ejecutar desde la raíz del repositorio. Coordinar una ventana sin escrituras ni DDL durante los dos inventarios y los dos volcados: pausar el uso de PHP, tareas y otros escritores por el procedimiento operativo local. El script de inventario abre varias conexiones; sin esta ventana sus hashes no constituyen una instantánea consistente. No migrar las bases para realizar el respaldo.

```powershell
$ErrorActionPreference = 'Stop'
$bin = 'C:/Program Files/MySQL/MySQL Server 8.4/bin'
$stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$backupRoot = Join-Path $PWD ".local/backups/d4-$stamp"
if (Test-Path -LiteralPath $backupRoot) { throw 'Usar una carpeta nueva' }
New-Item -ItemType Directory -Path $backupRoot | Out-Null
git check-ignore "$backupRoot/preverix_demo.sql"
if ($LASTEXITCODE -ne 0) { throw 'El destino no está excluido de Git' }
powershell -NoProfile -ExecutionPolicy Bypass -File scripts/d4-inventario.ps1 -OutputFile "$backupRoot/origen-antes.json"
if ($LASTEXITCODE -ne 0) { throw 'Inventario inicial fallido' }
foreach ($db in @('preverix_demo', 'preverix_real')) {
    & "$bin/mysqldump.exe" --no-defaults --login-path=preverix_backup_d4 --protocol=TCP --host=127.0.0.1 --port=3306 --default-character-set=utf8mb4 --single-transaction --quick --skip-lock-tables --no-tablespaces --set-gtid-purged=OFF --hex-blob --routines --events --triggers --databases $db "--result-file=$backupRoot/$db.sql" 2> "$backupRoot/$db-dump.stderr.log"
    if ($LASTEXITCODE -ne 0) { throw "Volcado incompleto: $db. No aprobar el archivo ni restaurarlo como respaldo válido." }
}
powershell -NoProfile -ExecutionPolicy Bypass -File scripts/d4-inventario.ps1 -OutputFile "$backupRoot/origen-despues.json"
if ($LASTEXITCODE -ne 0) { throw 'Inventario final fallido' }
$before = Get-Content -Raw -Encoding UTF8 "$backupRoot/origen-antes.json" | ConvertFrom-Json
$after = Get-Content -Raw -Encoding UTF8 "$backupRoot/origen-despues.json" | ConvertFrom-Json
$expected = $before.databases | ConvertTo-Json -Depth 30 -Compress
if ($expected -cne ($after.databases | ConvertTo-Json -Depth 30 -Compress)) { throw 'El origen cambió durante la captura. Repetir en una carpeta nueva con escritores detenidos.' }
Get-FileHash -Algorithm SHA256 "$backupRoot/preverix_demo.sql", "$backupRoot/preverix_real.sql" |
    Select-Object Path, Hash | ConvertTo-Json |
    Set-Content -Encoding UTF8 "$backupRoot/SHA256SUMS.json"
```

Ambas bases observadas el 07/12 usan InnoDB y GTID está desactivado. Si el administrador encuentra motores no transaccionales, tablespaces particulares o dependencias fuera de estas bases, adaptar el procedimiento antes de aprobarlo. No emplear `--force`, `--ignore-table`, `--skip-triggers` ni `--skip-routines` para encubrir un error. Los dumps contienen `CREATE DATABASE`, tablas, índices, restricciones, vistas, disparadores, rutinas y eventos; no incluyen las cuentas del servidor ni sus contraseñas. Conservar por separado la configuración de acceso y los requisitos de los `DEFINER`.

## Restauración en una instancia nueva

Usar el mismo binario MySQL 8.4.13. Este ejemplo usa el puerto **3320**, un datadir nuevo y `event_scheduler=OFF`. No usar un servicio existente ni reutilizar las carpetas de ensayo previas. La cuenta local sin contraseña se limita a esta instancia desechable, enlazada a loopback, durante la verificación; detenerla al terminar.

```powershell
$isolatedRoot = Join-Path $backupRoot 'restore'
$dataRoot = Join-Path $isolatedRoot 'data'
if (Get-NetTCPConnection -LocalPort 3320 -State Listen -ErrorAction SilentlyContinue) { throw 'Puerto 3320 ocupado; no tocar ese proceso' }
if (Test-Path -LiteralPath $isolatedRoot) { throw 'Usar un datadir nuevo' }
New-Item -ItemType Directory -Path $dataRoot | Out-Null
& "$bin/mysqld.exe" --no-defaults --initialize-insecure "--datadir=$dataRoot" --log-error=initialize.log
if ($LASTEXITCODE -ne 0) { throw 'Inicialización aislada fallida' }
$serverArgs = @('--no-defaults', ('--datadir="' + $dataRoot + '"'), '--port=3320', '--bind-address=127.0.0.1', '--mysqlx=OFF', '--event-scheduler=OFF', '--log-error=server.log', '--pid-file=server.pid')
$isolatedProcess = Start-Process -FilePath "$bin/mysqld.exe" -ArgumentList $serverArgs -WindowStyle Hidden -PassThru
$isolatedArgs = @('--no-defaults', '--no-login-paths', '--protocol=TCP', '--host=127.0.0.1', '--port=3320', '--user=root')
$ready = $false
for ($i = 0; $i -lt 30; $i++) {
    & "$bin/mysqladmin.exe" @isolatedArgs ping 2> "$isolatedRoot/ping.stderr.log" | Out-Null
    if ($LASTEXITCODE -eq 0) { $ready = $true; break }
    Start-Sleep -Seconds 1
}
if (-not $ready) { throw 'No inició la instancia; revisar su log local' }
& "$bin/mysql.exe" @isolatedArgs '--execute=SELECT @@version, @@server_uuid, @@port, @@datadir, @@event_scheduler, @@foreign_key_checks;'
if ($LASTEXITCODE -ne 0) { throw 'No se identificó la instancia' }
```

Antes de importar, comprobar que `@@port=3320`, `@@datadir` es exactamente `$dataRoot`, el UUID difiere del origen y el scheduler está apagado. Revisar los `DEFINER` del inventario/dumps: si difieren de `root@localhost`, crear esas identidades **solo en la instancia aislada**, con `ACCOUNT LOCK` y los permisos necesarios para ejecutar sus objetos. No reemplazar texto en los dumps ni quitar sus definidores para lograr una comparación favorable. Si no se pueden reconstruir sus dependencias, registrar la restauración como bloqueada.

```powershell
foreach ($db in @('preverix_demo', 'preverix_real')) {
    $sqlPath = (Join-Path $backupRoot "$db.sql").Replace('\', '/')
    $restoreProcess = Start-Process -FilePath "$bin/mysql.exe" -ArgumentList ($isolatedArgs + @('--binary-mode')) -RedirectStandardInput $sqlPath -RedirectStandardOutput "$isolatedRoot/$db-restore.stdout.log" -RedirectStandardError "$isolatedRoot/$db-restore.stderr.log" -WindowStyle Hidden -Wait -PassThru
    if ($restoreProcess.ExitCode -ne 0) { throw "Restauración fallida: $db" }
}
powershell -NoProfile -ExecutionPolicy Bypass -File scripts/d4-inventario.ps1 -Isolated -Port 3320 -OutputFile "$backupRoot/restaurado.json"
if ($LASTEXITCODE -ne 0) { throw 'La copia no pasó el inventario de integridad' }
$restored = Get-Content -Raw -Encoding UTF8 "$backupRoot/restaurado.json" | ConvertFrom-Json
if ($expected -cne ($restored.databases | ConvertTo-Json -Depth 30 -Compress)) { throw 'Hay diferencias entre origen y restauración. No cerrar Paso 0.' }
$verification = [ordered]@{
    fecha = [DateTimeOffset]::Now.ToString('o')
    resultado = 'Restauración e inventarios coincidentes de ambas bases'
    origen = $before.identity
    restauracion = $restored.identity
    hashes = @(Get-FileHash -Algorithm SHA256 "$backupRoot/preverix_demo.sql", "$backupRoot/preverix_real.sql" | Select-Object Path, Hash)
}
$verification | ConvertTo-Json -Depth 10 | Set-Content -Encoding UTF8 "$backupRoot/verificacion.json"
& "$bin/mysqladmin.exe" @isolatedArgs shutdown
if ($LASTEXITCODE -ne 0) { throw 'Detener únicamente el proceso aislado identificado; no el servicio de trabajo' }
```

La importación redirige el archivo directamente a stdin del cliente, sin conversión de codificación por PowerShell, y se ejecuta sin `--force`. Si falla una etapa tras iniciar el servidor, consultar primero identidad y datadir y ejecutar igualmente el `shutdown` aislado; conservar archivos y logs. No borrar carpetas previas. `ExecutionPolicy Bypass` se aplica solo al proceso que ejecuta el script y no cambia la política persistente del equipo.

## Evidencia necesaria para cerrar

El inventario compara todas las tablas y vistas por definición, número de filas y SHA-256 del conjunto ordenado de hashes de cada fila, preservando duplicados y distinguiendo NULL de vacío. Compara las definiciones de disparadores (sin su fecha nueva de creación), rutinas, eventos y restricciones. Recorre todas las FKs, incluidas las compuestas, y exige cero huérfanos; reactivar `foreign_key_checks` después de importar no demuestra esta propiedad por sí solo.

Verifica el contenido completo de `afirmacion_version`, `afirmacion_fuente`, `evaluacion`, `revision`, `accion_historial` y `expediente_version`, la vista de historial y la pertenencia de cada versión activa a su afirmación. No filtra a versiones vigentes, no recalcula E/V ni cambia el historial. Los hashes de filas permanecen locales y no imprimen los valores de las bases. Este inventario está pensado para el esquema actual PREVERIX; una estructura distinta exige revisar sus comprobaciones específicas.

Registrar en `docs/bitacora-dia4.md`: fecha/hora con zona, ruta absoluta de cada SQL, tamaño y SHA-256, versión/UUID/puerto del origen y la copia, perfil/cuenta sin contraseña, ventana sin escrituras, comandos y códigos de salida, ubicación/hash de inventarios, cantidades de objetos, resultados de todas las relaciones e historial y parada de la copia. Revisar los logs completos aunque el cliente devuelva cero. Los hashes de archivos parciales de diagnóstico **no** son hashes de respaldos válidos.

Solo después de comparar ambos inventarios sin diferencias, revisar los logs y satisfacer los demás puntos de Paso 0, marcar su cierre. Luego sigue pendiente aplicar la migración D4 ensayada a las bases de trabajo en una sesión autorizada de migración y comprobar conservación del historial/regresiones y fuentes antes de Paso 2. Esta sesión no autoriza ejecutar esa migración ni implementar el prompt.

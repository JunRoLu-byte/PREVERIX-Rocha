# Bitácora PREVERIX D4 — Pasos 0 y 1

**Estado vigente: Paso 0 cerrado con respaldo de trabajo restaurado y verificado el 07/12/2026; comprobaciones complementarias completadas a las 08:57 America/Lima.** Véase el [cierre documentado al final](#cierre-del-paso-0--respaldo-de-trabajo-verificado). Los resultados de bloqueo que siguen se conservan como antecedentes de sus respectivas sesiones. Paso 1 en las bases de trabajo sigue pendiente y Paso 2 no se inició.

## Alcance y protección de datos

Se ejecutaron las comprobaciones y cambios de esquema de los Pasos 0 y 1. No se ejecutó una migración sobre las bases de trabajo, no se hicieron llamadas a proveedores IA y no se implementaron el prompt extractor, P5 ni el servidor MCP. Se conservó sin editar la modificación preexistente de `README.md`; no hubo commit, push ni publicación.

## Entorno y línea base

- PHP CLI 8.2.12 se ejecutó desde `C:\xampp\php\php.exe`; `php` no estaba en `PATH`.
- MySQL Community Server 8.4.13 estuvo disponible. Las instancias de ensayo fueron independientes, locales y con `foreign_key_checks=1`.
- Las conexiones DEMO/real y las pruebas D3 de evaluación/detalle habían pasado en la línea base anterior. La prueba de directorio contra la base configurada falló por registros DEMO adicionales frente a los conteos de la semilla; por separado, la misma regresión pasó con la semilla D3 original en la instancia aislada.
- El respaldo de trabajo no quedó verificado: `mysqldump` falló por falta del permiso `SHOW VIEW`. No se afirmó respaldo aprobado ni se migró la instalación de trabajo.
- Las carpetas de ensayo locales están bajo `.local/` (ignorado por Git). Sus servicios se detuvieron al terminar; los datos de las instancias de verificación quedan locales para inspección.

## Cambios y comprobaciones D4

- La migración final se ejecutó con éxito sobre una copia aislada D3 con semilla, en DEMO y real. También se ejecutó en una instalación limpia, con la secuencia `schema.sql` → migración D4 en DEMO y real → `seed.sql`.
- Se ejecutaron las regresiones PHP contra una base aislada: directorio, 28 comprobaciones; evaluación E/V, 28; detalle, 45; escritura transaccional P4, 43. La prueba de directorio original había tenido la discrepancia de datos indicada arriba.
- Se comprobaron en MySQL el contrato C4, los conteos de sus arrays, el rechazo de propuestas desde una ingesta rechazada, la aprobación humana antes de activar una versión, la inmutabilidad del enlace de aprobación y de la fuente, y el ciclo aprobado propuesta→versión→afirmación: 12 comprobaciones D4.
- Se aplicaron `p4-permisos.sql` y `dia4-permisos.sql` en una instalación aislada. `SHOW GRANTS` confirmó que `preverix_mcp_demo` solo puede leer las tres vistas DEMO; no se inició un servidor MCP.
- Las fuentes A/B/C se registraron solo en la base DEMO aislada: todas mantienen `tipo=prueba_demo` y `es_demo=1`; sus clases manuales son respectivamente `oficial_cliente`, `declaracion_profesional` y `tercero`. A tiene fecha del dato `2026-08-12`, B no tiene fecha del dato y C tiene `2026-11-03`. Los hashes exactos de los fixtures están en [`tests/fuentes/SHA256SUMS`](../tests/fuentes/SHA256SUMS).
- `php -l` pasó en los PHP modificados y `git diff --check` no detectó errores de whitespace.

## Fallos encontrados durante el ensayo

1. La primera ejecución del borrador de migración se detuvo por el nombre duplicado `fk_revision_version`. Se cambió el nombre de la FK D4 y se probó de nuevo desde una base aislada nueva; la instalación de trabajo no se tocó.
2. La prueba de aprobación encontró el `CHECK ck_afirver_procedencia_d3`, que todavía impedía guardar `propuesta_origen_id`. La migración final elimina ese CHECK antes de habilitar la FK; el ciclo completo quedó probado.
3. La prueba de salida reveló que MySQL 8.4 devuelve `BOOLEAN` en `JSON_TYPE` para valores JSON booleanos. Se corrigió la validación del JSON de propuesta y se volvió a ejecutar la migración final y el ciclo de aprobación.
4. No se pudo obtener un respaldo verificable de la instalación de trabajo por el error `SHOW VIEW`; sigue siendo un bloqueo para migrarla.

## Decisiones y pendientes

- Se mantiene separada la clasificación de evidencia y `fuente.tipo`; las fuentes históricas conservan `clase_evidencia=NULL` y no se recalculan sus evaluaciones.
- Las unidades organizativas conservan sus nombres literales. El título de persona no se convierte en cargo; no se inventan URL ni vínculos de sucesión de fuentes que el esquema D3 no modela.
- Los ensayos de actualización, instalación limpia, permisos y datos de fuentes fueron aislados; no sustituyen un respaldo verificado de la instalación de trabajo.
- Paso 0 no queda cerrado mientras no se verifique ese respaldo. Aunque la migración final y las regresiones pasaron en aislamiento, todavía no están cumplidas todas las precondiciones para comenzar el Paso 2.

## Sesión de respaldo — 7 de diciembre de 2026

### Alcance y conservación

Sesión entre aproximadamente 00:53 y 01:07, zona America/Lima (UTC−05:00), dedicada a diagnosticar y desbloquear el respaldo. Se revisaron esta bitácora, el plan, los cambios actuales y la configuración por nombres de variables, sin imprimir secretos. Se conservaron las modificaciones previas de `.kiro/specs/preverix-pmv/{design,requirements,tasks}.md`, `README.md`, `app/directorio-data.php`, `app/directorio.php` y `tests/directorio.php`, así como migración, permisos, fixtures y todos los directorios locales anteriores. Solo se añadieron herramientas/evidencia y se actualizaron el plan y esta bitácora. No hubo commit ni push.

**Resultado de trabajo: respaldo bloqueado y no verificado. Paso 0 sigue abierto.** No se migraron las bases de trabajo, no se ejecutaron scripts de permisos sobre ellas ni se implementó Paso 2. No se aumentaron permisos PHP/MCP. No se copiaron datos de trabajo a los fixtures de ensayo.

### Diagnóstico en las bases de trabajo

- Origen: MySQL 8.4.13 en `127.0.0.1:3306`, UUID `a1f6964a-f131-11f1-adf5-c018506c9fe2`; `gtid_mode=OFF`. `app/check-db.php demo` y `real`, ejecutados con `C:/xampp/php/php.exe`, finalizaron correctamente, con `foreign_key_checks=1`, zona de sesión UTC y acceso cruzado denegado.
- Ambas bases muestran 20 tablas InnoDB y la vista `v_afirmacion_version_historial`. `SHOW CREATE VIEW` falla en ambas con SQLSTATE `42000`, error MySQL **1142**. `SHOW GRANTS` confirma SELECT y permisos P1/P4 específicos, sin `SHOW VIEW` ni `TRIGGER`, y `CURRENT_ROLE()=NONE`. La visibilidad de cero disparadores con estas cuentas **no demuestra que no existan**; no se obtuvo un inventario administrativo del origen.
- Se reprodujo el fallo mediante `mysqldump` 8.4.13 con estructura solamente, `--single-transaction --skip-lock-tables --no-tablespaces --set-gtid-purged=OFF --no-data --skip-triggers --skip-routines --skip-events`. Estos flags se usaron únicamente para aislar `SHOW VIEW`, no como receta de respaldo. En ambas bases terminó con **código 2**, `SHOW VIEW command denied`, error 1142 al obtener la definición de la vista. No basta conceder SHOW VIEW para garantizar que el siguiente volcado incluya disparadores, rutinas y eventos.
- Conteos de trabajo observados: DEMO tiene 30 afirmaciones, 31 versiones, 31 evaluaciones, 36 respaldos, 32 revisiones, seis versiones de expediente y seis filas de historial de acciones. La base real tiene las 20 tablas sin filas. El inventario local conserva los conteos de todas las tablas; no se exige que DEMO coincida con la semilla original.
- Se probó una sola vez la conexión administradora local sin contraseña mediante el comprobador preexistente: no disponible. `.env` solo contiene las conexiones PHP y acceso de operador; `app/config.php` contiene referencias a variables de entorno, no otra cuenta administrativa. No se encontraron variables de entorno de administración/respaldo en el proceso consultado.
- Se pudo consultar el archivo local de perfiles MySQL mediante `mysql_config_editor print --all`, con contraseñas enmascaradas. Únicamente se encontró `preverix_d3_check`, con usuario vacío. Su prueba real de identidad/permisos terminó con **1045**, acceso denegado para el usuario predeterminado del cliente. No se modificó ese perfil ni se probaron contraseñas alternativas. Esto demuestra que los accesos comprobados no sirven; no demuestra que no exista otra cuenta administradora en el servidor.
- No hay credenciales MCP en la configuración de trabajo examinada, por lo que no se revalidaron sus permisos en ese origen; se mantuvieron intactos. La comprobación MCP previa de esta bitácora corresponde exclusivamente a la instalación aislada D4.

### Evidencia de diagnóstico, fuera de Git

Directorio absoluto: `C:\Users\rolu1\OneDrive\Escritorio\preverix-RochaLunaJunior\.local\respaldo-d4-20261207\`. `git check-ignore` confirmó su exclusión. Los archivos temporales de opciones del cliente se eliminaron después de cada intento; sus valores no se registraron en la evidencia.

- `diagnostico.json`, fecha `2026-12-07T00:56:29-05:00`: identidad, grants sin secretos, motores, tablas/conteos, error de vista y código/error del volcado. SHA-256 `29CAAC7D104EDB271E4B404125FE753350281BE33EE84F78C5B2EA55A6CAC170`.
- `preverix_demo-diagnostico.partial.sql`: SHA-256 `7E51FDFC04A3930A903CFDD34254E339C7B5FE6E95453CB1751AC0627FD9A84E`.
- `preverix_real-diagnostico.partial.sql`: SHA-256 `67EBEE1581DC11EA533F918C55E632F144A52D4018497B63640E7B69498DDB19`.
- **Los dos SQL anteriores son parciales, sin datos y sin estructuras completas; no son respaldos válidos ni se restauraron como si lo fueran. No existe en esta sesión una ubicación/hash de respaldo verificado de las bases de trabajo.**
- `comprobacion-final.json`, fecha `2026-12-07T01:06:10-05:00`: mismos conteos de todas las tablas y mismos grants PHP que en el diagnóstico, en ambas bases; `foreign_key_checks=1`. SHA-256 `8F8279C2470B25C642D3C7B3A4E5D58E00D80370948156F7827EDD261B94EC38`. Esta comparación de conteos no pretende acreditar igualdad de todo el contenido; no se ejecutó DML/DDL sobre el origen.

### Procedimiento preparado y ensayo exclusivamente aislado

Se añadieron [instrucciones exactas para el administrador](respaldo-dia4.md) y [scripts/d4-inventario.ps1](../scripts/d4-inventario.ps1). Se solicitó únicamente preparar localmente el perfil `preverix_backup_d4` con una cuenta autorizada, sin pedir contraseñas por chat. Al documentar este cierre parcial no se dispone de ese perfil. El procedimiento usa una cuenta separada, ventana sin escritores, dos volcados completos, hashes, inventarios antes/después y restauración en datadir/puerto nuevos, sin modificar PHP/MCP.

Para verificar la herramienta, se creó una **semilla D3 nueva**, cargando `schema.sql` y `seed.sql` únicamente en una instancia nueva bajo `tool-test/data`, puerto **3319**, UUID `4f668411-f203-11f1-ab28-c018506c9fe2`. No se usó el estado de las bases de trabajo ni se migró este fixture a D4. Se exportaron sus dos bases con `--databases`, `--routines`, `--events`, `--triggers`, `--hex-blob`, `--single-transaction`, `--no-tablespaces` y `--set-gtid-purged=OFF`.

Se inicializó otra instancia independiente bajo `tool-test/copy/data`, puerto **3320**, UUID `c07b9e76-f203-11f1-a108-c018506c9fe2`. Ambos servidores usaron MySQL 8.4.13, loopback y scheduler de eventos apagado. La restauración redirigió cada archivo SQL a stdin del cliente sin conversión de codificación de PowerShell y sin `--force`: ambas importaciones finalizaron con código 0 y logs de stdout/stderr vacíos. El inventario de origen y el restaurado finalizaron correctamente y sus objetos/contenidos comparados resultaron **idénticos**.

Resultados **solo del fixture D3** por base: 20 tablas, una vista, 17 disparadores y **43 claves foráneas sin huérfanos**. Se compararon DDL/índices/restricciones, definiciones de vistas/disparadores y los conteos y SHA-256 de todas las filas, incluidos los históricos. No hay rutinas ni eventos en ese fixture. En DEMO se conservaron 26 versiones, 26 evaluaciones, 31 respaldos, 27 revisiones, seis filas de historial de acciones y una versión de expediente; la vista devolvió 26 filas, sin punteros activos incoherentes. Real permaneció vacía con su esquema completo. **Estos conteos son distintos de los del origen de trabajo y no deben presentarse como su restauración.**

Evidencia del ensayo dentro del mismo directorio local, subcarpeta `tool-test/`:

- `preverix_demo-fixture.sql`: SHA-256 `4ABE89F2A712D75522B4E286E7F7C71BF8743D85527BC37426774DFD070751C8`.
- `preverix_real-fixture.sql`: SHA-256 `225F6817644A1722930CD778B389018E97CE40CE02A1BF9BC78790F25378478E`.
- `fixture-antes.json`: SHA-256 `CD62D34D70C2D4409399BB954AA98B03AE98E3B151EBE3CA20BFC7861BA431F6`.
- `fixture-restaurado.json`: SHA-256 `0B24B2A23436D17D993787C4C7FE1DF5D6700DAB38725DCCC68171174EBFA520`. Los hashes de archivos de inventario difieren porque incluyen la fecha e identidad de cada instancia; su sección `databases` es idéntica.
- `prueba-procedimiento.json`, fecha `2026-12-07T01:05:29-05:00`: SHA-256 `D02A8DED271665530B625C0E68730081A61DC42972AAB678858E7DED5B17F6F1`.

Contingencias del procedimiento: se retiraron las opciones no admitidas `connect-timeout` de `mysqldump` y `abort-source-on-error` del cliente MySQL; se conservó la evidencia final de los errores reales por SHOW VIEW y se sustituyó la importación por stdin. La política de scripts de Windows requirió ejecutar la herramienta en un proceso PowerShell con política temporal; no se cambió la configuración persistente. Todos los intentos fallidos de importación de prueba fueron sobre la copia aislada. Los servidores nuevos 3319 y 3320 se detuvieron con su `mysqladmin shutdown` al terminar y sus procesos dejaron de existir; se conservaron sus datos/logs. La conexión de trabajo se comprobó después y siguió disponible. `git diff --check` pasó.

### Estado del plan y siguiente sesión

- **Paso 0: abierto.** Se marcaron únicamente la revisión/preservación de cambios y las conexiones recién comprobadas. El respaldo de ambas bases de trabajo y su restauración verificable siguen pendientes; no se acreditan por los SQL parciales ni por el ensayo del fixture. Los demás puntos del Paso 0 conservan su estado y deben reconciliarse con la evidencia previa al cierre.
- **Desbloqueo necesario:** el administrador configura un perfil local autorizado o realiza los volcados/inventarios por el procedimiento documentado. No enviar contraseñas por chat. Después ejecutar captura consistente y restauración completa de trabajo, registrar rutas/fechas/hashes/resultados y verificar relaciones e historial.
- **Para comenzar Paso 2:** cerrar Paso 0; después completar el Paso 1 pendiente en las bases de trabajo mediante una sesión de migración autorizada y comprobar conservación del historial, permisos, fuentes y regresiones. Los ensayos D4 anteriores siguen siendo evidencia aislada, no una migración de trabajo ejecutada. El prompt y esquema de Paso 2 no se implementaron en esta sesión.

## Revalidación del respaldo — 7 de diciembre de 2026, 08:28–08:32

Zona America/Lima (UTC−05:00). **Resultado: respaldo de trabajo bloqueado y no verificado; Paso 0 abierto.** El usuario confirmó expresamente: «Aún no hay acceso administrativo». No se solicitó ninguna contraseña por chat. No se ejecutaron migraciones, escrituras de datos, cambios de permisos, Paso 2, commit ni push.

### Conservación y acceso disponible

Se revisaron la bitácora, el procedimiento, el plan y el estado/diferencias actuales. Se creó una carpeta nueva de evidencia, sin sobrescribir las anteriores. Se guardó un inventario SHA-256 de los archivos existentes no ignorados antes de editar la documentación. Se conservaron los cambios previos de README, diseño, requisitos, tareas, PHP, pruebas, migración, permisos y fixtures. En esta continuación solo se actualizaron esta bitácora, el plan y el procedimiento; las herramientas de diagnóstico se copiaron a la carpeta nueva, sin alterar sus originales.

La lectura inicial de perfiles MySQL fue denegada por el entorno restringido (error de sistema 13). La consulta de solo lectura autorizada `mysql_config_editor.exe print --all` terminó con código 0 y contraseñas enmascaradas: solo existe `preverix_d3_check`, con usuario vacío. No existe el perfil requerido `preverix_backup_d4`. No se repitieron intentos con contraseñas alternativas ni la prueba anterior de administrador sin contraseña. No se encontraron variables de entorno de administración/respaldo en el proceso consultado. La configuración heredada no acredita una conexión administrativa utilizable. Estas comprobaciones no demuestran que no exista una cuenta administradora en el servidor.

Incidencia de manejo: durante la lectura inicial se imprimió por error contenido de `app/config.php`, archivo local ignorado, que incluye campos de configuración de acceso. Se informó al usuario; sus valores no se reproducen en esta bitácora ni se copiaron a la evidencia. Las comprobaciones posteriores registraron únicamente metadatos de acceso y errores sin contraseñas.

### Diagnóstico actual de trabajo

- Origen: MySQL **8.4.13**, `127.0.0.1:3306`, UUID `a1f6964a-f131-11f1-adf5-c018506c9fe2`, `gtid_mode=OFF`. DEMO y real muestran cada una **20 tablas InnoDB y una vista**, `v_afirmacion_version_historial`.
- `SHOW CREATE VIEW` falla en ambas con SQLSTATE `42000`, error **1142**. `SHOW GRANTS` conserva los permisos PHP limitados, sin `SHOW VIEW` ni `TRIGGER`, y `CURRENT_ROLE()=NONE`. La consulta de cero disparadores visibles con estas cuentas no acredita su ausencia; siguen pendientes el inventario administrativo de disparadores, rutinas, eventos y definidores.
- Se reprodujo el fallo con el procedimiento diagnóstico anterior: `mysqldump --single-transaction --skip-lock-tables --no-tablespaces --set-gtid-purged=OFF --no-data --skip-triggers --skip-routines --skip-events --result-file=RUTA_LOCAL BASE`, autenticado mediante opciones temporales locales. Ambos procesos terminaron con **código 2**, `SHOW VIEW command denied` (1142). Se eliminaron las opciones temporales en `finally` y se comprobó que no quedó ningún `*client.cnf` en la carpeta nueva. Las opciones que omiten datos/objetos solo aíslan el error: no son una receta de respaldo completo.
- Los conteos actuales coinciden con los de la sesión anterior: DEMO tiene 30 afirmaciones, 31 versiones, 31 evaluaciones, 36 respaldos, 32 revisiones, seis versiones de expediente y seis filas de historial de acciones; real conserva las 20 tablas sin filas. El JSON local contiene todos los conteos, sin valores de filas.
- `C:/xampp/php/php.exe app/check-db.php demo` y `real` terminaron con código **0**: conexión correcta, `foreign_key_checks=1`, UTC y acceso cruzado denegado. La comprobación final también terminó con código **0** y confirmó los mismos conteos y grants PHP que al inicio. Esta comparación no acredita igualdad de todo el contenido ni sustituye la restauración.
- No se modificaron cuentas PHP/MCP. Sin acceso administrativo no se pudo inventariar ni revalidar la cuenta MCP de trabajo; las comprobaciones MCP anteriores siguen limitadas al ensayo aislado.

### Ubicación, fechas y hashes de esta continuación

Directorio absoluto, confirmado como ignorado por Git: `C:\Users\rolu1\OneDrive\Escritorio\preverix-RochaLunaJunior\.local\respaldo-d4-20261207-082927\`.

- `diagnostico.json`, fecha de captura en su campo `fecha`, aproximadamente 08:29: SHA-256 `C93102CDB69131B93EFEDBBE51102DE15A1DEA276C32CCC3ABD94F6CB49E2AB0`.
- `preverix_demo-diagnostico.partial.sql`: SHA-256 `7E51FDFC04A3930A903CFDD34254E339C7B5FE6E95453CB1751AC0627FD9A84E`.
- `preverix_real-diagnostico.partial.sql`: SHA-256 `67EBEE1581DC11EA533F918C55E632F144A52D4018497B63640E7B69498DDB19`.
- `acceso-autorizado.json`: consulta de perfiles y bloqueo confirmado; SHA-256 `FBB7AB4C0DF9DA588313FB0A44BEA08A9205AC5A70345D060792B55316420FE6`.
- `comprobacion-final.json`, fecha `2026-12-07T08:30:23-05:00`: SHA-256 `847C07AFC1FBFDA9DEB4CD74FBACD1F2C0A8826C6A1F7FB46ACBFBAC49F9B4EC`.
- `archivos-iniciales.json`, inventario de conservación: SHA-256 `C11C2CECFE000629F8B23DA64476C3B73FCAED5A14E6854869C27A68DD301760`.

**No hay SQL completo ni hash de respaldo verificado de trabajo en esta continuación.** Los dos SQL parciales no contienen datos ni las estructuras completas y no se importaron. No se inició otra instancia aislada ni se repitió el ensayo con semilla: sus resultados anteriores no verifican las bases actuales. La verificación de tablas, vistas, disparadores, relaciones, conteos e historial tras restaurar trabajo sigue pendiente por falta del volcado completo.

### Desbloqueo y estado del plan

Se actualizó [respaldo-dia4.md](respaldo-dia4.md) con el estado confirmado. Conserva comandos exactos para configurar localmente el perfil autorizado, obtener dos volcados completos fuera de Git con ventana sin escritores, comparar inventarios antes/después y restaurar en un datadir nuevo; incluye relaciones sin huérfanos e historial completo. El administrador puede ejecutar la captura personalmente y entregar los SQL, hashes e inventarios, sin compartir sus credenciales. Los requisitos de `SHOW VIEW`, `TRIGGER` y lectura global para `--routines` se contrastaron con el [manual oficial de MySQL 8.4](https://dev.mysql.com/doc/refman/8.4/en/mysqldump.html); la salida enmascarada de perfiles, con [mysql_config_editor](https://dev.mysql.com/doc/refman/8.4/en/mysql-config-editor.html).

- **Paso 0 no se puede cerrar:** faltan el acceso autorizado, los respaldos completos de DEMO/real y la restauración comparada de ambos. También hay que reconciliar las demás casillas pendientes del Paso 0 con su evidencia previa; no se marcaron por inferencia en esta sesión.
- **Paso 1:** los ensayos D4 aislados conservan su validez limitada; la migración D4, permisos y registro de fuentes en las bases de trabajo siguen pendientes de una sesión autorizada posterior.
- **Paso 2 no iniciado:** requiere cerrar Paso 0 y completar/verificar Paso 1 en trabajo, incluida conservación de historial y regresiones. Esta continuación no implementó el prompt ni el esquema del extractor.

## Cierre del Paso 0 — respaldo de trabajo verificado

Ejecución del 7 de diciembre de 2026, aproximadamente 08:45–08:57, zona America/Lima (UTC−05:00). Cierre documental añadido a las 09:07 tras revisar nuevamente los archivos de evidencia, sin volver a ejecutar volcados, restauraciones ni consultas al servidor. **Resultado vigente: respaldos de `preverix_demo` y `preverix_real` restaurados y verificados; Paso 0 cerrado.** Los bloqueos de las sesiones anteriores siguen registrados arriba y no se sustituyen por una afirmación de éxito retroactiva.

### Acceso autorizado y conservación del origen

El usuario preparó y autorizó expresamente la cuenta administradora `root`. El perfil local `preverix_backup_d4` autenticó como `root@localhost`, sin mostrar ni solicitar su contraseña. Se verificaron identidad, privilegios y las definiciones de las dos vistas que fallaban con PHP; no se concedieron `SHOW VIEW`, `TRIGGER` ni otros permisos adicionales a las cuentas PHP/MCP para resolver el respaldo.

Origen: MySQL **8.4.13**, `127.0.0.1:3306`, UUID `a1f6964a-f131-11f1-adf5-c018506c9fe2`, `gtid_mode=OFF`, `foreign_key_checks=1`. El inventario administrativo confirmó todos los objetos de ambas bases y sus definidores `root@localhost`. Las cuentas PHP conservaron sus permisos limitados durante esta captura; la cuenta MCP de trabajo tenía únicamente `USAGE`. `acceso-antes.json` y `acceso-despues.json` coinciden en sus grants. Estos son los permisos observados al comenzar esta continuación; no se atribuyen a las comprobaciones anteriores de las 08:30 ni al ensayo D4 aislado.

Se conservaron los archivos y cambios existentes. No se ejecutaron migraciones D4, cargas de semilla, DML ni cambios de permisos sobre las bases de trabajo. Al terminar, `app/check-db.php demo` y `real` devolvieron código 0, UTC, FKs activas y acceso cruzado denegado; real seguía con sus 20 tablas vacías. La sesión no hizo commit ni push. Esta actualización documental solo añade el cierre y el estado vigente en el plan, la bitácora y el procedimiento.

### Captura consistente y respaldos completos

Directorio absoluto, fuera de Git y confirmado como ignorado:

`C:\Users\rolu1\OneDrive\Escritorio\preverix-RochaLunaJunior\.local\backups\d4-20261207-084600\`

Una conexión administrativa dedicada mantuvo `FLUSH TABLES WITH READ LOCK` entre **08:47:25.5102123 y 08:48:59.7542087**. Dentro de esa ventana sin escrituras se obtuvieron inventarios completos antes/después y los dos volcados con MySQL 8.4.13. La captura usó el perfil autorizado y `mysqldump --single-transaction --quick --skip-lock-tables --no-tablespaces --set-gtid-purged=OFF --hex-blob --routines --events --triggers --databases BASE --result-file=RUTA_LOCAL`, conexión TCP a `127.0.0.1:3306` y UTF-8. Ambos volcados terminaron con código **0** y stderr vacío. Se incluyeron creación de bases, tablas, índices, restricciones, vistas y disparadores; el inventario administrativo confirmó **cero rutinas y cero eventos** en ambas bases.

Los archivos completos, distintos de los SQL parciales de diagnóstico anteriores, son:

- `preverix_demo.sql`, **107125 bytes**, finalizado el `2026-12-07T08:48:13.2163537-05:00`; SHA-256 `AFA75AB3D0DE8F7E2F85F3C6E4FB74AE91B3BE7FDB18E48A2F7947D2650F6C24`.
- `preverix_real.sql`, **64310 bytes**, finalizado el `2026-12-07T08:48:13.8271694-05:00`; SHA-256 `BD49E6F40ADD53DBBCD182789F70FA70C6AD077D9518520FF67251403BC67AD3`.

Las rutas absolutas y fechas UTC originales constan en `SHA256SUMS.json` y `verificacion.json`. En el cierre documental se recalculó el SHA-256 de cada SQL y coincidió con la evidencia. El procedimiento ejecutado se conserva en `captura-ejecutada.ps1`; `captura.ps1` contiene la corrección de cierre de cliente descrita abajo. No volver a ejecutar esos scripts sobre el directorio completado: conservan controles contra sobrescritura.

### Restauración aislada y comparación con trabajo

Se inicializó un datadir nuevo en `restore-verificada/data`, puerto **3321**, UUID **`6404103d-f245-11f1-b54c-c018506c9fe2`**, con MySQL **8.4.13**, enlace a loopback y `event_scheduler=OFF`. Se verificó que puerto, datadir y UUID eran distintos del origen antes de importar. Los definidores requeridos eran `root@localhost`, existente en esta instancia nueva; no fue necesario modificar los SQL ni quitar definidores.

`restauracion.ps1` redirigió cada SQL directamente a stdin del cliente con `--binary-mode`, sin conversión de codificación por PowerShell ni `--force`. Las dos importaciones terminaron con **código 0**, stdout vacío y stderr vacío. Después se ejecutó `scripts/d4-inventario.ps1 -Isolated -Port 3321`. Las secciones `databases` de `origen-antes.json`, `origen-despues.json` y `restaurado.json` son **idénticas**; esa igualdad se comprobó de nuevo al cerrar la documentación. Las diferencias de hash entre archivos JSON completos corresponden a sus fechas e identidades de servidor.

Resultados por base restaurada:

- **DEMO:** 20 tablas, una vista, 17 disparadores, 43 FKs, **cero huérfanos** y **240 filas** en las tablas. Coinciden DDL, índices, restricciones, definiciones de vistas/disparadores y los conteos y SHA-256 de todas las filas, preservando duplicados y NULL.
- **Real:** los mismos 20 objetos de tabla, una vista, 17 disparadores y 43 FKs; **cero huérfanos y cero filas**, con esquema completo idéntico al origen.
- **Historial DEMO:** 31 versiones de afirmación, 31 evaluaciones, 36 respaldos, 32 revisiones, seis filas de historial de acciones y seis versiones de expediente. La vista de historial devuelve 31 filas; hay cero punteros activos de afirmación incoherentes. Los históricos completos se compararon por contenido, sin limitar la lectura a versiones vigentes ni recalcular E/V.
- **Historial real:** todos esos conteos son cero, también en la vista; cero punteros incoherentes.

`verificacion.json`, fechado **`2026-12-07T08:52:54.9089062-05:00`**, registra el resultado satisfactorio. La instancia verificada se detuvo con `mysqladmin shutdown` a las **08:52:55**, código 0; se conservaron su datadir y logs. El log del servidor registra parada normal y la advertencia esperada de certificado autofirmado, sin errores del servidor en el intento verificado.

Estos resultados sí corresponden a la restauración de las **bases de trabajo capturadas**, a diferencia del ensayo anterior con semilla. Acreditan su estado durante la ventana del respaldo; no afirman que las bases de trabajo hayan sido migradas a D4 ni que futuros cambios estén contenidos en esos archivos.

### Comprobaciones restantes del Paso 0

Se revisaron PHP **8.2.12** y sus módulos PDO/pdo_mysql, cURL y OpenSSL; MySQL **8.4.13**, Python **3.11.9** y VS Code **1.149.0**. `intl` no está instalado; el código actual no usa NFC y deberá habilitarse si se introduce esa normalización. `code --version` devolvió versión, commit y arquitectura, aunque Crashpad emitió acceso denegado en el entorno restringido. Esto no acredita una integración MCP operativa, que corresponde a otro paso.

Para comprobar la línea base sin mezclar la semilla con trabajo, `regresion-d3.ps1` exportó HEAD **`4db3c807ec90b701901f19777feed328f1b0de8f`** a `regresion-d3/codigo` e instaló su `schema.sql` y `seed.sql` en otro datadir nuevo. Instancia: puerto **3322**, UUID **`fa152ebb-f245-11f1-ae2c-c018506c9fe2`**, MySQL 8.4.13, dos cuentas PHP de prueba distintas y limitadas a SELECT sobre su propia base. No se aplicó D4 ni se cargaron datos de trabajo.

- `tests/evaluacion.php`: **28 comprobaciones**, sin base de datos.
- `tests/directorio.php`: **26 comprobaciones**, sin escrituras.
- `tests/detalle.php`: **45 comprobaciones**, sin escrituras.

Los tres procesos terminaron con código **0** y stderr vacío. `regresion-d3.json` acredita la parada normal de la instancia a las **08:56:36**. Se retiró únicamente el `.env` temporal creado para este ensayo. Se conservaron código, datos y logs. Estos resultados corresponden a HEAD D3 con semilla original; no sustituyen las futuras regresiones del árbol D4 sobre la instalación migrada.

La revisión de secretos examinó **53 archivos de trabajo** —incluidos cambios y archivos nuevos no ignorados— y **129 blobs de 61 commits alcanzables** de las referencias locales. No encontró coincidencias con los valores locales conocidos ni con los formatos de claves privadas, Google, Groq, OpenAI y GitHub examinados. No se imprimieron valores. El alcance y sus límites constan en `revision-secretos.json`: no es garantía de ausencia de cualquier secreto posible y no elimina la incidencia anterior de salida de configuración local.

### Contingencias conservadas en la evidencia

La primera consulta administrativa confirmó identidad, grants y ambas vistas, pero su último SELECT de conteo falló con **1054** por comillas; no fue un fallo de autenticación. El inventario administrativo posterior obtuvo correctamente los objetos completos.

Al finalizar la conexión de bloqueo, `quit` en la misma línea que `UNLOCK TABLES` se interpretó como SQL y produjo **1064**, por lo que el cliente terminó con código 1. Se conservan `bloqueo.stderr.log` y `ventana-captura.json`. El desbloqueo precedió al error y la conexión cerró, liberando sus bloqueos. Los volcados y ambos inventarios ya habían terminado correctamente. Se corrigió la receta para cerrar stdin después de `UNLOCK TABLES;`, sin repetir la captura ni alterar sus archivos.

El primer intento aislado, puerto **3320**, usó por error `--batch` con `mysqladmin` y su comprobación de arranque falló antes de importar. Se conservan `restauracion-intento1.ps1` y `restore/`. La terminación del proceso monitor no había detenido al servidor hijo; se confirmó su datadir/UUID (`097473f4-f245-11f1-bd0c-c018506c9fe2`) y se detuvo correctamente mediante `mysqladmin shutdown`, código 0. No se intervino el servidor de trabajo. La restauración válida se hizo en **otro datadir y puerto 3321**, con los argumentos corregidos. `cierre-operativo.json` registra que los puertos de ensayo **3320, 3321 y 3322** quedaron sin listeners.

### Hashes de evidencia y cierre del plan

Todos los nombres siguientes son relativos al directorio absoluto de respaldo indicado arriba; no contienen contraseñas. Los SHA-256 se recalcularon al preparar este cierre:

- `verificacion.json`: `F41B1D8705A595AF720889226DAF434248E39469FA5CE3AE02017C0A89A4B66E`.
- `origen-antes.json`: `76DEA03485EE4DD2B76010F75341933608F97AB60BA8C21166AB124BFB7FDFEA`.
- `origen-despues.json`: `41513445337C191DAE9283B78D75D2EF4111BB6CC55A005B6757D11E5161C928`.
- `restaurado.json`: `D0362BBFF961C322A13B4FC5AF2C38066A4E4EACC3771A8A5DDA434D4B55A24B`.
- `acceso-antes.json`: `0962768AB763F02FAF66A64D9CFC8CA7DC8C7955F0BCE7A13604A6C0943EB6DB`.
- `acceso-despues.json`: `E718D942A91705F1197E933488783A7153097F22B8BFCE3873F60DEF1B570D9F`.
- `parada-aislada-verificada.json`: `EAF3CCBD6922306A8870B15A924B1BDAA716984355E75452906BAA9ED2B32365`.
- `regresion-d3.json`: `AED4801E4946438FC01438BBC67224448C3C78EC48BB8033BF969034904FB7EF`.
- `revision-secretos.json`: `C4B5827659B91347074114164C723E23A560C5435EF8496565702A240032E23A`.
- `entorno-paso0.json`: `3B1CCDC879808EC6A87AB0356001585274B30E4C6457BAEFCC44C1CC1963C8EE`.
- `cierre-operativo.json`: `E4BCE293CEC3441CE85537707ADCEDA342B445EDEFC54D21FA01B6984A7F4560`.

**Paso 0 cerrado:** acceso autorizado verificado, ambos respaldos completos restaurados y comparados, relaciones e historial conservados, línea base D3 ensayada, entorno y revisión de secretos documentados. El plan muestra ahora estas comprobaciones como cumplidas y mantiene los registros anteriores como antecedentes.

**Para comenzar Paso 2 falta completar el Paso 1 en las bases de trabajo**, mediante una sesión de migración autorizada y con comprobación de conservación de historial, permisos, fuentes y regresiones. Los ensayos D4 anteriores siguen siendo aislados; el respaldo verificado no acredita una migración de trabajo. No se implementó Paso 2 ni se hizo commit o push.

## Desarrollo del PMV D4 — 7 de diciembre de 2026

El usuario priorizó el PMV y separó la auditoría extensa. Se implementaron los componentes de uso: `app/extraer.php`, `extraer-data.php`, `verificador.php`, `llm.php`, esquema JSON compartido, biblioteca versionada mediante entrada del equipo y servidor MCP stdio. El agente no redactó `extractor_v1.md`; se añadió `prompts/README.md` como guía y la pantalla permite guardar el cuerpo que escriba el equipo.

P5 reutiliza sesión/CSRF y conexiones existentes. Incluye registro de fuentes, carga exacta de A/B/C, vista previa de JSON sin API ni persistencia, extracción con Groq como proveedor principal y Gemini de respaldo, presupuesto compartido de 20 intentos, un reintento de esquema y uso directo de Gemini si Groq no está configurado. Persiste propuestas y descartes; requiere aceptación humana para crear entidades, versión, respaldo, evaluación y revisión. El texto original se conserva como metadato interno de operación para recalcular la inferencia al aprobar. Los vínculos piden al operador extremos literales; la experiencia no crea cargo. Las sugerencias de títulos se vinculan a un sujeto documentado y requieren bases/razonamiento.

Se integró el enlace P5 al menú. Directorio muestra el contexto aprobado de organización/unidades y detalle muestra idioma/traducción de versiones de persona, sin exigirle un cargo. Se mantuvieron los cambios anteriores del usuario.

### Activación local autorizada

La revisión automática rechazó inicialmente crear la cuenta MCP/modificar vistas y `.env` por requerir autorización específica. Se preparó `scripts/d4-activar-mcp.php` y el usuario autorizó expresamente «Sí, activar MCP en DEMO». Luego se ejecutó: vistas de `dia4_002_mcp.sql`, cuenta `preverix_mcp_pmv` con SELECT solo sobre las tres vistas DEMO y contraseña aleatoria guardada únicamente en `.env`. No se alteraron filas de evidencias ni la cuenta real. Dependencias instaladas en `mcp/.venv`: MCP 1.30.0, PyMySQL 1.2.4 y python-dotenv 1.2.4; configuración de VS Code sin secretos en `.vscode/mcp.json`.

La prueba funcional detectó que PHP no tenía INSERT sobre `operacion_ia`. El usuario autorizó «Sí, habilitar guardado D4 en DEMO» y se aplicó `database/dia4-permisos-pmv.sql`: permisos específicos a la cuenta PHP DEMO existente, sin DDL/DELETE ni acceso a real. Se eliminó del código un bloqueo innecesario sobre revisiones inmutables, en vez de conceder permisos de actualización al historial.

Las fuentes A/B/C no estaban presentes en trabajo: `scripts/d4-fuentes.php` registró las tres en DEMO, IDs 7/8/9, con sus clases y fechas exactas. Real no recibió fuentes ni datos de prueba. El esquema D4 ya existía en trabajo al comenzar esta implementación; no se volvió a ejecutar `dia4_001.sql`.

### Comprobación mínima de funcionamiento

- PHP lint de los módulos afectados y sintaxis Python correctos.
- Verificador: 11 comprobaciones offline correctas.
- Ciclo ingesta → propuesta → aprobación humana → versión activa y repetición con VR-7: correcto con JSON fabricado; todas las filas del ensayo se revirtieron y no se llamó a IA.
- P5 autenticada cargó fuentes, ejemplo A y biblioteca de prompts. Directorio siguió consultando 10 cargos, 8 personas y 3 evidencias de contexto.
- MCP: inicialización stdio, dos herramientas publicadas y validación de filtro correcto; consulta directa devolvió 10 cargos y 3 afirmaciones para el primer código consultado.
- Servidor PHP iniciado en loopback `127.0.0.1:8000`; página de acceso HTTP 200. P5 disponible en `/extraer.php?entorno=demo` tras iniciar sesión.

Pendientes externos de extracción real: el equipo debe guardar su prompt y completar `GEMINI_API_KEY`/`GEMINI_MODEL` en el `.env` local. No se consumió cuota de proveedores. E1–E5 académicas y video no se declaran aprobados; su estado está en `docs/pruebas-dia4.md`. No hubo commit, push ni publicación.

Referencias de integración consultadas: [Gemini structured outputs](https://ai.google.dev/gemini-api/docs/structured-output), [Groq structured outputs](https://console.groq.com/docs/structured-outputs), [SDK MCP Python](https://github.com/modelcontextprotocol/python-sdk) y [configuración MCP en VS Code](https://code.visualstudio.com/docs/copilot/customization/mcp-servers).

## Corrección del tamaño del prompt — 7 de diciembre de 2026

Ante el mensaje «El prompt y el texto juntos superan 8000 caracteres», se comprobó el archivo completo mediante `preverix_llm_prompt()` y `mb_strlen(..., 'UTF-8')`: v1 ocupa 12 290 caracteres. El prompt redactado con asistencia de Codex no había sido comprobado contra el presupuesto de entrada; supera el límite por sí solo. El control de `preverix_d4_extract()` se ejecuta antes de reservar un intento o llamar al proveedor.

Se creó `prompts/extractor_v2.md`, conservando v1. La v2 compacta reglas y ejemplos, mantiene los nueve campos y las restricciones D4 y ocupa 5490 caracteres; deja 2510 para la fuente. No se cambió el límite ni se recortaron los fixtures. Se actualizó la guía de la biblioteca con la selección de v2 y el presupuesto disponible.

Verificación offline con el cargador real: prompt v2 más A = 5867, más B = 5740 y más C = 5806 caracteres, todos bajo 8000. El ejemplo JSON de v2 pasó VR-1 y VR-2. Las 11 comprobaciones existentes de `tests/verificador.php` pasaron. Se comprobó que v2 es la última versión en el mismo orden natural que usa P5 para la selección inicial; no se verificó visualmente el formulario.

No se llamó a Gemini/Groq ni se modificaron evidencias. Falta comprobar la calidad de extracción con llamadas reales para A/B/C y la repetición E4; estas verificaciones de tamaño y esquema no acreditan esos resultados.

## Diagnóstico de rechazos HTTP del proveedor — 7 de diciembre de 2026

Se implementó la solución 1 solicitada por el usuario en `app/llm.php`. `PreverixLlmException` conserva HTTP, código, estado y mensaje saneados; para Groq admite `error.type` cuando no hay `error.status`. `preverix_llm_http_error()` construye el mensaje a partir de esos campos y no conserva el cuerpo HTTP ni `error.details`. El criterio existente de contingencia por HTTP 429 y cuota diaria de Gemini se mantiene.

`preverix_llm_redact()` enmascara secretos configurados, variantes escapadas, formatos conocidos de claves, Bearer, correo, teléfono y URL. Omite cargas etiquetadas y valores libres entre comillas, conservando rutas técnicas del esquema. Si detecta el prompt o la fuente reflejados, incluso fragmentos normalizados, omite el detalle completo y conserva los identificadores utilizables. El enmascaramiento es conservador: puede omitir información técnica coincidente con el contexto. No se presenta como detector universal de información sensible desconocida.

El mensaje final ocupa como máximo 500 caracteres UTF-8 y el detalle, 300; los recortes quedan indicados. P5 ya escapa y muestra `getMessage()`, y el orquestador ya lo guarda en `intento_ia.motivo`; ambos reciben ahora el diagnóstico saneado sin cambiar tablas, permisos, esquema de extracción ni solicitudes al proveedor.

Verificación: sintaxis PHP correcta; `tests/llm.php`, 36 comprobaciones con errores fabricados, sin `.env`, API ni base; `tests/verificador.php`, 11 comprobaciones correctas. No se reprodujo el error con Gemini real ni se consumió cuota. Los errores anteriores cuyo cuerpo no se conservó no pueden reconstruirse con este cambio; el diagnóstico se obtiene en un nuevo envío autorizado.

## Contingencia Groq ante HTTP 503 de Gemini — 7 de diciembre de 2026

Por solicitud del usuario, se amplió la condición de respaldo: además del agotamiento diario confirmado de Gemini, una respuesta HTTP 503 de Gemini habilita un único intento con Groq. Se conserva el manejo anterior de 429 (solo activa respaldo si el diagnóstico confirma cuota diaria); un 429 de frecuencia, un HTTP 503 de Groq, errores de credenciales, fallos de transporte y errores de validación no abren otro respaldo.

La extracción C4 reutiliza el recorrido existente: el intento Gemini fallido queda en auditoría con su motivo y consume su cupo; el intento Groq se registra por separado y también consume presupuesto compartido. Groq pasa por la misma validación PHP/VR-1, sin cambiar el límite de dos envíos por operación ni el límite de 20 por expediente. El aviso visible ahora dice «Gemini no disponible; se utilizó Groq de respaldo», válido tanto para cuota agotada como para HTTP 503. Se actualizaron los criterios de producto, diseño, plan y arquitectura para reflejar la nueva política.

Se renombró el indicador de excepción de `quotaExhausted` a `fallbackEligible`, ya que ahora representa tanto cuota confirmada como indisponibilidad 503. Se añadieron fixtures para HTTP 503 de Gemini y Groq. Verificación en ese cambio: sintaxis PHP correcta en `app/llm.php`, `app/extraer-data.php`, `app/extraer.php` y `tests/llm.php`; `tests/llm.php` pasó 38 comprobaciones y `tests/verificador.php` pasó 11. `git diff --check` no detectó errores de whitespace. No se hicieron llamadas reales a Gemini o Groq ni escrituras en base de datos.

## Groq principal y Gemini secundario — 7 de diciembre de 2026

Por decisión del usuario, se invirtió el orden de proveedores en la extracción C4: Groq se intenta primero; Gemini se usa como respaldo ante HTTP 503 o cuota de Groq confirmada, con un único intento de respaldo si queda espacio en el límite de dos envíos por operación. Si Groq no tiene configuración completa y Gemini sí, se usa Gemini directamente. Errores de credenciales, validación, transporte y 429 sin causa de cuota confirmada no provocan conmutación; Gemini no inicia un segundo respaldo.

La selección del proveedor queda registrada por intento, cada envío consume el presupuesto común y ambas respuestas siguen el mismo contrato/esquema y verificación PHP. La interfaz comunica el orden, permite extraer con Groq o Gemini según configuración y señala cuando Gemini fue usado como respaldo. Se centralizó el orden de proveedores en `preverix_llm_provider_order()` para compartirlo entre orquestador e interfaz. Se actualizaron README, D0, ADR, steering y requisitos/diseño/tareas; C5/C6 quedan documentados según la política, pero la implementación de este cambio en código cubre la extracción C4.

Verificación inicial: sintaxis PHP correcta en `app/llm.php`, `app/extraer-data.php`, `app/extraer.php` y `tests/llm.php`; `tests/llm.php` pasó 42 comprobaciones y `tests/verificador.php` pasó 11. `git diff --check` no detectó errores de whitespace. No se hicieron llamadas reales a Groq o Gemini ni escrituras en base de datos.

Corrección posterior: el `.env` del proyecto sí tenía GROQ_API_KEY y GROQ_MODEL, pero el identificador de modelo de Groq incluye un segmento `namespace/model` y la validación inicial rechazaba `/`. Se permitió un único separador entre segmentos válidos para Groq, manteniendo la validación más estricta para Gemini y rechazando segmentos vacíos o `..`. Se agregaron dos casos de regresión; verificación final: 44 comprobaciones de `tests/llm.php` y 11 de `tests/verificador.php`, lint PHP correcto y `git diff --check` sin errores. Sin llamadas reales a proveedores ni escrituras a la base.

## Proyección ligera de esquema JSON para el respaldo Gemini — 7 de diciembre de 2026

Al revisar los intentos reales registrados en `intento_ia`, se verificó que el intento previo hacia Gemini (`77dfa0c9-cdd5-4976-a5d9-4be095272915`, con `gemini-3.5-flash`) había sido rechazado con `HTTP 400 INVALID_ARGUMENT: The specified schema produces a constraint that has too many states for serving` debido a la combinación de `maxItems: 50` con restricciones `minLength`/`maxLength` (`4000`/`8000`) anidadas dentro de `responseJsonSchema`.

Se incorporó `preverix_llm_gemini_schema()` en `app/llm.php` para proyectar exclusivamente en el payload de Gemini la estructura estricta del contrato (`type`, `required`, `enum`, `additionalProperties: false`, `properties` e `items`), omitiendo `maxItems`, `minLength` y `maxLength`. El archivo `app/extractor-schema.json` permanece intacto: tanto Groq (`response_format.json_schema` con `strict: true`) como la validación soberana de PHP (`preverix_vr1_esquema()` en `app/verificador.php`) aplican íntegramente todas las cotas de cardinalidad y longitud antes de aceptar cualquier lote. Asimismo, se actualizó `GEMINI_MODEL` a `gemini-2.5-flash` en la configuración local `.env` y como valor de referencia en `.env.example`.

Verificación: `php -l` sin errores en `app/llm.php` y `tests/llm.php`; `tests/llm.php` ampliado a **48 comprobaciones** aprobadas (0 llamadas API, 0 escrituras); `tests/verificador.php` (**11/11**) y `tests/pmv-d4.php` (ciclo reversible) aprobados.

## Nueva versión `prompts/extractor_v3.md` y visibilidad de límites en P5 — 7 de diciembre de 2026

En la Ingesta #5 de `preverix_demo` (Texto B con `extractor_v2.md`), el modelo agrupó las tres experiencias de Carla en una sola propuesta en lugar de separarlas en tres afirmaciones atómicas, y en la pantalla P5 podía dispararse el bloqueo preventivo `El prompt y el texto juntos superan 8000 caracteres. Reduzca el contexto sin cortar hechos.` cuando quedaba seleccionada una versión pesada (`extractor_v1.md`, 12 290 caracteres) o textos extensos cercanos al presupuesto.

Se creó `prompts/extractor_v3.md` conservando sin alterar `extractor_v1.md` y `extractor_v2.md`. La v3 incluye el encabezado YAML estándar del proyecto, refuerza explícitamente la separación atómica obligatoria de enumeraciones en `funcion` y `experiencia` («en X, Y y Z» → tres propuestas independientes, cada una con el fragmento literal continuo), e incorpora un ejemplo JSON completo de 3 experiencias separadas + título en inglés con traducción + instrucción incrustada aislada, usando nombres ficticios ajenos a los fixtures A/B/C (`DEMO Elena Salas` / `DEMO Juan Falso`).

Tamaños medidos con `preverix_llm_prompt()` y `mb_strlen(..., 'UTF-8')` (que también se unificó explícitamente en `app/extraer-data.php`):
- `extractor_v3.md`: **5 098 caracteres** totales (392 caracteres menos que v2), dejando **2 902 caracteres** disponibles para `texto_fuente` bajo el tope estricto de 8 000 caracteres.
- Suma con fixtures oficiales: `v3 + Texto A` = **5 475**; `v3 + Texto B` = **5 348**; `v3 + Texto C` = **5 414** caracteres.
- El ejemplo JSON incluido en `extractor_v3.md` se verificó contra `preverix_verificar()`: 4 propuestas aceptadas (1 título E2/V2 + 3 experiencias separadas E2/V2), 0 descartadas y 1 instrucción detectada.
- En `app/extraer.php`, el selector de prompt muestra ahora la longitud exacta y el margen restante de cada archivo (marcando explícitamente cuando una versión como `extractor_v1.md` supera 8 000 caracteres) y selecciona `extractor_v3.md` por defecto al abrir P5.

## Estabilización de salida estructurada en Groq (`openai/gpt-oss-120b`) y diagnóstico limpio — 7 de diciembre de 2026

Al auditar los intentos `acd8be7d-cdf9-426e-b2a1-b71fd9b2b617` y `a5c22d7c-11ab-44ef-bee4-647a1636efb3` (17:40 UTC; presupuesto en **10 / 20** envíos), se identificó que Groq (`openai/gpt-oss-20b`) rechazó las solicitudes con `HTTP 400 json_validate_failed` (`Failed to validate JSON. Please adjust your prompt. See 'failed_generation' for more details.`) porque seguía recibiendo en `response_format.json_schema.schema` con `strict: true` las cotas `maxItems`/`minLength`/`maxLength` sin fijar `temperature`, `max_completion_tokens` ni `reasoning_effort`, además de que `preverix_llm_redact()` sustituía el identificador técnico `'failed_generation'` por `[VALOR OMITIDO]`.

Se aplicaron las tres mejoras seleccionadas:
1. **Esquema de transporte unificado y parámetros deterministas en Groq (`app/llm.php`):** `preverix_llm_wire_schema()` proyecta el esquema estructural estricto (`type`, `required`, `enum`, `additionalProperties: false`, `properties`, `items`, sin `maxItems`/`minLength`/`maxLength`) tanto para Groq como para Gemini, mientras `app/extractor-schema.json` y `preverix_vr1_esquema()` conservan todas las cotas estrictas en PHP. `preverix_llm_groq_payload()` fija `temperature: 0`, `max_completion_tokens: 4096` y `reasoning_effort: 'low'` en modelos `openai/gpt-oss-*`.
2. **Actualización de modelo principal a `openai/gpt-oss-120b`:** verificado como disponible en `/openai/v1/models` de la cuenta Groq (`ctx=131072`, soporte oficial de `strict: true`), se configuró `GROQ_MODEL=openai/gpt-oss-120b` en `.env` local y en `.env.example`.
3. **Diagnóstico técnico limpio (`app/llm.php`):** se incorporaron `failed_generation`, `response_format`, `json_schema`, `reasoning_effort`, `max_completion_tokens` y `temperature` a la lista blanca de identificadores técnicos en `preverix_llm_redact()`, conservando la omisión total del contenido de `error.failed_generation`.

Verificación: `php -l` correcto; `tests/llm.php` ampliado a **51 comprobaciones** aprobadas (0 llamadas API, 0 escrituras); `tests/verificador.php` (**11/11**) y `tests/pmv-d4.php` aprobados.

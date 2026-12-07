param(
    [Parameter(Mandatory = $true)][string]$OutputFile,
    [string]$LoginPath = 'preverix_backup_d4',
    [int]$Port = 3306,
    [switch]$Isolated
)
$ErrorActionPreference = 'Stop'
$mysql = 'C:/Program Files/MySQL/MySQL Server 8.4/bin/mysql.exe'
if ($Isolated -and $Port -eq 3306) { throw 'La copia aislada no puede usar el puerto de trabajo.' }
if (Test-Path -LiteralPath $OutputFile) { throw 'El inventario de salida ya existe; elija otro nombre.' }
$connection = if ($Isolated) {
    @('--no-defaults', '--no-login-paths', '--user=root')
} else {
    @('--no-defaults', "--login-path=$LoginPath")
}
$connection += @('--protocol=TCP', '--host=127.0.0.1', "--port=$Port", '--connect-timeout=5', '--default-character-set=utf8mb4', '--batch', '--skip-column-names', "--init-command=SET SESSION time_zone = '+00:00'")
function Read-Sql([string]$Sql, [string]$Database = '') {
    $arguments = $connection
    if ($Database) { $arguments += "--database=$Database" }
    # Todos los SQL de este script son SELECT/SHOW o configuración de sesión.
    $result = @(& $mysql @arguments "--execute=$Sql")
    if ($LASTEXITCODE -ne 0) { throw 'Consulta de inventario fallida; no se aprueba el respaldo.' }
    return $result
}
function Quote-Name([string]$Name) { return ('`' + $Name.Replace('`', '``') + '`') }
function Literal([string]$Value) { return ("'" + $Value.Replace("'", "''") + "'") }
function Get-TextHash([string[]]$Lines) {
    $sha = [System.Security.Cryptography.SHA256]::Create()
    try {
        return ([BitConverter]::ToString($sha.ComputeHash([Text.Encoding]::UTF8.GetBytes(($Lines -join "`n"))))).Replace('-', '').ToLowerInvariant()
    } finally { $sha.Dispose() }
}
$grants = @(Read-Sql 'SHOW GRANTS')
$globalGrants = (@($grants | Where-Object { $_ -match ' ON \*\.\* TO ' }) -join "`n")
foreach ($required in @('SELECT', 'SHOW VIEW', 'TRIGGER', 'EVENT')) {
    if ($globalGrants -notmatch 'ALL PRIVILEGES' -and $globalGrants -notmatch "\b$required\b") {
        throw 'Este inventario exige privilegios globales de lectura de metadatos completos (SELECT, SHOW VIEW, TRIGGER, EVENT). Use el perfil administrativo; un inventario parcial no acredita ausencia de objetos.'
    }
}
$identity = @(Read-Sql 'SELECT @@version, @@server_uuid, @@port, @@foreign_key_checks, @@event_scheduler, CURRENT_USER(), CURRENT_ROLE()')
if ($Isolated) {
    $dataDirectory = [IO.Path]::GetFullPath([string](@(Read-Sql 'SELECT @@datadir')[0]))
    $localRoot = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '../.local')) + [IO.Path]::DirectorySeparatorChar
    if (-not $dataDirectory.StartsWith($localRoot, [StringComparison]::OrdinalIgnoreCase)) { throw 'El datadir aislado no pertenece a .local.' }
}
$databases = [ordered]@{}
foreach ($db in @('preverix_demo', 'preverix_real')) {
    $lit = Literal $db
    $objects = [ordered]@{}
    $fks = @()
    foreach ($line in @(Read-Sql "SELECT TABLE_NAME, TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=$lit ORDER BY TABLE_NAME")) {
        $parts = $line -split "`t"
        $name = $parts[0]
        $kind = $parts[1]
        $quoted = Quote-Name $name
        $definition = @(Read-Sql "SHOW CREATE TABLE $quoted" $db)
        $columns = @(Read-Sql "SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=$lit AND TABLE_NAME=$(Literal $name) ORDER BY ORDINAL_POSITION")
        if ($columns.Count -eq 0) { throw 'Objeto sin columnas visibles.' }
        $values = @($columns | ForEach-Object { "IFNULL(CONCAT('V',HEX($(Quote-Name $_))),'N')" })
        # SHA por fila; ordenar también conserva la multiplicidad de duplicados.
        # HEX y el marcador N distinguen NULL, vacío y bytes de cualquier columna.
        $rowHashes = @(Read-Sql "SELECT SHA2(CONCAT_WS(':',$($values -join ',')),256) FROM $quoted ORDER BY 1" $db)
        $objects[$name] = [ordered]@{ type = $kind; definition = $definition; rows = $rowHashes.Count; rows_sha256 = Get-TextHash $rowHashes }
    }
    if ($objects.Count -eq 0) { throw 'Base vacía de objetos o no visible; no se aprueba.' }
    $triggers = @(Read-Sql "SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=$lit ORDER BY TRIGGER_NAME")
    $triggerDefinitions = [ordered]@{}
    foreach ($name in $triggers) {
        $fields = (@(Read-Sql "SHOW CREATE TRIGGER $(Quote-Name $name)" $db)[0]) -split "`t"
        # Created es una fecha de creación de la copia; comparar definición y contexto.
        if ($fields.Count -lt 7) { throw 'Formato SHOW CREATE TRIGGER inesperado.' }
        $triggerDefinitions[$name] = @($fields[0..5])
    }
    $routines = [ordered]@{}
    foreach ($line in @(Read-Sql "SELECT ROUTINE_NAME, ROUTINE_TYPE FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA=$lit ORDER BY ROUTINE_NAME, ROUTINE_TYPE")) {
        $parts = $line -split "`t"
        $routines[$line] = @(Read-Sql "SHOW CREATE $($parts[1]) $(Quote-Name $parts[0])" $db)
    }
    $events = [ordered]@{}
    foreach ($name in @(Read-Sql "SELECT EVENT_NAME FROM information_schema.EVENTS WHERE EVENT_SCHEMA=$lit ORDER BY EVENT_NAME")) {
        $events[$name] = @(Read-Sql "SHOW CREATE EVENT $(Quote-Name $name)" $db)
    }
    $constraints = @(Read-Sql "SELECT TABLE_NAME, CONSTRAINT_NAME, CONSTRAINT_TYPE FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=$lit ORDER BY TABLE_NAME, CONSTRAINT_NAME")
    $fkRows = @(Read-Sql "SELECT TABLE_NAME, CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_SCHEMA, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE CONSTRAINT_SCHEMA=$lit AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY TABLE_NAME, CONSTRAINT_NAME, ORDINAL_POSITION")
    $groups = [ordered]@{}
    foreach ($line in $fkRows) {
        $fields = $line -split "`t"
        $key = $fields[0] + '/' + $fields[1]
        if (-not $groups.Contains($key)) { $groups[$key] = @() }
        $groups[$key] += ,$fields
    }
    foreach ($key in $groups.Keys) {
        $cols = $groups[$key]
        $first = $cols[0]
        if ($first[3] -notin @('preverix_demo', 'preverix_real')) { throw 'FK fuera de las bases respaldadas: requiere ampliar el alcance con el administrador.' }
        $nonnull = @($cols | ForEach-Object { 'c.' + (Quote-Name $_[2]) + ' IS NOT NULL' }) -join ' AND '
        $join = @($cols | ForEach-Object { 'p.' + (Quote-Name $_[5]) + '=c.' + (Quote-Name $_[2]) }) -join ' AND '
        $count = @(Read-Sql "SELECT COUNT(*) FROM $(Quote-Name $first[0]) c WHERE $nonnull AND NOT EXISTS (SELECT 1 FROM $(Quote-Name $first[3]).$(Quote-Name $first[4]) p WHERE $join)" $db)
        $fks += [ordered]@{ constraint = $key; orphans = [long]$count[0] }
        if ([long]$count[0] -ne 0) { throw "Relación con huérfanos: $key" }
    }
    # Las tablas históricas y la vista se verifican fila a fila arriba, sin limitar
    # a versiones activas. Esto comprueba además los enlaces activos a su identidad.
    $history = @(Read-Sql 'SELECT (SELECT COUNT(*) FROM afirmacion_version), (SELECT COUNT(*) FROM evaluacion), (SELECT COUNT(*) FROM afirmacion_fuente), (SELECT COUNT(*) FROM revision), (SELECT COUNT(*) FROM accion_historial), (SELECT COUNT(*) FROM expediente_version), (SELECT COUNT(*) FROM v_afirmacion_version_historial), (SELECT COUNT(*) FROM afirmacion a LEFT JOIN afirmacion_version v ON v.id=a.version_activa_id AND v.afirmacion_id=a.id WHERE a.version_activa_id IS NOT NULL AND v.id IS NULL)' $db)
    if ((($history[0] -split "`t")[-1]) -ne '0') { throw 'Puntero activo incoherente.' }
    $databases[$db] = [ordered]@{ objects = $objects; triggers = $triggerDefinitions; routines = $routines; events = $events; constraints = $constraints; foreign_keys = $fkRows; integrity = $fks; history = $history }
}
$report = [ordered]@{ generated_at = [DateTimeOffset]::Now.ToString('o'); identity = $identity; databases = $databases }
$absolute = [IO.Path]::GetFullPath($OutputFile)
$root = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '../.local')) + [IO.Path]::DirectorySeparatorChar
if (-not $absolute.StartsWith($root, [StringComparison]::OrdinalIgnoreCase)) { throw 'El inventario debe guardarse dentro de .local, fuera de Git.' }
[IO.File]::WriteAllText($absolute, ($report | ConvertTo-Json -Depth 30), [Text.UTF8Encoding]::new($false))
Write-Output "Inventario completo guardado: $absolute"

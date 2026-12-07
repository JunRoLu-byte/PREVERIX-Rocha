<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/afirmacion-data.php';

// Explicit opt-in; never uses the application's .env or a production connection.
$port = getenv('PREVERIX_P4_TEST_PORT');
if (!$port || !ctype_digit($port) || (int) $port === preverix_database_config('demo')['port']) {
    exit("Defina PREVERIX_P4_TEST_PORT con el puerto de una instancia MySQL desechable, distinta de la aplicación. Importe schema.sql y seed.sql antes.\n");
}
$dsn = "mysql:host=127.0.0.1;port=$port;dbname=preverix_demo;charset=utf8mb4";
$options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
$pdo = new PDO($dsn, getenv('PREVERIX_P4_TEST_USER') ?: 'root', getenv('PREVERIX_P4_TEST_PASSWORD') ?: '', $options);
if (str_contains(strtolower((string) $pdo->query('SELECT VERSION()')->fetchColumn()), 'mariadb')
    || (int) $pdo->query('SELECT @@foreign_key_checks')->fetchColumn() !== 1) { throw new RuntimeException('MySQL y FK activas son obligatorios.'); }
$checks = 0;
function claimcheck(bool $ok, string $label): void {
    global $checks;
    if (!$ok) { throw new RuntimeException('FALLÓ: ' . $label); }
    $checks++; echo "Pasó: $label\n";
}
function claimreject(callable $operation, string $class = InvalidArgumentException::class): bool {
    try { $operation(); } catch (Throwable $e) { return $e instanceof $class; }
    return false;
}
function claimsnapshot(PDO $pdo): string {
    $rows = [];
    foreach (['afirmacion', 'afirmacion_version', 'afirmacion_fuente', 'evaluacion', 'revision', 'afirmacion_celda'] as $table) {
        $rows[$table] = $pdo->query('SELECT * FROM ' . $table . ' ORDER BY 1, 2')->fetchAll();
    }
    return hash('sha256', serialize($rows));
}
$input = ['expediente_id' => '1', 'afirmacion_id' => '', 'version_esperada' => '',
    'operacion_id' => preverix_case_new_operation(), 'sujeto' => 'cargo:4', 'atributo' => 'alcance_prueba_p4',
    'naturaleza' => 'afirmacion', 'valor' => 'DEMO: alcance manual', 'fragmento' => 'DEMO: el catálogo describe el alcance vigente al 2026-11-05.',
    'autor' => 'Operador DEMO de pruebas', 'motivo' => 'Prueba aislada P4', 'fuente_principal_id' => '4', 'adicionales' => ['5'],
    'clases' => ['4' => 'oficial', '5' => 'externa'], 'actualidad' => '1', 'fecha_efectiva_atributo' => '', 'fecha_fin_atributo' => ''];
$before = claimsnapshot($pdo);
foreach ([['fuente_principal_id' => ''], ['sujeto' => ''], ['sujeto' => ['cargo:4', 'persona:1']], ['cargo_id' => '4'],
    ['autor' => ''], ['motivo' => ''], ['operacion_id' => []], ['bases' => []], ['fecha_efectiva_atributo' => []],
    ['naturaleza' => 'falso'], ['valor' => 'Persona +51 999 999 999'], ['fragmento' => 'test@example.invalid'],
    ['sujeto' => 'cargo:18446744073709551616'], ['version_esperada' => preverix_case_new_operation()]] as $change) {
    claimcheck(claimreject(fn() => preverix_claim_save($pdo, 'demo', array_replace($input, $change), 'Prueba DEMO')), 'Validación PHP: ' . key($change));
}
foreach ([['expediente_id' => '2'], ['fuente_principal_id' => '1', 'clases' => ['1' => 'oficial', '5' => 'externa']],
    ['naturaleza' => 'hipotesis'], ['fecha_efectiva_atributo' => '2099-01-01'], ['clases' => ['4' => 'testimonio', '5' => 'externa']]] as $change) {
    claimcheck(claimreject(fn() => preverix_claim_save($pdo, 'demo', array_replace($input, $change), 'Prueba DEMO')), 'Referencias/evidencia: ' . key($change));
}
claimcheck(claimreject(fn() => preverix_claim_save($pdo, 'demo', array_replace($input, ['fuente_principal_id' => '999999', 'clases' => ['999999' => 'externa', '5' => 'externa']]), 'Prueba DEMO'), OutOfBoundsException::class), 'Fuente inexistente');
claimcheck(claimsnapshot($pdo) === $before, 'Rechazos PHP: cero escrituras');

$pdo->beginTransaction();
try {
    $pdo->exec("INSERT INTO afirmacion (expediente_id, cargo_id, atributo, naturaleza, codigo_demo) VALUES (1,4,'prueba_sql','afirmacion','DEMO-TEST-SIN-FUENTE')");
    $id = $pdo->lastInsertId();
    $query = $pdo->prepare('INSERT INTO afirmacion_version (id, afirmacion_id, numero_version, valor, fuente_principal_id, fragmento, autor, motivo, codigo_demo) VALUES (?, ?, 1, ?, NULL, ?, ?, ?, ?)');
    $query->execute([preverix_case_new_operation(), $id, 'DEMO', 'DEMO', 'Prueba', 'V1 SQL', 'DEMO-TEST-SIN-FUENTE-V']);
    throw new RuntimeException('MySQL aceptó NULL');
} catch (PDOException $e) {
    echo 'Evidencia SQL V1: SQLSTATE=' . $e->getCode() . '; MySQL=' . ($e->errorInfo[1] ?? '') . '; ' . ($e->errorInfo[2] ?? '') . "\n";
    claimcheck(in_array((int) ($e->errorInfo[1] ?? 0), [1048, 1644], true), 'MySQL rechaza fuente NULL con restricciones activas');
} finally { $pdo->rollBack(); }
claimcheck(claimsnapshot($pdo) === $before, 'V1 SQL: rollback y directorio intacto');

class P4FaultPDO extends PDO {
    public string $stage = '';
    public function prepare(string $query, array $options = []): PDOStatement|false {
        if ($this->stage !== '' && str_starts_with($query, $this->stage)) { throw new RuntimeException('Fallo inducido de prueba'); }
        return parent::prepare($query, $options);
    }
    public function commit(): bool {
        if ($this->stage === 'COMMIT') { throw new RuntimeException('Fallo antes de confirmar'); }
        return parent::commit();
    }
}
$fault = new P4FaultPDO($dsn, getenv('PREVERIX_P4_TEST_USER') ?: 'root', getenv('PREVERIX_P4_TEST_PASSWORD') ?: '', $options);
foreach (['INSERT INTO afirmacion (', 'INSERT INTO afirmacion_version', 'INSERT INTO afirmacion_fuente', 'INSERT INTO evaluacion', 'INSERT INTO revision', 'INSERT INTO afirmacion_celda', 'UPDATE afirmacion SET', 'COMMIT'] as $stage) {
    $fault->stage = $stage;
    claimcheck(claimreject(fn() => preverix_claim_save($fault, 'demo', array_replace($input, ['operacion_id' => preverix_case_new_operation()]), 'Prueba DEMO'), RuntimeException::class)
        && claimsnapshot($pdo) === $before, 'Rollback total: ' . $stage);
}
claimcheck(claimreject(fn() => preverix_claim_save($pdo, 'demo', $input, str_repeat('X', 151)), PDOException::class) && claimsnapshot($pdo) === $before,
    'Fallo SQL en revisión después de evaluación: rollback total');
$saved = preverix_claim_save($pdo, 'demo', $input, 'Prueba DEMO');
claimcheck($saved['numero'] === 1 && !$saved['repetida'], 'Alta v1 completa');
$snapshot = claimsnapshot($pdo);
claimcheck(preverix_claim_save($pdo, 'demo', $input, 'Prueba DEMO')['repetida'] && claimsnapshot($pdo) === $snapshot, 'Reenvío alta idempotente');
$case = preverix_directory_context($pdo, 'demo', '1');
$data = preverix_detail_load($pdo, $case, preverix_detail_request(['tipo' => 'cargo', 'id' => '4']));
$old = $data['groups']['alcance_prueba_p4'][$saved['id']][0];
claimcheck(count($old['sources']) === 2 && $old['reviews'][0]['decision'] === 'aprobado' && $old['evaluations'][0]['estado_e'] === 'E1', 'Alta: principal, adicional, E1 y revisión aprobada');
claimcheck((int) $pdo->query('SELECT COUNT(*) FROM afirmacion_celda WHERE afirmacion_id = ' . (int) $saved['id'])->fetchColumn() === 1, 'Asociación automática de celda');
$correction = array_replace($input, ['afirmacion_id' => (string) $saved['id'], 'version_esperada' => $saved['version'],
    'operacion_id' => preverix_case_new_operation(), 'valor' => 'DEMO: alcance corregido', 'motivo' => 'Corrección DEMO v2']);
$v2 = preverix_claim_save($pdo, 'demo', $correction, 'Prueba DEMO');
$data = preverix_detail_load($pdo, $case, preverix_detail_request(['tipo' => 'cargo', 'id' => '4']));
[$active, $historical] = $data['groups']['alcance_prueba_p4'][$saved['id']];
$old['es_activa'] = 0; $old['es_historica'] = 1;
claimcheck($historical == $old, 'V4: v1 íntegra incluidos fuentes, fechas, fragmentos, E/V y revisiones');
claimcheck($active['numero_version'] === 2 && $active['es_activa'] && $active['version_anterior_id'] === $saved['version'] && $active['reviews'][0]['decision'] === 'propuesto', 'V4: v2 activa propuesta y predecesora exacta');
$snapshot = claimsnapshot($pdo);
claimcheck(claimreject(fn() => preverix_claim_save($pdo, 'demo', array_replace($correction, ['operacion_id' => preverix_case_new_operation()]), 'Prueba DEMO'), PreverixClaimConflict::class) && claimsnapshot($pdo) === $snapshot, 'Conflicto con versión esperada obsoleta: cero escrituras');
claimcheck(preverix_claim_save($pdo, 'demo', $correction, 'Prueba DEMO')['repetida'] && claimsnapshot($pdo) === $snapshot, 'Reenvío corrección idempotente aunque v1 ya no sea activa');
claimcheck(claimreject(fn() => preverix_claim_save($pdo, 'demo', array_replace($correction, ['valor' => 'Otro contenido']), 'Prueba DEMO'), PreverixClaimConflict::class) && claimsnapshot($pdo) === $snapshot, 'UUID reutilizado con datos diferentes rechazado');
claimcheck(claimreject(fn() => preverix_claim_save($pdo, 'real', $input, 'Prueba DEMO')), 'Entorno real rechazado incluso con mismo ID numérico');
// E5 bases refer to existing, same-environment version IDs.
$hypothesis = array_replace($input, ['operacion_id' => preverix_case_new_operation(), 'naturaleza' => 'hipotesis',
    'bases' => $saved['version'], 'razonamiento' => 'DEMO: hipótesis derivada del alcance documentado.']);
claimcheck(preverix_claim_save($pdo, 'demo', $hypothesis, 'Prueba DEMO')['numero'] === 1, 'E5 con bases y razonamiento registrada');
echo "$checks comprobaciones transaccionales correctas en instancia desechable.\n";

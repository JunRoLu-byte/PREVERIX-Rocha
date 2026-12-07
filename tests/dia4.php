<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/database.php';
$pdo = preverix_db_connect('demo');
if (PHP_SAPI !== 'cli') { exit(2); }
$checks = 0;
function d4check(bool $ok, string $label): void {
    global $checks;
    if (!$ok) { throw new RuntimeException('FALLÓ: ' . $label); }
    $checks++; echo "Pasó: $label\n";
}
function rejected(PDO $pdo, string $label, callable $action, array $errors = [1644,3819,1452,1062]): void {
    global $checks;
    try { $action(); } catch (PDOException $e) { if (!in_array((int)($e->errorInfo[1] ?? 0), $errors, true)) { throw $e; } $checks++; echo "Pasó: $label\n"; return; }
    throw new RuntimeException("No se rechazó: $label");
}
function uuid4(): string {
    $hex = bin2hex(random_bytes(16));
    return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-4' . substr($hex, 13, 3) . '-8' . substr($hex, 17, 3) . '-' . substr($hex, 20, 12);
}
$pdo->beginTransaction();
try {
    $sourceId = (int) $pdo->query("SELECT id FROM fuente WHERE codigo_demo='DEMO-F-A'")->fetchColumn();
    if ($sourceId < 1) { throw new RuntimeException('Falta la fuente A'); }
    d4check((int) $pdo->query('SELECT expediente_id FROM fuente WHERE id=' . $sourceId)->fetchColumn() === 1, 'fixture D4 pertenece al expediente esperado');
    $pdo->prepare("INSERT INTO unidad_organizativa (expediente_id,organizacion_id,nombre,fuente_id,codigo_demo) VALUES (1,1,'DEMO Unidad literal de ensayo',?,'DEMO-D4-TEST-UNIDAD')")->execute([$sourceId]);
    $unitId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO vinculo (persona_id,organizacion_id,cargo_id,unidad_organizativa_id,codigo_demo) VALUES (1,1,NULL,?,'DEMO-D4-TEST-VINCULO')")->execute([$unitId]);
    d4check($pdo->query("SELECT cargo_id FROM vinculo WHERE codigo_demo='DEMO-D4-TEST-VINCULO'")->fetchColumn() === null, 'unidad literal admite vínculo sin inventar un cargo');
    $pdo->exec("INSERT INTO cargo (expediente_id,titulo_original,idioma,familia,nivel,codigo_demo) VALUES (1,'DEMO Cargo de ensayo','es',NULL,NULL,'DEMO-D4-TEST-CARGO-NULL')");
    $pdo->exec("INSERT INTO cargo (expediente_id,titulo_original,idioma,familia,nivel,codigo_demo) VALUES (1,'DEMO Contratos de ensayo','es','contratos','profesional','DEMO-D4-TEST-CARGO-CONTRATOS')");
    d4check((int)$pdo->query("SELECT COUNT(*) FROM cargo WHERE codigo_demo IN ('DEMO-D4-TEST-CARGO-NULL','DEMO-D4-TEST-CARGO-CONTRATOS')")->fetchColumn() === 2, 'catálogo contratos y clasificación desconocida admitidos');
    rejected($pdo, 'exactamente un sujeto de afirmación', function () use ($pdo,$unitId) {
        $pdo->prepare("INSERT INTO afirmacion (expediente_id,organizacion_id,unidad_organizativa_id,atributo,naturaleza,codigo_demo) VALUES (1,1,?,'sede','afirmacion','DEMO-D4-TEST-DOS-SUJETOS')")->execute([$unitId]);
    });
    rejected($pdo, 'unidad exige un código DEMO', function () use ($pdo,$sourceId) {
        $pdo->prepare("INSERT INTO unidad_organizativa (expediente_id,organizacion_id,nombre,fuente_id) VALUES (1,1,'DEMO Unidad sin código',?)")->execute([$sourceId]);
    });
    rejected($pdo, 'presupuesto no permite superar 20 intentos', function () use ($pdo) {
        $pdo->exec("INSERT INTO presupuesto_ia (expediente_id,intentos_consumidos,intentos_reservados,codigo_demo) VALUES (1,20,1,'DEMO-D4-TEST-PRESUPUESTO')");
    });
    $operationId = uuid4();
    $attemptId = uuid4();
    $versionId = uuid4();
    $pdo->prepare("INSERT INTO operacion_ia (id, expediente_id, componente, clave_idempotencia, estado, resultado_json, codigo_demo) VALUES (?,1,'C4',?,'completada',JSON_OBJECT('local',TRUE),'DEMO-D4-OP')")
        ->execute([$operationId, hash('sha256', $operationId)]);
    $pdo->prepare("INSERT INTO intento_ia (id, operacion_id, numero_intento, proveedor, modelo, estado, codigo_demo) VALUES (?, ?, 1, 'gemini', 'fixture-no-provider', 'enviado_confirmado', 'DEMO-D4-ATT')")
        ->execute([$attemptId, $operationId]);
    $proposal = [
        'sujeto_tipo' => 'organizacion', 'sujeto' => 'Minera Las Bambas',
        'atributo' => 'canal', 'valor' => 'portal de proveedores',
        'texto_literal' => 'Los proveedores nuevos deben registrarse únicamente a través del portal de proveedores de la compañía.',
        'idioma' => 'es', 'traduccion_es' => null, 'es_inferencia' => false, 'es_vacante' => false,
    ];
    $proposalJson = json_encode($proposal, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $response = json_encode(['afirmaciones' => [$proposal], 'instrucciones_detectadas' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $insertIngest = $pdo->prepare("INSERT INTO ingesta (expediente_id, fuente_id, operacion_id, intento_id, texto_sha256, prompt_version, prompt_sha256, proveedor, modelo, resultado, cantidad_afirmaciones, cantidad_instrucciones, respuesta_json, codigo_demo) VALUES (1, ?, ?, ?, ?, 'test-no-prompt', ?, 'gemini', 'fixture-no-provider', ?, ?, ?, ?, ?)");
    $ingest = static function (string $result, int $claims, int $instructions, ?string $json, string $code, string $hash) use ($insertIngest, $sourceId, $operationId, $attemptId): int {
        $insertIngest->execute([$sourceId, $operationId, $attemptId, $hash, hash('sha256', 'test-prompt'), $result, $claims, $instructions, $json, $code]);
        return (int) $insertIngest->fetchColumn();
    };
    rejected($pdo, 'C4 rechaza conteos distintos de los arrays', function () use ($ingest, $response) { $ingest('aceptada', 0, 0, $response, 'DEMO-D4-ING-BADCOUNT', str_repeat('a',64)); });
    rejected($pdo, 'C4 rechaza ingesta aceptada sin respuesta JSON', function () use ($ingest) { $ingest('aceptada', 0, 0, null, 'DEMO-D4-ING-NORESPONSE', str_repeat('b',64)); });
    $ingest('aceptada', 1, 0, $response, 'DEMO-D4-ING-OK', str_repeat('c',64));
    $acceptedIngestId = (int) $pdo->lastInsertId();
    $missing = $proposal;
    unset($missing['traduccion_es']);
    $missing['campo_extra'] = null;
    $missingJson = json_encode($missing, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $ingest('aceptada', 1, 0, json_encode(['afirmaciones'=>[$missing],'instrucciones_detectadas'=>[]], JSON_THROW_ON_ERROR), 'DEMO-D4-ING-KEYS', str_repeat('e',64));
    $missingIngestId = (int)$pdo->lastInsertId();
    $ingest('rechazada', 1, 0, $response, 'DEMO-D4-ING-REJECTED', str_repeat('d',64));
    $rejectedIngestId = (int) $pdo->lastInsertId();
    $insertProposal = $pdo->prepare("INSERT INTO propuesta (expediente_id, ingesta_id, fuente_id, sujeto_tipo, sujeto, atributo, valor, texto_literal, idioma, traduccion_es, es_inferencia, es_vacante, propuesta_json, huella_identidad, codigo_demo) VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, UNHEX(?), ?)");
    $proposalValues = static function (int $ingestId, string $code) use ($insertProposal, $sourceId, $proposal, $proposalJson): void {
        $insertProposal->execute([$ingestId, $sourceId, $proposal['sujeto_tipo'], $proposal['sujeto'], $proposal['atributo'], $proposal['valor'], $proposal['texto_literal'], $proposal['idioma'], $proposal['traduccion_es'], (int) $proposal['es_inferencia'], (int) $proposal['es_vacante'], $proposalJson, hash('sha256', 'identity-' . $code), $code]);
    };
    rejected($pdo, 'Una ingesta rechazada no admite propuestas', function () use ($proposalValues, $rejectedIngestId) { $proposalValues($rejectedIngestId, 'DEMO-D4-PROP-REJECTED'); });
    $proposalValues($acceptedIngestId, 'DEMO-D4-PROP-OK');
    $proposalId = (int) $pdo->lastInsertId();
    rejected($pdo, 'JSON de propuesta exige las nueve claves, incluida traduccion_es nula', function () use ($insertProposal,$missingIngestId,$sourceId,$proposal,$missingJson) {
        $insertProposal->execute([$missingIngestId,$sourceId,$proposal['sujeto_tipo'],$proposal['sujeto'],$proposal['atributo'],$proposal['valor'],$proposal['texto_literal'],$proposal['idioma'],null,0,0,$missingJson,hash('sha256','missing-translation'),'DEMO-D4-PROP-KEYS']);
    });
    $pdo->prepare("INSERT INTO revision (propuesta_id, afirmacion_version_id, decision, operador, motivo, codigo_demo) VALUES (?, NULL, 'propuesto', 'Operador de prueba', 'Revisión humana pendiente', 'DEMO-D4-REV-PENDING')")
        ->execute([$proposalId]);
    $pdo->exec("INSERT INTO afirmacion (expediente_id, organizacion_id, atributo, naturaleza, codigo_demo) VALUES (1,1,'canal','afirmacion','DEMO-D4-AFI')");
    $affirmationId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO afirmacion_version (id, afirmacion_id, numero_version, valor, idioma, traduccion_es, fuente_principal_id, fragmento, autor, motivo, propuesta_origen_id, codigo_demo) VALUES (?, ?, 1, ?, 'es', NULL, ?, ?, 'Operador de prueba', 'Incorporación humana de propuesta', ?, 'DEMO-D4-AFV')")
        ->execute([$versionId, $affirmationId, $proposal['valor'], $sourceId, $proposal['texto_literal'], $proposalId]);
    $pdo->prepare("INSERT INTO afirmacion_fuente (afirmacion_version_id, fuente_id, rol, codigo_demo) VALUES (?, ?, 'principal', 'DEMO-D4-AFS')")
        ->execute([$versionId, $sourceId]);
    $pdo->prepare("INSERT INTO evaluacion (afirmacion_version_id, fecha_evaluacion, estado_e, vigencia_v, causa, evaluacion_tipo, codigo_demo) VALUES (?, CURRENT_DATE(), 'E1', 'V1', 'Fuente oficial revisada por operador', 'inicial', 'DEMO-D4-EVAL')")
        ->execute([$versionId]);
    $pdo->prepare("INSERT INTO revision (afirmacion_version_id, decision, operador, motivo, codigo_demo) VALUES (?, 'aprobado', 'Operador de prueba', 'Versión revisada', 'DEMO-D4-REV-VERSION')")
        ->execute([$versionId]);
    rejected($pdo, 'Una versión de propuesta no se activa antes de aprobarla', function () use ($pdo, $versionId, $affirmationId) { $pdo->prepare('UPDATE afirmacion SET version_activa_id=? WHERE id=?')->execute([$versionId, $affirmationId]); });
    if ($pdo->query('SELECT version_activa_id FROM afirmacion WHERE id=' . $affirmationId)->fetchColumn() !== null) { throw new RuntimeException('La versión se activó antes de aprobación'); }
    $pdo->prepare("INSERT INTO revision (propuesta_id, decision, operador, motivo, codigo_demo) VALUES (?, 'aprobado', 'Operador de prueba', 'Aprobación humana', 'DEMO-D4-REV-APPROVED')")
        ->execute([$proposalId]);
    $pdo->prepare('UPDATE propuesta SET afirmacion_version_id=? WHERE id=?')->execute([$versionId, $proposalId]);
    $pdo->prepare('UPDATE afirmacion SET version_activa_id=? WHERE id=?')->execute([$versionId, $affirmationId]);
    if ($pdo->query('SELECT version_activa_id FROM afirmacion WHERE id=' . $affirmationId)->fetchColumn() !== $versionId) { throw new RuntimeException('La versión aprobada no se activó'); }
    rejected($pdo, 'El enlace de aprobación de propuesta no se puede reescribir', function () use ($pdo, $versionId, $proposalId) { $pdo->prepare('UPDATE propuesta SET afirmacion_version_id=? WHERE id=?')->execute([$versionId, $proposalId]); });
    rejected($pdo, 'La cuenta PHP no puede reclasificar una fuente', function () use ($pdo, $sourceId) { $pdo->prepare("UPDATE fuente SET clase_evidencia='insuficiente' WHERE id=?")->execute([$sourceId]); }, [1142]);
    rejected($pdo, 'La cuenta PHP no puede sobrescribir revisiones', function () use ($pdo) { $pdo->exec("UPDATE revision SET motivo='alterado' WHERE codigo_demo='DEMO-D4-REV-PENDING'"); }, [1142]);
    d4check((int)$pdo->query("SELECT COUNT(*) FROM v_preverix_mcp_afirmaciones WHERE afirmacion_id=".$affirmationId)->fetchColumn() === 1, 'vista MCP incluye la versión aprobada y activa');
    $pdo->rollBack();
    echo "Pasó: ciclo de propuesta aprobado comprobado y revertido; cero filas de prueba persistidas.\n";
    echo (6 + $checks) . " comprobaciones de integridad D4 correctas.\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    fwrite(STDERR, get_class($e) . ': ' . $e->getMessage() . "\n");
    exit(1);
}

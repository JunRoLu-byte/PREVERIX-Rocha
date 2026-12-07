<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/database.php';

// Registro manual del Paso 1: no llama IA, no crea ingestas ni afirmaciones.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
try {
    $root = dirname(__DIR__);
    foreach (file($root . '/tests/fuentes/SHA256SUMS', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (!preg_match('/\A([a-f0-9]{64})  (tests\/fuentes\/texto_[ABC]\.txt)\z/i', $line, $match)
            || !hash_equals(strtolower($match[1]), hash_file('sha256', $root . '/' . $match[2]))) {
            throw new RuntimeException('Fixture alterado o manifiesto inválido; no registrar fuentes.');
        }
    }
    $pdo = preverix_db_connect('demo');
    $cases = $pdo->query("SELECT id FROM expediente WHERE entorno='demo' AND cliente='Minera Las Bambas'")->fetchAll(PDO::FETCH_COLUMN);
    if (count($cases) !== 1) { throw new RuntimeException('Se requiere un único expediente DEMO del caso.'); }
    $definitions = ['A' => ['oficial_cliente', '2026-08-12'], 'B' => ['declaracion_profesional', null], 'C' => ['tercero', '2026-11-03']];
    $date = (new DateTimeImmutable('now', new DateTimeZone('America/Lima')))->format('Y-m-d');
    $pdo->beginTransaction();
    // La fuente es inmutable y PHP no dispone de UPDATE/DELETE sobre ella.
    // La clave única de codigo_demo protege contra una inserción concurrente;
    // ese conflicto aborta la transacción sin reemplazar filas existentes.
    $existing = $pdo->query("SELECT * FROM fuente WHERE codigo_demo IN ('DEMO-F-A','DEMO-F-B','DEMO-F-C') ORDER BY codigo_demo")->fetchAll();
    if ($existing !== [] && count($existing) !== 3) { throw new RuntimeException('Registro A/B/C parcial: detener y revisar; no sobrescribir.'); }
    if ($existing === []) {
        $insert = $pdo->prepare("INSERT INTO fuente (expediente_id,tipo,url_o_documento,fecha_consulta,fecha_dato,fecha_tipo,clase_evidencia,es_demo,codigo_demo) VALUES (?,'prueba_demo',?,?,?,NULL,?,1,?)");
        foreach ($definitions as $key => [$class, $dataDate]) {
            $insert->execute([$cases[0], 'tests/fuentes/texto_' . $key . '.txt', $date, $dataDate, $class, 'DEMO-F-' . $key]);
        }
    }
    $rows = $pdo->query("SELECT id,expediente_id,tipo,url_o_documento,fecha_consulta,fecha_dato,clase_evidencia,es_demo,codigo_demo FROM fuente WHERE codigo_demo IN ('DEMO-F-A','DEMO-F-B','DEMO-F-C') ORDER BY codigo_demo")->fetchAll();
    foreach ($rows as $row) {
        $key = substr($row['codigo_demo'], -1);
        [$class, $dataDate] = $definitions[$key];
        if ((string) $row['expediente_id'] !== (string) $cases[0] || $row['tipo'] !== 'prueba_demo'
            || (int) $row['es_demo'] !== 1 || $row['clase_evidencia'] !== $class || $row['fecha_dato'] !== $dataDate
            || $row['url_o_documento'] !== 'tests/fuentes/texto_' . $key . '.txt' || !$row['fecha_consulta']) {
            throw new RuntimeException('Fuente existente incompatible; no modificarla.');
        }
    }
    $pdo->commit();
    echo json_encode(['resultado' => $existing === [] ? 'tres fuentes registradas' : 'fuentes ya existentes verificadas', 'fuentes' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
} catch (Throwable $error) {
    if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
    fwrite(STDERR, "Registro D4 detenido: " . $error->getMessage() . "\n");
    exit(1);
}

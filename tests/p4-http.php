<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/afirmacion-data.php';

// Only the explicitly prepared local copy, never the normal installation.
$root = dirname(__DIR__) . '/.local/p4-app';
$port = getenv('PREVERIX_P4_TEST_PORT');
$httpPort = getenv('PREVERIX_P4_HTTP_PORT');
if (!$port || !$httpPort || !ctype_digit($port) || !ctype_digit($httpPort) || !is_file($root . '/.env')
    || (int) $port === preverix_database_config('demo')['port']) {
    exit("Prepare una copia en .local/p4-app y defina PREVERIX_P4_TEST_PORT y PREVERIX_P4_HTTP_PORT.\n");
}
$settings = preverix_read_env_file($root . '/.env');
if (($settings['PREVERIX_DB_DEMO_PORT'] ?? '') !== $port) { throw new RuntimeException('La copia no apunta al puerto de prueba.'); }
$pdo = new PDO("mysql:host=127.0.0.1;port=$port;dbname=preverix_demo;charset=utf8mb4", 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$baseUrl = "http://127.0.0.1:$httpPort/";
$cookie = '';
$checks = 0;
function httpcheck(bool $ok, string $label): void {
    global $checks;
    if (!$ok) { throw new RuntimeException('FALLÓ HTTP: ' . $label); }
    $checks++; echo "Pasó HTTP: $label\n";
}
function request(string $path, ?array $data = null, bool $authenticated = true): array {
    global $baseUrl, $cookie;
    $context = stream_context_create(['http' => ['method' => $data === null ? 'GET' : 'POST',
        'header' => 'Content-Type: application/x-www-form-urlencoded' . "\r\n" . ($authenticated && $cookie !== '' ? "Cookie: $cookie\r\n" : ''),
        'content' => $data === null ? '' : http_build_query($data), 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 10]]);
    $body = file_get_contents($baseUrl . $path, false, $context);
    $headers = $http_response_header;
    preg_match('/\s(\d{3})\s/', $headers[0], $status);
    $location = null;
    foreach ($headers as $header) {
        if ($authenticated && preg_match('/\ASet-Cookie: ([^;]+)/i', $header, $match)) { $cookie = $match[1]; }
        if (preg_match('/\ALocation: (.+)/i', $header, $match)) { $location = trim($match[1]); }
    }
    if ($body === false || str_contains($body, 'PHP Warning') || str_contains($body, 'Fatal error')) { throw new RuntimeException('Respuesta PHP inválida.'); }
    return ['status' => (int) $status[1], 'body' => $body, 'location' => $location];
}
function fields(string $html): array {
    $doc = new DOMDocument();
    @$doc->loadHTML('<?xml encoding="UTF-8">' . $html);
    $values = [];
    foreach ((new DOMXPath($doc))->query('//input[@type="hidden"]') as $input) {
        $values[$input->getAttribute('name')] = $input->getAttribute('value');
    }
    return $values;
}
function countrows(PDO $pdo): array {
    $rows = [];
    foreach (['afirmacion', 'afirmacion_version', 'afirmacion_fuente', 'evaluacion', 'revision', 'afirmacion_celda'] as $table) {
        $rows[$table] = (int) $pdo->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn();
    }
    return $rows;
}
$login = request('index.php?entorno=demo');
$loginFields = fields($login['body']);
$login = request('index.php?entorno=demo', ['accion' => 'entrar', 'csrf' => $loginFields['csrf'],
    'usuario' => $settings['PREVERIX_OPERATOR_USER'], 'contrasena' => trim(file_get_contents(dirname($root) . '/p4-password.txt'))]);
httpcheck($login['status'] === 303, 'Sesión real de P1 reutilizada por P4');
$route = 'afirmacion.php?entorno=demo&expediente=1&tipo=cargo&id=4';
$page = request($route);
$input = fields($page['body']) + ['sujeto' => 'cargo:4', 'atributo' => 'prueba_http_p4', 'naturaleza' => 'afirmacion',
    'valor' => 'DEMO: valor conservado ante error', 'fragmento' => 'DEMO: fragmento del formulario HTTP',
    'autor' => 'Operador HTTP DEMO', 'motivo' => 'V1 HTTP sin fuente', 'fuente_principal_id' => '', 'clases' => ['4' => 'oficial']];
$before = countrows($pdo);
$directoryBefore = request('directorio.php?entorno=demo')['body'];
$rejected = request($route, $input);
httpcheck($rejected['status'] === 422 && str_contains($rejected['body'], 'Fuente obligatoria')
    && str_contains($rejected['body'], $input['valor']) && str_contains($rejected['body'], $input['fragmento'])
    && str_contains($rejected['body'], $input['operacion_id']), 'V1: POST sin fuente rechazado en PHP, con valores y UUID conservados');
httpcheck($before === countrows($pdo) && $directoryBefore === request('directorio.php?entorno=demo')['body'], 'V1: cero inserciones y P2 idéntica');
// Separate SQL evidence, in the same V1 step.
$pdo->beginTransaction();
try {
    $q = $pdo->prepare('INSERT INTO afirmacion_version (id, afirmacion_id, numero_version, valor, fuente_principal_id, fragmento, autor, motivo, version_anterior_id, codigo_demo) VALUES (?,4,2,?,NULL,?,?,?, ?,?)');
    $q->execute([preverix_case_new_operation(), 'DEMO SQL', 'DEMO SQL', 'Prueba HTTP', 'V1 SQL directo', '00000000-0000-4000-8000-000000000004', 'DEMO-V1-HTTP-' . bin2hex(random_bytes(4))]);
    throw new RuntimeException('La base aceptó NULL');
} catch (PDOException $e) {
    httpcheck((int) ($e->errorInfo[1] ?? 0) === 1644, 'V1 SQL: SQLSTATE 45000 / MySQL 1644 (fuente principal incompatible)');
} finally { $pdo->rollBack(); }
httpcheck($before === countrows($pdo) && $directoryBefore === request('directorio.php?entorno=demo')['body'], 'V1 SQL: P2 permanece idéntica');
$v2 = request('detalle.php?entorno=demo&tipo=cargo&id=3')['body'];
httpcheck(str_contains($v2, '<dt>Título original</dt><dd>Procurement Buyer') && str_contains($v2, '<dt>Idioma</dt><dd>en')
    && str_contains($v2, '<dt>Traducción</dt><dd>Comprador de bienes'), 'V2: original, idioma y traducción separados');
$v3 = request('directorio.php?entorno=demo&v=V2')['body'];
httpcheck(str_contains($v3, 'DEMO-CAR-004') && str_contains($v3, 'DEMO-PER-007'), 'V3: cargo sin titular y persona sin cargo con filtro V2');
// Pick a seed identity which is still v1, even after the visual V4 on identity 4.
$claim = $pdo->query('SELECT a.id, a.cargo_id, v.id AS version_id FROM afirmacion a JOIN afirmacion_version v ON v.id = a.version_activa_id WHERE a.cargo_id IS NOT NULL AND v.numero_version = 1 AND a.id BETWEEN 7 AND 13 ORDER BY a.id LIMIT 1')->fetch();
if (!$claim) { throw new RuntimeException('Se necesita una copia DEMO con una afirmación semilla en v1.'); }
$route = 'afirmacion.php?' . http_build_query(['entorno' => 'demo', 'expediente' => '1', 'tipo' => 'cargo', 'id' => $claim['cargo_id'], 'afirmacion' => $claim['id']]);
$page = request($route);
$form = fields($page['body']);
$q = $pdo->prepare('SELECT * FROM afirmacion_version WHERE id = ?'); $q->execute([$claim['version_id']]); $old = $q->fetch();
$oldExtras = [];
foreach (['afirmacion_fuente', 'evaluacion', 'revision'] as $table) { $q = $pdo->prepare('SELECT * FROM ' . $table . ' WHERE afirmacion_version_id = ? ORDER BY 1,2'); $q->execute([$old['id']]); $oldExtras[$table] = $q->fetchAll(); }
$form += ['sujeto' => 'cargo:' . $claim['cargo_id'], 'atributo' => 'titulo_original', 'naturaleza' => 'afirmacion',
    'valor' => 'DEMO: valor corregido desde P4 HTTP', 'fragmento' => 'DEMO: corrección documentada en el informe ficticio.',
    'autor' => 'Operador HTTP DEMO', 'motivo' => 'V4 HTTP: preservar versión anterior', 'fuente_principal_id' => '5', 'clases' => ['5' => 'externa']];
$saved = request($route, $form);
httpcheck($saved['status'] === 303 && str_starts_with($saved['location'] ?? '', 'detalle.php?'), 'V4: guardado P4 redirige 303 a P3');
$detail = request($saved['location'])['body'];
httpcheck(str_contains($detail, 'v2 · Versión activa') && str_contains($detail, 'v1 · Versión histórica sustituida')
    && str_contains($detail, $form['valor']) && str_contains($detail, $old['valor']) && str_contains($detail, 'Última decisión: propuesto'), 'V4: P3 muestra v2 propuesta activa y v1 histórica');
$q = $pdo->prepare('SELECT * FROM afirmacion_version WHERE id = ?'); $q->execute([$old['id']]);
$intact = $q->fetch() === $old;
foreach ($oldExtras as $table => $rows) { $q = $pdo->prepare('SELECT * FROM ' . $table . ' WHERE afirmacion_version_id = ? ORDER BY 1,2'); $q->execute([$old['id']]); $intact = $intact && $q->fetchAll() === $rows; }
httpcheck($intact, 'V4 SQL: v1, respaldos, evaluación y revisión idénticos');
$v5 = request('directorio.php?entorno=demo&familia=compras_bienes&nivel=profesional&e=E1&v=V1')['body'];
httpcheck(str_contains($v5, 'directory-evidence confirmed') && str_contains($v5, 'directory-evidence suggested')
    && str_contains($v5, 'DEMO-AFI-006') && str_contains($v5, 'DEMO-AFI-014') && str_contains($v5, 'Simulado'), 'V5: E1 y E5 juntas con estilos distintos y Simulado');
echo "V1–V5 completadas en orden.\n";
$before = countrows($pdo);
$again = request($route, $form);
httpcheck($again['status'] === 303 && $before === countrows($pdo) && $again['location'] === $saved['location'], 'Reenvío HTTP: mismo resultado y cero filas nuevas');
$conflict = request($route, array_replace($form, ['operacion_id' => preverix_case_new_operation()]));
httpcheck($conflict['status'] === 409 && str_contains($conflict['body'], 'Conflicto de versión') && str_contains($conflict['body'], $form['valor']) && $before === countrows($pdo), 'Conflicto HTTP 409: valores conservados, cero inserciones');
$csrf = request($route, array_replace($form, ['csrf' => 'invalido']));
httpcheck($csrf['status'] === 403 && $before === countrows($pdo), 'CSRF inválido rechazado antes de escribir');
httpcheck(request($route, null, false)['status'] === 403, 'P4 sin sesión: 403');
httpcheck(request('afirmacion.php?entorno=real&expediente=1')['status'] === 422, 'P4 real no acepta el expediente DEMO');
$configBefore = file_get_contents($root . '/.env');
try {
    file_put_contents($root . '/.env', preg_replace('/^PREVERIX_DB_DEMO_PORT=.*$/m', 'PREVERIX_DB_DEMO_PORT=1', $configBefore));
    $unavailable = request($route, $form);
    httpcheck($unavailable['status'] === 503 && str_contains($unavailable['body'], $form['valor'])
        && str_contains($unavailable['body'], $form['operacion_id']) && str_contains($unavailable['body'], 'name="clases[5]"'), 'MySQL caído: formulario, operación y respaldos conservados');
} finally { file_put_contents($root . '/.env', $configBefore); }
echo "$checks comprobaciones HTTP correctas.\n";

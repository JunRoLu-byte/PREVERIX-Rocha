<?php

declare(strict_types=1);

// Read-only integration checks against the D3 seed; no credentials or sessions are created.
require_once dirname(__DIR__) . '/app/detalle-data.php';

$checks = 0;
function check(bool $condition, string $message): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException('FALLÓ: ' . $message);
    }
    $checks++;
    echo "Pasó: $message\n";
}
function rejected(callable $operation, string $class = InvalidArgumentException::class): bool
{
    try {
        $operation();
    } catch (Throwable $exception) {
        return $exception instanceof $class;
    }
    return false;
}

$pdo = preverix_db_connect('demo');
$pdo->beginTransaction();
$case = preverix_directory_context($pdo, 'demo', '1');
$request = preverix_detail_request(['tipo' => 'cargo', 'id' => '3']);
$data = preverix_detail_load($pdo, $case, $request);
check($data['subject']['codigo_demo'] === 'DEMO-CAR-003', 'sujeto del expediente activo');
check($data['subject']['titulo_original'] === 'Procurement Buyer'
    && $data['subject']['idioma'] === 'en' && $data['subject']['traduccion'] === 'Comprador de bienes', 'V2: original, idioma y traducción distintos');
[$active, $old] = $data['groups']['titulo_original'][6];
check($active['valor'] === 'Procurement Buyer' && (int) $active['es_activa'] === 1
    && (int) $active['es_historica'] === 0 && (int) $active['numero_version'] === 2, 'DEMO-AFI-006 v2 activa');
check($old['valor'] === 'Buyer' && (int) $old['es_historica'] === 1
    && (int) $old['es_activa'] === 0 && (int) $old['numero_version'] === 1, 'DEMO-AFI-006 v1 histórica');
check($active['sources'][0]['codigo_demo'] === 'DEMO-FUE-004'
    && $old['sources'][0]['codigo_demo'] === 'DEMO-FUE-005', 'cada versión conserva su fuente principal');
check($old['fragmento'] !== $active['fragmento'] && $old['fecha_efectiva_atributo'] === null
    && $active['fecha_efectiva_atributo'] === '2026-11-05', 'fragmentos y fechas sin herencia entre versiones');
check($old['evaluations'][0]['estado_e'] === 'E4' && $old['evaluations'][0]['vigencia_v'] === 'V2'
    && $active['evaluations'][0]['estado_e'] === 'E1' && $active['evaluations'][0]['vigencia_v'] === 'V1', 'historial no reasigna V3 ni copia E/V actuales');
check($old['evaluations'][0]['causa'] !== $active['evaluations'][0]['causa'], 'causa propia de cada evaluación');
check(count($old['reviews']) === 1 && count($active['reviews']) === 2
    && $active['reviews'][0]['decision'] === 'aprobado', 'revisiones completas ordenadas por versión');
check($data['groups']['paso_sugerido'][14][0]['evaluations'][0]['estado_e'] === 'E5', 'sugerencia E5 separada del título E1');

$exact = ['tipo' => 'cargo', 'id' => '3', 'afirmacion' => '6', 'version' => $old['id'],
    'evaluacion' => (string) $old['evaluations'][0]['id'], 'ficha_version' => $case['version_id']];
check(preverix_detail_load($pdo, $case, preverix_detail_request($exact))['subject']['id'] === 3, 'enlace histórico exacto válido');
foreach ([['afirmacion' => '5'], ['version' => $active['id']], ['evaluacion' => '999999'],
    ['ficha_version' => $old['id']]] as $change) {
    check(rejected(static fn () => preverix_detail_load($pdo, $case,
        preverix_detail_request(array_replace($exact, $change))), OutOfBoundsException::class), 'referencia ajena rechazada: ' . key($change));
}
check(rejected(static fn () => preverix_detail_load($pdo, $case,
    preverix_detail_request(['tipo' => 'persona', 'id' => '999999'])), OutOfBoundsException::class), 'sujeto inexistente rechazado');

$corroborated = preverix_detail_load($pdo, $case, preverix_detail_request(['tipo' => 'cargo', 'id' => '2']));
$sources = $corroborated['groups']['titulo_original'][5][0]['sources'];
check(count($sources) === 2 && $sources[0]['rol'] === 'principal' && $sources[1]['rol'] === 'adicional', 'principal y respaldo adicional sin duplicados');
$person = preverix_detail_load($pdo, $case, preverix_detail_request(['tipo' => 'persona', 'id' => '5']));
$testimony = $person['groups']['cargo_testimoniado'][22][0];
check($person['subject']['codigo_demo'] === 'DEMO-PER-005'
    && $testimony['evaluations'][0]['estado_e'] === 'E7', 'persona y testimonio propios');
check(!preverix_detail_http_url($testimony['sources'][0]['url_o_documento']), 'acta documental sin enlace');
check(!isset($person['groups']['titulo_original']), 'persona no hereda afirmaciones de su cargo');
check(preverix_detail_load($pdo, $case, preverix_detail_request(['tipo' => 'persona', 'id' => '7']))['subject']['codigo_demo'] === 'DEMO-PER-007', 'persona sin cargo consultable');
check(preverix_detail_load($pdo, $case, preverix_detail_request(['tipo' => 'cargo', 'id' => '4']))['subject']['traduccion'] === null, 'cargo sin titular y traducción nula consultable');
$pdo->commit();

foreach ([['tipo' => 'invalido'], ['tipo' => ['cargo']], ['id' => ['3']], ['id' => "3' OR 1=1"],
    ['id' => '0'], ['id' => '-1'], ['id' => '18446744073709551616'], ['version' => 'incorrecta'],
    ['version' => $old['id']], ['evaluacion' => '1'], ['afirmacion' => []], ['ficha_version' => []]] as $change) {
    check(rejected(static fn () => preverix_detail_request(array_replace(['tipo' => 'cargo', 'id' => '3'], $change))), 'solicitud inválida rechazada: ' . key($change));
}
$filters = preverix_directory_filters(['familia' => 'compras_bienes', 'nivel' => 'profesional',
    'situacion' => 'cargo_sin_titular', 'e' => 'E1', 'v' => 'V1']);
parse_str((string) parse_url(preverix_detail_back_url('demo', $case, $filters), PHP_URL_QUERY), $back);
check($back === array_merge(['entorno' => 'demo', 'expediente' => '1'], $filters), 'regreso conserva expediente, entorno y cinco filtros');
foreach (['javascript:alert(1)', 'data:text/html,test', 'ftp://example.com/file', '//example.com', '<script>'] as $url) {
    check(!preverix_detail_http_url($url), 'referencia no HTTP(S) sin enlace: ' . $url);
}
check(preverix_detail_http_url('https://example.com/evidence') && preverix_detail_http_url('http://example.com'), 'HTTP y HTTPS permitidos');
check(preverix_detail_time(null) === 'Desconocido', 'fecha opcional nula explícita');
check(preverix_detail_time('2026-12-06 15:00:00') === '2026-12-06 10:00:00 (Lima)', 'timestamps UTC presentados en Lima');
$real = preverix_db_connect('real');
check(preverix_directory_context($real, 'real', null) === null, 'real vacío sin fallback a DEMO');
check(rejected(static fn () => preverix_directory_context($real, 'real', '1')), 'expediente DEMO rechazado en real');
echo "$checks comprobaciones correctas; sin escrituras.\n";

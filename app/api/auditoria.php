<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once dirname(__DIR__) . '/auditor-data.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function preverix_api_json_response(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
    );
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    preverix_api_json_response(405, ['error' => 'Método no permitido. Use GET.']);
}

$https = in_array(strtolower($_SERVER['HTTPS'] ?? ''), ['on', '1'], true);
$isLoopbackAddr = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$loopback = $isLoopbackAddr
    && (
        preg_match('/\A(?:localhost|127\.0\.0\.1|\[::1\])(?::[0-9]+)?\z/i', $_SERVER['HTTP_HOST'] ?? '') === 1
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
    );
if (!$https && !$loopback) {
    preverix_api_json_response(403, ['error' => 'La API requiere HTTPS fuera del servidor local.']);
}

try {
    $settings = preverix_read_env_file(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env');
    $configuredToken = $settings['PREVERIX_N8N_TOKEN'] ?? '';
    if ($configuredToken === '') {
        error_log('PREVERIX API auditoría: falta PREVERIX_N8N_TOKEN en .env.');
        preverix_api_json_response(503, ['error' => 'La API de auditoría no está configurada.']);
    }

    if (!preverix_api_authorization_is_valid(preverix_api_authorization_header(), $configuredToken)) {
        header('WWW-Authenticate: Bearer realm="PREVERIX"');
        preverix_api_json_response(401, ['error' => 'Autenticación Bearer inválida o ausente.']);
    }

    try {
        $environment = preverix_environment($_GET['entorno'] ?? 'demo');
    } catch (InvalidArgumentException) {
        preverix_api_json_response(400, ['error' => 'El parámetro entorno debe ser "demo" o "real".']);
    }

    $pdo = preverix_db_connect($environment);
    $pdo->exec('SET TRANSACTION READ ONLY');
    $pdo->beginTransaction();
    try {
        $audit = preverix_auditor_evaluar($pdo, $environment);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }

    $cells = array_map(
        static fn (array $cell): array => [
            'celda' => $cell['celda'],
            'familia' => $cell['familia'],
            'familia_etiqueta' => $cell['familia_etiqueta'],
            'nivel' => $cell['nivel'],
            'nivel_etiqueta' => $cell['nivel_etiqueta'],
            'aplica' => $cell['aplica'],
            'motivo_no_aplica' => $cell['motivo_no_aplica'],
            'prioridad' => $cell['prioridad'],
            'prioridad_etiqueta' => $cell['prioridad_etiqueta'],
            'estado_investigacion' => $cell['estado_investigacion'],
            'estado_etiqueta' => $cell['estado_etiqueta'],
            'total_cargos' => $cell['total_cargos'],
            'total_afirmaciones' => $cell['total_afirmaciones'],
            'afirmaciones_vigentes' => $cell['afirmaciones_vigentes'],
        ],
        $audit['celdas']
    );
    $gaps = array_map(
        static fn (array $gap): array => [
            'celda' => $gap['celda'],
            'familia' => $gap['familia'],
            'familia_etiqueta' => $gap['familia_etiqueta'],
            'nivel' => $gap['nivel'],
            'nivel_etiqueta' => $gap['nivel_etiqueta'],
            'prioridad' => $gap['prioridad'],
            'prioridad_etiqueta' => $gap['prioridad_etiqueta'],
            'estado_investigacion' => $gap['estado_investigacion'],
            'estado_etiqueta' => $gap['estado_etiqueta'],
            'motivo' => $gap['motivo'],
            'tarea_correctiva' => [
                'descripcion' => $gap['tarea_correctiva_texto'],
                'consultas_manuales' => $gap['tarea_correctiva']['consultas_manuales'],
            ],
        ],
        $audit['vacios']
    );

    preverix_api_json_response(200, [
        'entorno' => $audit['entorno'],
        'expediente' => $audit['expediente'],
        'generado_en' => $audit['ts'],
        'simulado' => $audit['simulado'],
        'celdas' => $cells,
        'vacios' => $gaps,
        'frase_cierre' => $audit['frase_cierre'],
        'resumen_conteos' => $audit['resumen_conteos'],
        'limitaciones' => $audit['limitaciones'],
    ]);
} catch (Throwable $exception) {
    error_log('PREVERIX API auditoría: ' . get_class($exception) . ' - ' . $exception->getMessage());
    preverix_api_json_response(503, ['error' => 'No fue posible ejecutar la auditoría.']);
}

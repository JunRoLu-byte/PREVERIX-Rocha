<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once dirname(__DIR__) . '/auditor-data.php';

const PREVERIX_INFORME_MAX_CHARS = 1000;
const PREVERIX_INFORME_MAX_BODY_BYTES = 16384;

final class PreverixInformeHttpException extends RuntimeException
{
    public function __construct(string $message, public readonly int $httpStatus)
    {
        parent::__construct($message);
    }
}

function preverix_api_informe_json_response(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
    );
    exit;
}

/**
 * Valida que el resumen recibido sea texto plano UTF-8 seguro, lo sanitiza y verifica
 * que tenga entre 1 y 1000 caracteres. Nunca interpreta ni ejecuta su contenido.
 */
function preverix_api_informe_sanitizar_resumen(mixed $raw): string
{
    if (!is_string($raw)) {
        throw new PreverixInformeHttpException(
            'El campo "resumen" es obligatorio y debe ser una cadena de texto plano.',
            422
        );
    }

    if (strlen($raw) > PREVERIX_INFORME_MAX_BODY_BYTES) {
        throw new PreverixInformeHttpException(
            'El campo "resumen" no puede superar los 1000 caracteres.',
            422
        );
    }

    if (!mb_check_encoding($raw, 'UTF-8') || preg_match('//u', $raw) !== 1) {
        throw new PreverixInformeHttpException(
            'El campo "resumen" contiene una codificación UTF-8 inválida.',
            422
        );
    }

    // Rechazar bytes NUL y caracteres de control C0/DEL/C1 distintos de salto de línea y tabulación.
    if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F\x{0080}-\x{009F}]/u', $raw) === 1) {
        throw new PreverixInformeHttpException(
            'El campo "resumen" debe ser texto plano sin caracteres de control.',
            422
        );
    }

    // Rechazar etiquetas HTML, XML, scripts, comentarios SGML o bloques de código/plantilla (<?..., <%...).
    if (preg_match('/<(?:\/?[a-zA-Z][a-zA-Z0-9:-]*(?:[\s\/][^>]*)?>|\?|![a-zA-Z-]|%)/u', $raw) === 1) {
        throw new PreverixInformeHttpException(
            'El campo "resumen" debe ser texto plano; no se permiten etiquetas HTML, XML ni código embebido.',
            422
        );
    }

    // Sanitización de texto plano: normalizar saltos de línea, retirar caracteres invisibles de formato/bidi,
    // normalizar espacios horizontales y limpiar espacios/saltos redundantes.
    $sanitized = str_replace(["\r\n", "\r"], "\n", $raw);
    $sanitized = preg_replace('/\p{Cf}/u', '', $sanitized) ?? $sanitized;
    if (class_exists(\Normalizer::class) && !\Normalizer::isNormalized($sanitized, \Normalizer::FORM_C)) {
        $normalized = \Normalizer::normalize($sanitized, \Normalizer::FORM_C);
        if (is_string($normalized)) {
            $sanitized = $normalized;
        }
    }
    $sanitized = preg_replace('/[\t\p{Zs}]/u', ' ', $sanitized) ?? $sanitized;
    $sanitized = preg_replace('/ +$/mu', '', $sanitized) ?? $sanitized;
    $sanitized = preg_replace('/\n{3,}/u', "\n\n", $sanitized) ?? $sanitized;
    $sanitized = preg_replace('/\A\s+|\s+\z/u', '', $sanitized) ?? trim($sanitized);

    if ($sanitized === '') {
        throw new PreverixInformeHttpException(
            'El campo "resumen" no puede estar vacío.',
            422
        );
    }

    if (mb_strlen($sanitized, 'UTF-8') > PREVERIX_INFORME_MAX_CHARS) {
        throw new PreverixInformeHttpException(
            'El campo "resumen" no puede superar los 1000 caracteres.',
            422
        );
    }

    // INV-8: exclusión conservadora de correos, teléfonos internacionales y enlaces a redes sociales.
    if (preg_match('~[\w.+%-]+@[\w.-]+\.[a-z]{2,}|(?:linkedin|facebook|instagram|tiktok|twitter|x)\.com/|(?:\+\d[\d(). \-]{6,}\d)~iu', $sanitized) === 1) {
        throw new PreverixInformeHttpException(
            'El resumen no puede incluir correos electrónicos, teléfonos personales ni enlaces a redes sociales.',
            422
        );
    }

    return $sanitized;
}

/**
 * Decodifica y valida el cuerpo JSON del endpoint de informes.
 *
 * @return array{
 *     entorno: string,
 *     resumen: string,
 *     origen: string,
 *     vacios_detectados: ?int,
 *     expediente_id: ?string,
 *     expediente: ?string
 * }
 */
function preverix_api_informe_validar_payload(string $rawBody, mixed $queryEnvironment = null): array
{
    if (strlen($rawBody) > PREVERIX_INFORME_MAX_BODY_BYTES) {
        throw new PreverixInformeHttpException(
            'El cuerpo de la solicitud excede el tamaño máximo permitido.',
            413
        );
    }

    if (trim($rawBody) === '') {
        throw new PreverixInformeHttpException(
            'El cuerpo JSON de la solicitud está vacío.',
            400
        );
    }

    try {
        $decoded = json_decode($rawBody, false, 16, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        throw new PreverixInformeHttpException(
            'El cuerpo de la solicitud no es un JSON válido.',
            400
        );
    }

    if (!($decoded instanceof stdClass)) {
        throw new PreverixInformeHttpException(
            'El cuerpo JSON debe ser un objeto.',
            400
        );
    }

    $data = get_object_vars($decoded);
    $allowedKeys = ['resumen', 'entorno', 'origen', 'vacios_detectados', 'expediente', 'expediente_id'];
    $extraKeys = array_values(array_diff(array_keys($data), $allowedKeys));
    if ($extraKeys !== []) {
        throw new PreverixInformeHttpException(
            'Campos no permitidos en el cuerpo JSON: ' . implode(', ', array_slice($extraKeys, 0, 5)) . '.',
            400
        );
    }

    $resolvedQueryEnv = null;
    if ($queryEnvironment !== null && $queryEnvironment !== '') {
        try {
            $resolvedQueryEnv = preverix_environment($queryEnvironment);
        } catch (InvalidArgumentException) {
            throw new PreverixInformeHttpException(
                'El parámetro entorno debe ser "demo" o "real".',
                400
            );
        }
    }

    $resolvedBodyEnv = null;
    if (array_key_exists('entorno', $data) && $data['entorno'] !== null) {
        try {
            $resolvedBodyEnv = preverix_environment($data['entorno']);
        } catch (InvalidArgumentException) {
            throw new PreverixInformeHttpException(
                'El campo "entorno" debe ser "demo" o "real".',
                400
            );
        }
    }

    if ($resolvedQueryEnv !== null && $resolvedBodyEnv !== null && $resolvedQueryEnv !== $resolvedBodyEnv) {
        throw new PreverixInformeHttpException(
            'El entorno indicado en la URL no coincide con el del cuerpo JSON.',
            400
        );
    }
    $environment = $resolvedBodyEnv ?? $resolvedQueryEnv ?? 'demo';

    $resumen = preverix_api_informe_sanitizar_resumen($data['resumen'] ?? null);

    $origen = 'n8n';
    if (array_key_exists('origen', $data) && $data['origen'] !== null) {
        if (!is_string($data['origen']) || !mb_check_encoding($data['origen'], 'UTF-8')) {
            throw new PreverixInformeHttpException(
                'El campo "origen" debe ser texto plano válido.',
                422
            );
        }
        $origenTrimmed = trim($data['origen']);
        if ($origenTrimmed === '' || preg_match('/\A[A-Za-z0-9._ -]{1,50}\z/', $origenTrimmed) !== 1) {
            throw new PreverixInformeHttpException(
                'El campo "origen" debe contener únicamente caracteres alfanuméricos simples (máximo 50 caracteres).',
                422
            );
        }
        $origen = $origenTrimmed;
    }

    $vaciosDetectados = null;
    if (array_key_exists('vacios_detectados', $data) && $data['vacios_detectados'] !== null) {
        $rawVacios = $data['vacios_detectados'];
        if (is_int($rawVacios)) {
            $vaciosInt = $rawVacios;
        } elseif (is_string($rawVacios) && preg_match('/\A(?:0|[1-9][0-9]{0,4})\z/', $rawVacios) === 1) {
            $vaciosInt = (int) $rawVacios;
        } else {
            throw new PreverixInformeHttpException(
                'El campo "vacios_detectados" debe ser un número entero entre 0 y 65535.',
                422
            );
        }
        if ($vaciosInt < 0 || $vaciosInt > 65535) {
            throw new PreverixInformeHttpException(
                'El campo "vacios_detectados" debe estar entre 0 y 65535.',
                422
            );
        }
        $vaciosDetectados = $vaciosInt;
    }

    $expedienteId = null;
    if (array_key_exists('expediente_id', $data) && $data['expediente_id'] !== null) {
        $rawExpId = $data['expediente_id'];
        if (is_int($rawExpId) && $rawExpId > 0) {
            $expedienteId = (string) $rawExpId;
        } elseif (is_string($rawExpId) && preg_match('/\A[1-9][0-9]{0,19}\z/', trim($rawExpId)) === 1) {
            $expedienteId = trim($rawExpId);
        } else {
            throw new PreverixInformeHttpException(
                'El campo "expediente_id" es inválido.',
                422
            );
        }
    }

    $expedienteRef = null;
    if (array_key_exists('expediente', $data) && $data['expediente'] !== null) {
        $rawExp = $data['expediente'];
        if (is_int($rawExp) && $rawExp > 0) {
            $expedienteRef = (string) $rawExp;
        } elseif (is_string($rawExp) && mb_check_encoding($rawExp, 'UTF-8')) {
            $expTrimmed = trim($rawExp);
            if ($expTrimmed === '' || preg_match('/\A[A-Za-z0-9_-]{1,80}\z/', $expTrimmed) !== 1) {
                throw new PreverixInformeHttpException(
                    'El campo "expediente" tiene un formato inválido.',
                    422
                );
            }
            $expedienteRef = $expTrimmed;
        } else {
            throw new PreverixInformeHttpException(
                'El campo "expediente" es inválido.',
                422
            );
        }
    }

    return [
        'entorno' => $environment,
        'resumen' => $resumen,
        'origen' => $origen,
        'vacios_detectados' => $vaciosDetectados,
        'expediente_id' => $expedienteId,
        'expediente' => $expedienteRef,
    ];
}

/**
 * Inserta el resumen sanitizado exclusivamente como dato parametrizado en la tabla `informe`
 * con fecha actual (CURRENT_TIMESTAMP) y coherencia estricta de `codigo_demo` (INV-8).
 *
 * @param array{
 *     entorno?: string,
 *     resumen: string,
 *     origen: string,
 *     vacios_detectados: ?int,
 *     expediente_id: ?string,
 *     expediente: ?string
 * } $validated
 * @return array<string, mixed>
 */
function preverix_api_informe_guardar(PDO $pdo, string $environment, array $validated): array
{
    preverix_environment($environment);

    $pdo->beginTransaction();
    try {
        try {
            $case = preverix_directory_context($pdo, $environment, $validated['expediente_id'] ?? null);
        } catch (InvalidArgumentException $exception) {
            throw new PreverixInformeHttpException($exception->getMessage(), 422);
        }

        if ($case === null) {
            throw new PreverixInformeHttpException(
                'No existe un expediente activo en el entorno ' . $environment . '.',
                409
            );
        }

        $caseId = (int) $case['id'];
        $caseDemoCode = isset($case['codigo_demo']) && $case['codigo_demo'] !== null && $case['codigo_demo'] !== ''
            ? (string) $case['codigo_demo']
            : null;
        $expedienteCodigo = $caseDemoCode ?? ('EXP-' . $caseId);

        if (($validated['expediente'] ?? null) !== null
            && $validated['expediente'] !== (string) $caseId
            && $validated['expediente'] !== $expedienteCodigo) {
            throw new PreverixInformeHttpException(
                'El expediente indicado no pertenece al expediente activo de este entorno.',
                422
            );
        }

        if ($environment === 'demo') {
            if ($caseDemoCode === null || !str_starts_with($caseDemoCode, 'DEMO-')) {
                throw new RuntimeException('Inconsistencia INV-8: expediente DEMO sin prefijo DEMO-.');
            }
            $codigoDemo = 'DEMO-D5-INF-' . bin2hex(random_bytes(10));
        } else {
            if ($caseDemoCode !== null) {
                throw new RuntimeException('Inconsistencia INV-8: expediente REAL con codigo_demo.');
            }
            $codigoDemo = null;
        }

        $insert = $pdo->prepare(
            'INSERT INTO informe (expediente_id, resumen, origen, vacios_detectados, fecha_creacion, codigo_demo)
             VALUES (:expediente_id, :resumen, :origen, :vacios_detectados, CURRENT_TIMESTAMP, :codigo_demo)'
        );
        $insert->bindValue(':expediente_id', $caseId, PDO::PARAM_INT);
        $insert->bindValue(':resumen', $validated['resumen'], PDO::PARAM_STR);
        $insert->bindValue(':origen', $validated['origen'], PDO::PARAM_STR);
        if ($validated['vacios_detectados'] === null) {
            $insert->bindValue(':vacios_detectados', null, PDO::PARAM_NULL);
        } else {
            $insert->bindValue(':vacios_detectados', $validated['vacios_detectados'], PDO::PARAM_INT);
        }
        if ($codigoDemo === null) {
            $insert->bindValue(':codigo_demo', null, PDO::PARAM_NULL);
        } else {
            $insert->bindValue(':codigo_demo', $codigoDemo, PDO::PARAM_STR);
        }
        $insert->execute();

        $informeId = (int) $pdo->lastInsertId();
        $select = $pdo->prepare(
            'SELECT id, expediente_id, resumen, origen, vacios_detectados, fecha_creacion, codigo_demo
             FROM informe
             WHERE id = ?'
        );
        $select->execute([$informeId]);
        $row = $select->fetch();

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }

    $savedResumen = is_array($row) ? (string) $row['resumen'] : $validated['resumen'];
    $savedFecha = is_array($row) ? (string) $row['fecha_creacion'] : gmdate('Y-m-d H:i:s');
    $savedDemo = is_array($row) ? $row['codigo_demo'] : $codigoDemo;

    return [
        'id' => $informeId,
        'expediente_id' => $caseId,
        'expediente' => $expedienteCodigo,
        'entorno' => $environment,
        'simulado' => $savedDemo !== null,
        'codigo_demo' => $savedDemo,
        'origen' => is_array($row) ? (string) $row['origen'] : $validated['origen'],
        'vacios_detectados' => is_array($row) && $row['vacios_detectados'] !== null
            ? (int) $row['vacios_detectados']
            : $validated['vacios_detectados'],
        'caracteres' => mb_strlen($savedResumen, 'UTF-8'),
        'resumen' => $savedResumen,
        'fecha_creacion' => $savedFecha,
    ];
}

function preverix_api_informe_dispatch(): never
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        preverix_api_informe_json_response(405, ['error' => 'Método no permitido. Use POST.']);
    }

    $https = in_array(strtolower($_SERVER['HTTPS'] ?? ''), ['on', '1'], true);
    $isLoopbackAddr = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    $loopback = $isLoopbackAddr
        && (
            preg_match('/\A(?:localhost|127\.0\.0\.1|\[::1\])(?::[0-9]+)?\z/i', $_SERVER['HTTP_HOST'] ?? '') === 1
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
        );
    if (!$https && !$loopback) {
        preverix_api_informe_json_response(403, ['error' => 'La API requiere HTTPS fuera del servidor local.']);
    }

    try {
        $settings = preverix_read_env_file(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env');
        $configuredToken = $settings['PREVERIX_N8N_TOKEN'] ?? '';
        if ($configuredToken === '') {
            error_log('PREVERIX API informe: falta PREVERIX_N8N_TOKEN en .env.');
            preverix_api_informe_json_response(503, ['error' => 'La API de informes no está configurada.']);
        }

        if (!preverix_api_authorization_is_valid(preverix_api_authorization_header(), $configuredToken)) {
            header('WWW-Authenticate: Bearer realm="PREVERIX"');
            preverix_api_informe_json_response(401, ['error' => 'Autenticación Bearer inválida o ausente.']);
        }

        $contentType = trim((string) ($_SERVER['CONTENT_TYPE'] ?? ($_SERVER['HTTP_CONTENT_TYPE'] ?? '')));
        if ($contentType === '' || preg_match('~\Aapplication/(?:[a-z0-9.+-]+\+)?json(?:\s*;.*)?\z~i', $contentType) !== 1) {
            preverix_api_informe_json_response(415, ['error' => 'Content-Type no soportado. Use application/json.']);
        }

        $rawBody = file_get_contents('php://input', false, null, 0, PREVERIX_INFORME_MAX_BODY_BYTES + 1);
        if ($rawBody === false) {
            throw new RuntimeException('No se pudo leer el flujo de entrada.');
        }

        $validated = preverix_api_informe_validar_payload($rawBody, $_GET['entorno'] ?? null);
        $pdo = preverix_db_connect($validated['entorno']);
        $saved = preverix_api_informe_guardar($pdo, $validated['entorno'], $validated);

        preverix_api_informe_json_response(201, [
            'ok' => true,
            'informe' => $saved,
        ]);
    } catch (PreverixInformeHttpException $exception) {
        preverix_api_informe_json_response($exception->httpStatus, ['error' => $exception->getMessage()]);
    } catch (Throwable $exception) {
        error_log('PREVERIX API informe: ' . get_class($exception) . ' - ' . $exception->getMessage());
        preverix_api_informe_json_response(503, ['error' => 'No fue posible guardar el informe de auditoría.']);
    }
}

if (!defined('PREVERIX_API_INFORME_LIBRARY_ONLY') || PREVERIX_API_INFORME_LIBRARY_ONLY !== true) {
    preverix_api_informe_dispatch();
}

<?php
declare(strict_types=1);
require_once __DIR__ . '/database.php';

final class PreverixLlmException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly bool $fallbackEligible = false,
        public readonly ?int $httpStatus = null,
        public readonly int|string|null $providerCode = null,
        public readonly ?string $providerStatus = null,
        public readonly ?string $providerMessage = null
    ) { parent::__construct($message); }
}

function preverix_llm_limit(string $text, int $limit): string
{
    $suffix = ' [truncado]';
    return mb_strlen($text, 'UTF-8') <= $limit ? $text
        : mb_substr($text, 0, $limit - mb_strlen($suffix, 'UTF-8'), 'UTF-8') . $suffix;
}

/** Solo produce texto seguro; nunca devuelve el cuerpo HTTP, cabeceras ni contexto adjuntos. */
function preverix_llm_redact(string $message, array $settings, string $prompt, string $source): string
{
    if (!mb_check_encoding($message, 'UTF-8')) { return '[detalle con codificación inválida omitido]'; }
    $replacements = [];
    foreach ($settings as $name => $value) {
        if (!is_string($value) || $value === '' || !preg_match('/key|token|password|passwd|secret|credential/i', (string)$name)) { continue; }
        // Algunos proveedores reflejan valores escapados en JSON o en una URL.
        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        foreach ([$value, rawurlencode($value), urlencode($value), substr($encoded, 1, -1)] as $variant) {
            $replacements[$variant] = '[SECRETO OMITIDO]';
        }
    }
    $message = strtr($message, $replacements);
    $message = preg_replace('/[\p{C}]/u', ' ', $message) ?? '';
    $message = trim(preg_replace('/\s+/u', ' ', $message) ?? '');

    // Omitir el detalle entero si refleja contexto: no intentar publicar un extracto dudoso.
    $words = static function(string $text): array {
        preg_match_all('/[\p{L}\p{N}_-]+/u', mb_strtolower($text, 'UTF-8'), $matches);
        return $matches[0];
    };
    $messageWords = ' ' . implode(' ', $words($message)) . ' ';
    foreach ([[$source, 8], [$prompt, 24]] as [$input, $minimum]) {
        if ($input === '') { continue; }
        $inputWords = $words($input);
        $normalizedInput = implode(' ', $inputWords);
        if (str_contains($message, $input)
            || ($normalizedInput !== '' && str_contains($messageWords, ' ' . $normalizedInput . ' '))) {
            return '[contenido de la solicitud omitido]';
        }
        for ($n = 2; $n <= 3; $n++) {
            for ($i = 0; $i + $n <= count($inputWords); $i++) {
                $fragment = implode(' ', array_slice($inputWords, $i, $n));
                if (mb_strlen($fragment, 'UTF-8') >= $minimum && str_contains($messageWords, ' ' . $fragment . ' ')) {
                    return '[contenido de la solicitud omitido]';
                }
            }
        }
    }

    $patterns = [
        '~\b(?:https?://|www\.)\S+~iu',
        '~\b(?:AIza[A-Za-z0-9_-]{20,}|gsk_[A-Za-z0-9_-]+|sk-[A-Za-z0-9_-]+)\b~u',
        '~\bBearer\s+\S+~iu',
        '~[\w.+-]+@[\w.-]+\.[\p{L}]{2,}~u',
        '~(?<!\w)\+?\d[\d ()-]{6,}\d(?!\w)~u',
        // Ante una carga o credencial etiquetada, omitir todo el segmento restante.
        '~\b(?:authorization|x-goog-api-key|api[_-]?key|password|passwd|token|secret|prompt|texto_fuente|systemInstruction|contents|messages)["\x27]?\s*[:=].*~iu',
    ];
    $message = preg_replace($patterns, '[DATO OMITIDO]', $message) ?? '[detalle omitido]';
    // Conservar rutas técnicas entre comillas; omitir valores libres que podrían ser datos.
    $technical = '~\A(?:generationConfig|generation_config|responseJsonSchema|response_json_schema|responseMimeType|response_mime_type|response_format|json_schema|failed_generation|reasoning_effort|max_completion_tokens|temperature|systemInstruction|contents|parts|text|model|properties|items|required|type|enum|maxItems|minItems|minLength|maxLength|additionalProperties|afirmaciones|instrucciones_detectadas|sujeto_tipo|sujeto|atributo|valor|texto_literal|idioma|traduccion_es|es_inferencia|es_vacante)(?:\.[A-Za-z0-9_$-]+|\[[0-9]+\])*\z~D';
    $message = preg_replace_callback('~(["\x27\x60])(.+?)\1~u',
        static fn(array $match): string => preg_match($technical, $match[2]) ? $match[0] : '[VALOR OMITIDO]', $message) ?? '[detalle omitido]';
    return $message;
}

/** Construye el diagnóstico permitido, sin conservar error.details ni el cuerpo original. */
function preverix_llm_http_error(string $provider, int $status, string $raw, array $settings, string $prompt, string $source): PreverixLlmException
{
    $response = json_decode($raw, true);
    $error = is_array($response) && is_array($response['error'] ?? null) ? $response['error'] : [];
    $clean = static fn(string $value): string => preverix_llm_redact($value, $settings, $prompt, $source);
    $identifier = static function(mixed $value) use ($clean): ?string {
        if (!is_string($value)) { return null; }
        $value = $clean($value);
        return preg_match('/\A(?:[A-Za-z][A-Za-z0-9_]{0,47}|[0-9]{1,6})\z/D', $value) ? $value : null;
    };
    $code = is_int($error['code'] ?? null) ? $error['code'] : $identifier($error['code'] ?? null);
    // Groq usa type en algunos errores donde Gemini proporciona status.
    $providerStatus = $identifier($error['status'] ?? null) ?? $identifier($error['type'] ?? null);
    $detail = is_string($error['message'] ?? null) ? $clean($error['message']) : '';
    $detail = preverix_llm_limit($detail === '' ? 'El proveedor no devolvió un detalle JSON utilizable.' : $detail, 300);
    $label = $provider === 'gemini' ? 'Gemini' : 'Groq';
    $message = "$label rechazó la solicitud (HTTP $status";
    if ($code !== null) { $message .= "; código $code"; }
    if ($providerStatus !== null) { $message .= "; estado $providerStatus"; }
    $message = preverix_llm_limit($message . '). Detalle: ' . $detail, 500);
    $quotaExhausted = $status === 429
        && preg_match('/(?:PerDay|per_day|daily|quota|tokens?\s+per\s+day|requests?\s+per\s+day)/i', $raw) === 1;
    $fallbackEligible = $provider === 'groq' && ($status === 503 || $quotaExhausted);
    return new PreverixLlmException($message, $fallbackEligible, $status, $code, $providerStatus, $detail);
}

function preverix_llm_settings(): array
{
    $path = dirname(__DIR__) . '/.env';
    return is_readable($path) ? preverix_read_env_file($path) : [];
}

function preverix_llm_model_is_valid(string $provider, string $model): bool
{
    if ($provider === 'groq') {
        return preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._-]*(?:\/[a-zA-Z0-9][a-zA-Z0-9._-]*)?\z/', $model) === 1;
    }
    if ($provider === 'gemini') {
        return preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._-]*\z/', $model) === 1;
    }
    return false;
}

function preverix_llm_provider_order(array $settings): array
{
    $providers = [];
    foreach (['groq', 'gemini'] as $provider) {
        $prefix = strtoupper($provider);
        if (!empty($settings[$prefix . '_API_KEY']) && !empty($settings[$prefix . '_MODEL'])) {
            $providers[] = $provider;
        }
    }
    return $providers;
}

function preverix_llm_prompt(string $version): string
{
    if (!preg_match('/\Aextractor_v[1-9][0-9]*\.md\z/', $version)) { throw new InvalidArgumentException('Versión de prompt inválida.'); }
    $path = dirname(__DIR__) . '/prompts/' . $version;
    if (!is_readable($path)) { throw new InvalidArgumentException('Primero guarde el prompt redactado por el equipo.'); }
    $text = file_get_contents($path);
    if (trim($text) === '') { throw new InvalidArgumentException('El prompt está vacío.'); }
    return $text;
}

/**
 * Proyecta el esquema estructural enviado a los motores de constrained decoding (Groq strict y Gemini)
 * sin restricciones de cardinalidad/longitud (maxItems/minLength/maxLength) que provocan rechazos HTTP 400;
 * PHP conserva la validación íntegra y estricta contra extractor-schema.json en preverix_vr1_esquema().
 */
function preverix_llm_wire_schema(array $schema): array
{
    $projected = [];
    foreach (['type', 'required', 'enum', 'additionalProperties'] as $key) {
        if (array_key_exists($key, $schema)) {
            $projected[$key] = $schema[$key];
        }
    }
    if (isset($schema['properties']) && is_array($schema['properties'])) {
        $projected['properties'] = [];
        foreach ($schema['properties'] as $prop => $child) {
            $projected['properties'][$prop] = is_array($child) ? preverix_llm_wire_schema($child) : $child;
        }
    }
    if (isset($schema['items']) && is_array($schema['items'])) {
        $projected['items'] = preverix_llm_wire_schema($schema['items']);
    }
    return $projected;
}

function preverix_llm_gemini_schema(array $schema): array
{
    return preverix_llm_wire_schema($schema);
}

function preverix_llm_groq_payload(string $model, string $prompt, string $data, array $wireSchema): array
{
    $body = [
        'model' => $model,
        'temperature' => 0,
        'max_completion_tokens' => 4096,
        'messages' => [
            ['role' => 'system', 'content' => $prompt],
            ['role' => 'user', 'content' => $data],
        ],
        'response_format' => [
            'type' => 'json_schema',
            'json_schema' => [
                'name' => 'preverix_extractor',
                'strict' => true,
                'schema' => $wireSchema,
            ],
        ],
    ];
    if (str_starts_with($model, 'openai/gpt-oss-')) {
        $body['reasoning_effort'] = 'low';
    }
    return $body;
}

function preverix_llm_call(array $settings, string $provider, string $prompt, string $text): string
{
    $prefix = strtoupper($provider);
    $key = $settings[$prefix . '_API_KEY'] ?? '';
    $model = $settings[$prefix . '_MODEL'] ?? '';
    if ($key === '' || !preverix_llm_model_is_valid($provider, $model)) {
        throw new InvalidArgumentException("Configure {$prefix}_API_KEY y {$prefix}_MODEL en el .env local.");
    }
    $schema = json_decode(file_get_contents(__DIR__ . '/extractor-schema.json'), true, 64, JSON_THROW_ON_ERROR);
    $wireSchema = preverix_llm_wire_schema($schema);
    // El texto de terceros viaja separado del prompt del equipo.
    $data = json_encode(['texto_fuente' => $text], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    if ($provider === 'gemini') {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent';
        $headers = ['Content-Type: application/json', 'x-goog-api-key: ' . $key];
        $body = ['systemInstruction' => ['parts' => [['text' => $prompt]]],
            'contents' => [['role' => 'user', 'parts' => [['text' => $data]]]],
            'generationConfig' => ['responseMimeType' => 'application/json', 'responseJsonSchema' => $wireSchema]];
    } elseif ($provider === 'groq') {
        $url = 'https://api.groq.com/openai/v1/chat/completions';
        $headers = ['Content-Type: application/json', 'Authorization: Bearer ' . $key];
        $body = preverix_llm_groq_payload($model, $prompt, $data, $wireSchema);
    } else { throw new InvalidArgumentException('Proveedor no admitido.'); }
    $curl = curl_init($url);
    curl_setopt_array($curl, [CURLOPT_POST => true, CURLOPT_HTTPHEADER => $headers,
        CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 60,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_FOLLOWLOCATION => false, CURLOPT_SSL_VERIFYPEER => true]);
    $raw = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if ($raw === false) { throw new PreverixLlmException('No se confirmó la respuesta del proveedor. El intento cuenta para el presupuesto; no se reenvió automáticamente.'); }
    if ($status < 200 || $status >= 300) {
        throw preverix_llm_http_error($provider, $status, $raw, $settings, $prompt, $text);
    }
    $response = json_decode($raw, true);
    if ($provider === 'gemini') {
        if (($response['candidates'][0]['finishReason'] ?? '') !== 'STOP') {
            throw new PreverixLlmException('Gemini no completó la respuesta; no se guardaron afirmaciones.');
        }
        $output = implode('', array_column($response['candidates'][0]['content']['parts'] ?? [], 'text'));
    } else {
        if (($response['choices'][0]['finish_reason'] ?? '') !== 'stop') { throw new PreverixLlmException('Groq no completó la respuesta; no se guardaron afirmaciones.'); }
        $output = $response['choices'][0]['message']['content'] ?? '';
    }
    if (!is_string($output) || trim($output) === '') { throw new PreverixLlmException('El proveedor no devolvió contenido JSON.'); }
    return $output;
}

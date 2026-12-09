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

/**
 * Carga una versión del prompt del Agente Estratega R01 (Día 5, Ruta A).
 */
function preverix_llm_estratega_prompt(string $version = 'estratega_v1.md'): string
{
    if (!preg_match('/\Aestratega_v[1-9][0-9]*\.md\z/', $version)) {
        throw new InvalidArgumentException('Versión de prompt del estratega inválida.');
    }
    $path = dirname(__DIR__) . '/prompts/' . $version;
    if (!is_readable($path)) {
        throw new InvalidArgumentException('Primero guarde el prompt estratega_v1.md redactado por el equipo.');
    }
    $text = file_get_contents($path);
    if ($text === false || trim($text) === '') {
        throw new InvalidArgumentException('El prompt del estratega está vacío.');
    }
    return $text;
}

/**
 * Lista cerrada de las 4 únicas herramientas de solo lectura permitidas al agente (Documento 5 §4.1).
 *
 * @return list<string>
 */
function preverix_llm_agent_tool_names(): array
{
    return ['buscar_cargos', 'ver_afirmaciones', 'ver_vacios', 'ver_expediente'];
}

/**
 * Declaraciones de herramientas en formato OpenAI/Groq tools.
 * Usa stdClass vacío para parámetros sin propiedades de modo que serialicen como {} y nunca [].
 *
 * @return list<array<string, mixed>>
 */
function preverix_llm_groq_tools(): array
{
    return [
        [
            'type' => 'function',
            'function' => [
                'name' => 'ver_expediente',
                'description' => 'Consulta la ficha activa del expediente (cliente, país, oferta, ruta, objetivo, idiomas, decisiones, organización y canales oficiales registrados con sus códigos) y las acciones/hitos R01 con su estado. Solo lectura.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => new stdClass(),
                    'additionalProperties' => false,
                ],
            ],
        ],
        [
            'type' => 'function',
            'function' => [
                'name' => 'ver_vacios',
                'description' => 'Ejecuta el auditor determinista (sin IA) sobre las 9 celdas M1–M9 y devuelve estado de cada celda, vacíos detectados con motivo y tarea correctiva (o frase obligatoria de cierre). Solo lectura.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => new stdClass(),
                    'additionalProperties' => false,
                ],
            ],
        ],
        [
            'type' => 'function',
            'function' => [
                'name' => 'buscar_cargos',
                'description' => 'Busca cargos del directorio por familia (compras_bienes, materiales_almacenes, usuario_tecnico, contratos), nivel (gerencia, jefatura, profesional) y titularidad. Solo lectura.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'familia' => [
                            'type' => 'string',
                            'description' => 'Opcional: compras_bienes, materiales_almacenes, usuario_tecnico o contratos. Omitir para todas.',
                            'enum' => ['compras_bienes', 'materiales_almacenes', 'usuario_tecnico', 'contratos'],
                        ],
                        'nivel' => [
                            'type' => 'string',
                            'description' => 'Opcional: gerencia, jefatura o profesional. Omitir para todos.',
                            'enum' => ['gerencia', 'jefatura', 'profesional'],
                        ],
                        'solo_sin_titular' => [
                            'type' => 'boolean',
                            'description' => 'Si es true, filtra cargos sin vínculo titular aprobado documentado.',
                        ],
                    ],
                    'additionalProperties' => false,
                ],
            ],
        ],
        [
            'type' => 'function',
            'function' => [
                'name' => 'ver_afirmaciones',
                'description' => 'Devuelve las afirmaciones activas aprobadas de un cargo, persona o afirmación por su código (p. ej. DEMO-CAR-001, DEMO-PER-001, DEMO-AFI-006 o DEMO-D4-AFI-...), con estado de evidencia E, vigencia V, fuente y fechas. Solo lectura.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'codigo' => [
                            'type' => 'string',
                            'description' => 'Código del cargo, persona o afirmación a consultar.',
                        ],
                    ],
                    'required' => ['codigo'],
                    'additionalProperties' => false,
                ],
            ],
        ],
    ];
}

/**
 * Declaraciones de funciones para Gemini v1beta (tools.functionDeclarations, sin additionalProperties).
 *
 * @return list<array<string, mixed>>
 */
function preverix_llm_gemini_tools(): array
{
    return [
        [
            'functionDeclarations' => [
                [
                    'name' => 'ver_expediente',
                    'description' => 'Consulta la ficha activa del expediente (cliente, país, oferta, ruta, objetivo, idiomas, decisiones, organización y canales oficiales con sus códigos) y las acciones/hitos R01 con su estado. Solo lectura.',
                ],
                [
                    'name' => 'ver_vacios',
                    'description' => 'Ejecuta el auditor determinista (sin IA) sobre las 9 celdas M1–M9 y devuelve estado de cada celda, vacíos detectados con motivo y tarea correctiva (o frase obligatoria de cierre). Solo lectura.',
                ],
                [
                    'name' => 'buscar_cargos',
                    'description' => 'Busca cargos del directorio por familia, nivel y titularidad. Solo lectura.',
                    'parameters' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'familia' => [
                                'type' => 'STRING',
                                'description' => 'Opcional: compras_bienes, materiales_almacenes, usuario_tecnico o contratos.',
                                'enum' => ['compras_bienes', 'materiales_almacenes', 'usuario_tecnico', 'contratos'],
                            ],
                            'nivel' => [
                                'type' => 'STRING',
                                'description' => 'Opcional: gerencia, jefatura o profesional.',
                                'enum' => ['gerencia', 'jefatura', 'profesional'],
                            ],
                            'solo_sin_titular' => [
                                'type' => 'BOOLEAN',
                                'description' => 'Si es true, devuelve solo cargos sin titular documentado.',
                            ],
                        ],
                    ],
                ],
                [
                    'name' => 'ver_afirmaciones',
                    'description' => 'Devuelve las afirmaciones activas aprobadas de un cargo, persona o afirmación por su código, con estado E, vigencia V, fuente y fechas. Solo lectura.',
                    'parameters' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'codigo' => [
                                'type' => 'STRING',
                                'description' => 'Código del cargo, persona o afirmación a consultar.',
                            ],
                        ],
                        'required' => ['codigo'],
                    ],
                ],
            ],
        ],
    ];
}

/**
 * Construye el payload de chat con herramientas para Groq (Ruta A).
 *
 * @param list<array<string, mixed>> $messages
 * @return array<string, mixed>
 */
function preverix_llm_groq_agent_payload(string $model, array $messages, bool $allowTools = true): array
{
    $body = [
        'model' => $model,
        'temperature' => 0,
        'max_completion_tokens' => 4096,
        'messages' => $messages,
        'tools' => preverix_llm_groq_tools(),
        'tool_choice' => $allowTools ? 'auto' : 'none',
    ];
    if (str_starts_with($model, 'openai/gpt-oss-')) {
        $body['reasoning_effort'] = 'low';
    }
    return $body;
}

/**
 * Construye el payload de chat con herramientas para Gemini (Ruta A).
 *
 * @param list<array<string, mixed>> $contents
 * @return array<string, mixed>
 */
function preverix_llm_gemini_agent_payload(string $prompt, array $contents, bool $allowTools = true): array
{
    return [
        'systemInstruction' => ['parts' => [['text' => $prompt]]],
        'contents' => $contents,
        'tools' => preverix_llm_gemini_tools(),
        'toolConfig' => [
            'functionCallingConfig' => [
                'mode' => $allowTools ? 'AUTO' : 'NONE',
            ],
        ],
        'generationConfig' => [
            'temperature' => 0,
        ],
    ];
}

/**
 * Ejecuta una petición POST JSON HTTPS hacia Groq o Gemini aplicando la política de errores saneados.
 *
 * @param list<string> $headers
 * @param array<string, mixed> $body
 * @return array<string, mixed>
 */
function preverix_llm_agent_http_post(
    string $provider,
    string $url,
    array $headers,
    array $body,
    array $settings,
    string $prompt,
    string $userMessage
): array {
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $raw = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($raw === false) {
        throw new PreverixLlmException('No se confirmó la respuesta del proveedor durante la consulta del agente. El intento cuenta para el presupuesto; no se reenvió automáticamente.');
    }
    if ($status < 200 || $status >= 300) {
        throw preverix_llm_http_error($provider, $status, $raw, $settings, $prompt, $userMessage);
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        throw new PreverixLlmException('El proveedor devolvió una respuesta no estructurada.');
    }
    return $decoded;
}

/**
 * Ciclo de herramientas de solo lectura para el Agente Estratega R01 (Ruta A).
 * Expone únicamente buscar_cargos, ver_afirmaciones, ver_vacios y ver_expediente a través de $toolExecutor.
 *
 * @param callable(string, array<string, mixed>): array<string, mixed> $toolExecutor
 * @param ?callable(string, string, array<string, mixed>): array<string, mixed> $httpTransport
 * @return array{provider: string, model: string, text: string, tool_calls: list<array<string, mixed>>, rounds: int}
 */
function preverix_llm_agent_run(
    array $settings,
    string $provider,
    string $prompt,
    string $userMessage,
    callable $toolExecutor,
    int $maxRounds = 6,
    ?callable $httpTransport = null
): array {
    $prefix = strtoupper($provider);
    $key = $settings[$prefix . '_API_KEY'] ?? '';
    $model = $settings[$prefix . '_MODEL'] ?? '';
    if ($key === '' || !preverix_llm_model_is_valid($provider, $model)) {
        throw new InvalidArgumentException("Configure {$prefix}_API_KEY y {$prefix}_MODEL en el .env local.");
    }
    if (!in_array($provider, ['groq', 'gemini'], true)) {
        throw new InvalidArgumentException('Proveedor no admitido para el agente estratega.');
    }
    if (mb_strlen($prompt . $userMessage, 'UTF-8') > 8000) {
        throw new InvalidArgumentException('CONTEXTO_EXCEDE_8000: el prompt del estratega y la consulta superan 8000 caracteres.');
    }

    $allowedTools = preverix_llm_agent_tool_names();
    $executedCalls = [];
    $maxRounds = max(2, min(8, $maxRounds));

    $sendRequest = static function (array $body) use ($provider, $model, $key, $settings, $prompt, $userMessage, $httpTransport): array {
        if ($httpTransport !== null) {
            return $httpTransport($provider, $model, $body);
        }
        if ($provider === 'gemini') {
            $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent';
            $headers = ['Content-Type: application/json', 'x-goog-api-key: ' . $key];
        } else {
            $url = 'https://api.groq.com/openai/v1/chat/completions';
            $headers = ['Content-Type: application/json', 'Authorization: Bearer ' . $key];
        }
        return preverix_llm_agent_http_post($provider, $url, $headers, $body, $settings, $prompt, $userMessage);
    };

    $dispatchTool = static function (string $name, mixed $rawArgs) use ($allowedTools, $toolExecutor, &$executedCalls): array {
        $args = is_array($rawArgs) ? $rawArgs : [];
        if (!in_array($name, $allowedTools, true)) {
            $result = [
                'ok' => false,
                'error' => 'Herramienta rechazada: el agente es estrictamente de solo lectura y solo puede invocar buscar_cargos, ver_afirmaciones, ver_vacios y ver_expediente.',
            ];
        } else {
            try {
                $result = $toolExecutor($name, $args);
            } catch (Throwable $e) {
                $result = [
                    'ok' => false,
                    'error' => preverix_llm_limit($e->getMessage(), 240),
                ];
            }
        }
        $executedCalls[] = [
            'orden' => count($executedCalls) + 1,
            'herramienta' => $name,
            'argumentos' => $args,
            'resultado' => $result,
        ];
        return $result;
    };

    if ($provider === 'groq') {
        $messages = [
            ['role' => 'system', 'content' => $prompt],
            ['role' => 'user', 'content' => $userMessage],
        ];
        for ($round = 1; $round <= $maxRounds; $round++) {
            $allowTools = $round < $maxRounds;
            $response = $sendRequest(preverix_llm_groq_agent_payload($model, $messages, $allowTools));
            $choice = $response['choices'][0] ?? null;
            if (!is_array($choice)) {
                throw new PreverixLlmException('Groq no devolvió opciones de respuesta en el ciclo del agente.');
            }
            $msg = is_array($choice['message'] ?? null) ? $choice['message'] : [];
            $toolCalls = is_array($msg['tool_calls'] ?? null) ? $msg['tool_calls'] : [];

            if ($toolCalls !== [] && $allowTools) {
                $cleanCalls = [];
                foreach ($toolCalls as $idx => $tc) {
                    $callId = is_string($tc['id'] ?? null) && $tc['id'] !== '' ? $tc['id'] : ('call_' . $round . '_' . $idx);
                    $fnName = (string) ($tc['function']['name'] ?? '');
                    $fnArgsRaw = (string) ($tc['function']['arguments'] ?? '{}');
                    $cleanCalls[] = [
                        'id' => $callId,
                        'type' => 'function',
                        'function' => [
                            'name' => $fnName,
                            'arguments' => $fnArgsRaw,
                        ],
                    ];
                }
                $messages[] = [
                    'role' => 'assistant',
                    'content' => is_string($msg['content'] ?? null) ? $msg['content'] : '',
                    'tool_calls' => $cleanCalls,
                ];
                foreach ($cleanCalls as $tc) {
                    $fnName = $tc['function']['name'];
                    $decodedArgs = json_decode($tc['function']['arguments'], true);
                    $toolOut = $dispatchTool($fnName, is_array($decodedArgs) ? $decodedArgs : []);
                    $messages[] = [
                        'role' => 'tool',
                        'tool_call_id' => $tc['id'],
                        'name' => $fnName,
                        'content' => json_encode($toolOut, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    ];
                }
                continue;
            }

            $finishReason = (string) ($choice['finish_reason'] ?? '');
            $content = is_string($msg['content'] ?? null) ? trim($msg['content']) : '';
            if ($content === '' || !in_array($finishReason, ['stop', 'tool_calls'], true)) {
                throw new PreverixLlmException('Groq no completó la respuesta final del agente estratega.');
            }
            return [
                'provider' => 'groq',
                'model' => $model,
                'text' => $content,
                'tool_calls' => $executedCalls,
                'rounds' => $round,
            ];
        }
        throw new PreverixLlmException('El agente superó el máximo de rondas de herramientas sin concluir.');
    }

    // Proveedor Gemini (respaldo ante HTTP 503 o cuota de Groq, o directo si Groq no está configurado)
    $contents = [
        ['role' => 'user', 'parts' => [['text' => $userMessage]]],
    ];
    for ($round = 1; $round <= $maxRounds; $round++) {
        $allowTools = $round < $maxRounds;
        $response = $sendRequest(preverix_llm_gemini_agent_payload($prompt, $contents, $allowTools));
        $candidate = $response['candidates'][0] ?? null;
        if (!is_array($candidate)) {
            throw new PreverixLlmException('Gemini no devolvió candidatos en el ciclo del agente.');
        }
        $modelContent = is_array($candidate['content'] ?? null) ? $candidate['content'] : [];
        $parts = is_array($modelContent['parts'] ?? null) ? $modelContent['parts'] : [];

        $functionCalls = [];
        foreach ($parts as $part) {
            if (is_array($part) && isset($part['functionCall']) && is_array($part['functionCall'])) {
                $functionCalls[] = $part['functionCall'];
            }
        }

        if ($functionCalls !== [] && $allowTools) {
            // Reenviar content íntegro preserva thoughtSignature en modelos Gemini 2.5.
            $contents[] = [
                'role' => is_string($modelContent['role'] ?? null) ? $modelContent['role'] : 'model',
                'parts' => $parts,
            ];
            $responseParts = [];
            foreach ($functionCalls as $fc) {
                $fnName = (string) ($fc['name'] ?? '');
                $fnArgs = is_array($fc['args'] ?? null) ? $fc['args'] : [];
                $toolOut = $dispatchTool($fnName, $fnArgs);
                $responseParts[] = [
                    'functionResponse' => [
                        'name' => $fnName,
                        'response' => $toolOut,
                    ],
                ];
            }
            $contents[] = [
                'role' => 'user',
                'parts' => $responseParts,
            ];
            continue;
        }

        $finishReason = (string) ($candidate['finishReason'] ?? '');
        $textChunks = [];
        foreach ($parts as $part) {
            if (is_array($part) && empty($part['thought']) && is_string($part['text'] ?? null)) {
                $textChunks[] = $part['text'];
            }
        }
        $content = trim(implode('', $textChunks));
        if ($content === '' || ($finishReason !== '' && !in_array($finishReason, ['STOP', 'MAX_TOKENS'], true))) {
            throw new PreverixLlmException('Gemini no completó la respuesta final del agente estratega.');
        }
        return [
            'provider' => 'gemini',
            'model' => $model,
            'text' => $content,
            'tool_calls' => $executedCalls,
            'rounds' => $round,
        ];
    }
    throw new PreverixLlmException('El agente superó el máximo de rondas de herramientas sin concluir.');
}

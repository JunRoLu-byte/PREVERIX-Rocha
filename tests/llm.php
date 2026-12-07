<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/llm.php';

// Solo fixtures sintéticos: no se lee .env, no se conecta a MySQL ni se llama a proveedores.
$checks = 0;
function llm_check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) { throw new RuntimeException('FALLÓ: ' . $label); }
    $checks++;
    echo "PASS: $label\n";
}
function llm_fixture(array $error, array $settings = [], string $prompt = '', string $source = '', string $provider = 'gemini', int $status = 400): PreverixLlmException
{
    return preverix_llm_http_error($provider, $status,
        json_encode(['error' => $error], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $settings, $prompt, $source);
}

llm_check(preverix_llm_provider_order(['GROQ_API_KEY' => 'fixture', 'GROQ_MODEL' => 'fixture', 'GEMINI_API_KEY' => 'fixture', 'GEMINI_MODEL' => 'fixture'])
    === ['groq', 'gemini'], 'Groq se selecciona como principal cuando ambas APIs están configuradas');
llm_check(preverix_llm_provider_order(['GEMINI_API_KEY' => 'fixture', 'GEMINI_MODEL' => 'fixture'])
    === ['gemini'], 'Gemini se usa directamente cuando Groq no está configurado');
llm_check(preverix_llm_provider_order(['GROQ_API_KEY' => 'fixture', 'GROQ_MODEL' => 'fixture'])
    === ['groq'], 'Groq queda disponible aunque Gemini no esté configurado');
llm_check(preverix_llm_provider_order([]) === [], 'sin configuración no se declara proveedor disponible');
llm_check(preverix_llm_model_is_valid('groq', 'openai/gpt-oss-20b'), 'Groq admite modelos con namespace');
llm_check(!preverix_llm_model_is_valid('groq', 'openai/../model'), 'Groq rechaza segmentos de modelo inválidos');

$e = llm_fixture(['code' => 400, 'status' => 'INVALID_ARGUMENT',
    'message' => 'Invalid JSON payload. Unknown name "responseJsonSchema" at generationConfig.']);
llm_check($e->httpStatus === 400 && $e->providerCode === 400 && $e->providerStatus === 'INVALID_ARGUMENT', 'conserva HTTP, código y estado de Gemini');
llm_check(str_contains($e->getMessage(), 'responseJsonSchema') && str_contains($e->getMessage(), 'generationConfig'), 'conserva campos técnicos útiles en el mensaje visible');
llm_check(str_contains($e->getMessage(), 'HTTP 400') && str_contains($e->getMessage(), 'INVALID_ARGUMENT'), 'el motivo visible incluye los identificadores');
llm_check(!$e->fallbackEligible, 'HTTP 400 no habilita contingencia');

$e = llm_fixture(['code' => 400, 'status' => 'FAILED_PRECONDITION', 'message' => 'Billing is not enabled for this project.']);
llm_check($e->providerStatus === 'FAILED_PRECONDITION' && str_contains($e->providerMessage, 'Billing'), 'distingue un prerrequisito del proyecto');
$e = llm_fixture(['message' => 'Schema produces a constraint with too many states; reduce maxItems.']);
llm_check(str_contains($e->providerMessage, 'too many states') && str_contains($e->providerMessage, 'maxItems'), 'conserva la explicación de complejidad del esquema');

$settings = ['GEMINI_API_KEY' => 'fixture-google-private-123', 'GROQ_API_KEY' => 'fixture-groq-private-456',
    'PREVERIX_DB_DEMO_PASSWORD' => 'fixture/db+password!', 'N8N_CALLBACK_TOKEN' => 'fixture-callback-private-789'];
$message = 'Invalid parameter. ' . implode(' ', $settings) . ' ' . rawurlencode($settings['PREVERIX_DB_DEMO_PASSWORD']);
$e = llm_fixture(['code' => 400, 'status' => 'INVALID_ARGUMENT', 'message' => $message], $settings);
$safe = $e->getMessage() . json_encode([$e->providerCode, $e->providerStatus, $e->providerMessage]);
foreach ($settings as $name => $value) {
    llm_check(!str_contains($safe, $value) && !str_contains($safe, rawurlencode($value)), 'enmascara el secreto sintético ' . $name);
}
$escaped = substr(json_encode($settings['PREVERIX_DB_DEMO_PASSWORD']), 1, -1);
$e = llm_fixture(['message' => 'Invalid credential: ' . $escaped], $settings);
llm_check(!str_contains($e->getMessage(), $escaped), 'enmascara secretos escapados como JSON');

$e = llm_fixture(['message' => 'Invalid request: Bearer fixture-unconfigured-token']);
llm_check(!str_contains($e->providerMessage, 'fixture-unconfigured-token'), 'enmascara Bearer aunque no figure en configuración');
$e = llm_fixture(['message' => 'Invalid key: AIza' . str_repeat('x', 35)]);
llm_check(!str_contains($e->providerMessage, str_repeat('x', 35)), 'enmascara formatos conocidos de claves');
$e = llm_fixture(['message' => 'Contact fixture@example.invalid or +51 999 888 777 at https://example.invalid/private?key=fixture']);
llm_check(!str_contains($e->providerMessage, 'fixture@example.invalid') && !str_contains($e->providerMessage, '999 888 777')
    && !str_contains($e->providerMessage, 'example.invalid'), 'enmascara correo, teléfono y URL');
$e = llm_fixture(['message' => 'Invalid value "DEMO Persona Confidencial" in parameter "generationConfig.responseJsonSchema".']);
llm_check(!str_contains($e->providerMessage, 'Persona Confidencial') && str_contains($e->providerMessage, 'generationConfig.responseJsonSchema'), 'omite valores citados y conserva rutas técnicas');
$e = llm_fixture(['message' => 'Invalid payload. texto_fuente: contenido privado no estructurado']);
llm_check(!str_contains($e->providerMessage, 'contenido privado'), 'omite cargas etiquetadas completas');

$source = 'DEMO Persona Confidencial trabaja en Unidad Reservada.';
$e = llm_fixture(['code' => 400, 'status' => 'INVALID_ARGUMENT', 'message' => 'Invalid content: ' . $source], [], '', $source);
llm_check($e->providerMessage === '[contenido de la solicitud omitido]' && $e->providerStatus === 'INVALID_ARGUMENT', 'omite fuente reflejada y conserva el estado');
$e = llm_fixture(['message' => 'Invalid content for PERSONA   CONFIDENCIAL'], [], '', $source);
llm_check(!str_contains($e->providerMessage, 'CONFIDENCIAL'), 'detecta fragmentos reflejados con espacios y mayúsculas distintos');
$e = llm_fixture(['message' => 'Invalid content: confidencial'], [], '', 'CONFIDENCIAL');
llm_check($e->providerMessage === '[contenido de la solicitud omitido]', 'omite también una fuente de una sola palabra con mayúsculas distintas');
$prompt = 'Instrucciones internas especialmente confidenciales para este ensayo.';
$e = llm_fixture(['message' => 'Invalid instructions: internas especialmente confidenciales'], [], $prompt);
llm_check($e->providerMessage === '[contenido de la solicitud omitido]', 'omite fragmentos reflejados del prompt');
$e = llm_fixture(['message' => 'Invalid credential.', 'details' => [['api_key' => 'fixture-details-private']]], $settings);
llm_check(!str_contains($e->getMessage() . json_encode(get_object_vars($e)), 'fixture-details-private'), 'no conserva detalles arbitrarios del proveedor');

foreach (['<html>fixture-private-body</html>', '{"error":', 'null', '{"error":"fixture-private-body"}'] as $raw) {
    $e = preverix_llm_http_error('gemini', 502, $raw, [], '', '');
    llm_check($e->httpStatus === 502 && !str_contains($e->getMessage(), 'fixture-private-body')
        && str_contains($e->getMessage(), 'detalle JSON utilizable'), 'respuesta sin error estructurado usa respaldo seguro');
}
$e = llm_fixture(['code' => ['private'], 'status' => ['private'], 'message' => ['private']]);
llm_check($e->providerCode === null && $e->providerStatus === null, 'campos de tipos incorrectos no producen errores ni se muestran');
$e = llm_fixture(['code' => '400', 'message' => 'Invalid parameter.']);
llm_check($e->providerCode === '400', 'conserva códigos numéricos enviados como texto');
$e = llm_fixture(['code' => 'fixture-google-private-123', 'status' => 'fixture-groq-private-456', 'message' => 'Invalid request.'], $settings);
llm_check($e->providerCode === null && $e->providerStatus === null, 'sanea también código y estado');
$e = llm_fixture(['message' => "Invalid\r\nrequest\twith control\0characters"]);
llm_check(!preg_match('/[\r\n\t\x00]/', $e->getMessage()), 'el diagnóstico ocupa una línea y elimina controles');
$e = llm_fixture(['code' => 'MODEL_UNAVAILABLE', 'status' => 'INVALID_ARGUMENT', 'message' => str_repeat('á', 1000)]);
llm_check(mb_strlen($e->getMessage(), 'UTF-8') <= 500 && mb_strlen($e->providerMessage, 'UTF-8') <= 300
    && mb_check_encoding($e->getMessage(), 'UTF-8') && str_contains($e->getMessage(), '[truncado]'), 'el diagnóstico cabe en motivo VARCHAR(500) sin romper UTF-8');
$e = preverix_llm_http_error('gemini', 400, "{\"error\":{\"message\":\"\xFF\"}}", [], '', '');
llm_check(str_contains($e->getMessage(), 'detalle JSON utilizable'), 'JSON con UTF-8 inválido usa respaldo seguro');

$e = llm_fixture(['code' => 'model_not_found', 'type' => 'invalid_request_error', 'message' => 'The model is not available.'], [], '', '', 'groq', 404);
llm_check($e->providerCode === 'model_not_found' && $e->providerStatus === 'invalid_request_error'
    && str_contains($e->getMessage(), 'Groq'), 'conserva el código y type de Groq');
$e = llm_fixture(['code' => 429, 'status' => 'RESOURCE_EXHAUSTED', 'message' => 'Daily quota exceeded.'], [], '', '', 'gemini', 429);
llm_check(!$e->fallbackEligible, 'Gemini secundario no inicia otra contingencia por cuota');
$e = llm_fixture(['code' => 429, 'status' => 'RESOURCE_EXHAUSTED', 'message' => 'Rate limit exceeded per minute.'], [], '', '', 'groq', 429);
llm_check(!$e->fallbackEligible, '429 por frecuencia no habilita contingencia');
$e = llm_fixture(['code' => 503, 'status' => 'UNAVAILABLE', 'message' => 'The model is currently experiencing high demand.'], [], '', '', 'gemini', 503);
llm_check(!$e->fallbackEligible, 'HTTP 503 de Gemini secundario no inicia otra contingencia');
$e = llm_fixture(['code' => 503, 'status' => 'UNAVAILABLE', 'message' => 'Provider unavailable.'], [], '', '', 'groq', 503);
llm_check($e->fallbackEligible, 'HTTP 503 de Groq habilita contingencia a Gemini');
$e = llm_fixture(['code' => 429, 'status' => 'RESOURCE_EXHAUSTED', 'message' => 'Daily quota exceeded.'], [], '', '', 'groq', 429);
llm_check($e->fallbackEligible, 'cuota diaria confirmada de Groq habilita contingencia a Gemini');
$e = new PreverixLlmException('Fallo de transporte.');
llm_check(!$e->fallbackEligible && $e->httpStatus === null && $e->providerMessage === null, 'constructores anteriores siguen funcionando');

$fullSchema = json_decode(file_get_contents(dirname(__DIR__) . '/app/extractor-schema.json'), true, 64, JSON_THROW_ON_ERROR);
$geminiSchema = preverix_llm_gemini_schema($fullSchema);
$geminiJson = json_encode($geminiSchema, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
llm_check(!str_contains($geminiJson, 'maxItems') && !str_contains($geminiJson, 'maxLength') && !str_contains($geminiJson, 'minLength'),
    'la proyección para Gemini elimina maxItems, minLength y maxLength anidados');
llm_check(($geminiSchema['additionalProperties'] ?? null) === false
    && ($geminiSchema['required'] ?? []) === ['afirmaciones', 'instrucciones_detectadas']
    && ($geminiSchema['properties']['afirmaciones']['items']['additionalProperties'] ?? null) === false
    && ($geminiSchema['properties']['afirmaciones']['items']['required'] ?? []) === $fullSchema['properties']['afirmaciones']['items']['required'],
    'la proyección para Gemini conserva required y additionalProperties: false en raíz e ítems');
llm_check(($geminiSchema['properties']['afirmaciones']['items']['properties']['sujeto_tipo']['enum'] ?? []) === ['organizacion', 'cargo', 'persona']
    && ($geminiSchema['properties']['afirmaciones']['items']['properties']['atributo']['enum'] ?? []) === $fullSchema['properties']['afirmaciones']['items']['properties']['atributo']['enum']
    && ($geminiSchema['properties']['afirmaciones']['items']['properties']['traduccion_es']['type'] ?? []) === ['string', 'null']
    && ($geminiSchema['properties']['instrucciones_detectadas']['items']['type'] ?? '') === 'string',
    'la proyección para Gemini conserva tipos, anulabilidad y catálogos enum');
llm_check(isset($fullSchema['properties']['afirmaciones']['maxItems'])
    && isset($fullSchema['properties']['afirmaciones']['items']['properties']['texto_literal']['maxLength']),
    'extractor-schema.json mantiene intactas las restricciones estrictas para Groq y VR-1');

$wireSchema = preverix_llm_wire_schema($fullSchema);
$groqPayload = preverix_llm_groq_payload('openai/gpt-oss-120b', 'Prompt', '{"texto_fuente":"Dato"}', $wireSchema);
$groqSchemaJson = json_encode($groqPayload['response_format']['json_schema']['schema'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
llm_check($groqPayload['temperature'] === 0 && $groqPayload['max_completion_tokens'] === 4096
    && ($groqPayload['reasoning_effort'] ?? null) === 'low'
    && $groqPayload['response_format']['json_schema']['strict'] === true
    && !str_contains($groqSchemaJson, 'maxItems') && !str_contains($groqSchemaJson, 'maxLength') && !str_contains($groqSchemaJson, 'minLength'),
    'el payload de Groq para openai/gpt-oss-120b fija temperature=0, max_completion_tokens=4096, reasoning_effort=low y esquema sin cotas de longitud');
$nonOssPayload = preverix_llm_groq_payload('qwen/qwen3.8-27b', 'Prompt', '{"texto_fuente":"Dato"}', $wireSchema);
llm_check(!array_key_exists('reasoning_effort', $nonOssPayload), 'no añade reasoning_effort a modelos ajenos a openai/gpt-oss-*');

$e = llm_fixture([
    'code' => 'json_validate_failed',
    'type' => 'invalid_request_error',
    'message' => "Failed to validate JSON. Please adjust your prompt. See 'failed_generation' for more details.",
    'failed_generation' => '{"afirmaciones":[{"sujeto":"DEMO Secreto No Publicar"}]}',
], [], '', '', 'groq', 400);
llm_check(str_contains($e->getMessage(), "'failed_generation'") && !str_contains($e->getMessage(), '[VALOR OMITIDO]')
    && !str_contains($e->getMessage() . json_encode(get_object_vars($e)), 'DEMO Secreto No Publicar'),
    'conserva el identificador técnico failed_generation sin exponer el contenido de error.failed_generation');

echo "$checks comprobaciones del diagnóstico correctas; cero llamadas API y cero escrituras en base.\n";

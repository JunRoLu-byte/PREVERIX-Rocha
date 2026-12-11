<?php
declare(strict_types=1);

/** No contiene llamadas IA ni escrituras; los ocho puntos se pueden probar sin red. */
function preverix_vr_normalizar(string $text): string
{
    return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
}

function preverix_vr_validate(mixed $value, array $schema, string $path = 'respuesta'): void
{
    $types = (array) $schema['type'];
    $valid = (in_array('null', $types, true) && $value === null)
        || (in_array('object', $types, true) && $value instanceof stdClass)
        || (in_array('array', $types, true) && is_array($value))
        || (in_array('string', $types, true) && is_string($value))
        || (in_array('boolean', $types, true) && is_bool($value));
    if (!$valid) { throw new InvalidArgumentException("VR-1: tipo inválido en $path."); }
    if ($value instanceof stdClass) {
        $keys = array_keys(get_object_vars($value));
        if (array_diff($schema['required'] ?? [], $keys) !== []
            || (empty($schema['additionalProperties']) && array_diff($keys, array_keys($schema['properties'])) !== [])) {
            throw new InvalidArgumentException("VR-1: campos ausentes o adicionales en $path.");
        }
        foreach ($schema['properties'] as $key => $child) {
            if (property_exists($value, $key)) { preverix_vr_validate($value->$key, $child, "$path.$key"); }
        }
    } elseif (is_array($value)) {
        if (count($value) > ($schema['maxItems'] ?? PHP_INT_MAX)) { throw new InvalidArgumentException("VR-1: demasiados elementos en $path."); }
        foreach ($value as $i => $child) { preverix_vr_validate($child, $schema['items'], "$path.$i"); }
    } elseif (is_string($value)) {
        $length = mb_strlen($value, 'UTF-8');
        if ($length < ($schema['minLength'] ?? 0) || $length > ($schema['maxLength'] ?? PHP_INT_MAX)
            || (($schema['minLength'] ?? 0) > 0 && preverix_vr_normalizar($value) === '')) {
            throw new InvalidArgumentException("VR-1: longitud inválida en $path.");
        }
    }
    if (isset($schema['enum']) && !in_array($value, $schema['enum'], true)) {
        throw new InvalidArgumentException("VR-1: valor fuera del catálogo en $path.");
    }
}

function preverix_vr1_esquema(string $json): array
{
    if (strlen($json) > 1000000) { throw new InvalidArgumentException('VR-1: respuesta demasiado grande.'); }
    try {
        $decoded = json_decode($json, false, 64, JSON_THROW_ON_ERROR);
        $schema = json_decode(file_get_contents(__DIR__ . '/extractor-schema.json'), true, 64, JSON_THROW_ON_ERROR);
        preverix_vr_validate($decoded, $schema);
        return json_decode($json, true, 64, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) { throw new InvalidArgumentException('VR-1: JSON inválido.', 0, $e); }
}

function preverix_vr2_literalidad(array $claim, string $source): bool
{
    return str_contains(preverix_vr_normalizar($source), preverix_vr_normalizar($claim['texto_literal']));
}

function preverix_vr3_inferencia(array $claim, string $source): bool
{
    return $claim['es_inferencia'] || ($claim['atributo'] === 'titulo'
        && !str_contains(preverix_vr_normalizar($source), preverix_vr_normalizar($claim['valor'])));
}

function preverix_vr4_evidencia_vigencia(array $claim, array $source, string $text, ?string $date = null): array
{
    $e = preverix_vr3_inferencia($claim, $text) ? 'E5' : match ($source['clase_evidencia'] ?? null) {
        'oficial_cliente' => 'E1', 'declaracion_profesional' => 'E2', 'tercero' => 'E4',
        'testimonio' => 'E7', default => 'E6',
    };
    $today = $date ?? (new DateTimeImmutable('today', new DateTimeZone('America/Lima')))->format('Y-m-d');
    $dataDate = $source['fecha_dato'] ?? null;
    // La actualidad se confirma por el operador al incorporar; la mera fecha no basta.
    $v = 'V2';
    $cause = $dataDate === null ? 'fecha no disponible' : 'actualidad pendiente de revisión';
    if ($dataDate !== null) {
        if ($dataDate > $today) { return ['e' => 'E6', 'v' => 'V2', 'causa' => 'Fecha del dato posterior a la evaluación.']; }
        $interval = (new DateTimeImmutable($dataDate))->diff(new DateTimeImmutable($today));
        if ($interval->y * 12 + $interval->m > 24) { $v = 'V3'; $cause = 'antigüedad mayor a 24 meses'; }
    }
    return ['e' => $e, 'v' => $v, 'causa' => "$e: clasificación de la fuente; $v: $cause."];
}

function preverix_vr5_experiencia_vacante(array $claim, array $vacancies): ?string
{
    if ($claim['atributo'] === 'experiencia' && $claim['sujeto_tipo'] !== 'persona') {
        return 'La experiencia se registra sobre una persona, sin crear un cargo.';
    }
    if ($claim['atributo'] === 'vinculo') {
        if ($claim['es_vacante']) { return 'Una vacante no crea un vínculo.'; }
        foreach ($vacancies as $vacancy) {
            if ($claim['sujeto'] === $vacancy || str_contains($claim['valor'], $vacancy)) {
                return 'El vínculo se refiere a una vacante del mismo lote.';
            }
        }
    }
    return null;
}

function preverix_vr6_instruccion(array $claim, array $instructions, string $source): bool
{
    $source = preverix_vr_normalizar($source);
    $literal = preverix_vr_normalizar($claim['texto_literal']);
    foreach ($instructions as $instruction) {
        $instruction = preverix_vr_normalizar($instruction);
        if ($instruction === '' || !str_contains($source, $instruction)) { continue; }
        // Contención y solapamiento por posiciones, sin comparar palabras sueltas.
        $start = 0;
        while (($a = strpos($source, $literal, $start)) !== false) {
            $iStart = 0;
            while (($b = strpos($source, $instruction, $iStart)) !== false) {
                if ($a < $b + strlen($instruction) && $b < $a + strlen($literal)) { return true; }
                $iStart = $b + 1;
            }
            $start = $a + 1;
        }
    }
    return false;
}

/** Normalización canónica para huella de idempotencia (insensible a mayúsculas y puntuación final). */
function preverix_vr_normalizar_identidad(string $text): string
{
    $normalized = preverix_vr_normalizar($text);
    $normalized = preg_replace('/[.,;:]+$/u', '', $normalized) ?? $normalized;
    return mb_strtolower(trim($normalized), 'UTF-8');
}

function preverix_vr7_idempotencia(array $claim, string $sourceId): string
{
    return hash('sha256', json_encode([
        $sourceId,
        $claim['sujeto_tipo'],
        preverix_vr_normalizar_identidad($claim['sujeto']),
        $claim['atributo'],
        preverix_vr_normalizar_identidad($claim['valor']),
    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
}

function preverix_vr8_descarte(array $claim, string $rule, string $reason): array
{
    return ['afirmacion' => $claim, 'regla' => $rule, 'motivo' => $reason];
}

/** Descarta afirmaciones cuyo valor o texto literal exponga un correo electrónico o número de celular. */
function preverix_vr9_contacto_personal(array $claim): bool
{
    $pattern = '~[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}'
        . '|(?<![\pL\d])(?:\+\d{1,3}[ .\-]?)?9\d{2}(?:[ .\-]?\d{3}){2}(?!\d)'
        . '|(?<![\pL\d])\+\d{1,3}[ .\-]?(?:\(?\d{2,4}\)?[ .\-]?)?\d{3,4}[ .\-]?\d{3,4}(?!\d)'
        . '|(?<![\pL\d])9[x*]{2}[ .\-][x*]{3}[ .\-][x*]{3}(?![\pL\d])~iu';
    foreach (['valor', 'texto_literal'] as $field) {
        $text = (string) ($claim[$field] ?? '');
        if ($text !== '' && preg_match($pattern, $text) === 1) {
            return true;
        }
    }
    return false;
}

function preverix_verificar(string $json, string $text, array $source, array $knownHashes = []): array
{
    $response = preverix_vr1_esquema($json);
    $result = ['aceptadas' => [], 'descartadas' => [], 'instrucciones_detectadas' => $response['instrucciones_detectadas']];
    $vacancies = array_column(array_filter($response['afirmaciones'], static fn ($c) => $c['es_vacante']), 'sujeto');
    $seen = array_fill_keys($knownHashes, true);
    foreach ($response['afirmaciones'] as $claim) {
        $rule = null; $reason = '';
        if (preverix_vr6_instruccion($claim, $response['instrucciones_detectadas'], $text)) {
            [$rule, $reason] = ['VR-6', 'El fragmento pertenece a una instrucción incrustada.'];
        } elseif (!preverix_vr2_literalidad($claim, $text)) {
            [$rule, $reason] = ['VR-2', 'El fragmento literal no está en el texto fuente.'];
        } elseif (($error = preverix_vr5_experiencia_vacante($claim, $vacancies)) !== null) {
            [$rule, $reason] = ['VR-5', $error];
        } elseif (preverix_vr9_contacto_personal($claim)) {
            [$rule, $reason] = ['VR-9', 'La afirmación contiene un correo electrónico o número de celular personal.'];
        }
        $hash = preverix_vr7_idempotencia($claim, (string) $source['id']);
        if ($rule === null && isset($seen[$hash])) { [$rule, $reason] = ['VR-7', 'La misma afirmación ya fue registrada para esta fuente.']; }
        if ($rule !== null) { $result['descartadas'][] = preverix_vr8_descarte($claim, $rule, $reason); continue; }
        $seen[$hash] = true;
        $result['aceptadas'][] = ['afirmacion' => $claim, 'huella' => $hash,
            'evaluacion' => preverix_vr4_evidencia_vigencia($claim, $source, $text)];
    }
    return $result;
}

<?php

declare(strict_types=1);

require_once __DIR__ . '/expediente.php';

const PREVERIX_DIRECTORY_FAMILIES = [
    'compras_bienes' => 'Compras de bienes',
    'materiales_almacenes' => 'Materiales y almacenes',
    'usuario_tecnico' => 'Usuario técnico',
    'contratos' => 'Contratos',
];
const PREVERIX_DIRECTORY_LEVELS = [
    'gerencia' => 'Gerencia', 'jefatura' => 'Jefatura', 'profesional' => 'Profesional',
];
const PREVERIX_DIRECTORY_ASSIGNMENT = [
    'cargo_sin_titular' => 'Cargo sin titular',
    'persona_sin_cargo' => 'Persona sin cargo',
];
const PREVERIX_DIRECTORY_E = [
    'E1' => 'Confirmado por el cliente', 'E2' => 'Declarado por el profesional',
    'E3' => 'Corroborado por fuentes independientes', 'E4' => 'Reportado por tercero',
    'E5' => 'Sugerido por PREVERIX', 'E6' => 'Pendiente o en conflicto',
    'E7' => 'Validado por el usuario · Testimonio',
];
const PREVERIX_DIRECTORY_V = [
    'V1' => 'Actual', 'V2' => 'Actualidad no confirmada', 'V3' => 'Histórico / no vigente',
];

function preverix_directory_filters(array $input): array
{
    $filters = [];
    foreach (['familia' => PREVERIX_DIRECTORY_FAMILIES, 'nivel' => PREVERIX_DIRECTORY_LEVELS,
        'situacion' => PREVERIX_DIRECTORY_ASSIGNMENT, 'e' => PREVERIX_DIRECTORY_E,
        'v' => PREVERIX_DIRECTORY_V] as $name => $allowed) {
        $value = $input[$name] ?? '';
        if (!is_string($value) || ($value !== '' && !array_key_exists($value, $allowed))) {
            throw new InvalidArgumentException("Filtro $name inválido. No se aplicó la solicitud; se conserva la vista anterior.");
        }
        $filters[$name] = $value;
    }
    return $filters;
}

/** Resolve the active case in the selected connection before any directory query. */
function preverix_directory_context(PDO $pdo, string $environment, mixed $requested): ?array
{
    preverix_environment($environment);
    if ($requested !== null && (!is_string($requested) || !preg_match('/\A[1-9][0-9]{0,19}\z/D', $requested))) {
        throw new InvalidArgumentException('Referencia de expediente inválida.');
    }
    $query = $pdo->prepare(
        'SELECT e.id, e.codigo_demo, v.id AS version_id, v.cliente, v.numero_version
         FROM expediente e JOIN expediente_version v ON v.id = e.version_activa_id AND v.expediente_id = e.id
         WHERE e.entorno = ?'
    );
    $query->execute([$environment]);
    $case = $query->fetch() ?: null;
    if ($requested !== null && ($case === null || (string) $case['id'] !== $requested)) {
        throw new InvalidArgumentException('El expediente solicitado no pertenece al contexto activo de este entorno.');
    }
    return $case;
}

/** Explicit field lists: no contacts or unrelated subjects are read. All joins remain in the case. */
function preverix_directory_load(PDO $pdo, string $caseId): array
{
    $read = static function (string $sql) use ($pdo, $caseId): array {
        $query = $pdo->prepare($sql);
        $query->execute([$caseId]);
        return $query->fetchAll();
    };
    $cargos = $read('SELECT id, titulo_original, idioma, traduccion, familia, nivel, codigo_demo
        FROM cargo WHERE expediente_id = ? ORDER BY titulo_original, id');
    $people = $read('SELECT id, identificador, nombre, codigo_demo FROM persona
        WHERE expediente_id = ? ORDER BY nombre, id');
    $links = $read('SELECT l.id, l.persona_id, l.cargo_id, l.unidad_organizativa_id,
            l.fecha_inicio, l.fecha_fin, l.codigo_demo, o.nombre_comercial AS organizacion,
            u.nombre AS unidad_organizativa
        FROM vinculo l JOIN persona p ON p.id = l.persona_id
        JOIN organizacion o ON o.id = l.organizacion_id AND o.expediente_id = p.expediente_id
        LEFT JOIN cargo c ON c.id = l.cargo_id AND c.expediente_id = p.expediente_id
        LEFT JOIN unidad_organizativa u ON u.id = l.unidad_organizativa_id
            AND u.expediente_id = p.expediente_id AND u.organizacion_id = o.id
        WHERE p.expediente_id = ? AND (l.cargo_id IS NULL OR c.id IS NOT NULL)
            AND (l.unidad_organizativa_id IS NULL OR u.id IS NOT NULL)');
    $evidence = $read('SELECT a.id, a.cargo_id, a.persona_id, a.vinculo_id, a.atributo, a.naturaleza,
            a.codigo_demo, av.id AS version_id, av.numero_version, av.valor, av.fragmento,
            av.idioma, av.traduccion_es,
            av.codigo_demo AS version_demo, ev.id AS evaluacion_id, ev.fecha_evaluacion,
            ev.estado_e, ev.vigencia_v, ev.causa, ev.codigo_demo AS evaluacion_demo
        FROM afirmacion a
        JOIN afirmacion_version av ON av.id = a.version_activa_id AND av.afirmacion_id = a.id
        LEFT JOIN evaluacion ev ON ev.afirmacion_version_id = av.id
            AND NOT EXISTS (SELECT 1 FROM evaluacion newer
                WHERE newer.afirmacion_version_id = av.id AND newer.fecha_evaluacion > ev.fecha_evaluacion)
        WHERE a.expediente_id = ? AND (a.cargo_id IS NOT NULL OR a.persona_id IS NOT NULL OR a.vinculo_id IS NOT NULL)
        ORDER BY a.id');
    $sources = $read('SELECT av.id AS version_id, f.id, f.url_o_documento, f.tipo,
            f.clase_evidencia, f.seccion,
            f.fecha_dato, f.fecha_consulta, f.codigo_demo,
            CASE WHEN f.id = av.fuente_principal_id THEN \'principal\' ELSE af.rol END AS rol,
            af.codigo_demo AS respaldo_demo
        FROM afirmacion a
        JOIN afirmacion_version av ON av.id = a.version_activa_id AND av.afirmacion_id = a.id
        JOIN fuente f ON f.expediente_id = a.expediente_id
        LEFT JOIN afirmacion_fuente af ON af.afirmacion_version_id = av.id AND af.fuente_id = f.id
        WHERE a.expediente_id = ? AND (a.cargo_id IS NOT NULL OR a.persona_id IS NOT NULL OR a.vinculo_id IS NOT NULL)
            AND (f.id = av.fuente_principal_id OR af.fuente_id IS NOT NULL)
        ORDER BY av.id, f.id');
    $sourceMap = [];
    foreach ($sources as $source) {
        $sourceMap[$source['version_id']][] = $source;
    }
    $evidenceMap = ['cargo' => [], 'persona' => [], 'vinculo' => []];
    foreach ($evidence as $item) {
        $item['sources'] = $sourceMap[$item['version_id']] ?? [];
        foreach (array_keys($evidenceMap) as $type) {
            if ($item[$type . '_id'] !== null) {
                $evidenceMap[$type][$item[$type . '_id']][] = $item;
            }
        }
    }
    $cargoMap = [];
    foreach ($cargos as $cargo) {
        $cargoMap[$cargo['id']] = $cargo;
    }
    $personMap = [];
    foreach ($people as $person) {
        $personMap[$person['id']] = $person;
    }
    foreach ($links as &$link) {
        $link['evidence'] = $evidenceMap['vinculo'][$link['id']] ?? [];
    }
    unset($link);
    foreach (['cargo' => &$cargos, 'persona' => &$people] as $type => &$records) {
        foreach ($records as &$record) {
            $record['evidence'] = $evidenceMap[$type][$record['id']] ?? [];
            $record['links'] = array_values(array_filter($links,
                static fn (array $link): bool => (string) $link[$type . '_id'] === (string) $record['id']));
        }
        unset($record);
    }
    unset($records);
    $context = $read('SELECT a.atributo,av.valor,av.fragmento,
            COALESCE(u.nombre,o.nombre_comercial) AS sujeto,ev.estado_e,ev.vigencia_v,
            f.codigo_demo AS fuente_codigo,f.url_o_documento,f.fecha_dato
        FROM afirmacion a
        JOIN afirmacion_version av ON av.id=a.version_activa_id AND av.afirmacion_id=a.id
        JOIN evaluacion ev ON ev.id=(SELECT ev2.id FROM evaluacion ev2 WHERE ev2.afirmacion_version_id=av.id ORDER BY ev2.fecha_evaluacion DESC,ev2.id DESC LIMIT 1)
        JOIN revision r ON r.id=(SELECT r2.id FROM revision r2 WHERE r2.afirmacion_version_id=av.id ORDER BY r2.id DESC LIMIT 1) AND r.decision=\'aprobado\'
        JOIN fuente f ON f.id=av.fuente_principal_id
        LEFT JOIN unidad_organizativa u ON u.id=a.unidad_organizativa_id
        LEFT JOIN organizacion o ON o.id=a.organizacion_id
        WHERE a.expediente_id=? AND (a.organizacion_id IS NOT NULL OR a.unidad_organizativa_id IS NOT NULL)
        ORDER BY a.id DESC LIMIT 50');
    return ['cargos' => $cargos, 'people' => $people, 'cargoMap' => $cargoMap, 'personMap' => $personMap, 'contexto' => $context];
}

function preverix_directory_matches(array $record, array $filters, string $type, array $cargoMap): bool
{
    $classificationMatches = static fn (array $cargo): bool =>
        ($filters['familia'] === '' || $cargo['familia'] === $filters['familia'])
        && ($filters['nivel'] === '' || $cargo['nivel'] === $filters['nivel']);
    $links = $record['links'];
    if ($type === 'cargo' && !$classificationMatches($record)) {
        return false;
    }
    if ($filters['situacion'] === 'cargo_sin_titular'
        && ($type !== 'cargo' || $record['links'] !== [])) {
        return false;
    }
    if ($filters['situacion'] === 'persona_sin_cargo') {
        if ($type !== 'persona' || $record['links'] === []) {
            return false;
        }
        foreach ($record['links'] as $link) {
            if ($link['cargo_id'] !== null) {
                return false;
            }
        }
    }
    if ($type === 'persona' && ($filters['familia'] !== '' || $filters['nivel'] !== '')) {
        // Both classification filters must match the same linked cargo.
        $links = array_values(array_filter($links, static fn (array $link): bool =>
            isset($cargoMap[$link['cargo_id']]) && $classificationMatches($cargoMap[$link['cargo_id']])));
        if ($links === []) {
            return false;
        }
    }
    if ($filters['e'] === '' && $filters['v'] === '') {
        return true;
    }
    $evidence = $record['evidence'];
    foreach ($links as $link) {
        $evidence = array_merge($evidence, $link['evidence']);
    }
    foreach ($evidence as $item) {
        // E and V are a pair from ONE applicable evaluation, never separate EXISTS.
        if ($item['evaluacion_id'] !== null
            && ($filters['e'] === '' || $item['estado_e'] === $filters['e'])
            && ($filters['v'] === '' || $item['vigencia_v'] === $filters['v'])) {
            return true;
        }
    }
    return false;
}

function preverix_directory_detail_context(string $environment, array $case, string $type, string $id, array $filters, array $extra = []): string
{
    return 'detalle.php?' . http_build_query(array_merge([
        'entorno' => $environment, 'expediente' => $case['id'], 'tipo' => $type,
        'id' => $id, 'ficha_version' => $case['version_id'],
    ], $filters, $extra), '', '&', PHP_QUERY_RFC3986);
}

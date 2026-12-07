<?php

declare(strict_types=1);

require_once __DIR__ . '/directorio-data.php';

const PREVERIX_SUBJECTS = [
    'organizacion' => 'Organización', 'sede' => 'Sede', 'canal' => 'Canal',
    'cargo' => 'Cargo', 'persona' => 'Persona', 'vinculo' => 'Vínculo',
];

function preverix_detail_id(mixed $value, string $label): string
{
    if (!is_string($value) || !preg_match('/\A[1-9][0-9]{0,19}\z/D', $value)
        || (strlen($value) === 20 && strcmp($value, '18446744073709551615') > 0)) {
        throw new InvalidArgumentException("Referencia de $label inválida.");
    }
    return $value;
}

function preverix_detail_uuid(mixed $value, string $label): string
{
    if (!is_string($value) || !preg_match('/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/D', $value)) {
        throw new InvalidArgumentException("Referencia de $label inválida.");
    }
    return $value;
}

function preverix_detail_request(array $input): array
{
    $type = $input['tipo'] ?? null;
    if (!is_string($type) || !isset(PREVERIX_SUBJECTS[$type])) {
        throw new InvalidArgumentException('Tipo de sujeto inválido. Seleccione un sujeto del expediente.');
    }
    $request = ['tipo' => $type, 'id' => preverix_detail_id($input['id'] ?? null, 'sujeto')];
    foreach (['afirmacion', 'evaluacion', 'version', 'ficha_version'] as $name) {
        $request[$name] = array_key_exists($name, $input)
            ? (in_array($name, ['version', 'ficha_version'], true)
                ? preverix_detail_uuid($input[$name], $name) : preverix_detail_id($input[$name], $name))
            : null;
    }
    if (($request['version'] !== null && $request['afirmacion'] === null)
        || ($request['evaluacion'] !== null && $request['version'] === null)) {
        throw new InvalidArgumentException('La referencia debe indicar la afirmación y la versión de su evaluación.');
    }
    return $request;
}

/** Called inside one read transaction, after resolving the active case on the selected PDO connection. */
function preverix_detail_load(PDO $pdo, array $case, array $request): array
{
    // Only these literal SQL definitions can select a subject/table; request text never enters SQL.
    $subjects = [
        'organizacion' => 'SELECT id, razon_social AS etiqueta, codigo_demo FROM organizacion WHERE expediente_id = ? AND id = ?',
        'sede' => 'SELECT s.id, s.nombre AS etiqueta, s.codigo_demo FROM sede s JOIN organizacion o ON o.id = s.organizacion_id WHERE o.expediente_id = ? AND s.id = ?',
        'canal' => 'SELECT c.id, c.url AS etiqueta, c.codigo_demo FROM canal c JOIN organizacion o ON o.id = c.organizacion_id WHERE o.expediente_id = ? AND c.id = ?',
        'vinculo' => 'SELECT l.id, p.nombre AS etiqueta, l.codigo_demo FROM vinculo l JOIN persona p ON p.id = l.persona_id JOIN organizacion o ON o.id = l.organizacion_id LEFT JOIN cargo c ON c.id = l.cargo_id WHERE p.expediente_id = ? AND l.id = ? AND o.expediente_id = p.expediente_id AND (l.cargo_id IS NULL OR c.expediente_id = p.expediente_id)',
        'cargo' => 'SELECT id, titulo_original, idioma, traduccion, familia, nivel, codigo_demo
            FROM cargo WHERE expediente_id = ? AND id = ?',
        'persona' => 'SELECT id, identificador, nombre, codigo_demo
            FROM persona WHERE expediente_id = ? AND id = ?',
    ];
    $query = $pdo->prepare($subjects[$request['tipo']]);
    $query->execute([$case['id'], $request['id']]);
    $subject = $query->fetch();
    if (!$subject) {
        throw new OutOfBoundsException('El cargo o la persona no existe en el expediente activo de este entorno.');
    }

    // Include evidence about the subject's links, without treating a link as a person or cargo.
    $predicates = ['cargo' => 'a.cargo_id = ? OR l.cargo_id = ?',
        'persona' => 'a.persona_id = ? OR l.persona_id = ?',
        'organizacion' => 'a.organizacion_id = ?', 'sede' => 'a.sede_id = ?',
        'canal' => 'a.canal_id = ?', 'vinculo' => 'a.vinculo_id = ?'];
    $scope = ' FROM afirmacion a
        LEFT JOIN vinculo l ON l.id = a.vinculo_id
            AND EXISTS (SELECT 1 FROM persona p JOIN organizacion o ON o.id = l.organizacion_id
                LEFT JOIN cargo c ON c.id = l.cargo_id AND c.expediente_id = p.expediente_id
                WHERE p.id = l.persona_id AND p.expediente_id = a.expediente_id
                    AND o.expediente_id = a.expediente_id AND (l.cargo_id IS NULL OR c.id IS NOT NULL)) ';
    $where = ' WHERE a.expediente_id = ? AND (' . $predicates[$request['tipo']] . ')';
    $read = static function (string $select, string $joins, string $order) use ($pdo, $case, $request, $scope, $where): array {
        $statement = $pdo->prepare($select . $scope . $joins . $where . $order);
        $params = [$case['id'], $request['id']];
        if (in_array($request['tipo'], ['cargo', 'persona'], true)) { $params[] = $request['id']; }
        $statement->execute($params);
        return $statement->fetchAll();
    };
    $versions = $read('SELECT a.id AS afirmacion_id, a.atributo, a.naturaleza, a.vinculo_id,
            a.codigo_demo AS afirmacion_demo, v.id, v.numero_version, v.valor, v.fragmento,
            v.fecha_efectiva_atributo, v.fecha_fin_atributo, v.autor, v.fecha_creacion, v.motivo,
            v.version_anterior_id, v.codigo_demo, v.es_activa, v.es_historica,
            metadata.idioma, metadata.traduccion_es',
        ' JOIN v_afirmacion_version_historial v ON v.afirmacion_id = a.id
          JOIN afirmacion_version metadata ON metadata.id=v.id',
        ' ORDER BY a.atributo, a.id, v.numero_version DESC');
    $sources = $read('SELECT v.id AS version_id, f.id, f.url_o_documento, f.tipo, f.autor,
            f.seccion, f.fecha_dato, f.fecha_consulta, f.fecha_tipo, f.codigo_demo,
            CASE WHEN f.id = v.fuente_principal_id THEN \'principal\' ELSE af.rol END AS rol,
            af.codigo_demo AS respaldo_demo, af.revisada_independencia, af.autor_revision, af.fecha_revision',
        ' JOIN v_afirmacion_version_historial v ON v.afirmacion_id = a.id
          JOIN fuente f ON f.expediente_id = a.expediente_id
          LEFT JOIN afirmacion_fuente af ON af.afirmacion_version_id = v.id AND af.fuente_id = f.id',
        ' AND (f.id = v.fuente_principal_id OR af.fuente_id IS NOT NULL)
          ORDER BY v.id, (f.id = v.fuente_principal_id) DESC, f.id');
    $evaluations = $read('SELECT ev.id, ev.afirmacion_version_id AS version_id, ev.fecha_evaluacion,
            ev.estado_e, ev.vigencia_v, ev.causa, ev.conflictos, ev.evaluacion_tipo, ev.codigo_demo',
        ' JOIN v_afirmacion_version_historial v ON v.afirmacion_id = a.id
          JOIN evaluacion ev ON ev.afirmacion_version_id = v.id',
        ' ORDER BY ev.fecha_evaluacion DESC, ev.id DESC');
    $reviews = $read('SELECT r.id, r.afirmacion_version_id AS version_id, r.decision, r.operador,
            r.fecha, r.motivo, r.codigo_demo',
        ' JOIN v_afirmacion_version_historial v ON v.afirmacion_id = a.id
          JOIN revision r ON r.afirmacion_version_id = v.id',
        ' ORDER BY r.fecha DESC, r.id DESC');
    $maps = [];
    foreach (['sources' => $sources, 'evaluations' => $evaluations, 'reviews' => $reviews] as $kind => $rows) {
        foreach ($rows as $row) {
            $maps[$kind][$row['version_id']][] = $row;
        }
    }
    $groups = [];
    $foundClaim = $request['afirmacion'] === null;
    $foundVersion = $request['version'] === null;
    $foundEvaluation = $request['evaluacion'] === null;
    foreach ($versions as $version) {
        foreach (['sources', 'evaluations', 'reviews'] as $kind) {
            $version[$kind] = $maps[$kind][$version['id']] ?? [];
        }
        if ((string) $version['afirmacion_id'] === $request['afirmacion']) {
            $foundClaim = true;
            if ($version['id'] === $request['version']) {
                $foundVersion = true;
                foreach ($version['evaluations'] as $evaluation) {
                    if ((string) $evaluation['id'] === $request['evaluacion']) {
                        $foundEvaluation = true;
                    }
                }
            }
        }
        $groups[$version['atributo']][$version['afirmacion_id']][] = $version;
    }
    if (!$foundClaim || !$foundVersion || !$foundEvaluation) {
        throw new OutOfBoundsException('La afirmación, versión o evaluación solicitada no pertenece a este sujeto y expediente.');
    }
    if ($request['ficha_version'] !== null) {
        $query = $pdo->prepare('SELECT id FROM expediente_version WHERE expediente_id = ? AND id = ?');
        $query->execute([$case['id'], $request['ficha_version']]);
        if (!$query->fetch()) {
            throw new OutOfBoundsException('La versión de ficha solicitada no pertenece al expediente activo.');
        }
    }
    return ['subject' => $subject, 'groups' => $groups];
}

function preverix_detail_back_url(string $environment, ?array $case, array $filters): string
{
    return 'directorio.php?' . http_build_query(array_merge(['entorno' => $environment],
        $case === null ? [] : ['expediente' => $case['id']], $filters), '', '&', PHP_QUERY_RFC3986);
}

function preverix_detail_http_url(string $reference): bool
{
    return filter_var($reference, FILTER_VALIDATE_URL) !== false
        && in_array(strtolower((string) parse_url($reference, PHP_URL_SCHEME)), ['http', 'https'], true);
}

function preverix_detail_time(?string $value): string
{
    return $value === null ? 'Desconocido'
        : (new DateTimeImmutable($value, new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone('America/Lima'))->format('Y-m-d H:i:s') . ' (Lima)';
}

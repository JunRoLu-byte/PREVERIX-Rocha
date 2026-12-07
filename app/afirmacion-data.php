<?php

declare(strict_types=1);

require_once __DIR__ . '/detalle-data.php';

final class PreverixClaimConflict extends RuntimeException {}

const PREVERIX_SOURCE_CLASSES = [
    'oficial' => 'Oficial del cliente (en prueba_demo: supuesto DEMO)',
    'propia' => 'Declaración propia identificable', 'externa' => 'Externa evaluada',
    'testimonio' => 'Testimonio identificable', 'insuficiente' => 'Respaldo insuficiente',
];

/** Fixed SQL only. Link endpoints must all belong to the same case. */
function preverix_claim_subjects(PDO $pdo, string $caseId): array
{
    $definitions = [
        'organizacion' => 'SELECT id, razon_social AS etiqueta, codigo_demo FROM organizacion WHERE expediente_id = ?',
        'sede' => 'SELECT s.id, s.nombre AS etiqueta, s.codigo_demo FROM sede s JOIN organizacion o ON o.id = s.organizacion_id WHERE o.expediente_id = ?',
        'canal' => 'SELECT c.id, c.url AS etiqueta, c.codigo_demo FROM canal c JOIN organizacion o ON o.id = c.organizacion_id WHERE o.expediente_id = ?',
        'cargo' => 'SELECT id, titulo_original AS etiqueta, codigo_demo FROM cargo WHERE expediente_id = ?',
        'persona' => 'SELECT id, nombre AS etiqueta, codigo_demo FROM persona WHERE expediente_id = ?',
        'vinculo' => 'SELECT l.id, p.nombre AS etiqueta, l.codigo_demo FROM vinculo l
            JOIN persona p ON p.id = l.persona_id JOIN organizacion o ON o.id = l.organizacion_id
            LEFT JOIN cargo c ON c.id = l.cargo_id
            WHERE p.expediente_id = ? AND o.expediente_id = p.expediente_id
                AND (l.cargo_id IS NULL OR c.expediente_id = p.expediente_id)',
    ];
    $subjects = [];
    foreach ($definitions as $type => $sql) {
        $query = $pdo->prepare($sql);
        $query->execute([$caseId]);
        foreach ($query as $row) {
            $subjects[$type . ':' . $row['id']] = $row + ['tipo' => $type];
        }
    }
    return $subjects;
}

function preverix_claim_sources(PDO $pdo, string $caseId): array
{
    $query = $pdo->prepare('SELECT id, tipo, url_o_documento, autor, fecha_dato, fecha_consulta, es_demo, codigo_demo FROM fuente WHERE expediente_id = ? ORDER BY id');
    $query->execute([$caseId]);
    return $query->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
}

function preverix_claim_text(array $input, string $key, int $limit, bool $required = false): string
{
    if (!is_string($input[$key] ?? '')) {
        throw new InvalidArgumentException("El campo «{$key}» debe ser un único texto.");
    }
    $value = preg_replace('/\A\s+|\s+\z/u', '', $input[$key] ?? '');
    if ($value === null || mb_strlen($value, 'UTF-8') > $limit || strlen($value) > 65535) {
        throw new InvalidArgumentException("El campo «{$key}» supera el tamaño permitido o contiene texto inválido.");
    }
    if ($required && $value === '') {
        throw new InvalidArgumentException($key === 'fuente_principal_id' ? 'Fuente obligatoria: seleccione una fuente principal registrada.' : "Complete el campo «{$key}».");
    }
    $contactText = preg_replace('/\b[0-9]{4}-[0-9]{2}-[0-9]{2}\b/', '', $value);
    if (!in_array($key, ['sujeto', 'fuente_principal_id'], true) && preg_match('~[\w.+%-]+@[\w.-]+\.[a-z]{2,}|(?:linkedin|facebook|instagram|tiktok|twitter|x)\.com/|(?<![\pL\d])(?:\+\d[\d(). \-]{6,}\d|\d{9,15}|9\d{2}[ .-]\d{3}[ .-]\d{3})(?!\d)~iu', $contactText)) {
        throw new InvalidArgumentException("Retire contactos o redes sociales del campo «{$key}».");
    }
    return $value;
}

function preverix_claim_date(string $date, string $label): ?string
{
    if ($date === '') { return null; }
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('America/Lima'));
    if (!$parsed || $parsed->format('Y-m-d') !== $date || $date < '1000-01-01') {
        throw new InvalidArgumentException("Fecha inválida: $label.");
    }
    return $date;
}

/** Normalize before starting writes; callers cannot bypass server validation. */
function preverix_claim_form(array $input): array
{
    foreach (['expediente_id', 'afirmacion_id', 'version_esperada', 'operacion_id', 'bases', 'fecha_efectiva_atributo', 'fecha_fin_atributo'] as $key) {
        if (!is_string($input[$key] ?? '')) { throw new InvalidArgumentException("Referencia inválida: $key."); }
    }
    $form = [];
    foreach (['sujeto' => 50, 'atributo' => 150, 'naturaleza' => 20, 'valor' => 65535,
        'fragmento' => 65535, 'autor' => 150, 'motivo' => 500, 'fuente_principal_id' => 20] as $key => $limit) {
        $form[$key] = preverix_claim_text($input, $key, $limit, true);
    }
    if (!preg_match('/\A(organizacion|sede|canal|cargo|persona|vinculo):([1-9][0-9]{0,19})\z/', $form['sujeto'], $match)) {
        throw new InvalidArgumentException('Seleccione exactamente un sujeto.');
    }
    preverix_detail_id($match[2], 'sujeto');
    // Six FK values are generated exclusively from this single subject selection.
    foreach (array_keys(PREVERIX_SUBJECTS) as $type) {
        if (array_key_exists($type . '_id', $input)) {
            throw new InvalidArgumentException('Indique exactamente un sujeto mediante el selector del formulario.');
        }
    }
    if (!in_array($form['naturaleza'], ['afirmacion', 'hipotesis', 'recomendacion'], true)) {
        throw new InvalidArgumentException('Naturaleza inválida.');
    }
    foreach (['expediente_id', 'afirmacion_id', 'version_esperada', 'operacion_id'] as $key) {
        $form[$key] = preverix_input($input, $key);
        if ($key === 'operacion_id' || ($key === 'version_esperada' && $form[$key] !== '')) {
            preverix_detail_uuid($form[$key], $key);
        } elseif ($key === 'expediente_id' || ($key === 'afirmacion_id' && $form[$key] !== '')) {
            preverix_detail_id($form[$key], $key);
        } elseif (!is_string($input[$key] ?? '')) {
            throw new InvalidArgumentException('Referencia inválida.');
        }
    }
    if (($form['afirmacion_id'] === '') !== ($form['version_esperada'] === '')) {
        throw new InvalidArgumentException('La corrección exige identidad y versión esperada.');
    }
    preverix_detail_id($form['fuente_principal_id'], 'fuente principal');
    foreach (['fecha_efectiva_atributo', 'fecha_fin_atributo'] as $key) {
        $form[$key] = preverix_claim_date(preverix_input($input, $key), $key);
    }
    if ($form['fecha_fin_atributo'] !== null && $form['fecha_efectiva_atributo'] !== null
        && $form['fecha_fin_atributo'] < $form['fecha_efectiva_atributo']) {
        throw new InvalidArgumentException('La fecha de fin no puede preceder a la fecha efectiva.');
    }
    foreach (['actualidad', 'cese', 'insuficiente', 'independencia'] as $key) {
        if (!in_array($input[$key] ?? '', ['', '1'], true)) { throw new InvalidArgumentException("Selección inválida: $key."); }
        $form[$key] = ($input[$key] ?? '') === '1';
    }
    if (($form['fecha_fin_atributo'] !== null) !== $form['cese']) {
        throw new InvalidArgumentException('El cese exige fecha de fin y confirmación de respaldo documental.');
    }
    foreach (['conflicto' => 2000, 'razonamiento' => 2000, 'independencia_motivo' => 1000] as $key => $limit) {
        $form[$key] = preverix_claim_text($input, $key, $limit);
    }
    $form['bases'] = [];
    $bases = preverix_input($input, 'bases');
    foreach (preg_split('/[\s,]+/', trim($bases), -1, PREG_SPLIT_NO_EMPTY) as $id) {
        $form['bases'][] = preverix_detail_uuid($id, 'versión de base');
    }
    $form['bases'] = array_values(array_unique($form['bases']));
    if (count($form['bases']) > 20) { throw new InvalidArgumentException('Seleccione hasta 20 versiones de base.'); }
    if ($form['naturaleza'] !== 'afirmacion' && ($form['bases'] === [] || $form['razonamiento'] === '')) {
        throw new InvalidArgumentException('Una inferencia E5 exige versiones de base existentes y razonamiento explícito.');
    }
    if (!is_array($input['adicionales'] ?? []) || !is_array($input['clases'] ?? [])) {
        throw new InvalidArgumentException('Referencias de respaldos inválidas.');
    }
    $form['adicionales'] = [];
    foreach ($input['adicionales'] ?? [] as $id) {
        $form['adicionales'][] = preverix_detail_id($id, 'fuente adicional');
    }
    $form['adicionales'] = array_values(array_unique($form['adicionales']));
    if (in_array($form['fuente_principal_id'], $form['adicionales'], true) || count($form['adicionales']) > 19) {
        throw new InvalidArgumentException('La principal no se repite como adicional. Máximo 20 respaldos.');
    }
    sort($form['adicionales'], SORT_STRING);
    $form['clases'] = [];
    foreach ([$form['fuente_principal_id'], ...$form['adicionales']] as $id) {
        $class = $input['clases'][$id] ?? '';
        if (!is_string($class) || !isset(PREVERIX_SOURCE_CLASSES[$class])) {
            throw new InvalidArgumentException('Evalúe el tipo de respaldo de cada fuente seleccionada.');
        }
        $form['clases'][$id] = $class;
    }
    if ($form['independencia'] && $form['independencia_motivo'] === '') {
        throw new InvalidArgumentException('Documente por qué los orígenes son independientes y no copias del mismo original.');
    }
    return $form;
}

/** T-030: pure evaluator; consultation date is checked but never used as a date base. */
function preverix_claim_evaluate(array $form, array $sources, string $date): array
{
    preverix_claim_date($date, 'evaluación');
    $today = (new DateTimeImmutable('today', new DateTimeZone('America/Lima')))->format('Y-m-d');
    if ($date > $today) { throw new InvalidArgumentException('La evaluación no puede ser posterior a hoy.'); }
    foreach (['fecha_efectiva_atributo', 'fecha_fin_atributo'] as $key) {
        if (($form[$key] ?? null) !== null && $form[$key] > $date) { throw new InvalidArgumentException('La fecha del atributo no puede ser futura.'); }
    }
    $classes = [];
    $origins = [];
    foreach ($sources as $id => $source) {
        foreach (['fecha_dato', 'fecha_consulta'] as $key) {
            preverix_claim_date($source[$key] ?? '', $key);
            if (($source[$key] ?? null) > $date) { throw new InvalidArgumentException('La fuente contiene una fecha posterior a la evaluación.'); }
        }
        $classes[] = $form['clases'][$id];
        if ($form['clases'][$id] !== 'testimonio') {
            $host = strtolower((string) parse_url($source['url_o_documento'], PHP_URL_HOST));
            $host = preg_replace('/\Awww\./', '', $host);
            if ($host !== '') { $origins[$host] = true; }
        }
    }
    $conflict = $form['conflicto'] !== '';
    if ($form['naturaleza'] !== 'afirmacion') { [$e, $whyE] = ['E5', 'hipótesis/recomendación con bases y razonamiento']; }
    elseif ($conflict || $form['insuficiente'] || in_array('insuficiente', $classes, true)) { [$e, $whyE] = ['E6', $conflict ? 'contradicción o ambigüedad abierta' : 'respaldo insuficiente']; }
    elseif (in_array('oficial', $classes, true)) { [$e, $whyE] = ['E1', 'respaldo oficial suficiente']; }
    elseif ($form['independencia'] && count($origins) >= 2) { [$e, $whyE] = ['E3', 'orígenes de dominios distintos, independencia revisada']; }
    elseif (in_array('propia', $classes, true)) { [$e, $whyE] = ['E2', 'declaración propia identificable']; }
    elseif (in_array('externa', $classes, true)) { [$e, $whyE] = ['E4', 'fuente externa identificada y evaluada']; }
    else { [$e, $whyE] = ['E7', 'testimonio identificable como único respaldo']; }
    $documentDate = $sources[$form['fuente_principal_id']]['fecha_dato'];
    $base = $form['fecha_efectiva_atributo'] ?? ($form['actualidad'] ? $documentDate : null);
    $months = $base === null ? null : ((int) (new DateTimeImmutable($base))->diff(new DateTimeImmutable($date))->y * 12
        + (int) (new DateTimeImmutable($base))->diff(new DateTimeImmutable($date))->m);
    if ($form['cese']) { [$v, $whyV] = ['V3', 'cese documentado']; }
    elseif ($months !== null && $months > 24) { [$v, $whyV] = ['V3', 'antigüedad mayor a 24 meses']; }
    elseif ($e === 'E6' && $conflict) { [$v, $whyV] = ['V2', 'conflicto abierto']; }
    elseif ($months !== null && $months <= 12 && $form['actualidad']) { [$v, $whyV] = ['V1', 'actualidad respaldada dentro de 12 meses']; }
    elseif ($months !== null && $months > 12) { [$v, $whyV] = ['V2', 'antigüedad entre 12 y 24 meses']; }
    else { [$v, $whyV] = ['V2', $base === null && $documentDate === null ? 'fecha no disponible' : 'actualidad no respaldada']; }
    return ['e' => $e, 'v' => $v, 'causa' => "$e: $whyE. $v: $whyV."];
}

function preverix_claim_save(PDO $pdo, string $environment, array $input, string $operator): array
{
    $form = preverix_claim_form($input);
    $hash = hash('sha256', json_encode([$environment, $operator, $form], JSON_THROW_ON_ERROR));
    $pdo->beginTransaction();
    try {
        // Serializes first-version retries as well as requests in the single-operator case.
        $case = preverix_case_identity($pdo, $environment, true);
        if (!$case || (string) $case['id'] !== $form['expediente_id'] || $case['version_activa_id'] === null) {
            throw new InvalidArgumentException('CRUCE_ENTORNO: el expediente no pertenece al entorno activo.');
        }
        $subjects = preverix_claim_subjects($pdo, $form['expediente_id']);
        $subject = $subjects[$form['sujeto']] ?? null;
        if ($subject === null) { throw new OutOfBoundsException('El sujeto no existe en este expediente/entorno.'); }
        $identity = null;
        if ($form['afirmacion_id'] !== '') {
            $query = $pdo->prepare('SELECT * FROM afirmacion WHERE id = ? AND expediente_id = ? FOR UPDATE');
            $query->execute([$form['afirmacion_id'], $case['id']]);
            $identity = $query->fetch();
            if (!$identity) { throw new OutOfBoundsException('La afirmación no existe en el expediente activo.'); }
            if ((string) $identity[$subject['tipo'] . '_id'] !== (string) $subject['id']
                || $identity['atributo'] !== $form['atributo'] || $identity['naturaleza'] !== $form['naturaleza']) {
                throw new InvalidArgumentException('La corrección conserva el sujeto, atributo y naturaleza de la identidad.');
            }
        }
        $query = $pdo->prepare('SELECT v.afirmacion_id, v.numero_version, ev.conflictos FROM afirmacion_version v
            JOIN afirmacion a ON a.id = v.afirmacion_id JOIN evaluacion ev ON ev.afirmacion_version_id = v.id AND ev.evaluacion_tipo = \'inicial\'
            WHERE v.id = ? AND a.expediente_id = ?');
        $query->execute([$form['operacion_id'], $case['id']]);
        if ($saved = $query->fetch()) {
            $trace = json_decode($saved['conflictos'] ?? '', true);
            if (!hash_equals($trace['huella_operacion'] ?? '', $hash)) { throw new PreverixClaimConflict('El identificador de operación ya se usó con otros datos. Abra un formulario nuevo.'); }
            $pdo->commit();
            return ['id' => (string) $saved['afirmacion_id'], 'version' => $form['operacion_id'], 'numero' => (int) $saved['numero_version'], 'repetida' => true];
        }
        if ($identity && $identity['version_activa_id'] !== $form['version_esperada']) {
            throw new PreverixClaimConflict('Conflicto de versión: la afirmación cambió desde que abrió el formulario. Consulte P3 y abra una nueva corrección. Sus valores se conservan aquí.');
        }
        $simulated = $identity ? $identity['codigo_demo'] !== null : $subject['codigo_demo'] !== null;
        if (($simulated && $environment !== 'demo') || (!$simulated && ($subject['tipo'] !== 'organizacion' || $form['naturaleza'] !== 'afirmacion'))) {
            throw new InvalidArgumentException('La regla del Día 3 admite datos reales solo sobre la organización; los demás sujetos deben ser DEMO.');
        }
        $registered = preverix_claim_sources($pdo, $form['expediente_id']);
        $sources = [];
        foreach ($form['clases'] as $id => $class) {
            $source = $registered[$id] ?? null;
            if (!$source) { throw new OutOfBoundsException('La fuente no existe en el expediente activo.'); }
            if ((bool) $source['es_demo'] !== $simulated) { throw new InvalidArgumentException('CRUCE_ENTORNO: una afirmación simulada exige fuentes simuladas; una real exige fuentes oficiales reales.'); }
            $allowed = match ($source['tipo']) {
                'oficial_cliente' => ['oficial', 'insuficiente'], 'prueba_demo' => ['oficial', 'propia', 'externa', 'insuficiente'],
                'externa' => ['externa', 'propia', 'insuficiente'], 'testimonio' => ['testimonio', 'insuficiente'], default => [],
            };
            if (!in_array($class, $allowed, true) || ($class === 'testimonio' && (!$source['autor'] || !$source['fecha_dato']))) {
                throw new InvalidArgumentException('El tipo de respaldo no corresponde a la fuente o al testimonio le falta autor/fecha.');
            }
            if ($class === 'propia' && !$source['autor']) { throw new InvalidArgumentException('La declaración propia exige autor identificable en la fuente.'); }
            $sources[$id] = $source;
        }
        if (!$simulated && $sources[$form['fuente_principal_id']]['tipo'] !== 'oficial_cliente') {
            throw new InvalidArgumentException('Un hecho real exige fuente oficial pública del cliente.');
        }
        foreach ($form['bases'] as $base) {
            $query = $pdo->prepare('SELECT v.id FROM afirmacion_version v JOIN afirmacion a ON a.id = v.afirmacion_id WHERE v.id = ? AND a.expediente_id = ? AND (v.codigo_demo IS NOT NULL) = ?');
            $query->execute([$base, $case['id'], (int) $simulated]);
            if (!$query->fetch()) { throw new InvalidArgumentException('Una versión de base no existe o cruza expediente/naturaleza DEMO.'); }
        }
        $date = (new DateTimeImmutable('today', new DateTimeZone('America/Lima')))->format('Y-m-d');
        $evaluation = preverix_claim_evaluate($form, $sources, $date);
        $code = static fn(string $kind): ?string => $simulated ? 'DEMO-' . $kind . '-' . $form['operacion_id'] : null;
        $id = $form['afirmacion_id'];
        $number = 1;
        if ($identity) {
            $query = $pdo->prepare('SELECT numero_version FROM afirmacion_version WHERE id = ? AND afirmacion_id = ?');
            $query->execute([$form['version_esperada'], $id]);
            $number = (int) $query->fetchColumn() + 1;
        } else {
            $query = $pdo->prepare('INSERT INTO afirmacion (expediente_id, organizacion_id, sede_id, canal_id, cargo_id, persona_id, vinculo_id, atributo, naturaleza, codigo_demo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $refs = [];
            foreach (array_keys(PREVERIX_SUBJECTS) as $type) { $refs[] = $type === $subject['tipo'] ? $subject['id'] : null; }
            $query->execute([$case['id'], ...$refs, $form['atributo'], $form['naturaleza'], $code('AFI')]);
            $id = $pdo->lastInsertId();
        }
        $query = $pdo->prepare('INSERT INTO afirmacion_version (id, afirmacion_id, numero_version, valor, fuente_principal_id, fragmento, fecha_efectiva_atributo, fecha_fin_atributo, autor, motivo, version_anterior_id, codigo_demo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $query->execute([$form['operacion_id'], $id, $number, $form['valor'], $form['fuente_principal_id'], $form['fragmento'], $form['fecha_efectiva_atributo'], $form['fecha_fin_atributo'], $form['autor'], $form['motivo'], $identity ? $form['version_esperada'] : null, $code('VER')]);
        $query = $pdo->prepare('INSERT INTO afirmacion_fuente (afirmacion_version_id, fuente_id, rol, revisada_independencia, autor_revision, fecha_revision, codigo_demo) VALUES (?, ?, ?, ?, ?, ?, ?)');
        foreach ($sources as $sourceId => $source) {
            $role = (string) $sourceId === $form['fuente_principal_id'] ? 'principal' : ($source['tipo'] === 'testimonio' ? 'testimonio' : 'adicional');
            $reviewed = $form['independencia'] && $source['tipo'] !== 'testimonio';
            $query->execute([$form['operacion_id'], $sourceId, $role, (int) $reviewed, $reviewed ? $operator : null, $reviewed ? $date : null, $code('RES-' . $sourceId)]);
        }
        $trace = ['p4' => 1, 'huella_operacion' => $hash, 'conflicto' => $form['conflicto'], 'insuficiente' => $form['insuficiente'],
            'actualidad' => $form['actualidad'], 'cese' => $form['cese'], 'clases' => $form['clases'], 'bases' => $form['bases'],
            'razonamiento' => $form['razonamiento'], 'independencia' => $form['independencia'], 'independencia_motivo' => $form['independencia_motivo']];
        $query = $pdo->prepare('INSERT INTO evaluacion (afirmacion_version_id, fecha_evaluacion, estado_e, vigencia_v, causa, conflictos, evaluacion_tipo, codigo_demo) VALUES (?, ?, ?, ?, ?, ?, \'inicial\', ?)');
        $query->execute([$form['operacion_id'], $date, $evaluation['e'], $evaluation['v'], $evaluation['causa'], json_encode($trace, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $code('EVA')]);
        $query = $pdo->prepare('INSERT INTO revision (afirmacion_version_id, decision, operador, motivo, codigo_demo) VALUES (?, ?, ?, ?, ?)');
        $query->execute([$form['operacion_id'], $identity ? 'propuesto' : 'aprobado', $operator, $identity ? 'Corrección manual pendiente de revisión: ' . mb_substr($form['motivo'], 0, 450) : 'Ingreso manual: ' . mb_substr($form['motivo'], 0, 480), $code('REV')]);
        // Association concerns the stable identity; never rewrite an existing association.
        if ($subject['tipo'] === 'cargo') {
            $query = $pdo->prepare('INSERT INTO afirmacion_celda (celda_id, afirmacion_id, motivo, registrada_por, fecha, codigo_demo)
                SELECT m.id, ?, \'Familia y nivel del cargo del expediente\', \'php_automatica\', ?, ? FROM celda_matriz m
                JOIN cargo c ON c.expediente_id = m.expediente_id AND c.familia = m.familia AND c.nivel = m.nivel
                WHERE c.id = ? AND m.expediente_id = ? AND m.aplica = 1
                  AND NOT EXISTS (SELECT 1 FROM afirmacion_celda ac WHERE ac.celda_id = m.id AND ac.afirmacion_id = ?)');
            $query->execute([$id, $date, $code('CEL'), $subject['id'], $case['id'], $id]);
        }
        // Must be last: MySQL checks the principal association, initial evaluation and review.
        $query = $pdo->prepare('UPDATE afirmacion SET version_activa_id = ? WHERE id = ? AND expediente_id = ?');
        $query->execute([$form['operacion_id'], $id, $case['id']]);
        $pdo->commit();
        return ['id' => $id, 'version' => $form['operacion_id'], 'numero' => $number, 'repetida' => false];
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        if ($exception instanceof PDOException && in_array((int) ($exception->errorInfo[1] ?? 0), [1062, 1205, 1213], true)) {
            throw new PreverixClaimConflict('Otro guardado está en curso o la operación ya existe. Reenvíe los mismos datos o consulte P3.');
        }
        throw $exception;
    }
}

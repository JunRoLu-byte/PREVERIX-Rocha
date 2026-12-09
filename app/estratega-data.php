<?php

declare(strict_types=1);

require_once __DIR__ . '/auditor-data.php';
require_once __DIR__ . '/detalle-data.php';
require_once __DIR__ . '/llm.php';

const PREVERIX_ESTRATEGA_ADVERTENCIA = 'El plan no garantiza una solicitud de cotización.';

/**
 * Genera un código DEMO único para filas simuladas del Día 5 o NULL en entorno real (INV-8).
 */
function preverix_d5_code(string $environment, string $prefix): ?string
{
    return $environment === 'demo'
        ? 'DEMO-D5-' . $prefix . '-' . bin2hex(random_bytes(10))
        : null;
}

/**
 * Abre una conexión estrictamente de solo lectura para ejecutar las 4 herramientas del agente.
 * En DEMO utiliza preferentemente la cuenta dedicada preverix_mcp_demo (con permiso SELECT exclusivo
 * sobre vistas MCP y sin acceso a tablas base ni a preverix_real).
 */
function preverix_estratega_readonly_connect(string $environment): PDO
{
    preverix_environment($environment);
    $envPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
    $settings = is_readable($envPath) ? preverix_read_env_file($envPath) : [];

    if ($environment === 'demo'
        && !empty($settings['PREVERIX_MCP_DEMO_USER'])
        && !empty($settings['PREVERIX_MCP_DEMO_PASSWORD'])) {
        $host = $settings['PREVERIX_MCP_DEMO_HOST'] ?? ($settings['PREVERIX_DB_DEMO_HOST'] ?? '127.0.0.1');
        $port = (int) ($settings['PREVERIX_MCP_DEMO_PORT'] ?? ($settings['PREVERIX_DB_DEMO_PORT'] ?? '3306'));
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=preverix_demo;charset=utf8mb4', $host, $port);
        return new PDO($dsn, $settings['PREVERIX_MCP_DEMO_USER'], $settings['PREVERIX_MCP_DEMO_PASSWORD'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET SESSION time_zone = '+00:00'",
        ]);
    }

    return preverix_db_connect($environment);
}

/**
 * Ejecuta una consulta parametrizada dentro de una transacción explícita de solo lectura + rollback.
 *
 * @param list<mixed> $params
 * @return list<array<string, mixed>>
 */
function preverix_estratega_readonly_query(PDO $roPdo, string $sql, array $params = []): array
{
    $roPdo->exec('SET SESSION TRANSACTION READ ONLY');
    $roPdo->beginTransaction();
    try {
        $stmt = $roPdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        $roPdo->rollBack();
        return $rows;
    } catch (Throwable $e) {
        if ($roPdo->inTransaction()) {
            $roPdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Ejecuta una de las 4 herramientas de solo lectura del Agente Estratega (Documento 5 §4.1):
 * buscar_cargos, ver_afirmaciones, ver_vacios, ver_expediente.
 *
 * @param array<string, mixed> $args
 * @return array<string, mixed>
 */
function preverix_estratega_ejecutar_herramienta(PDO $roPdo, string $environment, string $toolName, array $args = []): array
{
    preverix_environment($environment);

    if ($toolName === 'buscar_cargos') {
        $familia = isset($args['familia']) && is_string($args['familia']) && trim($args['familia']) !== ''
            ? trim($args['familia'])
            : null;
        $nivel = isset($args['nivel']) && is_string($args['nivel']) && trim($args['nivel']) !== ''
            ? trim($args['nivel'])
            : null;
        $soloSinTitular = !empty($args['solo_sin_titular']) ? 1 : 0;

        if ($familia !== null && !array_key_exists($familia, PREVERIX_DIRECTORY_FAMILIES)) {
            throw new InvalidArgumentException('Familia inválida en buscar_cargos.');
        }
        if ($nivel !== null && !array_key_exists($nivel, PREVERIX_DIRECTORY_LEVELS)) {
            throw new InvalidArgumentException('Nivel inválido en buscar_cargos.');
        }

        $rows = preverix_estratega_readonly_query(
            $roPdo,
            "SELECT c.id,
                    COALESCE(c.codigo_demo, CONCAT('CAR-', c.id)) AS codigo,
                    c.titulo_original,
                    c.idioma,
                    c.traduccion,
                    c.familia,
                    c.nivel,
                    c.titular,
                    c.codigo_demo,
                    (SELECT GROUP_CONCAT(DISTINCT CONCAT(e.estado_e, '/', e.vigencia_v) ORDER BY e.estado_e, e.vigencia_v SEPARATOR ', ')
                     FROM v_preverix_mcp_afirmaciones e
                     WHERE e.cargo_id = c.id) AS estados
             FROM v_preverix_mcp_cargos c
             WHERE (? IS NULL OR c.familia = ?)
               AND (? IS NULL OR c.nivel = ?)
               AND (? = 0 OR c.titular IS NULL)
             ORDER BY c.titulo_original ASC, c.id ASC
             LIMIT 100",
            [$familia, $familia, $nivel, $nivel, $soloSinTitular]
        );
        $cargos = [];
        foreach ($rows as $r) {
            $code = $r['codigo_demo'] ?? null;
            $item = [
                'codigo' => (string) $r['codigo'],
                'titulo_original' => (string) $r['titulo_original'],
                'idioma' => (string) $r['idioma'],
                'traduccion' => $r['traduccion'],
                'familia' => $r['familia'],
                'nivel' => $r['nivel'],
                'titular' => $r['titular'],
                'estados' => $r['estados'],
                'simulado' => $code !== null && str_starts_with((string) $code, 'DEMO-'),
            ];
            $cargos[] = array_filter($item, static fn (mixed $v): bool => $v !== null);
        }
        return [
            'entorno' => $environment,
            'simulado' => $environment === 'demo',
            'cargos' => $cargos,
            'cantidad' => count($cargos),
        ];
    }

    if ($toolName === 'ver_afirmaciones') {
        $codigo = isset($args['codigo']) && is_string($args['codigo']) ? trim($args['codigo']) : '';
        if ($codigo === '' || mb_strlen($codigo, 'UTF-8') > 80) {
            throw new InvalidArgumentException('Indique un código válido en ver_afirmaciones.');
        }
        $afiNumeric = preg_match('/\AAFI-([1-9][0-9]*)\z/', $codigo, $m) === 1 ? (int) $m[1] : -1;
        $rows = preverix_estratega_readonly_query(
            $roPdo,
            "SELECT afirmacion_id,
                    COALESCE(codigo_demo, CONCAT('AFI-', afirmacion_id)) AS afirmacion_codigo,
                    codigo_demo,
                    afirmacion_version_id,
                    numero_version,
                    atributo,
                    valor,
                    idioma,
                    traduccion_es,
                    estado_e,
                    vigencia_v,
                    evaluacion_causa,
                    cargo_codigo,
                    persona_codigo,
                    fuente_codigo,
                    fuente_tipo,
                    clase_evidencia,
                    url_o_documento,
                    fecha_dato,
                    fecha_consulta,
                    fragmento
             FROM v_preverix_mcp_afirmaciones
             WHERE cargo_codigo = ? OR persona_codigo = ? OR codigo_demo = ? OR afirmacion_id = ?
             ORDER BY afirmacion_id ASC
             LIMIT 50",
            [$codigo, $codigo, $codigo, $afiNumeric]
        );
        $afirmaciones = [];
        foreach ($rows as $r) {
            $code = $r['codigo_demo'] ?? null;
            $afirmaciones[] = [
                'afirmacion_codigo' => (string) $r['afirmacion_codigo'],
                'afirmacion_version_id' => (string) $r['afirmacion_version_id'],
                'atributo' => (string) $r['atributo'],
                'valor' => (string) $r['valor'],
                'idioma' => $r['idioma'],
                'traduccion_es' => $r['traduccion_es'],
                'estado_e' => (string) $r['estado_e'],
                'estado_nombre' => PREVERIX_DIRECTORY_E[$r['estado_e']] ?? (string) $r['estado_e'],
                'vigencia_v' => (string) $r['vigencia_v'],
                'evaluacion_causa' => (string) $r['evaluacion_causa'],
                'cargo_codigo' => $r['cargo_codigo'],
                'persona_codigo' => $r['persona_codigo'],
                'fuente_codigo' => $r['fuente_codigo'],
                'fuente_tipo' => (string) $r['fuente_tipo'],
                'url_o_documento' => (string) $r['url_o_documento'],
                'fecha_dato' => $r['fecha_dato'],
                'fecha_consulta' => (string) $r['fecha_consulta'],
                'fragmento' => preverix_llm_limit((string) $r['fragmento'], 240),
                'simulado' => $code !== null && str_starts_with((string) $code, 'DEMO-'),
            ];
        }
        return [
            'codigo' => $codigo,
            'entorno' => $environment,
            'afirmaciones' => $afirmaciones,
            'cantidad' => count($afirmaciones),
            'mensaje' => $afirmaciones === [] ? 'Sin afirmaciones activas aprobadas para este código.' : '',
        ];
    }

    if ($toolName === 'ver_vacios') {
        $rows = preverix_estratega_readonly_query(
            $roPdo,
            'SELECT celda_id, expediente_id, celda, orden_celda, familia, nivel, aplica,
                    motivo_no_aplica, prioridad, codigo_demo, total_cargos,
                    total_afirmaciones_activas, afirmaciones_vigentes, afirmaciones_historicas_v3,
                    conteo_cliente_v1, conteo_cliente_v2, conteo_parcial, conteo_sugerida,
                    conteo_conflicto_e6, estados_activos, afirmaciones_codigos,
                    versiones_activas_ids, estado_auditor
             FROM v_preverix_mcp_celdas
             ORDER BY orden_celda ASC'
        );
        $celdas = [];
        $vacios = [];
        foreach ($rows as $r) {
            $codigo = (string) $r['celda'];
            $aplica = (bool) $r['aplica'];
            $vigentes = (int) $r['afirmaciones_vigentes'];
            $histV3 = (int) $r['afirmaciones_historicas_v3'];
            $cliV1 = (int) $r['conteo_cliente_v1'];
            $cliV2 = (int) $r['conteo_cliente_v2'];
            $parcial = (int) $r['conteo_parcial'];
            $sugerida = (int) $r['conteo_sugerida'];
            $confE6 = (int) $r['conteo_conflicto_e6'];
            $prioridad = (string) $r['prioridad'];

            $codigosAfi = array_values(array_filter(array_map('trim', explode(',', (string) ($r['afirmaciones_codigos'] ?? '')))));

            if (!$aplica) {
                $estado = 'no_aplica';
                $motivo = 'Celda marcada como no aplicable' . (!empty($r['motivo_no_aplica']) ? ': ' . $r['motivo_no_aplica'] : '.');
            } elseif ($vigentes === 0) {
                $estado = 'sin_evidencia';
                $motivo = $histV3 > 0
                    ? "Ninguna afirmación vigente apunta a un cargo de esta familia y nivel (solo {$histV3} registro(s) histórico(s) V3)."
                    : 'Ninguna afirmación vigente apunta a un cargo de esta familia y nivel.';
            } elseif ($cliV1 > 0) {
                $estado = 'con_evidencia_cliente';
                $motivo = 'Cobertura documental E1/E3 con vigencia V1 (no implica exhaustividad ni autoridad de compra).';
            } elseif (($parcial + $cliV2) === 0) {
                $estado = 'solo_sugerida';
                $motivo = $confE6 > 0 && ($sugerida - $confE6) > 0
                    ? 'Todas las afirmaciones vigentes están en E5 o E6.'
                    : ($confE6 > 0 ? 'Todas las afirmaciones vigentes están en E6 (pendiente/conflicto).' : 'Todas las afirmaciones vigentes están en E5 (Sugerido por PREVERIX).');
            } else {
                $estado = 'evidencia_parcial';
                $motivo = 'Evidencia parcial (E2/E4/E7 o sin vigencia V1), sin confirmación vigente del cliente (E1/E3 con V1).';
            }

            $tieneVacio = in_array($estado, PREVERIX_AUDITOR_ESTADOS_VACIO, true);
            $tarea = $tieneVacio ? preverix_auditor_tarea_correctiva($codigo, $estado, $prioridad, $codigosAfi) : null;

            $celdas[] = array_filter([
                'celda' => $codigo,
                'familia' => $r['familia'],
                'nivel' => $r['nivel'],
                'aplica' => $aplica,
                'prioridad' => $prioridad,
                'estado_investigacion' => $estado,
                'total_cargos' => (int) $r['total_cargos'],
                'afirmaciones_vigentes' => $vigentes,
                'estados_activos' => $r['estados_activos'],
                'afirmaciones_codigos' => $codigosAfi,
            ], static fn (mixed $v): bool => $v !== null);
            if ($tieneVacio && $tarea !== null) {
                $vacios[] = [
                    'celda' => $codigo,
                    'estado_investigacion' => $estado,
                    'prioridad' => $prioridad,
                    'motivo' => $motivo,
                    'tarea_correctiva' => preverix_llm_limit($tarea['descripcion'], 180),
                ];
            }
        }
        return [
            'entorno' => $environment,
            'celdas' => $celdas,
            'vacios' => $vacios,
            'cantidad_vacios' => count($vacios),
            'frase_cierre' => $vacios === [] ? PREVERIX_AUDITOR_FRASE_CIERRE : null,
        ];
    }

    if ($toolName === 'ver_expediente') {
        $rows = preverix_estratega_readonly_query(
            $roPdo,
            'SELECT * FROM v_preverix_mcp_expediente ORDER BY accion_id ASC'
        );
        if ($rows === []) {
            return ['entorno' => $environment, 'ficha' => null, 'acciones_r01' => []];
        }
        $orgClaims = preverix_estratega_readonly_query(
            $roPdo,
            "SELECT COALESCE(codigo_demo, CONCAT('AFI-', afirmacion_id)) AS afirmacion_codigo,
                    codigo_demo,
                    atributo,
                    valor,
                    estado_e,
                    vigencia_v
             FROM v_preverix_mcp_afirmaciones
             WHERE organizacion_id IS NOT NULL OR unidad_organizativa_id IS NOT NULL OR canal_id IS NOT NULL
             ORDER BY afirmacion_id ASC
             LIMIT 30"
        );
        foreach ($orgClaims as &$oc) {
            $oc['simulado'] = $oc['codigo_demo'] !== null && str_starts_with((string) $oc['codigo_demo'], 'DEMO-');
            unset($oc['codigo_demo']);
        }
        unset($oc);

        $first = $rows[0];
        $acciones = [];
        foreach ($rows as $r) {
            if ($r['accion_id'] === null) {
                continue;
            }
            $acciones[] = array_filter([
                'codigo' => $r['accion_codigo_demo'] ?? ('ACC-' . $r['accion_id']),
                'simulado' => $r['accion_codigo_demo'] !== null && str_starts_with((string) $r['accion_codigo_demo'], 'DEMO-'),
                'origen' => $r['accion_origen'],
                'paso' => $r['accion_paso'],
                'estado' => $r['accion_estado'],
                'pertinencia_nivel' => $r['accion_pertinencia_nivel'],
                'cargo_codigo' => $r['accion_cargo_codigo'],
                'limitacion' => $r['accion_limitacion'],
                'afirmaciones_citadas' => $r['accion_afirmaciones_citadas'],
            ], static fn (mixed $v): bool => $v !== null);
        }

        return [
            'entorno' => $environment,
            'solo_lectura' => true,
            'ficha' => [
                'codigo_demo' => $first['expediente_codigo_demo'],
                'simulado' => $first['expediente_codigo_demo'] !== null && str_starts_with((string) $first['expediente_codigo_demo'], 'DEMO-'),
                'cliente' => $first['cliente'],
                'pais' => $first['pais'],
                'oferta' => $first['oferta'],
                'ruta' => $first['ruta'],
                'objetivo' => $first['objetivo'],
                'idiomas' => $first['idiomas'],
                'decisiones' => [
                    'profundidad' => $first['decision_1_profundidad'],
                    'desde_cero' => (bool) $first['decision_2_desde_cero'],
                    'reporte_html' => (bool) $first['decision_3_reporte_html'],
                ],
                'organizacion' => [
                    'razon_social' => $first['organizacion_razon_social'],
                    'dominio_oficial' => $first['organizacion_dominio_oficial'],
                ],
                'canales_oficiales' => [
                    'canales_tabla' => $first['canales_tabla'],
                    'canales_afirmaciones' => $first['canales_registrados'],
                ],
                'afirmaciones_organizacion_y_canales' => $orgClaims,
            ],
            'acciones_r01' => $acciones,
        ];
    }

    throw new InvalidArgumentException('Herramienta no permitida: ' . $toolName);
}

/**
 * Extrae un objeto JSON desde texto (admite JSON puro o bloque cercado ```json ... ```).
 */
function preverix_estratega_extraer_json(string $rawText): ?string
{
    $trimmed = trim($rawText);
    if ($trimmed === '') {
        return null;
    }
    if (preg_match('/```(?:json)?\s*(\{[\s\S]*\})\s*```/i', $trimmed, $m) === 1) {
        return trim($m[1]);
    }
    if (str_starts_with($trimmed, '{') && str_ends_with($trimmed, '}')) {
        return $trimmed;
    }
    return null;
}

/**
 * Extrae el código de evidencia E1–E7 desde el campo confianza del plan R01;
 * rechaza si se mezcló con niveles de pertinencia (alta/media/baja).
 */
function preverix_estratega_parse_confianza(string $confianza, int $pasoNumero): string
{
    $clean = trim($confianza);
    if ($clean === '') {
        throw new InvalidArgumentException("El paso {$pasoNumero} tiene el campo «confianza» vacío.");
    }
    // Rechaza cualquier aparición de un nivel de pertinencia como palabra completa (p. ej. «Alta - E1»,
    // «E1 (pertinencia media)»), no solo la coincidencia exacta del campo.
    if (preg_match('/(?<![\pL\pN_])(alta|media|baja|alta_critica|cr[ií]tica|pertinencia)(?![\pL\pN_])/iu', $clean) === 1) {
        throw new InvalidArgumentException("El paso {$pasoNumero} mezcla pertinencia y confianza («{$clean}» no es un estado de evidencia E1–E7).");
    }
    if (preg_match('/\b(E[1-7])\b/u', strtoupper($clean), $m) === 1) {
        return $m[1];
    }
    $lower = mb_strtolower($clean, 'UTF-8');
    $map = [
        'confirmado por el cliente' => 'E1',
        'declarado por el profesional' => 'E2',
        'corroborado por fuentes independientes' => 'E3',
        'reportado por tercero' => 'E4',
        'sugerido por preverix' => 'E5',
        'pendiente o en conflicto' => 'E6',
        'validado por el usuario' => 'E7',
    ];
    foreach ($map as $needle => $code) {
        if (str_contains($lower, $needle)) {
            return $code;
        }
    }
    throw new InvalidArgumentException("El paso {$pasoNumero} declara una «confianza» que no corresponde a ningún estado de evidencia oficial (E1–E7): «{$clean}».");
}

/**
 * Valida que un texto libre del plan no contenga correos personales, teléfonos ni redes sociales (Regla 4 e INV-8).
 */
function preverix_estratega_validar_sin_contacto_prohibido(string $texto, string $campo, int $pasoNumero): void
{
    $sinFechas = preg_replace('/\b[0-9]{4}-[0-9]{2}-[0-9]{2}\b/', '', $texto) ?? $texto;
    $sinCodigos = preg_replace('/\bDEMO-[A-Za-z0-9_-]+\b/', '', $sinFechas) ?? $sinFechas;
    if (preg_match('~[\w.+%-]+@[\w.-]+\.[a-z]{2,}|(?:linkedin|facebook|instagram|tiktok|twitter|x)\.com/|(?<![\pL\d])(?:\+\d[\d(). \-]{6,}\d|\d{9,15}|9\d{2}[ .-]\d{3}[ .-]\d{3})(?!\d)~iu', $sinCodigos) === 1) {
        throw new InvalidArgumentException("El paso {$pasoNumero} incluye correos, teléfonos o redes sociales prohibidos en «{$campo}» (Regla 4).");
    }
}

/**
 * Carga el catálogo de referencias válidas (afirmaciones activas aprobadas, cargos y canales)
 * del expediente activo para validar semánticamente las citas del Plan R01.
 *
 * @return array{
 *   claims_by_ref: array<string, array{afirmacion_id: int, afirmacion_version_id: string, evaluacion_id: int, estado_e: string, vigencia_v: string, simulado: bool, cargo_id: ?int, canal_id: ?int}>,
 *   cargos_by_code: array<string, array{id: int, titulo: string, simulado: bool, claims: list<array<string, mixed>>}>,
 *   canales_by_code: array<string, array{id: int, url: string, simulado: bool}>
 * }
 */
function preverix_estratega_catalogo_referencias(PDO $pdo, int $caseId): array
{
    $stmtClaims = $pdo->prepare(
        "SELECT a.id AS afirmacion_id,
                a.codigo_demo AS afirmacion_codigo,
                a.cargo_id,
                a.canal_id,
                l.cargo_id AS vinculo_cargo_id,
                av.id AS afirmacion_version_id,
                av.codigo_demo AS version_codigo,
                ev.id AS evaluacion_id,
                ev.estado_e,
                ev.vigencia_v
         FROM afirmacion a
         JOIN afirmacion_version av ON av.id = a.version_activa_id AND av.afirmacion_id = a.id
         JOIN evaluacion ev ON ev.afirmacion_version_id = av.id
             AND ev.id = (SELECT e2.id FROM evaluacion e2 WHERE e2.afirmacion_version_id = av.id ORDER BY e2.fecha_evaluacion DESC, e2.id DESC LIMIT 1)
         JOIN revision r ON r.afirmacion_version_id = av.id
             AND r.id = (SELECT r2.id FROM revision r2 WHERE r2.afirmacion_version_id = av.id ORDER BY r2.id DESC LIMIT 1)
             AND r.decision = 'aprobado'
         LEFT JOIN vinculo l ON l.id = a.vinculo_id
         WHERE a.expediente_id = ?"
    );
    $stmtClaims->execute([$caseId]);

    $claimsByRef = [];
    $claimsByCargoId = [];
    foreach ($stmtClaims->fetchAll() as $row) {
        $resolvedCargoId = $row['cargo_id'] !== null ? (int) $row['cargo_id'] : ($row['vinculo_cargo_id'] !== null ? (int) $row['vinculo_cargo_id'] : null);
        $entry = [
            'afirmacion_id' => (int) $row['afirmacion_id'],
            'afirmacion_codigo' => $row['afirmacion_codigo'] ?? ('AFI-' . $row['afirmacion_id']),
            'afirmacion_version_id' => (string) $row['afirmacion_version_id'],
            'evaluacion_id' => (int) $row['evaluacion_id'],
            'estado_e' => (string) $row['estado_e'],
            'vigencia_v' => (string) $row['vigencia_v'],
            'simulado' => $row['afirmacion_codigo'] !== null && str_starts_with((string) $row['afirmacion_codigo'], 'DEMO-'),
            'cargo_id' => $resolvedCargoId,
            'canal_id' => $row['canal_id'] !== null ? (int) $row['canal_id'] : null,
        ];
        foreach ([$row['afirmacion_codigo'], $row['version_codigo'], $row['afirmacion_version_id'], 'AFI-' . $row['afirmacion_id']] as $key) {
            if (is_string($key) && $key !== '') {
                $claimsByRef[$key] = $entry;
            }
        }
        if ($resolvedCargoId !== null) {
            $claimsByCargoId[$resolvedCargoId][] = $entry;
        }
    }

    $stmtCargos = $pdo->prepare('SELECT id, titulo_original, codigo_demo FROM cargo WHERE expediente_id = ?');
    $stmtCargos->execute([$caseId]);
    $cargosByCode = [];
    foreach ($stmtCargos->fetchAll() as $cg) {
        $cgId = (int) $cg['id'];
        $code = $cg['codigo_demo'] ?? ('CAR-' . $cgId);
        $cargosByCode[$code] = [
            'id' => $cgId,
            'titulo' => (string) $cg['titulo_original'],
            'simulado' => $cg['codigo_demo'] !== null && str_starts_with((string) $cg['codigo_demo'], 'DEMO-'),
            'claims' => $claimsByCargoId[$cgId] ?? [],
        ];
    }

    $stmtCanales = $pdo->prepare(
        'SELECT cn.id, cn.url, cn.codigo_demo
         FROM canal cn
         JOIN organizacion o ON o.id = cn.organizacion_id
         WHERE o.expediente_id = ?'
    );
    $stmtCanales->execute([$caseId]);
    $canalesByCode = [];
    foreach ($stmtCanales->fetchAll() as $cn) {
        $cnId = (int) $cn['id'];
        $code = $cn['codigo_demo'] ?? ('CAN-' . $cnId);
        $canalesByCode[$code] = [
            'id' => $cnId,
            'url' => (string) $cn['url'],
            'simulado' => $cn['codigo_demo'] !== null && str_starts_with((string) $cn['codigo_demo'], 'DEMO-'),
        ];
    }

    return [
        'claims_by_ref' => $claimsByRef,
        'cargos_by_code' => $cargosByCode,
        'canales_by_code' => $canalesByCode,
    ];
}

/**
 * Validador puro en código PHP del JSON del Plan R01 (Documento 5 §4.3 y §4.4; enmienda Día 6 §3)
 * contra un catálogo de referencias en memoria, sin dependencia de PDO ni conexión a MySQL.
 * Verifica:
 *  - Estructura JSON cerrada con plan_r01 (5 a 8 pasos), vacios_que_limitan_el_plan y advertencia exacta.
 *  - Separación estricta de pertinencia (alta|media|baja) y confianza (estado E1–E7 real de las citas).
 *  - Cita obligatoria de afirmación o cargo existente en el catálogo del expediente (sin cita se rechaza).
 *  - Si el respaldo es E5 o E6, es_verificacion debe ser true.
 *  - Si cita registros DEMO-*, simulado debe ser true.
 *  - Ausencia de correos, teléfonos o redes sociales.
 *
 * @param array{
 *   claims_by_ref?: array<string, array<string, mixed>>,
 *   cargos_by_code?: array<string, array<string, mixed>>,
 *   canales_by_code?: array<string, array<string, mixed>>
 * } $catalogo
 * @return array{
 *   plan_normalizado: array<string, mixed>,
 *   pasos_resueltos: list<array<string, mixed>>
 * }
 */
function preverix_estratega_validar_plan_con_catalogo(string $environment, string $rawJson, array $catalogo): array
{
    preverix_environment($environment);
    $extracted = preverix_estratega_extraer_json($rawJson);
    if ($extracted === null) {
        throw new InvalidArgumentException('JSON_INVALIDO: la respuesta no contiene un objeto JSON de Plan R01.');
    }

    try {
        $decoded = json_decode($extracted, true, 32, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        throw new InvalidArgumentException('JSON_INVALIDO: el formato JSON del Plan R01 está malformado.');
    }
    if (!is_array($decoded) || array_is_list($decoded)) {
        throw new InvalidArgumentException('JSON_INVALIDO: la raíz del Plan R01 debe ser un objeto JSON.');
    }

    $requiredRoot = ['plan_r01', 'vacios_que_limitan_el_plan', 'advertencia'];
    foreach ($requiredRoot as $reqKey) {
        if (!array_key_exists($reqKey, $decoded)) {
            throw new InvalidArgumentException("CAMPO_OBLIGATORIO: falta la propiedad raíz «{$reqKey}» en el Plan R01.");
        }
    }
    foreach (array_keys($decoded) as $rootKey) {
        if (!in_array($rootKey, $requiredRoot, true)) {
            throw new InvalidArgumentException("CAMPO_DESCONOCIDO_SALIDA: propiedad raíz no permitida «{$rootKey}».");
        }
    }

    if (!is_array($decoded['plan_r01']) || !array_is_list($decoded['plan_r01'])) {
        throw new InvalidArgumentException('TIPO_INCORRECTO: «plan_r01» debe ser una lista de pasos.');
    }
    $countSteps = count($decoded['plan_r01']);
    if ($countSteps < 5 || $countSteps > 8) {
        throw new InvalidArgumentException("El Plan R01 debe tener entre 5 y 8 pasos (recibidos: {$countSteps}).");
    }

    if (!is_array($decoded['vacios_que_limitan_el_plan']) || !array_is_list($decoded['vacios_que_limitan_el_plan'])) {
        throw new InvalidArgumentException('TIPO_INCORRECTO: «vacios_que_limitan_el_plan» debe ser una lista de textos.');
    }
    $vaciosLista = [];
    foreach ($decoded['vacios_que_limitan_el_plan'] as $idx => $vItem) {
        if (!is_string($vItem) || trim($vItem) === '') {
            throw new InvalidArgumentException('TIPO_INCORRECTO: cada elemento de «vacios_que_limitan_el_plan» debe ser texto no vacío (índice ' . $idx . ').');
        }
        $vaciosLista[] = preverix_llm_limit(trim($vItem), 400);
    }

    $advertencia = is_string($decoded['advertencia']) ? trim($decoded['advertencia']) : '';
    if ($advertencia !== PREVERIX_ESTRATEGA_ADVERTENCIA) {
        throw new InvalidArgumentException(
            'ADVERTENCIA_INVALIDA: el campo «advertencia» debe decir exactamente «' . PREVERIX_ESTRATEGA_ADVERTENCIA . '».'
        );
    }

    $claimsByRef = isset($catalogo['claims_by_ref']) && is_array($catalogo['claims_by_ref'])
        ? $catalogo['claims_by_ref']
        : [];
    $cargosByCode = isset($catalogo['cargos_by_code']) && is_array($catalogo['cargos_by_code'])
        ? $catalogo['cargos_by_code']
        : [];
    $canalesByCode = isset($catalogo['canales_by_code']) && is_array($catalogo['canales_by_code'])
        ? $catalogo['canales_by_code']
        : [];

    $allowedStepKeys = [
        'paso', 'accion', 'cargo_o_canal', 'pertinencia',
        'confianza', 'afirmaciones_citadas', 'es_verificacion', 'simulado',
    ];

    $pasosNormalizados = [];
    $pasosResueltos = [];

    foreach ($decoded['plan_r01'] as $index => $step) {
        $expectedPaso = $index + 1;
        if (!is_array($step) || array_is_list($step)) {
            throw new InvalidArgumentException("TIPO_INCORRECTO: el paso {$expectedPaso} debe ser un objeto JSON.");
        }
        foreach ($allowedStepKeys as $k) {
            if (!array_key_exists($k, $step)) {
                throw new InvalidArgumentException("CAMPO_OBLIGATORIO: falta «{$k}» en el paso {$expectedPaso}.");
            }
        }
        foreach (array_keys($step) as $k) {
            if (!in_array($k, $allowedStepKeys, true)) {
                throw new InvalidArgumentException("CAMPO_DESCONOCIDO_SALIDA: clave no permitida «{$k}» en el paso {$expectedPaso}.");
            }
        }

        if (!is_int($step['paso']) || $step['paso'] !== $expectedPaso) {
            throw new InvalidArgumentException("El campo «paso» debe ser entero secuencial 1..{$countSteps} (error en paso {$expectedPaso}).");
        }

        $accion = is_string($step['accion']) ? trim($step['accion']) : '';
        if ($accion === '' || mb_strlen($accion, 'UTF-8') > 450) {
            throw new InvalidArgumentException("El campo «accion» del paso {$expectedPaso} debe ser texto no vacío de hasta 450 caracteres.");
        }
        preverix_estratega_validar_sin_contacto_prohibido($accion, 'accion', $expectedPaso);

        $cargoOCanal = is_string($step['cargo_o_canal']) ? trim($step['cargo_o_canal']) : '';
        if ($cargoOCanal === '' || mb_strlen($cargoOCanal, 'UTF-8') > 255) {
            throw new InvalidArgumentException("El campo «cargo_o_canal» del paso {$expectedPaso} debe ser texto no vacío.");
        }
        preverix_estratega_validar_sin_contacto_prohibido($cargoOCanal, 'cargo_o_canal', $expectedPaso);

        // Regla 2: pertinencia separada de confianza
        $pertinenciaRaw = is_string($step['pertinencia']) ? mb_strtolower(trim($step['pertinencia']), 'UTF-8') : '';
        if (preg_match('/\be[1-7]\b/i', $pertinenciaRaw) === 1) {
            throw new InvalidArgumentException("El paso {$expectedPaso} mezcla confianza dentro de «pertinencia» («{$step['pertinencia']}»).");
        }
        if (!in_array($pertinenciaRaw, ['alta', 'media', 'baja'], true)) {
            throw new InvalidArgumentException("El campo «pertinencia» del paso {$expectedPaso} debe ser «alta», «media» o «baja».");
        }

        if (!is_string($step['confianza'])) {
            throw new InvalidArgumentException("El campo «confianza» del paso {$expectedPaso} debe ser texto con el estado de evidencia.");
        }
        $estadoDeclarado = preverix_estratega_parse_confianza($step['confianza'], $expectedPaso);

        // Regla 1: afirmaciones_citadas obligatorias y existentes en el expediente
        if (!is_array($step['afirmaciones_citadas']) || !array_is_list($step['afirmaciones_citadas']) || $step['afirmaciones_citadas'] === []) {
            throw new InvalidArgumentException("SIN_CITA: el paso {$expectedPaso} no incluye códigos en «afirmaciones_citadas» (Regla 1).");
        }

        if (!is_bool($step['es_verificacion'])) {
            throw new InvalidArgumentException("El campo «es_verificacion» del paso {$expectedPaso} debe ser booleano.");
        }
        if (!is_bool($step['simulado'])) {
            throw new InvalidArgumentException("El campo «simulado» del paso {$expectedPaso} debe ser booleano.");
        }

        $citasLimpias = [];
        $respaldosPaso = [];
        $estadosRealesCita = [];
        $haySimuladoEnCitas = false;
        $cargoIdResuelto = null;
        $canalIdResuelto = null;

        // Si cargo_o_canal menciona un código de cargo o canal registrado, resolver su ID.
        foreach ($cargosByCode as $cgCode => $cgInfo) {
            $cgCodeStr = (string) $cgCode;
            if ($cargoOCanal === $cgCodeStr || str_contains($cargoOCanal, $cgCodeStr)) {
                $cargoIdResuelto = $cgInfo['id'] ?? null;
                if (!empty($cgInfo['simulado']) || str_starts_with($cgCodeStr, 'DEMO-')) {
                    $haySimuladoEnCitas = true;
                }
                break;
            }
        }
        foreach ($canalesByCode as $cnCode => $cnInfo) {
            $cnCodeStr = (string) $cnCode;
            if ($cargoOCanal === $cnCodeStr || str_contains($cargoOCanal, $cnCodeStr)) {
                $canalIdResuelto = $cnInfo['id'] ?? null;
                if (!empty($cnInfo['simulado']) || str_starts_with($cnCodeStr, 'DEMO-')) {
                    $haySimuladoEnCitas = true;
                }
                break;
            }
        }

        foreach ($step['afirmaciones_citadas'] as $rawCita) {
            if (!is_string($rawCita) || trim($rawCita) === '') {
                throw new InvalidArgumentException("SIN_CITA: código vacío en «afirmaciones_citadas» del paso {$expectedPaso}.");
            }
            $cita = trim($rawCita);
            if (isset($claimsByRef[$cita]) && is_array($claimsByRef[$cita])) {
                $claimInfo = $claimsByRef[$cita];
                $citasLimpias[] = $cita;
                $versionKey = (string) ($claimInfo['afirmacion_version_id'] ?? $cita);
                $respaldosPaso[$versionKey] = $claimInfo;
                $estadosRealesCita[] = (string) $claimInfo['estado_e'];
                if (!empty($claimInfo['simulado']) || str_starts_with($cita, 'DEMO-')) {
                    $haySimuladoEnCitas = true;
                }
                if ($cargoIdResuelto === null && ($claimInfo['cargo_id'] ?? null) !== null) {
                    $cargoIdResuelto = $claimInfo['cargo_id'];
                }
                if ($canalIdResuelto === null && ($claimInfo['canal_id'] ?? null) !== null) {
                    $canalIdResuelto = $claimInfo['canal_id'];
                }
            } elseif (isset($cargosByCode[$cita]) && is_array($cargosByCode[$cita]) && !empty($cargosByCode[$cita]['claims'])) {
                $cgInfo = $cargosByCode[$cita];
                $citasLimpias[] = $cita;
                if (!empty($cgInfo['simulado']) || str_starts_with($cita, 'DEMO-')) {
                    $haySimuladoEnCitas = true;
                }
                if ($cargoIdResuelto === null) {
                    $cargoIdResuelto = $cgInfo['id'] ?? null;
                }
                foreach ($cgInfo['claims'] as $idxClaim => $claimInfo) {
                    $versionKey = (string) ($claimInfo['afirmacion_version_id'] ?? ($cita . '#' . $idxClaim));
                    $respaldosPaso[$versionKey] = $claimInfo;
                    $estadosRealesCita[] = (string) $claimInfo['estado_e'];
                    if (!empty($claimInfo['simulado'])) {
                        $haySimuladoEnCitas = true;
                    }
                }
            } else {
                throw new InvalidArgumentException(
                    "REFERENCIA_FUERA_CONTEXTO: la cita «{$cita}» del paso {$expectedPaso} no existe como afirmación activa aprobada ni cargo con respaldo en el expediente."
                );
            }
        }

        $estadosRealesCita = array_values(array_unique($estadosRealesCita));
        if (!in_array($estadoDeclarado, $estadosRealesCita, true)) {
            throw new InvalidArgumentException(
                "CONFIANZA_INCOHERENTE: el paso {$expectedPaso} declara confianza «{$estadoDeclarado}», pero las afirmaciones citadas tienen estado ["
                . implode(', ', $estadosRealesCita) . '] en la base (Regla 2).'
            );
        }

        // Regla 3: si la evidencia es E5 o E6, debe proponerse como verificación (es_verificacion: true)
        $soloSugeridaOPendiente = array_diff($estadosRealesCita, ['E5', 'E6']) === [] || in_array($estadoDeclarado, ['E5', 'E6'], true);
        if ($soloSugeridaOPendiente && $step['es_verificacion'] !== true) {
            throw new InvalidArgumentException(
                "REGLA_VERIFICACION_E5_E6: el paso {$expectedPaso} se apoya en evidencia {$estadoDeclarado} (sugerida o pendiente/conflicto) y debe marcarse como tarea de verificación («es_verificacion»: true)."
            );
        }

        // Regla 6: registros DEMO deben marcarse simulado = true
        if ($haySimuladoEnCitas && $step['simulado'] !== true) {
            throw new InvalidArgumentException(
                "REGLA_SIMULADO: el paso {$expectedPaso} cita registros simulados (DEMO-) pero marca «simulado»: false."
            );
        }

        $pasoNorm = [
            'paso' => $expectedPaso,
            'accion' => $accion,
            'cargo_o_canal' => $cargoOCanal,
            'pertinencia' => $pertinenciaRaw,
            'confianza' => trim($step['confianza']),
            'estado_confianza' => $estadoDeclarado,
            'afirmaciones_citadas' => array_values(array_unique($citasLimpias)),
            'es_verificacion' => $step['es_verificacion'],
            'simulado' => $step['simulado'],
        ];
        $pasosNormalizados[] = $pasoNorm;
        $pasosResueltos[] = [
            'paso' => $pasoNorm,
            'cargo_id' => $cargoIdResuelto,
            'canal_id' => $canalIdResuelto,
            'respaldos' => array_values($respaldosPaso),
        ];
    }

    return [
        'plan_normalizado' => [
            'plan_r01' => $pasosNormalizados,
            'vacios_que_limitan_el_plan' => $vaciosLista,
            'advertencia' => PREVERIX_ESTRATEGA_ADVERTENCIA,
        ],
        'pasos_resueltos' => $pasosResueltos,
    ];
}

/**
 * Validador en código PHP del JSON del Plan R01 conectado a MySQL (Documento 5 §4.3 y §4.4).
 * Consulta el catálogo vigente del expediente en base de datos y delega la validación pura
 * en preverix_estratega_validar_plan_con_catalogo().
 *
 * @return array{
 *   plan_normalizado: array<string, mixed>,
 *   pasos_resueltos: list<array<string, mixed>>
 * }
 */
function preverix_estratega_validar_plan(PDO $pdo, string $environment, string $caseId, string $rawJson): array
{
    preverix_environment($environment);
    $catalogo = preverix_estratega_catalogo_referencias($pdo, (int) $caseId);
    return preverix_estratega_validar_plan_con_catalogo($environment, $rawJson, $catalogo);
}

/**
 * Reserva y consume atómicamente 1 intento del presupuesto compartido de 20 llamadas IA por expediente.
 */
function preverix_estratega_reservar_intento(
    PDO $pdo,
    string $environment,
    string $caseId,
    string $operacionId,
    int $numeroIntento,
    string $provider,
    string $model
): string {
    $pdo->beginTransaction();
    try {
        $stmtLock = $pdo->prepare('SELECT id FROM expediente WHERE id = ? FOR UPDATE');
        $stmtLock->execute([$caseId]);

        $stmtCheck = $pdo->prepare('SELECT expediente_id FROM presupuesto_ia WHERE expediente_id = ?');
        $stmtCheck->execute([$caseId]);
        if (!$stmtCheck->fetchColumn()) {
            $stmtInsPres = $pdo->prepare('INSERT INTO presupuesto_ia (expediente_id, codigo_demo) VALUES (?, ?)');
            $stmtInsPres->execute([$caseId, preverix_d5_code($environment, 'PRES')]);
        }

        $stmtBudget = $pdo->prepare('SELECT intentos_consumidos, intentos_reservados FROM presupuesto_ia WHERE expediente_id = ? FOR UPDATE');
        $stmtBudget->execute([$caseId]);
        $budget = $stmtBudget->fetch();
        if (!$budget || ((int) $budget['intentos_consumidos'] + (int) $budget['intentos_reservados']) >= 20) {
            throw new InvalidArgumentException('PRESUPUESTO_AGOTADO: se alcanzó el límite de 20 envíos IA del expediente. Utilice la validación manual de JSON o el registro manual.');
        }

        $pdo->prepare('UPDATE presupuesto_ia SET intentos_consumidos = intentos_consumidos + 1 WHERE expediente_id = ?')
            ->execute([$caseId]);

        $attemptId = preverix_case_new_operation();
        $pdo->prepare(
            "INSERT INTO intento_ia (id, operacion_id, numero_intento, proveedor, modelo, estado, codigo_demo)
             VALUES (?, ?, ?, ?, ?, 'en_vuelo', ?)"
        )->execute([$attemptId, $operacionId, $numeroIntento, $provider, $model, preverix_d5_code($environment, 'INT')]);

        $pdo->commit();
        return $attemptId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Persiste una propuesta validada de Plan R01 en plan_sugerido (estado = 'guardado'),
 * SIN crear ninguna fila en accion hasta que la persona confirme «Aceptar plan».
 *
 * @param array<string, mixed> $planNormalizado
 */
function preverix_estratega_persistir_propuesta(
    PDO $pdo,
    string $environment,
    string $caseId,
    array $planNormalizado,
    string $operator,
    ?string $operacionIaId = null,
    string $rutaAgente = 'ruta_a',
    ?string $promptVersion = 'estratega_v1.md'
): int {
    $stmt = $pdo->prepare(
        "INSERT INTO plan_sugerido
            (expediente_id, operacion_ia_id, ruta_agente, prompt_version, plan_json, advertencia, estado, operador, codigo_demo)
         VALUES (?, ?, ?, ?, ?, ?, 'guardado', ?, ?)"
    );
    $stmt->execute([
        $caseId,
        $operacionIaId,
        $rutaAgente,
        $promptVersion,
        json_encode($planNormalizado, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        PREVERIX_ESTRATEGA_ADVERTENCIA,
        $operator,
        preverix_d5_code($environment, 'PLAN'),
    ]);
    return (int) $pdo->lastInsertId();
}

/**
 * Valida y registra una propuesta JSON pegada manualmente o recibida para revisión previa a aceptación.
 *
 * @return array{plan_sugerido_id: int, plan: array<string, mixed>}
 */
function preverix_estratega_guardar_propuesta_json(
    PDO $pdo,
    string $environment,
    string $caseId,
    string $rawJson,
    string $operator
): array {
    $validado = preverix_estratega_validar_plan($pdo, $environment, $caseId, $rawJson);
    $id = preverix_estratega_persistir_propuesta(
        $pdo,
        $environment,
        $caseId,
        $validado['plan_normalizado'],
        $operator,
        null,
        'ruta_a',
        null
    );
    return [
        'plan_sugerido_id' => $id,
        'plan' => $validado['plan_normalizado'],
    ];
}

/**
 * Ejecuta una consulta al Agente Estratega R01 (Ruta A) con ciclo de herramientas de solo lectura,
 * control de presupuesto (componente C6) y respaldo Groq -> Gemini ante HTTP 503 o cuota agotada.
 *
 * @param 'consulta'|'plan' $modo
 * @return array{
 *   operacion_id: string,
 *   proveedor: string,
 *   modelo: string,
 *   respaldo_usado: bool,
 *   aviso_respaldo: ?string,
 *   respuesta_texto: string,
 *   tool_calls: list<array<string, mixed>>,
 *   plan_sugerido_id: ?int,
 *   plan_validado: ?array<string, mixed>,
 *   error_validacion_plan: ?string
 * }
 */
function preverix_estratega_consultar(
    PDO $pdo,
    string $environment,
    string $caseId,
    string $mensajeUsuario,
    string $modo,
    string $operator,
    string $promptVersion = 'estratega_v1.md',
    ?string $operacionId = null,
    ?callable $httpTransport = null
): array {
    preverix_environment($environment);
    if (!in_array($modo, ['consulta', 'plan'], true)) {
        throw new InvalidArgumentException('Modo de consulta al estratega inválido.');
    }

    $pregunta = trim($mensajeUsuario);
    if ($modo === 'plan' && $pregunta === '') {
        $pregunta = 'Elabora el Plan R01 completo (de 5 a 8 pasos cubriendo los 6 hitos R01) consultando primero el expediente, los vacíos y los cargos registrados.';
    }
    if ($pregunta === '' || mb_strlen($pregunta, 'UTF-8') > 1500) {
        throw new InvalidArgumentException('Escriba una pregunta o solicitud de hasta 1500 caracteres para el agente.');
    }

    $prompt = preverix_llm_estratega_prompt($promptVersion);
    $instruccionTurno = $modo === 'plan'
        ? "[MODO: plan_r01]\nSolicitud del operador: " . $pregunta . "\nRecuerda: consulta primero las herramientas de solo lectura (ver_expediente, ver_vacios, buscar_cargos, ver_afirmaciones) y devuelve ÚNICAMENTE el objeto JSON válido con plan_r01 (5 a 8 pasos), vacios_que_limitan_el_plan y advertencia exacta."
        : "[MODO: consulta]\nPregunta del operador: " . $pregunta;

    if (mb_strlen($prompt . $instruccionTurno, 'UTF-8') > 8000) {
        throw new InvalidArgumentException('CONTEXTO_EXCEDE_8000: el prompt y la pregunta superan el límite de 8000 caracteres.');
    }

    $settings = preverix_llm_settings();
    $providerOrder = preverix_llm_provider_order($settings);
    if ($providerOrder === []) {
        throw new InvalidArgumentException('Configure GROQ_API_KEY y GROQ_MODEL (o GEMINI_API_KEY y GEMINI_MODEL) en el .env local.');
    }

    $opId = $operacionId !== null && $operacionId !== ''
        ? preverix_detail_uuid($operacionId, 'operación')
        : preverix_case_new_operation();

    // Idempotencia: si la misma operación ya fue completada, devolver su resultado sin reenviar.
    $stmtExisting = $pdo->prepare('SELECT estado, resultado_json FROM operacion_ia WHERE id = ? AND expediente_id = ?');
    $stmtExisting->execute([$opId, $caseId]);
    if ($existing = $stmtExisting->fetch()) {
        if ($existing['estado'] === 'completada' && is_string($existing['resultado_json'])) {
            $cached = json_decode($existing['resultado_json'], true);
            if (is_array($cached)) {
                return $cached;
            }
        }
        throw new InvalidArgumentException('Esta operación del estratega ya fue enviada. Envíe una nueva consulta.');
    }

    $roPdo = preverix_estratega_readonly_connect($environment);
    $toolExecutor = static fn (string $toolName, array $args): array => preverix_estratega_ejecutar_herramienta($roPdo, $environment, $toolName, $args);

    $claveIdemp = hash('sha256', json_encode([$caseId, $modo, $pregunta, $promptVersion, $opId], JSON_THROW_ON_ERROR));
    $pdo->prepare(
        "INSERT INTO operacion_ia (id, expediente_id, componente, clave_idempotencia, estado, codigo_demo)
         VALUES (?, ?, 'C6', ?, 'iniciada', ?)"
    )->execute([$opId, $caseId, $claveIdemp, preverix_d5_code($environment, 'OP')]);

    $provider = $providerOrder[0];
    $respaldoUsado = false;
    $agentRun = null;

    try {
        for ($attemptNum = 1; $attemptNum <= 2; $attemptNum++) {
            $model = $settings[strtoupper($provider) . '_MODEL'] ?? '';
            if ($model === '') {
                throw new InvalidArgumentException('Falta el modelo configurado para ' . $provider . '.');
            }
            $attemptId = preverix_estratega_reservar_intento($pdo, $environment, $caseId, $opId, $attemptNum, $provider, $model);
            try {
                $agentRun = preverix_llm_agent_run(
                    $settings,
                    $provider,
                    $prompt,
                    $instruccionTurno,
                    $toolExecutor,
                    6,
                    $httpTransport
                );
                $pdo->prepare("UPDATE intento_ia SET estado = 'enviado_confirmado' WHERE id = ?")
                    ->execute([$attemptId]);
                break;
            } catch (PreverixLlmException $e) {
                $pdo->prepare("UPDATE intento_ia SET estado = 'fallado', motivo = ? WHERE id = ?")
                    ->execute([$e->getMessage(), $attemptId]);
                if ($attemptNum === 1 && $provider === 'groq' && $e->fallbackEligible && ($providerOrder[1] ?? null) === 'gemini') {
                    $provider = 'gemini';
                    $respaldoUsado = true;
                    continue;
                }
                throw $e;
            }
        }

        if ($agentRun === null) {
            throw new PreverixLlmException('No se obtuvo respuesta del proveedor IA para el agente estratega.');
        }

        $planSugeridoId = null;
        $planValidado = null;
        $errorValidacionPlan = null;

        $candidatoJson = preverix_estratega_extraer_json($agentRun['text']);
        $parecePlan = $modo === 'plan' || ($candidatoJson !== null && str_contains($candidatoJson, '"plan_r01"'));

        if ($parecePlan) {
            try {
                $val = preverix_estratega_validar_plan($pdo, $environment, $caseId, $agentRun['text']);
                $planValidado = $val['plan_normalizado'];
                $planSugeridoId = preverix_estratega_persistir_propuesta(
                    $pdo,
                    $environment,
                    $caseId,
                    $planValidado,
                    $operator,
                    $opId,
                    'ruta_a',
                    $promptVersion
                );
            } catch (InvalidArgumentException $valEx) {
                $errorValidacionPlan = $valEx->getMessage();
            }
        }

        $resultadoFinal = [
            'operacion_id' => $opId,
            'proveedor' => $agentRun['provider'],
            'modelo' => $agentRun['model'],
            'respaldo_usado' => $respaldoUsado,
            'aviso_respaldo' => $respaldoUsado ? 'Groq no disponible; se utilizó Gemini de respaldo.' : null,
            'respuesta_texto' => $agentRun['text'],
            'tool_calls' => $agentRun['tool_calls'],
            'plan_sugerido_id' => $planSugeridoId,
            'plan_validado' => $planValidado,
            'error_validacion_plan' => $errorValidacionPlan,
        ];

        $pdo->prepare("UPDATE operacion_ia SET estado = 'completada', resultado_json = ? WHERE id = ?")
            ->execute([json_encode($resultadoFinal, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $opId]);

        return $resultadoFinal;
    } catch (Throwable $e) {
        $pdo->prepare("UPDATE operacion_ia SET estado = 'fallada' WHERE id = ?")->execute([$opId]);
        throw $e;
    }
}

/**
 * Aceptación humana expresa de un Plan R01 validado (guardado en plan_sugerido).
 * Guarda en una única transacción los 5 a 8 pasos en accion (estado = 'pendiente', origen = 'plan_c6'),
 * sus citas exactas en accion_respaldo y su traza inicial en accion_historial.
 *
 * @return array{acciones_creadas: int, ya_aceptado: bool, plan_sugerido_id: int}
 */
function preverix_estratega_aceptar_plan(
    PDO $pdo,
    string $environment,
    string $caseId,
    int $planSugeridoId,
    string $operator
): array {
    preverix_environment($environment);
    if ($planSugeridoId <= 0) {
        throw new InvalidArgumentException('Identificador de propuesta de plan inválido.');
    }

    $ownsTx = !$pdo->inTransaction();
    if ($ownsTx) {
        $pdo->beginTransaction();
    }
    try {
        $pdo->prepare('SELECT id FROM expediente WHERE id = ? FOR UPDATE')->execute([$caseId]);

        $stmtPlan = $pdo->prepare(
            'SELECT id, expediente_id, plan_json, estado, codigo_demo
             FROM plan_sugerido
             WHERE id = ? AND expediente_id = ?'
        );
        // La serialización la garantiza el bloqueo FOR UPDATE sobre expediente (la cuenta PHP solo
        // tiene SELECT/INSERT sobre plan_sugerido, según database/dia5-permisos.sql).
        $stmtPlan->execute([$planSugeridoId, $caseId]);
        $planRow = $stmtPlan->fetch();
        if (!$planRow) {
            throw new InvalidArgumentException('La propuesta de Plan R01 no existe en el expediente activo.');
        }
        if ($planRow['estado'] === 'descartado') {
            throw new InvalidArgumentException('La propuesta de Plan R01 fue descartada y no puede aceptarse.');
        }

        // Idempotencia: si ya se aceptó este plan_sugerido_id, no duplicar acciones.
        $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM accion WHERE expediente_id = ? AND plan_sugerido_id = ?');
        $stmtCount->execute([$caseId, $planSugeridoId]);
        $existentes = (int) $stmtCount->fetchColumn();
        if ($existentes > 0 || $planRow['estado'] === 'aceptado') {
            if ($ownsTx) {
                $pdo->commit();
            }
            return [
                'acciones_creadas' => $existentes,
                'ya_aceptado' => true,
                'plan_sugerido_id' => $planSugeridoId,
            ];
        }

        // Revalidar el JSON contra el catálogo vigente del expediente antes de insertar acciones.
        // plan_json guarda el plan normalizado, que añade el campo derivado «estado_confianza»;
        // se retira para volver a validar exactamente el contrato de salida del agente.
        $planGuardado = json_decode((string) $planRow['plan_json'], true);
        if (!is_array($planGuardado) || !isset($planGuardado['plan_r01']) || !is_array($planGuardado['plan_r01'])) {
            throw new InvalidArgumentException('JSON_INVALIDO: la propuesta guardada no contiene un Plan R01 legible.');
        }
        foreach ($planGuardado['plan_r01'] as &$pasoGuardado) {
            if (is_array($pasoGuardado)) {
                unset($pasoGuardado['estado_confianza']);
            }
        }
        unset($pasoGuardado);
        $validado = preverix_estratega_validar_plan(
            $pdo,
            $environment,
            $caseId,
            json_encode($planGuardado, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
        );

        $stmtInsAccion = $pdo->prepare(
            "INSERT INTO accion
                (expediente_id, origen, plan_sugerido_id, paso, cargo_id, canal_id,
                 responsable, fecha_prevista, responsable_causa, pertinencia_nivel,
                 pertinencia_justificacion, estado, limitacion, codigo_demo)
             VALUES (?, 'plan_c6', ?, ?, ?, ?, NULL, NULL, ?, ?, ?, 'pendiente', ?, ?)"
        );
        $stmtInsRespaldo = $pdo->prepare(
            'INSERT INTO accion_respaldo
                (accion_id, afirmacion_version_id, evaluacion_id, justificacion, orden, codigo_demo)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmtInsHistorial = $pdo->prepare(
            'INSERT INTO accion_historial
                (accion_id, campo_modificado, valor_anterior, valor_nuevo, autor, motivo, codigo_demo)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );

        $creadas = 0;
        foreach ($validado['pasos_resueltos'] as $item) {
            $paso = $item['paso'];
            $etiquetaTipo = $paso['es_verificacion'] ? '[Verificación] ' : '';
            $textoPaso = preverix_llm_limit(
                sprintf('Paso %d · %s%s (Vía/sujeto: %s)', $paso['paso'], $etiquetaTipo, $paso['accion'], $paso['cargo_o_canal']),
                500
            );
            $justificacionPertinencia = preverix_llm_limit(
                sprintf(
                    'Pertinencia %s separada de confianza (%s). Citas: %s.',
                    $paso['pertinencia'],
                    $paso['confianza'],
                    implode(', ', $paso['afirmaciones_citadas'])
                ),
                500
            );
            $limitacion = $paso['es_verificacion']
                ? preverix_llm_limit('Tarea de verificación previa obligatoria (' . $paso['confianza'] . '); no habilita contacto directo.', 500)
                : preverix_llm_limit('Sujeto a canal oficial y advertencia R01: ' . PREVERIX_ESTRATEGA_ADVERTENCIA, 500);

            $accCode = preverix_d5_code($environment, 'ACC');
            // INV-8 (ck_accion_naturaleza): una acción real no enlaza cargo_id/canal_id.
            $cargoId = $accCode === null ? null : $item['cargo_id'];
            $canalId = $accCode === null ? null : $item['canal_id'];
            $stmtInsAccion->execute([
                $caseId,
                $planSugeridoId,
                $textoPaso,
                $cargoId,
                $canalId,
                'Responsable y fecha por asignar manualmente tras aceptar el Plan R01.',
                $paso['pertinencia'],
                $justificacionPertinencia,
                $limitacion,
                $accCode,
            ]);
            $accionId = (int) $pdo->lastInsertId();
            $creadas++;

            if ($item['respaldos'] === []) {
                throw new InvalidArgumentException("SIN_CITA: el paso {$paso['paso']} no tiene respaldos resolubles en la base; no se acepta el plan.");
            }
            $orden = 1;
            $codigosRespaldo = [];
            foreach ($item['respaldos'] as $resp) {
                $codigosRespaldo[] = $resp['afirmacion_codigo'] . ' [' . $resp['estado_e'] . '/' . $resp['vigencia_v'] . ']';
                $stmtInsRespaldo->execute([
                    $accionId,
                    $resp['afirmacion_version_id'],
                    $resp['evaluacion_id'],
                    preverix_llm_limit('Respaldo citado en paso ' . $paso['paso'] . ' (' . $resp['afirmacion_codigo'] . ': ' . $resp['estado_e'] . '/' . $resp['vigencia_v'] . ').', 500),
                    $orden++,
                    preverix_d5_code($environment, 'ACCRES'),
                ]);
            }

            $motivoHistorial = 'Aceptación humana expresa del Plan R01 propuesto por el agente estratega (Ruta A).';
            $stmtInsHistorial->execute([
                $accionId,
                'estado',
                'propuesta validada en plan_sugerido #' . $planSugeridoId,
                'pendiente',
                $operator,
                $motivoHistorial,
                preverix_d5_code($environment, 'ACCHIS'),
            ]);
            $stmtInsHistorial->execute([
                $accionId,
                'respaldos',
                '',
                implode(', ', $codigosRespaldo),
                $operator,
                $motivoHistorial,
                preverix_d5_code($environment, 'ACCHIS'),
            ]);
        }

        // La aceptación queda registrada por las filas accion.plan_sugerido_id + accion_historial;
        // plan_sugerido permanece inmutable (sin UPDATE concedido a la cuenta PHP).

        if ($ownsTx) {
            $pdo->commit();
        }
        return [
            'acciones_creadas' => $creadas,
            'ya_aceptado' => false,
            'plan_sugerido_id' => $planSugeridoId,
        ];
    } catch (Throwable $e) {
        if ($ownsTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Carga la última propuesta validada de plan_sugerido y las acciones R01 vigentes del expediente.
 *
 * @return array{
 *   propuesta_actual: ?array<string, mixed>,
 *   acciones_plan_c6: list<array<string, mixed>>,
 *   acciones_manuales: list<array<string, mixed>>,
 *   presupuesto_consumido: int
 * }
 */
function preverix_estratega_estado_expediente(PDO $pdo, int $caseId, ?int $selectedPlanId = null): array
{
    if ($selectedPlanId !== null && $selectedPlanId > 0) {
        $stmtP = $pdo->prepare('SELECT * FROM plan_sugerido WHERE id = ? AND expediente_id = ?');
        $stmtP->execute([$selectedPlanId, $caseId]);
    } else {
        $stmtP = $pdo->prepare('SELECT * FROM plan_sugerido WHERE expediente_id = ? ORDER BY id DESC LIMIT 1');
        $stmtP->execute([$caseId]);
    }
    $propRow = $stmtP->fetch() ?: null;
    if ($propRow !== null) {
        $propRow['plan_decoded'] = json_decode((string) $propRow['plan_json'], true);
        $stmtAccCount = $pdo->prepare('SELECT COUNT(*) FROM accion WHERE expediente_id = ? AND plan_sugerido_id = ?');
        $stmtAccCount->execute([$caseId, $propRow['id']]);
        $propRow['aceptado_acciones'] = (int) $stmtAccCount->fetchColumn();
    }

    $stmtAcc = $pdo->prepare(
        "SELECT ac.*,
                c.codigo_demo AS cargo_codigo_demo,
                c.titulo_original AS cargo_titulo,
                cn.codigo_demo AS canal_codigo_demo,
                cn.url AS canal_url,
                (SELECT GROUP_CONCAT(
                    CONCAT(COALESCE(a.codigo_demo, CONCAT('AFI-', a.id)), ' [', ev.estado_e, '/', ev.vigencia_v, ']')
                    ORDER BY ar.orden ASC SEPARATOR ', '
                 )
                 FROM accion_respaldo ar
                 JOIN afirmacion_version av ON av.id = ar.afirmacion_version_id
                 JOIN afirmacion a ON a.id = av.afirmacion_id
                 LEFT JOIN evaluacion ev ON ev.id = ar.evaluacion_id
                 WHERE ar.accion_id = ac.id) AS citas_resumen
         FROM accion ac
         LEFT JOIN cargo c ON c.id = ac.cargo_id
         LEFT JOIN canal cn ON cn.id = ac.canal_id
         WHERE ac.expediente_id = ?
         ORDER BY ac.id ASC"
    );
    $stmtAcc->execute([$caseId]);

    $accionesC6 = [];
    $accionesManuales = [];
    foreach ($stmtAcc->fetchAll() as $row) {
        if ($row['origen'] === 'plan_c6') {
            $accionesC6[] = $row;
        } else {
            $accionesManuales[] = $row;
        }
    }

    $stmtBudget = $pdo->prepare('SELECT intentos_consumidos FROM presupuesto_ia WHERE expediente_id = ?');
    $stmtBudget->execute([$caseId]);
    $budget = (int) $stmtBudget->fetchColumn();

    return [
        'propuesta_actual' => $propRow,
        'acciones_plan_c6' => $accionesC6,
        'acciones_manuales' => $accionesManuales,
        'presupuesto_consumido' => $budget,
    ];
}

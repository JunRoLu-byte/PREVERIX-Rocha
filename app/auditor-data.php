<?php

declare(strict_types=1);

require_once __DIR__ . '/directorio-data.php';

/**
 * Frase obligatoria y textual del Documento 5 (§3) cuando ninguna celda presenta vacíos.
 * El auditor nunca declara "cobertura total" ni exhaustividad.
 */
const PREVERIX_AUDITOR_FRASE_CIERRE = 'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos';

/** Cinco estados del auditor según Documento 5 (§3) y enmienda D5.1 de design.md (§4.4). */
const PREVERIX_AUDITOR_ESTADOS = [
    'no_aplica' => 'No aplica',
    'sin_evidencia' => 'Sin evidencia',
    'solo_sugerida' => 'Solo sugerida',
    'evidencia_parcial' => 'Evidencia parcial',
    'con_evidencia_cliente' => 'Con evidencia del cliente',
];

/** Estados que constituyen un vacío de investigación y exigen tarea correctiva. */
const PREVERIX_AUDITOR_ESTADOS_VACIO = [
    'sin_evidencia',
    'solo_sugerida',
    'evidencia_parcial',
];

const PREVERIX_AUDITOR_PRIORIDADES = [
    'alta_critica' => 'Alta, crítica',
    'alta' => 'Alta',
    'media' => 'Media',
    'baja' => 'Baja',
];

/**
 * Definición canónica de las 9 celdas M1–M9 conforme a docs/D0.md (sección F) y revisión P-01.
 * Incluye las consultas manuales previstas en D0 F (búsqueda manual externa, nunca automática).
 */
const PREVERIX_AUDITOR_MATRIZ_D0 = [
    'M1' => [
        'orden' => 1,
        'familia' => 'compras_bienes',
        'nivel' => 'gerencia',
        'prioridad_d0' => 'media',
        'hipotesis' => 'Define políticas.',
        'accion_base' => 'Revisar memoria anual, gobierno corporativo y portal oficial de proveedores del cliente para identificar la gerencia de compras o abastecimiento.',
        'consultas_manuales' => [
            'Las Bambas gerente compras abastecimiento bienes',
            'Las Bambas procurement manager supply chain',
        ],
    ],
    'M2' => [
        'orden' => 2,
        'familia' => 'compras_bienes',
        'nivel' => 'jefatura',
        'prioridad_d0' => 'alta_critica',
        'hipotesis' => 'Coordina abastecimiento.',
        'accion_base' => 'Consultar en el portal oficial de proveedores y documentos de abastecimiento del cliente el área o jefatura que coordina compras y homologaciones.',
        'consultas_manuales' => [
            'Las Bambas abastecimiento proyectos jefe compras',
            'Las Bambas projects sourcing head of procurement',
        ],
    ],
    'M3' => [
        'orden' => 3,
        'familia' => 'compras_bienes',
        'nivel' => 'profesional',
        'prioridad_d0' => 'alta_critica',
        'hipotesis' => 'Gestiona cotizaciones.',
        'accion_base' => 'Verificar en guías de registro de proveedores y documentos oficiales de compras los cargos profesionales que gestionan cotizaciones de bienes.',
        'consultas_manuales' => [
            'Las Bambas comprador abastecimiento registro proveedores',
            'Las Bambas buyer procurement supplier registration',
        ],
    ],
    'M4' => [
        'orden' => 4,
        'familia' => 'materiales_almacenes',
        'nivel' => 'gerencia',
        'prioridad_d0' => 'baja',
        'hipotesis' => 'Sin función directa acreditada en catálogo.',
        'accion_base' => 'Anotar búsqueda manual en publicaciones oficiales de logística y almacenes del cliente para confirmar si existe gerencia específica de materiales.',
        'consultas_manuales' => [
            'Las Bambas gerente materiales almacenes logística',
            'Las Bambas materials warehouse manager',
        ],
    ],
    'M5' => [
        'orden' => 5,
        'familia' => 'materiales_almacenes',
        'nivel' => 'jefatura',
        'prioridad_d0' => 'media',
        'hipotesis' => 'Supervisa catalogación.',
        'accion_base' => 'Revisar manuales o requisitos públicos para proveedores de bienes sobre supervisión de catalogación e inventarios.',
        'consultas_manuales' => [
            'Las Bambas jefe catalogación materiales almacenes',
            'Las Bambas materials cataloging inventory supervisor',
        ],
    ],
    'M6' => [
        'orden' => 6,
        'familia' => 'materiales_almacenes',
        'nivel' => 'profesional',
        'prioridad_d0' => 'alta',
        'hipotesis' => 'Codifica materiales.',
        'accion_base' => 'Buscar en instructivos oficiales de recepción o catalogación de materiales del cliente la función profesional de codificación.',
        'consultas_manuales' => [
            'Las Bambas analista codificación catalogación materiales',
            'Las Bambas materials coding specialist catalog',
        ],
    ],
    'M7' => [
        'orden' => 7,
        'familia' => 'usuario_tecnico',
        'nivel' => 'gerencia',
        'prioridad_d0' => 'baja',
        'hipotesis' => 'Lejos de la especificación según hipótesis inicial (aplicable con prioridad baja por P-01).',
        'accion_base' => 'Revisar reportes operativos y de sostenibilidad oficiales del cliente para documentar la gerencia técnica o de mantenimiento de planta.',
        'consultas_manuales' => [
            'Las Bambas gerente mantenimiento planta operaciones',
            'Las Bambas maintenance manager plant operations',
        ],
    ],
    'M8' => [
        'orden' => 8,
        'familia' => 'usuario_tecnico',
        'nivel' => 'jefatura',
        'prioridad_d0' => 'alta_critica',
        'hipotesis' => 'Especifica material.',
        'accion_base' => 'Investigar en publicaciones técnicas oficiales de planta y mantenimiento la superintendencia o jefatura que especifica materiales resistentes a corrosión (FRP/PRFV).',
        'consultas_manuales' => [
            'Las Bambas superintendente mantenimiento planta',
            'Las Bambas maintenance superintendent plant',
        ],
    ],
    'M9' => [
        'orden' => 9,
        'familia' => 'usuario_tecnico',
        'nivel' => 'profesional',
        'prioridad_d0' => 'media',
        'hipotesis' => 'Ingeniería de confiabilidad.',
        'accion_base' => 'Consultar documentos técnicos públicos del cliente para verificar cargos de ingeniería de confiabilidad o mantenimiento de planta con evidencia oficial vigente.',
        'consultas_manuales' => [
            'Las Bambas ingeniero confiabilidad mantenimiento planta',
            'Las Bambas reliability engineer plant maintenance',
        ],
    ],
];

/**
 * Resuelve el código canónico M1–M9 a partir de familia y nivel.
 */
function preverix_auditor_codigo_celda(string $familia, string $nivel): string
{
    foreach (PREVERIX_AUDITOR_MATRIZ_D0 as $codigo => $meta) {
        if ($meta['familia'] === $familia && $meta['nivel'] === $nivel) {
            return $codigo;
        }
    }
    throw new InvalidArgumentException("Combinación familia/nivel fuera de la matriz M1–M9: {$familia}/{$nivel}.");
}

/**
 * Construye la tarea correctiva determinista (sin IA) incluyendo las consultas manuales del D0 sección F.
 *
 * @param list<string> $referencias
 * @return array{descripcion: string, consultas_manuales: list<string>, prioridad: string, redaccion_ia: bool}
 */
function preverix_auditor_tarea_correctiva(
    string $codigoCelda,
    string $estado,
    string $prioridad,
    array $referencias = []
): array {
    $meta = PREVERIX_AUDITOR_MATRIZ_D0[$codigoCelda] ?? null;
    if ($meta === null) {
        throw new InvalidArgumentException("Celda desconocida: {$codigoCelda}.");
    }
    if (!array_key_exists($prioridad, PREVERIX_AUDITOR_PRIORIDADES)) {
        throw new InvalidArgumentException("Prioridad inválida para tarea correctiva: {$prioridad}.");
    }

    $consultasTexto = 'Consultas manuales D0: «' . implode('» / «', $meta['consultas_manuales']) . '».';
    $refTexto = $referencias !== [] ? ' Referencias actuales: ' . implode(', ', array_slice($referencias, 0, 4)) . '.' : '';

    $prefijoAccion = match ($estado) {
        'sin_evidencia' => $meta['accion_base'],
        'solo_sugerida' => 'Verificar o resolver con fuente oficial pública del cliente las sugerencias o registros en conflicto/pendientes (E5/E6) de la celda ' . $codigoCelda . '.' . $refTexto . ' ' . $meta['accion_base'],
        'evidencia_parcial' => 'Corroborar con fuente oficial pública del cliente y vigencia actual (E1/E3 con V1) los registros parciales existentes en ' . $codigoCelda . '.' . $refTexto . ' ' . $meta['accion_base'],
        default => $meta['accion_base'],
    };

    $descripcion = trim($prefijoAccion . ' ' . $consultasTexto);
    if (mb_strlen($descripcion, 'UTF-8') > 500) {
        $descripcion = rtrim(mb_substr($descripcion, 0, 497, 'UTF-8')) . '...';
    }

    return [
        'descripcion' => $descripcion,
        'consultas_manuales' => $meta['consultas_manuales'],
        'prioridad' => $prioridad,
        'redaccion_ia' => false,
    ];
}

/**
 * Clasifica determinísticamente una celda M1–M9 en uno de los 5 estados del Documento 5 (§3), sin llamadas a IA.
 *
 * Reglas exactas:
 *  1. no_aplica: aplica = 0 en celda_matriz (no genera vacío).
 *  2. sin_evidencia: ninguna afirmación vigente (vigencia_v != 'V3') apunta a un cargo de esa familia y nivel.
 *  3. con_evidencia_cliente: al menos una afirmación vigente está en E1 o E3 con vigencia V1 (no genera vacío).
 *  4. solo_sugerida: todas las afirmaciones vigentes de la celda están en E5 o E6.
 *  5. evidencia_parcial: hay al menos una afirmación vigente no sugerida (E2, E4, E7 o E1/E3 sin V1), pero ninguna E1/E3 con V1.
 *
 * @param array<string, mixed> $celdaRow Fila de celda_matriz
 * @param list<array<string, mixed>> $afirmaciones Afirmaciones activas aprobadas asociadas a la celda
 * @param list<array<string, mixed>> $cargos Cargos registrados con esa familia y nivel
 * @return array<string, mixed>
 */
function preverix_auditor_clasificar_celda(array $celdaRow, array $afirmaciones, array $cargos = []): array
{
    $familia = (string) ($celdaRow['familia'] ?? '');
    $nivel = (string) ($celdaRow['nivel'] ?? '');
    $codigoCelda = preverix_auditor_codigo_celda($familia, $nivel);
    $meta = PREVERIX_AUDITOR_MATRIZ_D0[$codigoCelda];

    $aplica = (bool) ($celdaRow['aplica'] ?? true);
    $motivoNoAplica = isset($celdaRow['motivo_no_aplica']) && trim((string) $celdaRow['motivo_no_aplica']) !== ''
        ? trim((string) $celdaRow['motivo_no_aplica'])
        : null;
    $prioridad = (string) ($celdaRow['prioridad'] ?? $meta['prioridad_d0']);
    if (!array_key_exists($prioridad, PREVERIX_AUDITOR_PRIORIDADES)) {
        $prioridad = $meta['prioridad_d0'];
    }

    $vigentes = [];
    $historicasV3 = [];
    $estadosResumen = [];
    $referencias = [];
    $codigosAfirmacion = [];

    foreach ($afirmaciones as $af) {
        $estadoE = (string) ($af['estado_e'] ?? '');
        $vigenciaV = (string) ($af['vigencia_v'] ?? '');
        $parEV = $estadoE . '/' . $vigenciaV;
        if (!in_array($parEV, $estadosResumen, true)) {
            $estadosResumen[] = $parEV;
        }

        $refCodigo = isset($af['afirmacion_codigo_demo']) && $af['afirmacion_codigo_demo'] !== null && $af['afirmacion_codigo_demo'] !== ''
            ? (string) $af['afirmacion_codigo_demo']
            : (string) ($af['afirmacion_version_id'] ?? ('AFI-' . ($af['afirmacion_id'] ?? '')));
        if ($refCodigo !== '' && !in_array($refCodigo, $codigosAfirmacion, true)) {
            $codigosAfirmacion[] = $refCodigo;
        }

        $versionId = (string) ($af['afirmacion_version_id'] ?? '');
        $refContrato = $versionId !== '' ? $versionId : $refCodigo;
        if ($refContrato !== '' && !in_array($refContrato, $referencias, true)) {
            $referencias[] = $refContrato;
        }

        if ($vigenciaV === 'V3') {
            $historicasV3[] = $af;
        } else {
            $vigentes[] = $af;
        }
    }
    sort($estadosResumen);

    $conteoClienteV1 = 0;
    $conteoClienteSinV1 = 0;
    $conteoParcialTerceroPropio = 0;
    $conteoE5 = 0;
    $conteoE6 = 0;

    foreach ($vigentes as $af) {
        $e = (string) $af['estado_e'];
        $v = (string) $af['vigencia_v'];
        if (in_array($e, ['E1', 'E3'], true)) {
            if ($v === 'V1') {
                $conteoClienteV1++;
            } else {
                $conteoClienteSinV1++;
            }
        } elseif (in_array($e, ['E2', 'E4', 'E7'], true)) {
            $conteoParcialTerceroPropio++;
        } elseif ($e === 'E5') {
            $conteoE5++;
        } elseif ($e === 'E6') {
            $conteoE6++;
        }
    }

    if (!$aplica) {
        $estado = 'no_aplica';
        $causa = 'Celda marcada como no aplicable en la matriz'
            . ($motivoNoAplica !== null ? ': ' . $motivoNoAplica : '.');
    } elseif (count($vigentes) === 0) {
        $estado = 'sin_evidencia';
        $causa = count($historicasV3) > 0
            ? 'Ninguna afirmación vigente apunta a un cargo de esta familia y nivel (solo constan ' . count($historicasV3) . ' registro(s) histórico(s) en V3).'
            : 'Ninguna afirmación vigente apunta a un cargo de esta familia y nivel.';
    } elseif ($conteoClienteV1 > 0) {
        $estado = 'con_evidencia_cliente';
        $causa = 'Existe al menos una afirmación confirmada por el cliente o corroborada por fuentes independientes (E1/E3) con vigencia V1. Representa cobertura documental registrada, no exhaustividad ni autoridad de compra.';
    } elseif (($conteoParcialTerceroPropio + $conteoClienteSinV1) === 0) {
        $estado = 'solo_sugerida';
        if ($conteoE5 > 0 && $conteoE6 > 0) {
            $causa = 'Todas las afirmaciones vigentes de la celda están en E5 («Sugerido por PREVERIX») o E6 («Pendiente o en conflicto»).';
        } elseif ($conteoE6 > 0) {
            $causa = 'Todas las afirmaciones vigentes de la celda están en E6 («Pendiente o en conflicto»), sin evidencia confirmada.';
        } else {
            $causa = 'Todas las afirmaciones vigentes de la celda están en E5 («Sugerido por PREVERIX»), sin evidencia factual confirmada.';
        }
    } else {
        $estado = 'evidencia_parcial';
        if ($conteoClienteSinV1 > 0 && $conteoParcialTerceroPropio === 0) {
            $causa = 'Existe afirmación E1/E3 en la celda pero con vigencia pendiente (V2), sin vigencia actual acreditada (V1).';
        } elseif ($conteoClienteSinV1 > 0) {
            $causa = 'Existen afirmaciones parciales (E2/E4/E7) y respaldo E1/E3 con vigencia pendiente (V2), sin afirmación E1/E3 vigente con evidencia (V1).';
        } else {
            $causa = 'Hay al menos una afirmación declarada por el profesional, reportada por tercero o testimonio (E2/E4/E7), pero ninguna confirmada por el cliente o corroborada independiente con vigencia V1 (E1/E3).';
        }
    }

    if (mb_strlen($causa, 'UTF-8') > 500) {
        $causa = rtrim(mb_substr($causa, 0, 497, 'UTF-8')) . '...';
    }

    $tieneVacio = in_array($estado, PREVERIX_AUDITOR_ESTADOS_VACIO, true);
    $tareaCorrectiva = $tieneVacio
        ? preverix_auditor_tarea_correctiva($codigoCelda, $estado, $prioridad, $codigosAfirmacion)
        : null;

    return [
        'celda' => $codigoCelda,
        'orden' => $meta['orden'],
        'celda_id' => isset($celdaRow['id']) ? (int) $celdaRow['id'] : null,
        'codigo_demo' => $celdaRow['codigo_demo'] ?? null,
        'familia' => $familia,
        'familia_etiqueta' => PREVERIX_DIRECTORY_FAMILIES[$familia] ?? $familia,
        'nivel' => $nivel,
        'nivel_etiqueta' => PREVERIX_DIRECTORY_LEVELS[$nivel] ?? $nivel,
        'hipotesis_d0' => $meta['hipotesis'],
        'consultas_manuales' => $meta['consultas_manuales'],
        'aplica' => $aplica,
        'motivo_no_aplica' => $motivoNoAplica,
        'prioridad' => $prioridad,
        'prioridad_etiqueta' => PREVERIX_AUDITOR_PRIORIDADES[$prioridad] ?? $prioridad,
        'estado_investigacion' => $estado,
        'estado_etiqueta' => PREVERIX_AUDITOR_ESTADOS[$estado],
        'tiene_vacio' => $tieneVacio,
        'total_cargos' => count($cargos),
        'cargos' => $cargos,
        'total_afirmaciones' => count($afirmaciones),
        'afirmaciones_vigentes' => count($vigentes),
        'afirmaciones_historicas_v3' => count($historicasV3),
        'conteo_cliente_v1' => $conteoClienteV1,
        'conteo_parcial' => $conteoParcialTerceroPropio + $conteoClienteSinV1,
        'conteo_sugerida' => $conteoE5 + $conteoE6,
        'estados_resumen' => $estadosResumen,
        'afirmaciones_codigos' => $codigosAfirmacion,
        'referencias' => $referencias,
        'causa' => $causa,
        'tarea_correctiva' => $tareaCorrectiva,
        'afirmaciones' => $afirmaciones,
    ];
}

/**
 * Ensambla el contrato completo C5 del auditor a partir de las 9 celdas ya clasificadas.
 * Aplica la regla obligatoria de cierre cuando no existen vacíos y garantiza que nunca se declare "cobertura total".
 *
 * @param array<string, mixed> $case
 * @param list<array<string, mixed>> $celdasEvaluadas
 * @return array<string, mixed>
 */
function preverix_auditor_construir_resultado(
    string $environment,
    array $case,
    array $celdasEvaluadas,
    ?string $operacionId = null,
    bool $simulacionCobertura = false
): array {
    preverix_environment($environment);
    if (count($celdasEvaluadas) !== 9) {
        throw new RuntimeException('La auditoría requiere exactamente las 9 celdas M1–M9 del expediente.');
    }

    usort($celdasEvaluadas, static fn (array $a, array $b): int => ($a['orden'] ?? 0) <=> ($b['orden'] ?? 0));

    $vacios = [];
    $conteoEstados = array_fill_keys(array_keys(PREVERIX_AUDITOR_ESTADOS), 0);

    foreach ($celdasEvaluadas as $celda) {
        $estado = (string) $celda['estado_investigacion'];
        if (isset($conteoEstados[$estado])) {
            $conteoEstados[$estado]++;
        }
        if (!empty($celda['tiene_vacio']) && is_array($celda['tarea_correctiva'])) {
            $vacios[] = [
                'celda' => $celda['celda'],
                'codigo_demo' => $celda['codigo_demo'],
                'familia' => $celda['familia'],
                'familia_etiqueta' => $celda['familia_etiqueta'],
                'nivel' => $celda['nivel'],
                'nivel_etiqueta' => $celda['nivel_etiqueta'],
                'prioridad' => $celda['prioridad'],
                'prioridad_etiqueta' => $celda['prioridad_etiqueta'],
                'estado_investigacion' => $estado,
                'estado_etiqueta' => $celda['estado_etiqueta'],
                'motivo' => $celda['causa'],
                'tarea_correctiva' => $celda['tarea_correctiva'],
                'tarea_correctiva_texto' => $celda['tarea_correctiva']['descripcion'],
            ];
        }
    }

    $fraseCierre = $vacios === [] ? PREVERIX_AUDITOR_FRASE_CIERRE : null;

    $limitaciones = [
        'La auditoría es 100 % determinista (código sin IA): evalúa únicamente las fuentes registradas y aprobadas en el expediente.',
        'Un estado «Con evidencia del cliente» indica presencia documental registrada (E1 o E3 con V1), nunca exhaustividad ni autoridad de compra.',
        'M4 y M7 se evalúan como aplicables con prioridad baja conforme a la decisión P-01.',
    ];
    if ($simulacionCobertura) {
        array_unshift(
            $limitaciones,
            'SIMULACIÓN EN MEMORIA (Prueba A2): vista simulada con evidencia en todas las celdas sin modificar registros reales ni simulados en MySQL.'
        );
    }

    $expedienteCodigo = isset($case['codigo_demo']) && $case['codigo_demo'] !== null && $case['codigo_demo'] !== ''
        ? (string) $case['codigo_demo']
        : 'EXP-' . (string) ($case['id'] ?? '1');

    return [
        'operacion_id' => $operacionId ?? preverix_case_new_operation(),
        'componente' => 'C5',
        'expediente' => $expedienteCodigo,
        'expediente_id' => (int) ($case['id'] ?? 0),
        'cliente' => (string) ($case['cliente'] ?? ''),
        'entorno' => $environment,
        'simulado' => $environment === 'demo' || !empty($case['codigo_demo']),
        'simulacion_cobertura' => $simulacionCobertura,
        'ts' => gmdate('Y-m-d\TH:i:s\Z'),
        'celdas' => $celdasEvaluadas,
        'vacios' => $vacios,
        'frase_cierre' => $fraseCierre,
        'resumen_conteos' => [
            'total_celdas' => 9,
            'con_vacio' => count($vacios),
            'sin_vacio' => 9 - count($vacios),
            'por_estado' => $conteoEstados,
        ],
        'limitaciones' => $limitaciones,
    ];
}

/**
 * Ejecuta la auditoría determinista sobre MySQL para el expediente activo del entorno seleccionado.
 *
 * @param bool $simularCobertura Si es true (solo permitido en entorno 'demo' para la prueba A2),
 *                               proyecta en memoria una afirmación simulada E1/V1 en las celdas aplicables
 *                               sin escribir ni alterar ninguna fila en MySQL.
 * @return array<string, mixed>
 */
function preverix_auditor_evaluar(
    PDO $pdo,
    string $environment,
    mixed $requestedCaseId = null,
    bool $simularCobertura = false
): array {
    preverix_environment($environment);
    if ($simularCobertura && $environment !== 'demo') {
        throw new InvalidArgumentException('La simulación de celdas cubiertas (prueba A2) solo está permitida en el entorno DEMO.');
    }

    $case = preverix_directory_context($pdo, $environment, $requestedCaseId);
    if ($case === null) {
        throw new RuntimeException('EXPEDIENTE_INEXISTENTE: no existe un expediente activo en el entorno ' . $environment . '.');
    }
    $caseId = (int) $case['id'];

    // 1. Cargar las 9 celdas M1–M9 del expediente activo.
    $stmtCeldas = $pdo->prepare(
        'SELECT id, expediente_id, familia, nivel, aplica, motivo_no_aplica, prioridad, estado_investigacion, codigo_demo
         FROM celda_matriz
         WHERE expediente_id = ?
         ORDER BY id ASC'
    );
    $stmtCeldas->execute([$caseId]);
    $filasCeldas = $stmtCeldas->fetchAll();

    // Indexar por código M1–M9; si alguna celda aún no estuviera inicializada, completar estructura por defecto.
    $celdasPorCodigo = [];
    foreach ($filasCeldas as $fila) {
        $codigo = preverix_auditor_codigo_celda((string) $fila['familia'], (string) $fila['nivel']);
        $celdasPorCodigo[$codigo] = $fila;
    }
    foreach (PREVERIX_AUDITOR_MATRIZ_D0 as $codigo => $meta) {
        if (!isset($celdasPorCodigo[$codigo])) {
            $celdasPorCodigo[$codigo] = [
                'id' => null,
                'expediente_id' => $caseId,
                'familia' => $meta['familia'],
                'nivel' => $meta['nivel'],
                'aplica' => 1,
                'motivo_no_aplica' => null,
                'prioridad' => $meta['prioridad_d0'],
                'estado_investigacion' => null,
                'codigo_demo' => $environment === 'demo' ? 'DEMO-' . $codigo : null,
            ];
        }
    }

    // 2. Cargar cargos del expediente pertenecientes a las 3 familias y 3 niveles de la matriz.
    $stmtCargos = $pdo->prepare(
        "SELECT id, titulo_original, idioma, traduccion, familia, nivel, codigo_demo
         FROM cargo
         WHERE expediente_id = ?
           AND familia IN ('compras_bienes', 'materiales_almacenes', 'usuario_tecnico')
           AND nivel IN ('gerencia', 'jefatura', 'profesional')
         ORDER BY titulo_original ASC, id ASC"
    );
    $stmtCargos->execute([$caseId]);
    $cargosPorCodigo = array_fill_keys(array_keys(PREVERIX_AUDITOR_MATRIZ_D0), []);
    foreach ($stmtCargos->fetchAll() as $cargo) {
        $codigo = preverix_auditor_codigo_celda((string) $cargo['familia'], (string) $cargo['nivel']);
        $cargosPorCodigo[$codigo][] = [
            'id' => (int) $cargo['id'],
            'titulo_original' => (string) $cargo['titulo_original'],
            'idioma' => (string) $cargo['idioma'],
            'traduccion' => $cargo['traduccion'],
            'codigo_demo' => $cargo['codigo_demo'],
            'simulado' => $cargo['codigo_demo'] !== null && str_starts_with((string) $cargo['codigo_demo'], 'DEMO-'),
        ];
    }

    // 3. Cargar afirmaciones con versión activa aprobada y evaluación vigente aplicable,
    //    vinculadas explícitamente en afirmacion_celda o mediante cargo/vínculo de la familia y nivel.
    $stmtAfirmaciones = $pdo->prepare(
        "SELECT
             cm.id AS celda_id,
             cm.familia AS celda_familia,
             cm.nivel AS celda_nivel,
             a.id AS afirmacion_id,
             a.codigo_demo AS afirmacion_codigo_demo,
             a.atributo,
             a.naturaleza,
             c.id AS cargo_id,
             c.titulo_original AS cargo_titulo,
             c.codigo_demo AS cargo_codigo_demo,
             av.id AS afirmacion_version_id,
             av.numero_version,
             av.valor,
             ev.id AS evaluacion_id,
             ev.fecha_evaluacion,
             ev.estado_e,
             ev.vigencia_v,
             ev.causa AS evaluacion_causa
         FROM celda_matriz cm
         JOIN afirmacion a
             ON a.expediente_id = cm.expediente_id
         JOIN afirmacion_version av
             ON av.id = a.version_activa_id AND av.afirmacion_id = a.id
         JOIN evaluacion ev
             ON ev.afirmacion_version_id = av.id
             AND ev.id = (
                 SELECT e2.id FROM evaluacion e2
                 WHERE e2.afirmacion_version_id = av.id
                 ORDER BY e2.fecha_evaluacion DESC, e2.id DESC
                 LIMIT 1
             )
         JOIN revision r
             ON r.afirmacion_version_id = av.id
             AND r.id = (
                 SELECT r2.id FROM revision r2
                 WHERE r2.afirmacion_version_id = av.id
                 ORDER BY r2.id DESC
                 LIMIT 1
             )
             AND r.decision = 'aprobado'
         LEFT JOIN vinculo l
             ON l.id = a.vinculo_id
         LEFT JOIN cargo c
             ON c.id = COALESCE(a.cargo_id, l.cargo_id) AND c.expediente_id = a.expediente_id
         WHERE cm.expediente_id = ?
           AND (
               EXISTS (
                   SELECT 1 FROM afirmacion_celda ac
                   WHERE ac.celda_id = cm.id AND ac.afirmacion_id = a.id
               )
               OR (c.familia = cm.familia AND c.nivel = cm.nivel)
           )
         ORDER BY cm.id ASC, a.id ASC"
    );
    $stmtAfirmaciones->execute([$caseId]);

    $afirmacionesPorCodigo = array_fill_keys(array_keys(PREVERIX_AUDITOR_MATRIZ_D0), []);
    $vistasPorCelda = [];
    foreach ($stmtAfirmaciones->fetchAll() as $row) {
        $codigo = preverix_auditor_codigo_celda((string) $row['celda_familia'], (string) $row['celda_nivel']);
        $claimId = (int) $row['afirmacion_id'];
        if (isset($vistasPorCelda[$codigo][$claimId])) {
            continue;
        }
        $vistasPorCelda[$codigo][$claimId] = true;
        $afirmacionesPorCodigo[$codigo][] = [
            'afirmacion_id' => $claimId,
            'afirmacion_codigo_demo' => $row['afirmacion_codigo_demo'],
            'afirmacion_version_id' => (string) $row['afirmacion_version_id'],
            'numero_version' => (int) $row['numero_version'],
            'atributo' => (string) $row['atributo'],
            'naturaleza' => (string) $row['naturaleza'],
            'valor' => (string) $row['valor'],
            'cargo_id' => $row['cargo_id'] !== null ? (int) $row['cargo_id'] : null,
            'cargo_titulo' => $row['cargo_titulo'],
            'cargo_codigo_demo' => $row['cargo_codigo_demo'],
            'evaluacion_id' => (int) $row['evaluacion_id'],
            'fecha_evaluacion' => (string) $row['fecha_evaluacion'],
            'estado_e' => (string) $row['estado_e'],
            'vigencia_v' => (string) $row['vigencia_v'],
            'evaluacion_causa' => (string) $row['evaluacion_causa'],
            'simulado' => $row['afirmacion_codigo_demo'] !== null && str_starts_with((string) $row['afirmacion_codigo_demo'], 'DEMO-'),
        ];
    }

    // 4. Si se solicita la simulación en memoria de la Prueba A2 (solo DEMO), añade una afirmación
    //    efímera rotulada DEMO-SIM-A2-* en celdas aplicables que aún no tengan E1/E3 con V1.
    if ($simularCobertura) {
        foreach ($celdasPorCodigo as $codigo => $filaCelda) {
            if (!(bool) ($filaCelda['aplica'] ?? true)) {
                continue;
            }
            $tieneClienteV1 = false;
            foreach ($afirmacionesPorCodigo[$codigo] as $af) {
                if (in_array($af['estado_e'], ['E1', 'E3'], true) && $af['vigencia_v'] === 'V1') {
                    $tieneClienteV1 = true;
                    break;
                }
            }
            if (!$tieneClienteV1) {
                $afirmacionesPorCodigo[$codigo][] = [
                    'afirmacion_id' => 0,
                    'afirmacion_codigo_demo' => 'DEMO-SIM-A2-' . $codigo,
                    'afirmacion_version_id' => 'DEMO-SIM-A2-VER-' . $codigo,
                    'numero_version' => 1,
                    'atributo' => 'simulacion_a2',
                    'naturaleza' => 'afirmacion',
                    'valor' => 'Simulación efímera de cobertura para verificación de frase de cierre (Prueba A2).',
                    'cargo_id' => null,
                    'cargo_titulo' => null,
                    'cargo_codigo_demo' => null,
                    'evaluacion_id' => 0,
                    'fecha_evaluacion' => gmdate('Y-m-d'),
                    'estado_e' => 'E1',
                    'vigencia_v' => 'V1',
                    'evaluacion_causa' => 'Simulación en memoria solicitada por el operador en DEMO.',
                    'simulado' => true,
                ];
            }
        }
    }

    // 5. Clasificar determinísticamente las 9 celdas M1–M9.
    $celdasEvaluadas = [];
    foreach (array_keys(PREVERIX_AUDITOR_MATRIZ_D0) as $codigo) {
        $celdasEvaluadas[] = preverix_auditor_clasificar_celda(
            $celdasPorCodigo[$codigo],
            $afirmacionesPorCodigo[$codigo],
            $cargosPorCodigo[$codigo]
        );
    }

    return preverix_auditor_construir_resultado(
        $environment,
        $case,
        $celdasEvaluadas,
        null,
        $simularCobertura
    );
}

/**
 * Lista los últimos informes de auditoría guardados por n8n en la tabla informe del expediente.
 *
 * @return list<array<string, mixed>>
 */
function preverix_auditor_informes(PDO $pdo, int $caseId, int $limit = 10): array
{
    $safeLimit = max(1, min(50, $limit));
    $stmt = $pdo->prepare(
        "SELECT id, expediente_id, resumen, origen, vacios_detectados, fecha_creacion, codigo_demo
         FROM informe
         WHERE expediente_id = ?
         ORDER BY fecha_creacion DESC, id DESC
         LIMIT {$safeLimit}"
    );
    $stmt->execute([$caseId]);
    return $stmt->fetchAll();
}

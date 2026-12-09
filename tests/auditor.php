<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/auditor-data.php';

$checks = 0;
function check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) {
        throw new RuntimeException('FALLÓ: ' . $label);
    }
    $checks++;
    echo "PASS: $label\n";
}

$mkCelda = static fn (string $familia, string $nivel, bool $aplica = true, string $prioridad = 'media', ?string $motivo = null): array => [
    'id' => 1,
    'expediente_id' => 1,
    'familia' => $familia,
    'nivel' => $nivel,
    'aplica' => $aplica ? 1 : 0,
    'motivo_no_aplica' => $motivo,
    'prioridad' => $prioridad,
    'codigo_demo' => 'DEMO-TEST',
];

$mkClaim = static fn (int $id, string $e, string $v): array => [
    'afirmacion_id' => $id,
    'afirmacion_codigo_demo' => "DEMO-AFI-$id",
    'afirmacion_version_id' => sprintf('00000000-0000-4000-8000-%012d', $id),
    'estado_e' => $e,
    'vigencia_v' => $v,
];

// 1. No aplica (aplica = 0): no genera vacío.
$rNoAplica = preverix_auditor_clasificar_celda(
    $mkCelda('usuario_tecnico', 'gerencia', false, 'baja', 'Fuera de alcance de prueba'),
    []
);
check(
    $rNoAplica['estado_investigacion'] === 'no_aplica'
    && $rNoAplica['estado_etiqueta'] === 'No aplica'
    && $rNoAplica['tiene_vacio'] === false
    && $rNoAplica['tarea_correctiva'] === null,
    'Estado 1: No aplica (aplica=0) no genera vacío'
);

// 2. Sin evidencia: ninguna afirmación vigente (incluye caso con solo V3 histórica).
$rSinEv = preverix_auditor_clasificar_celda($mkCelda('compras_bienes', 'profesional', true, 'alta_critica'), []);
check(
    $rSinEv['estado_investigacion'] === 'sin_evidencia'
    && $rSinEv['estado_etiqueta'] === 'Sin evidencia'
    && $rSinEv['tiene_vacio'] === true
    && str_contains($rSinEv['tarea_correctiva']['descripcion'], 'Las Bambas comprador abastecimiento registro proveedores')
    && str_contains($rSinEv['tarea_correctiva']['descripcion'], 'Las Bambas buyer procurement supplier registration'),
    'Estado 2: Sin evidencia en M3 incluye consultas manuales exactas de D0 F'
);

$rSoloV3 = preverix_auditor_clasificar_celda(
    $mkCelda('usuario_tecnico', 'profesional', true, 'media'),
    [$mkClaim(15, 'E4', 'V3')]
);
check(
    $rSoloV3['estado_investigacion'] === 'sin_evidencia' && $rSoloV3['afirmaciones_historicas_v3'] === 1,
    'Estado 2b: Solo registros históricos V3 se clasifica como Sin evidencia vigente'
);

// 3. Solo sugerida: todas las afirmaciones vigentes en E5 o E6.
$rSugerida = preverix_auditor_clasificar_celda(
    $mkCelda('compras_bienes', 'jefatura', true, 'alta_critica'),
    [$mkClaim(14, 'E5', 'V2'), $mkClaim(12, 'E6', 'V2'), $mkClaim(15, 'E4', 'V3')]
);
check(
    $rSugerida['estado_investigacion'] === 'solo_sugerida'
    && $rSugerida['estado_etiqueta'] === 'Solo sugerida'
    && $rSugerida['tiene_vacio'] === true
    && str_contains($rSugerida['tarea_correctiva']['descripcion'], 'Las Bambas abastecimiento proyectos jefe compras'),
    'Estado 3: Solo sugerida cuando todas las vigentes son E5/E6 (M2 incluye consulta D0 F)'
);

// 4. Evidencia parcial: al menos una E4/E2 (o E7 / E1-V2) pero ninguna E1/E3 con V1.
$rParcialE4 = preverix_auditor_clasificar_celda(
    $mkCelda('usuario_tecnico', 'jefatura', true, 'alta_critica'),
    [$mkClaim(8, 'E4', 'V1'), $mkClaim(19, 'E2', 'V1'), $mkClaim(14, 'E5', 'V2')]
);
check(
    $rParcialE4['estado_investigacion'] === 'evidencia_parcial'
    && $rParcialE4['estado_etiqueta'] === 'Evidencia parcial'
    && $rParcialE4['tiene_vacio'] === true
    && str_contains($rParcialE4['tarea_correctiva']['descripcion'], 'Las Bambas superintendente mantenimiento planta'),
    'Estado 4: Evidencia parcial con E2/E4 y consulta D0 F en M8'
);

$rParcialE1V2 = preverix_auditor_clasificar_celda(
    $mkCelda('compras_bienes', 'gerencia', true, 'media'),
    [$mkClaim(1, 'E1', 'V2')]
);
check(
    $rParcialE1V2['estado_investigacion'] === 'evidencia_parcial',
    'Estado 4b: E1 con vigencia V2 (no V1) permanece en Evidencia parcial'
);

// 5. Con evidencia del cliente: al menos una E1 o E3 con vigencia V1.
$rClienteE1 = preverix_auditor_clasificar_celda(
    $mkCelda('compras_bienes', 'profesional', true, 'alta_critica'),
    [$mkClaim(6, 'E1', 'V1'), $mkClaim(14, 'E5', 'V2')]
);
$rClienteE3 = preverix_auditor_clasificar_celda(
    $mkCelda('compras_bienes', 'jefatura', true, 'alta_critica'),
    [$mkClaim(5, 'E3', 'V1')]
);
check(
    $rClienteE1['estado_investigacion'] === 'con_evidencia_cliente'
    && $rClienteE1['estado_etiqueta'] === 'Con evidencia del cliente'
    && $rClienteE1['tiene_vacio'] === false
    && $rClienteE3['estado_investigacion'] === 'con_evidencia_cliente'
    && $rClienteE3['tiene_vacio'] === false,
    'Estado 5: Con evidencia del cliente para E1/V1 y E3/V1 no genera vacío'
);

// 6. Regla de cierre textual obligatoria y prohibición de "cobertura total".
$celdasCubiertas = [];
foreach (PREVERIX_AUDITOR_MATRIZ_D0 as $codigo => $meta) {
    $esNoAplica = $codigo === 'M4';
    $celdasCubiertas[] = preverix_auditor_clasificar_celda(
        $mkCelda($meta['familia'], $meta['nivel'], !$esNoAplica, $meta['prioridad_d0'], $esNoAplica ? 'No aplica en ensayo' : null),
        $esNoAplica ? [] : [$mkClaim($meta['orden'], 'E1', 'V1')]
    );
}
$resSinVacios = preverix_auditor_construir_resultado('demo', ['id' => 1, 'cliente' => 'Minera Las Bambas', 'codigo_demo' => 'DEMO-EXP-001'], $celdasCubiertas);
$jsonSinVacios = json_encode($resSinVacios, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
check(
    $resSinVacios['vacios'] === []
    && $resSinVacios['frase_cierre'] === 'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos'
    && stripos($jsonSinVacios, 'cobertura total') === false,
    'Regla de cierre: frase obligatoria exacta cuando vacios=[] y cero menciones de "cobertura total"'
);

// 7. Comprobación en solo lectura contra preverix_demo y paridad con v_preverix_mcp_celdas.
$pdo = preverix_db_connect('demo');
$pdo->exec('SET SESSION TRANSACTION READ ONLY');
$pdo->beginTransaction();
$live = preverix_auditor_evaluar($pdo, 'demo');
$vistaRows = $pdo->query('SELECT celda, estado_auditor, total_cargos, total_afirmaciones_activas, afirmaciones_vigentes FROM v_preverix_mcp_celdas ORDER BY orden_celda')->fetchAll();
$simuladoA2 = preverix_auditor_evaluar($pdo, 'demo', null, true);
$pdo->rollBack();

check(
    count($live['celdas']) === 9 && $live['frase_cierre'] === null && count($live['vacios']) > 0
    && stripos(json_encode($live, JSON_UNESCAPED_UNICODE), 'cobertura total') === false,
    'Ejecución real DEMO: 9 celdas evaluadas, vacíos detectados con frase_cierre=null y sin "cobertura total"'
);

$paridad = count($vistaRows) === 9;
foreach ($vistaRows as $idx => $vRow) {
    $cPhp = $live['celdas'][$idx];
    if ($cPhp['celda'] !== $vRow['celda']
        || $cPhp['estado_investigacion'] !== $vRow['estado_auditor']
        || $cPhp['total_cargos'] !== (int) $vRow['total_cargos']
        || $cPhp['total_afirmaciones'] !== (int) $vRow['total_afirmaciones_activas']
        || $cPhp['afirmaciones_vigentes'] !== (int) $vRow['afirmaciones_vigentes']) {
        $paridad = false;
    }
}
check($paridad, 'Paridad 100 % entre app/auditor-data.php y vista MySQL v_preverix_mcp_celdas en M1–M9');

check(
    $simuladoA2['vacios'] === []
    && $simuladoA2['frase_cierre'] === PREVERIX_AUDITOR_FRASE_CIERRE
    && $simuladoA2['simulacion_cobertura'] === true,
    'Simulación en memoria (Prueba A2): 0 vacíos y frase obligatoria exacta sin escribir en MySQL'
);

echo "$checks comprobaciones del auditor determinista correctas.\n";

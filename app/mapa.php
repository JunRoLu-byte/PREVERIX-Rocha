<?php

declare(strict_types=1);

@ini_set('display_errors', '0');

require_once __DIR__ . '/auditor-data.php';

$environment = null;
$operator = null;
$case = null;
$auditoria = null;
$informes = [];
$errors = [];
$simularCobertura = false;

try {
    $environment = preverix_environment($_GET['entorno'] ?? 'demo');
    if (!preverix_start_session()) {
        http_response_code(403);
        $errors[] = 'Abra PREVERIX por HTTPS o desde el servidor local para acceder como operador.';
    } else {
        $config = preverix_operator_config();
        $operator = $_SESSION['operador'] ?? null;
        if ($config === [] || $operator !== $config['user']) {
            $operator = null;
            unset($_SESSION['operador']);
            http_response_code(403);
            $errors[] = 'Inicie sesión como operador desde la ficha del expediente para abrir el mapa y el auditor.';
        } else {
            $simularCobertura = $environment === 'demo' && (($_GET['simular_cobertura'] ?? '') === '1');
            if ($environment !== 'demo' && (($_GET['simular_cobertura'] ?? '') === '1')) {
                throw new InvalidArgumentException('La simulación en memoria de cobertura (Prueba A2) solo está disponible en el entorno DEMO.');
            }
            $pdo = preverix_db_connect($environment);
            $pdo->beginTransaction();
            try {
                $case = preverix_directory_context($pdo, $environment, $_GET['expediente'] ?? null);
                if ($case !== null) {
                    $auditoria = preverix_auditor_evaluar($pdo, $environment, (string) $case['id'], $simularCobertura);
                    $informes = preverix_auditor_informes($pdo, (int) $case['id'], 10);
                }
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
        }
    }
} catch (InvalidArgumentException $exception) {
    http_response_code(400);
    $errors[] = $exception->getMessage();
} catch (RuntimeException $exception) {
    http_response_code(503);
    $case = null;
    $auditoria = null;
    $errors[] = 'MySQL no está disponible para ejecutar el auditor de vacíos. Verifique el servidor y la configuración del entorno.';
} catch (Throwable $exception) {
    http_response_code(503);
    $case = null;
    $auditoria = null;
    error_log('PREVERIX auditor: ' . get_class($exception));
    $errors[] = 'No fue posible completar la operación. Verifique el servidor y la configuración del entorno.';
}

$envSafe = $environment ?? 'demo';
$directoryUrl = 'directorio.php?entorno=' . rawurlencode($envSafe);
$claimUrl = $case !== null
    ? 'afirmacion.php?' . http_build_query(['entorno' => $envSafe, 'expediente' => $case['id']])
    : null;
$caseSummary = $case === null ? null : [
    'cliente' => $case['cliente'],
    'version' => (string) $case['numero_version'],
    'code' => $case['codigo_demo'],
];

$celdasPorClave = [];
if ($auditoria !== null) {
    foreach ($auditoria['celdas'] as $celdaItem) {
        $celdasPorClave[$celdaItem['familia'] . ':' . $celdaItem['nivel']] = $celdaItem;
    }
}

$familiasMatriz = [
    'compras_bienes' => ['etiqueta' => 'Compras de bienes', 'rango' => 'M1 – M3'],
    'materiales_almacenes' => ['etiqueta' => 'Materiales y almacenes', 'rango' => 'M4 – M6'],
    'usuario_tecnico' => ['etiqueta' => 'Usuario técnico', 'rango' => 'M7 – M9'],
];
$nivelesMatriz = [
    'gerencia' => 'Gerencia',
    'jefatura' => 'Jefatura',
    'profesional' => 'Profesional',
];

preverix_page_start($environment, $operator, 'mapa', $directoryUrl, $caseSummary, null, $claimUrl);
?>
<header class="page-heading directory-heading">
    <div>
        <span class="eyebrow">Auditor determinista (sin IA) · Día 5</span>
        <h1>Mapa familia × nivel y Auditor de vacíos</h1>
        <p class="page-subtitle">Matriz 3 × 3 de la sección F del D0 coloreada según los cinco estados de evidencia registrada.</p>
    </div>
    <?php if ($operator !== null && $case !== null): ?>
        <div class="audit-toolbar-actions">
            <a class="action-link" href="mapa.php?entorno=<?= preverix_html($envSafe) ?>">
                <span class="material-symbols-outlined" aria-hidden="true">refresh</span>
                Auditar ahora
            </a>
            <?php if ($claimUrl !== null): ?>
                <a class="button-secondary" href="<?= preverix_html($claimUrl) ?>">
                    <span class="material-symbols-outlined" aria-hidden="true">add_circle</span>
                    Registrar afirmación
                </a>
            <?php endif; ?>
            <?php if ($envSafe === 'demo'): ?>
                <?php if ($simularCobertura): ?>
                    <a class="button-secondary" href="mapa.php?entorno=demo">
                        <span class="material-symbols-outlined" aria-hidden="true">undo</span>
                        Salir de simulación A2
                    </a>
                <?php else: ?>
                    <a class="button-secondary" href="mapa.php?entorno=demo&amp;simular_cobertura=1">
                        <span class="material-symbols-outlined" aria-hidden="true">science</span>
                        Simular celdas cubiertas (A2)
                    </a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</header>

<?php foreach ($errors as $errorMsg): ?>
    <div class="message error" role="alert"><?= preverix_html($errorMsg) ?></div>
<?php endforeach; ?>

<?php if ($operator === null && $errors !== []): ?>
    <p><a class="button-secondary" href="<?= preverix_html(preverix_case_url($envSafe)) ?>">Ir al inicio de sesión</a></p>
<?php elseif ($operator !== null && $case === null && $errors === []): ?>
    <section class="empty-state">
        <span class="material-symbols-outlined" aria-hidden="true">folder_off</span>
        <h2>Sin expediente activo en este entorno</h2>
        <p>Registre primero la ficha del expediente en P1 para inicializar las nueve celdas M1–M9 y ejecutar la auditoría.</p>
        <a class="action-link" href="<?= preverix_html(preverix_case_url($envSafe)) ?>">Abrir ficha del expediente</a>
    </section>
<?php elseif ($auditoria !== null && $case !== null): ?>
    <?php if ($simularCobertura): ?>
        <div class="message warning" role="status">
            <strong>Modo de simulación en memoria (Prueba A2):</strong> se proyecta cobertura simulada <code>DEMO-SIM-A2-*</code> sobre las celdas aplicables sin modificar ni escribir filas en MySQL. Use «Salir de simulación A2» para volver al estado real de la base.
        </div>
    <?php endif; ?>

    <section class="audit-kpis" aria-label="Resumen numérico de la auditoría">
        <div class="audit-kpi">
            <span class="audit-kpi-label">Celdas evaluadas</span>
            <span class="audit-kpi-value"><?= (int) $auditoria['resumen_conteos']['total_celdas'] ?> / 9</span>
        </div>
        <div class="audit-kpi">
            <span class="audit-kpi-label">Con evidencia del cliente (E1/E3 · V1)</span>
            <span class="audit-kpi-value"><?= (int) ($auditoria['resumen_conteos']['por_estado']['con_evidencia_cliente'] ?? 0) ?></span>
        </div>
        <div class="audit-kpi">
            <span class="audit-kpi-label">Celdas con vacío detectado</span>
            <span class="audit-kpi-value"><?= (int) $auditoria['resumen_conteos']['con_vacio'] ?></span>
        </div>
        <div class="audit-kpi">
            <span class="audit-kpi-label">Motor de decisión</span>
            <span class="audit-kpi-value">PHP 100%</span>
        </div>
    </section>

    <div class="audit-legend" role="note" aria-label="Leyenda de los 5 estados del auditor">
        <span class="audit-legend-title">Estados de celda (Doc. 5 §3):</span>
        <?php foreach (PREVERIX_AUDITOR_ESTADOS as $codigoEstado => $etiquetaEstado): ?>
            <span class="audit-state-badge is-<?= preverix_html($codigoEstado) ?>">
                <?= preverix_html($etiquetaEstado) ?>
                (<?= (int) ($auditoria['resumen_conteos']['por_estado'][$codigoEstado] ?? 0) ?>)
            </span>
        <?php endforeach; ?>
    </div>

    <?php if ($auditoria['frase_cierre'] !== null): ?>
        <div class="audit-closure-banner" role="status" data-auditor-frase-cierre>
            <span class="material-symbols-outlined" aria-hidden="true">verified</span>
            <div>
                <strong>Resultado de cierre obligatorio (Documento 5 §3)</strong>
                <p><?= preverix_html($auditoria['frase_cierre']) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <section class="panel" aria-labelledby="titulo-mapa-matriz">
        <div class="audit-toolbar">
            <div>
                <h2 id="titulo-mapa-matriz">Matriz 3 × 3 · Familia × Nivel</h2>
                <p class="directory-note">Haga clic en «Ver cargos y evidencia» en cualquier celda para abrir el Directorio (P3) filtrado por esa familia y nivel.</p>
            </div>
            <?php preverix_demo_label($case['codigo_demo'] ?? null); ?>
        </div>

        <div class="audit-matrix-wrap">
            <table class="audit-matrix-table">
                <thead>
                    <tr>
                        <th scope="col" class="audit-corner">Familia \ Nivel</th>
                        <?php foreach ($nivelesMatriz as $nivelCodigo => $nivelEtiqueta): ?>
                            <th scope="col"><?= preverix_html($nivelEtiqueta) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($familiasMatriz as $familiaCodigo => $familiaInfo): ?>
                        <tr>
                            <th scope="row" class="audit-family-header">
                                <?= preverix_html($familiaInfo['etiqueta']) ?>
                                <span class="audit-family-sub"><?= preverix_html($familiaInfo['rango']) ?></span>
                            </th>
                            <?php foreach ($nivelesMatriz as $nivelCodigo => $nivelEtiqueta): ?>
                                <?php
                                $celda = $celdasPorClave[$familiaCodigo . ':' . $nivelCodigo] ?? null;
                                if ($celda === null) {
                                    continue;
                                }
                                $p3CellUrl = 'directorio.php?entorno=' . rawurlencode($envSafe)
                                    . '&familia=' . rawurlencode($familiaCodigo)
                                    . '&nivel=' . rawurlencode($nivelCodigo);
                                ?>
                                <td class="audit-matrix-td">
                                    <article class="audit-cell audit-state-<?= preverix_html($celda['estado_investigacion']) ?>" id="celda-<?= preverix_html($celda['celda']) ?>">
                                        <div>
                                            <div class="audit-cell-top">
                                                <span class="audit-cell-id"><?= preverix_html($celda['celda']) ?></span>
                                                <span class="audit-priority-pill">Prioridad: <?= preverix_html($celda['prioridad_etiqueta']) ?></span>
                                            </div>
                                            <div class="badges">
                                                <span class="audit-state-badge is-<?= preverix_html($celda['estado_investigacion']) ?>">
                                                    <?= preverix_html($celda['estado_etiqueta']) ?>
                                                </span>
                                                <?php preverix_demo_label($celda['codigo_demo'] ?? null); ?>
                                            </div>
                                        </div>

                                        <div class="audit-cell-counts">
                                            <div class="audit-count-box">
                                                <span class="audit-count-num tabular-nums"><?= (int) $celda['total_cargos'] ?></span>
                                                <span class="audit-count-lbl"><?= (int) $celda['total_cargos'] === 1 ? 'cargo' : 'cargos' ?></span>
                                            </div>
                                            <div class="audit-count-box">
                                                <span class="audit-count-num tabular-nums"><?= (int) $celda['afirmaciones_vigentes'] ?></span>
                                                <span class="audit-count-lbl">
                                                    <?= (int) $celda['afirmaciones_vigentes'] === 1 ? 'afirmación vigente' : 'afirmaciones vigentes' ?>
                                                    <?php if ((int) $celda['afirmaciones_historicas_v3'] > 0): ?>
                                                        (+<?= (int) $celda['afirmaciones_historicas_v3'] ?> V3)
                                                    <?php endif; ?>
                                                </span>
                                            </div>
                                        </div>

                                        <?php if ($celda['estados_resumen'] !== []): ?>
                                            <div class="badges" aria-label="Estados E/V registrados en la celda">
                                                <?php foreach ($celda['estados_resumen'] as $parEV): ?>
                                                    <span class="badge mono"><?= preverix_html($parEV) ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>

                                        <?php if ($celda['cargos'] !== []): ?>
                                            <ul class="audit-cell-cargos">
                                                <?php foreach (array_slice($celda['cargos'], 0, 3) as $cargoItem): ?>
                                                    <li>
                                                        <strong><?= preverix_html($cargoItem['titulo_original']) ?></strong>
                                                        <?php preverix_demo_label($cargoItem['codigo_demo'] ?? null); ?>
                                                    </li>
                                                <?php endforeach; ?>
                                                <?php if (count($celda['cargos']) > 3): ?>
                                                    <li>+<?= count($celda['cargos']) - 3 ?> cargo(s) adicional(es)</li>
                                                <?php endif; ?>
                                            </ul>
                                        <?php else: ?>
                                            <p class="audit-cell-hypothesis">Hipótesis D0: <?= preverix_html($celda['hipotesis_d0']) ?></p>
                                        <?php endif; ?>

                                        <div class="audit-cell-footer">
                                            <a class="audit-cell-link" href="<?= preverix_html($p3CellUrl) ?>">
                                                <span class="material-symbols-outlined" aria-hidden="true">open_in_new</span>
                                                Ver cargos y evidencia
                                            </a>
                                        </div>
                                    </article>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <p class="directory-note">
            Nota metodológica: «Con evidencia del cliente» representa cobertura documental registrada (afirmación activa aprobada E1 o E3 con vigencia V1); no equivale a exhaustividad ni acredita autoridad de compra por jerarquía.
        </p>
    </section>

    <section class="panel" aria-labelledby="titulo-vacios-detectados">
        <div class="audit-toolbar">
            <div>
                <h2 id="titulo-vacios-detectados">Vacíos de investigación detectados (<?= count($auditoria['vacios']) ?>)</h2>
                <p class="directory-note">Cada celda en «Sin evidencia», «Solo sugerida» o «Evidencia parcial» genera motivo y tarea correctiva con consultas manuales de la sección F del D0.</p>
            </div>
        </div>

        <?php if ($auditoria['vacios'] === []): ?>
            <div class="audit-closure-banner" role="status">
                <span class="material-symbols-outlined" aria-hidden="true">task_alt</span>
                <div>
                    <strong>Auditoría sin vacíos pendientes en celdas aplicables</strong>
                    <p><?= preverix_html((string) $auditoria['frase_cierre']) ?></p>
                </div>
            </div>
        <?php else: ?>
            <ul class="audit-vacios-list">
                <?php foreach ($auditoria['vacios'] as $vacio): ?>
                    <?php
                    $celdaDetalle = $celdasPorClave[$vacio['familia'] . ':' . $vacio['nivel']] ?? null;
                    $primerCargo = $celdaDetalle['cargos'][0] ?? null;
                    $p3VacioUrl = 'directorio.php?entorno=' . rawurlencode($envSafe)
                        . '&familia=' . rawurlencode($vacio['familia'])
                        . '&nivel=' . rawurlencode($vacio['nivel']);
                    $p4VacioQuery = ['entorno' => $envSafe, 'expediente' => $case['id'], 'familia' => $vacio['familia'], 'nivel' => $vacio['nivel']];
                    if ($primerCargo !== null) {
                        $p4VacioQuery['tipo'] = 'cargo';
                        $p4VacioQuery['id'] = $primerCargo['id'];
                    }
                    $p4VacioUrl = 'afirmacion.php?' . http_build_query($p4VacioQuery);
                    ?>
                    <li class="audit-vacio-card is-<?= preverix_html($vacio['estado_investigacion']) ?>">
                        <div class="audit-vacio-header">
                            <div class="audit-vacio-title">
                                <span class="mono"><?= preverix_html($vacio['celda']) ?></span>
                                <span><?= preverix_html($vacio['familia_etiqueta']) ?> · <?= preverix_html($vacio['nivel_etiqueta']) ?></span>
                                <?php preverix_demo_label($vacio['codigo_demo'] ?? null); ?>
                            </div>
                            <div class="badges">
                                <span class="audit-state-badge is-<?= preverix_html($vacio['estado_investigacion']) ?>">
                                    <?= preverix_html($vacio['estado_etiqueta']) ?>
                                </span>
                                <span class="badge">Prioridad: <?= preverix_html($vacio['prioridad_etiqueta']) ?></span>
                            </div>
                        </div>

                        <div class="audit-vacio-body">
                            <p><strong>Motivo:</strong> <?= preverix_html($vacio['motivo']) ?></p>
                            <p><strong>Tarea correctiva:</strong> <?= preverix_html($vacio['tarea_correctiva_texto']) ?></p>
                            <?php if (!empty($vacio['tarea_correctiva']['consultas_manuales'])): ?>
                                <div class="audit-queries" aria-label="Consultas manuales previstas en D0">
                                    <?php foreach ($vacio['tarea_correctiva']['consultas_manuales'] as $consultaManual): ?>
                                        <span class="audit-query-chip"><?= preverix_html($consultaManual) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="audit-vacio-actions">
                            <a class="audit-cell-link" href="<?= preverix_html($p3VacioUrl) ?>">
                                <span class="material-symbols-outlined" aria-hidden="true">groups</span>
                                Ver en Directorio (P3)
                            </a>
                            <a class="audit-cell-link" href="<?= preverix_html($p4VacioUrl) ?>">
                                <span class="material-symbols-outlined" aria-hidden="true">edit_note</span>
                                Registrar evidencia en esta celda
                            </a>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="panel" id="informes-n8n" aria-labelledby="titulo-informes-n8n">
        <div class="audit-toolbar">
            <div>
                <h2 id="titulo-informes-n8n">Últimos informes de auditoría guardados (n8n)</h2>
                <p class="directory-note">Resúmenes periódicos recibidos desde el flujo automatizado en n8n y persistidos como texto plano (≤ 1000 caracteres) en la tabla <code>informe</code>.</p>
            </div>
            <span class="badge mono"><?= count($informes) ?> registrado(s)</span>
        </div>

        <?php if ($informes === []): ?>
            <div class="message" role="status">
                Aún no hay informes registrados en la tabla <code>informe</code> para este expediente. Cuando ejecute el flujo de 5 nodos en n8n contra <code>app/api/auditoria.php</code> y <code>app/api/informe.php</code>, los resúmenes aparecerán aquí con su fecha.
            </div>
        <?php else: ?>
            <ul class="audit-informes-list">
                <?php foreach ($informes as $inf): ?>
                    <li class="audit-informe-card">
                        <div class="audit-informe-meta">
                            <div class="badges">
                                <span class="badge">Origen: <?= preverix_html((string) $inf['origen']) ?></span>
                                <?php if ($inf['vacios_detectados'] !== null): ?>
                                    <span class="badge mono">Vacíos: <?= (int) $inf['vacios_detectados'] ?></span>
                                <?php endif; ?>
                                <?php preverix_demo_label($inf['codigo_demo'] ?? null); ?>
                            </div>
                            <time class="mono" datetime="<?= preverix_html((string) $inf['fecha_creacion']) ?>">
                                <?= preverix_html((string) $inf['fecha_creacion']) ?> UTC
                            </time>
                        </div>
                        <p class="audit-informe-text"><?= preverix_html((string) $inf['resumen']) ?></p>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php
preverix_page_end();

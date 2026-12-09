<?php

declare(strict_types=1);

require_once __DIR__ . '/estratega-data.php';

/**
 * Reporte R01 (Documento 5 §4.5): vista única imprimible con la ficha del expediente activo,
 * el mapa 3 × 3 familia × nivel, los vacíos del auditor, el Plan R01 aceptado con sus citas
 * y la advertencia obligatoria. Solo lectura: esta pantalla no escribe en la base.
 * Se exporta a PDF desde el navegador (Imprimir → Guardar como PDF) → docs/reporte-r01.pdf.
 */

$environment = null;
$operator = null;
$case = null;
$version = null;
$auditoria = null;
$planAceptado = null;
$accionesPlan = [];
$errors = [];

try {
    $environment = preverix_environment($_GET['entorno'] ?? 'demo');
    if (!preverix_start_session()) {
        throw new DomainException('Abra PREVERIX por HTTPS o desde el servidor local para acceder como operador.');
    }
    $config = preverix_operator_config();
    $operator = $_SESSION['operador'] ?? null;
    if ($config === [] || $operator !== $config['user']) {
        $operator = null;
        unset($_SESSION['operador']);
        throw new DomainException('Inicie sesión como operador desde la ficha del expediente para generar el Reporte R01.');
    }

    $pdo = preverix_db_connect($environment);
    // Instantánea coherente de lectura: ficha, auditoría y plan salen del mismo estado de la base.
    $pdo->beginTransaction();
    try {
        $case = preverix_directory_context($pdo, $environment, $_GET['expediente'] ?? null);
        if ($case !== null) {
            $stmtVersion = $pdo->prepare(
                'SELECT v.cliente, v.pais, v.oferta, v.ruta, v.objetivo, v.idiomas, v.numero_version,
                        v.autor, v.fecha_creacion, v.codigo_demo
                 FROM expediente e
                 JOIN expediente_version v ON v.id = e.version_activa_id AND v.expediente_id = e.id
                 WHERE e.entorno = ? AND e.id = ?'
            );
            $stmtVersion->execute([$environment, $case['id']]);
            $version = $stmtVersion->fetch() ?: null;

            $auditoria = preverix_auditor_evaluar($pdo, $environment, (string) $case['id']);

            // Plan aceptado = propuesta de plan_sugerido con acciones origen «plan_c6» registradas.
            $requestedPlan = isset($_GET['propuesta']) && is_string($_GET['propuesta']) && ctype_digit($_GET['propuesta'])
                ? (int) $_GET['propuesta']
                : null;
            if ($requestedPlan === null) {
                $stmtUltimo = $pdo->prepare(
                    "SELECT MAX(plan_sugerido_id) FROM accion
                     WHERE expediente_id = ? AND origen = 'plan_c6' AND plan_sugerido_id IS NOT NULL"
                );
                $stmtUltimo->execute([$case['id']]);
                $ultimo = $stmtUltimo->fetchColumn();
                $requestedPlan = $ultimo !== null && $ultimo !== false ? (int) $ultimo : null;
            }

            if ($requestedPlan !== null && $requestedPlan > 0) {
                $estado = preverix_estratega_estado_expediente($pdo, (int) $case['id'], $requestedPlan);
                $propuesta = $estado['propuesta_actual'];
                if ($propuesta !== null && (int) ($propuesta['aceptado_acciones'] ?? 0) > 0 && is_array($propuesta['plan_decoded'])) {
                    $planAceptado = $propuesta;
                    foreach ($estado['acciones_plan_c6'] as $acc) {
                        if ((int) $acc['plan_sugerido_id'] === (int) $propuesta['id']) {
                            $accionesPlan[] = $acc;
                        }
                    }
                }
            }
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
} catch (DomainException $exception) {
    http_response_code(403);
    $errors[] = $exception->getMessage();
} catch (InvalidArgumentException $exception) {
    http_response_code(400);
    $errors[] = $exception->getMessage();
} catch (Throwable $exception) {
    http_response_code(503);
    $case = null;
    $auditoria = null;
    $errors[] = 'MySQL no está disponible para generar el Reporte R01. Verifique el servidor y la configuración del entorno.';
    error_log('PREVERIX D5 reporte: ' . get_class($exception) . ' - ' . $exception->getMessage());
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

$esDemo = $envSafe === 'demo'
    || str_starts_with((string) ($case['codigo_demo'] ?? ''), 'DEMO-')
    || str_starts_with((string) ($version['codigo_demo'] ?? ''), 'DEMO-');

$celdasPorClave = [];
foreach (($auditoria['celdas'] ?? []) as $celdaItem) {
    $celdasPorClave[$celdaItem['familia'] . ':' . $celdaItem['nivel']] = $celdaItem;
}
$familiasMatriz = [
    'compras_bienes' => ['etiqueta' => 'Compras de bienes', 'rango' => 'M1 – M3'],
    'materiales_almacenes' => ['etiqueta' => 'Materiales y almacenes', 'rango' => 'M4 – M6'],
    'usuario_tecnico' => ['etiqueta' => 'Usuario técnico', 'rango' => 'M7 – M9'],
];
$nivelesMatriz = ['gerencia' => 'Gerencia', 'jefatura' => 'Jefatura', 'profesional' => 'Profesional'];

$planData = $planAceptado['plan_decoded'] ?? null;
$pasosPlan = is_array($planData['plan_r01'] ?? null) ? $planData['plan_r01'] : [];

preverix_page_start($environment, $operator, 'reporte', $directoryUrl, $caseSummary, null, $claimUrl);
?>
<header class="page-heading directory-heading report-heading">
    <div>
        <span class="eyebrow">Reporte exportable · Documento 5 §4.5</span>
        <h1>Reporte R01 del expediente</h1>
        <p class="page-subtitle">Ficha, mapa familia × nivel, vacíos del auditor y Plan R01 aceptado en una sola vista imprimible.</p>
    </div>
    <?php if ($operator !== null && $case !== null): ?>
        <div class="audit-toolbar-actions no-print">
            <button type="button" class="button-accept" data-print-report>
                <span class="material-symbols-outlined" aria-hidden="true">print</span>
                Imprimir / Guardar como PDF
            </button>
        </div>
    <?php endif; ?>
</header>

<?php foreach ($errors as $errorMsg): ?>
    <div class="message error" role="alert"><?= preverix_html($errorMsg) ?></div>
<?php endforeach; ?>

<?php if ($operator === null): ?>
    <p class="no-print"><a class="button-secondary" href="<?= preverix_html(preverix_case_url($envSafe)) ?>">Ir al inicio de sesión</a></p>
<?php elseif ($case === null && $errors === []): ?>
    <section class="empty-state">
        <span class="material-symbols-outlined" aria-hidden="true">folder_off</span>
        <h2>Sin expediente activo en este entorno</h2>
        <p>Registre primero la ficha del expediente en P1 para generar el Reporte R01.</p>
        <a class="action-link" href="<?= preverix_html(preverix_case_url($envSafe)) ?>">Abrir ficha del expediente</a>
    </section>
<?php elseif ($case !== null && $version !== null && $auditoria !== null): ?>
<article class="report" data-report-r01>
    <div class="report-meta">
        <span>PREVERIX · Reporte R01</span>
        <span>Entorno <?= $envSafe === 'demo' ? 'DEMO' : 'REAL' ?></span>
        <span>Generado: <time datetime="<?= preverix_html(gmdate('Y-m-d\TH:i:s\Z')) ?>"><?= preverix_html(gmdate('Y-m-d H:i')) ?> UTC</time></span>
        <span>Operador: <?= preverix_html($operator) ?></span>
    </div>

    <?php if ($esDemo): ?>
        <div class="report-demo-flag" role="note">
            <strong>DEMO</strong> · Datos simulados. No corresponden a información real.
            <?php if (!empty($case['codigo_demo'])): ?><span class="mono"><?= preverix_html((string) $case['codigo_demo']) ?></span><?php endif; ?>
        </div>
    <?php endif; ?>

    <section class="report-section" aria-labelledby="rep-ficha">
        <h2 id="rep-ficha">1. Ficha del expediente activo</h2>
        <dl class="facts report-facts">
            <div><dt>Cliente</dt><dd><?= preverix_html((string) $version['cliente']) ?> <?php preverix_demo_label($case['codigo_demo'] ?? null); ?></dd></div>
            <div><dt>País</dt><dd><?= preverix_html((string) $version['pais']) ?></dd></div>
            <div><dt>Ruta</dt><dd class="mono"><?= preverix_html((string) $version['ruta']) ?></dd></div>
            <div><dt>Versión de ficha</dt><dd class="mono">v<?= (int) $version['numero_version'] ?> · <?= preverix_html((string) $version['fecha_creacion']) ?> UTC</dd></div>
            <div class="wide"><dt>Oferta</dt><dd><?= preverix_html((string) $version['oferta']) ?></dd></div>
            <div class="wide"><dt>Objetivo</dt><dd><?= preverix_html((string) $version['objetivo']) ?></dd></div>
        </dl>
    </section>

    <section class="report-section" aria-labelledby="rep-mapa">
        <h2 id="rep-mapa">2. Mapa 3 × 3 familia × nivel</h2>
        <p class="directory-note">Estados calculados en código por el auditor determinista (sin IA). Conteos: cargos de la celda y afirmaciones vigentes.</p>
        <table class="report-matrix">
            <thead>
                <tr>
                    <th scope="col">Familia \ Nivel</th>
                    <?php foreach ($nivelesMatriz as $nivelEtiqueta): ?>
                        <th scope="col"><?= preverix_html($nivelEtiqueta) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($familiasMatriz as $familiaCodigo => $familiaInfo): ?>
                    <tr>
                        <th scope="row">
                            <?= preverix_html($familiaInfo['etiqueta']) ?>
                            <span class="audit-family-sub"><?= preverix_html($familiaInfo['rango']) ?></span>
                        </th>
                        <?php foreach (array_keys($nivelesMatriz) as $nivelCodigo): ?>
                            <?php $celda = $celdasPorClave[$familiaCodigo . ':' . $nivelCodigo] ?? null; ?>
                            <?php if ($celda === null): ?>
                                <td>—</td>
                                <?php continue; ?>
                            <?php endif; ?>
                            <td class="report-cell audit-state-<?= preverix_html((string) $celda['estado_investigacion']) ?>">
                                <span class="mono report-cell-id"><?= preverix_html((string) $celda['celda']) ?></span>
                                <span class="audit-state-badge is-<?= preverix_html((string) $celda['estado_investigacion']) ?>">
                                    <?= preverix_html((string) $celda['estado_etiqueta']) ?>
                                </span>
                                <span class="report-cell-counts tabular-nums">
                                    <?= (int) $celda['total_cargos'] ?> <?= (int) $celda['total_cargos'] === 1 ? 'cargo' : 'cargos' ?> ·
                                    <?= (int) $celda['afirmaciones_vigentes'] ?> <?= (int) $celda['afirmaciones_vigentes'] === 1 ? 'afirmación' : 'afirmaciones' ?>
                                </span>
                                <span class="report-cell-priority">Prioridad: <?= preverix_html((string) $celda['prioridad_etiqueta']) ?></span>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p class="report-legend">
            <?php foreach (PREVERIX_AUDITOR_ESTADOS as $codigoEstado => $etiquetaEstado): ?>
                <span class="audit-state-badge is-<?= preverix_html($codigoEstado) ?>">
                    <?= preverix_html($etiquetaEstado) ?>: <?= (int) ($auditoria['resumen_conteos']['por_estado'][$codigoEstado] ?? 0) ?>
                </span>
            <?php endforeach; ?>
        </p>
    </section>

    <section class="report-section" aria-labelledby="rep-vacios">
        <h2 id="rep-vacios">3. Vacíos detectados (<?= count($auditoria['vacios']) ?>)</h2>
        <?php if ($auditoria['vacios'] === []): ?>
            <p class="report-closure"><?= preverix_html((string) ($auditoria['frase_cierre'] ?? PREVERIX_AUDITOR_FRASE_CIERRE)) ?></p>
        <?php else: ?>
            <table class="report-table">
                <thead>
                    <tr>
                        <th scope="col">Celda</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Motivo</th>
                        <th scope="col">Tarea correctiva</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($auditoria['vacios'] as $vacio): ?>
                        <tr>
                            <td>
                                <strong class="mono"><?= preverix_html((string) $vacio['celda']) ?></strong><br>
                                <?= preverix_html((string) $vacio['familia_etiqueta']) ?> · <?= preverix_html((string) $vacio['nivel_etiqueta']) ?>
                                <br><small>Prioridad: <?= preverix_html((string) $vacio['prioridad_etiqueta']) ?></small>
                            </td>
                            <td><span class="audit-state-badge is-<?= preverix_html((string) $vacio['estado_investigacion']) ?>"><?= preverix_html((string) $vacio['estado_etiqueta']) ?></span></td>
                            <td><?= preverix_html((string) $vacio['motivo']) ?></td>
                            <td>
                                <?= preverix_html((string) $vacio['tarea_correctiva_texto']) ?>
                                <?php if (!empty($vacio['tarea_correctiva']['consultas_manuales'])): ?>
                                    <ul class="report-queries">
                                        <?php foreach ($vacio['tarea_correctiva']['consultas_manuales'] as $consultaManual): ?>
                                            <li class="mono"><?= preverix_html((string) $consultaManual) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section class="report-section" aria-labelledby="rep-plan">
        <h2 id="rep-plan">4. Plan R01 aceptado</h2>
        <?php if ($planAceptado === null || $pasosPlan === []): ?>
            <div class="message" role="status">
                Aún no hay un Plan R01 aceptado para este expediente. Genere la propuesta en
                <a href="agente.php?entorno=<?= preverix_html($envSafe) ?>">Estratega R01</a> y pulse «Aceptar plan»; las acciones se guardan como pendientes.
            </div>
        <?php else: ?>
            <p class="directory-note">
                Propuesta #<?= (int) $planAceptado['id'] ?> validada en código y aceptada por la persona operadora
                (<?= count($accionesPlan) ?> acciones guardadas, origen <code>plan_c6</code>).
                <?php preverix_demo_label($planAceptado['codigo_demo'] ?? null); ?>
            </p>
            <table class="report-table report-plan">
                <thead>
                    <tr>
                        <th scope="col">Paso</th>
                        <th scope="col">Acción</th>
                        <th scope="col">Cargo o canal</th>
                        <th scope="col">Pertinencia</th>
                        <th scope="col">Confianza</th>
                        <th scope="col">Citas</th>
                        <th scope="col">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_values($pasosPlan) as $indice => $step): ?>
                        <?php
                            $numeroPaso = (int) ($step['paso'] ?? $indice + 1);
                            $accionGuardada = null;
                            foreach ($accionesPlan as $accionItem) {
                                if ((int) ($accionItem['paso'] ?? 0) === $numeroPaso) {
                                    $accionGuardada = $accionItem;
                                    break;
                                }
                            }
                        $eCode = strtolower((string) ($step['estado_confianza'] ?? 'e6'));
                        $pert = (string) ($step['pertinencia'] ?? '');
                            $citasDeclaradas = array_map('strval', (array) ($step['afirmaciones_citadas'] ?? []));
                            $citasRespaldo = $accionGuardada !== null ? (string) ($accionGuardada['citas_resumen'] ?? '') : '';
                        ?>
                        <tr>
                                <td class="mono"><strong><?= $numeroPaso ?></strong></td>
                            <td>
                                <?= preverix_html((string) ($step['accion'] ?? '')) ?>
                                <div class="badges">
                                    <?php if (!empty($step['es_verificacion'])): ?>
                                        <span class="badge evidence-label pending">Tarea de verificación</span>
                                    <?php else: ?>
                                        <span class="badge active">Canal oficial</span>
                                    <?php endif; ?>
                                    <?php if (!empty($step['simulado'])): ?>
                                        <span class="badge simulated">Simulado</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="mono"><?= preverix_html((string) ($step['cargo_o_canal'] ?? '')) ?></td>
                            <td><span class="badge pertinencia-<?= preverix_html($pert) ?>"><?= preverix_html(ucfirst($pert)) ?></span></td>
                            <td><span class="badge evidence-<?= preverix_html($eCode) ?>"><?= preverix_html((string) ($step['confianza'] ?? '')) ?></span></td>
                            <td class="report-citations">
                                <?php if ($citasDeclaradas !== []): ?>
                                    <span><strong>Referencia(s):</strong> <span class="mono"><?= preverix_html(implode(', ', $citasDeclaradas)) ?></span></span>
                                <?php endif; ?>
                                <?php if ($citasRespaldo !== ''): ?>
                                    <span><strong>Respaldo:</strong> <span class="mono"><?= preverix_html($citasRespaldo) ?></span></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge evidence-label pending"><?= preverix_html((string) ($accionGuardada['estado'] ?? 'pendiente')) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if (!empty($planData['vacios_que_limitan_el_plan'])): ?>
                <div class="report-limits">
                    <strong>Vacíos que limitan el plan:</strong>
                    <ul>
                        <?php foreach ($planData['vacios_que_limitan_el_plan'] as $vLim): ?>
                            <li><?= preverix_html((string) $vLim) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <div class="plan-warning-box report-warning" role="note">
        <span class="material-symbols-outlined" aria-hidden="true">warning</span>
        <strong><?= preverix_html(PREVERIX_ESTRATEGA_ADVERTENCIA) ?></strong>
    </div>

    <p class="report-footer directory-note">
        Reporte de solo lectura generado por PREVERIX. El agente consulta y propone; la persona confirma; el código escribe.
        La cobertura del mapa refleja únicamente las fuentes registradas y no prueba que no existan otros cargos.
    </p>
</article>
<?php endif; ?>
<?php
preverix_page_end();

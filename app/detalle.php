<?php

declare(strict_types=1);

require_once __DIR__ . '/detalle-data.php';

$environment = null;
$operator = null;
$case = null;
$data = null;
$request = null;
$filters = preverix_directory_filters([]);
$errors = [];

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
            $errors[] = 'Inicie sesión como operador desde la ficha del expediente para abrir el detalle.';
        } else {
            $filters = preverix_directory_filters($_GET);
            $request = preverix_detail_request($_GET);
            $pdo = preverix_db_connect($environment);
            $pdo->beginTransaction();
            try {
                $case = preverix_directory_context($pdo, $environment, $_GET['expediente'] ?? null);
                if ($case === null) {
                    throw new OutOfBoundsException('No hay expediente activo en este entorno. Cree la ficha en P1.');
                }
                $loaded = preverix_detail_load($pdo, $case, $request);
                $pdo->commit();
                $data = $loaded;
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
} catch (OutOfBoundsException $exception) {
    http_response_code(404);
    $errors[] = $exception->getMessage();
} catch (RuntimeException $exception) {
    http_response_code(503);
    $data = null;
    $errors[] = 'MySQL no está disponible para consultar el detalle. Verifique el servidor y la configuración del entorno.';
}

$backUrl = $environment === null ? null : preverix_detail_back_url($environment, $case, $filters);
$caseSummary = $case === null ? null : [
    'cliente' => $case['cliente'],
    'ruta' => PREVERIX_CASE_ROUTE,
    'version' => $case['numero_version'],
    'code' => $case['codigo_demo'],
];
$shellDetailUrl = null;
$shellClaimUrl = null;
if ($case !== null && $request !== null) {
    $detailParams = ['entorno' => $environment, 'expediente' => $case['id'], 'tipo' => $request['tipo'], 'id' => $request['id']] + $filters;
    foreach (['afirmacion', 'evaluacion', 'version', 'ficha_version'] as $reference) {
        if ($request[$reference] !== null) {
            $detailParams[$reference] = $request[$reference];
        }
    }
    $shellDetailUrl = 'detalle.php?' . http_build_query($detailParams, '', '&', PHP_QUERY_RFC3986);
    $shellClaimUrl = 'afirmacion.php?' . http_build_query([
        'entorno' => $environment, 'expediente' => $case['id'], 'tipo' => $request['tipo'], 'id' => $request['id'],
    ] + $filters, '', '&', PHP_QUERY_RFC3986);
}
preverix_page_start($environment, $operator, 'detalle', $backUrl, $caseSummary, $shellDetailUrl, $shellClaimUrl);
?>
<div class="page-heading">
    <div>
        <?php if ($backUrl !== null): ?>
            <p><a class="back-link" href="<?= preverix_html($backUrl) ?>"><span class="material-symbols-outlined" aria-hidden="true">arrow_back</span> Volver al directorio con los filtros</a></p>
        <?php endif; ?>
        <h1>Detalle con evidencia</h1>
    </div>
    <?php if ($data !== null && $shellClaimUrl !== null): ?>
        <a class="action-link" href="<?= preverix_html($shellClaimUrl) ?>"><span class="material-symbols-outlined" aria-hidden="true">edit_note</span> <?= $request['afirmacion'] === null ? 'Registrar afirmación en P4' : 'Corregir afirmación en P4' ?></a>
    <?php endif; ?>
</div>
<?php foreach ($errors as $error): ?>
    <p class="message error" role="alert"><?= preverix_html($error) ?></p>
<?php endforeach; ?>
<?php if ($operator === null && $environment !== null): ?>
    <p><a href="<?= preverix_html(preverix_case_url($environment)) ?>">Abrir acceso del operador</a></p>
<?php endif; ?>
<?php if ($data !== null): ?>
    <?php if (isset($_SESSION['afirmacion_guardada']) && $_SESSION['afirmacion_guardada']['id'] === $request['afirmacion']): ?>
        <p class="message success" role="status"><?= preverix_html($_SESSION['afirmacion_guardada']['mensaje']) ?> Compruebe la revisión y el historial de la versión.</p>
        <?php unset($_SESSION['afirmacion_guardada']); ?>
    <?php endif; ?>
    <?php $editContext = ['entorno' => $environment, 'expediente' => $case['id'], 'tipo' => $request['tipo'], 'id' => $request['id']] + $filters; ?>
    <p class="page-subtitle"><?= preverix_html($case['cliente']) ?> · Ficha activa v<?= preverix_html($case['numero_version']) ?>
        <?php preverix_demo_label($case['codigo_demo']); ?></p>
    <?php if ($request['ficha_version'] !== null && $request['ficha_version'] !== $case['version_id']): ?>
        <p class="message">La ficha cambió desde el enlace de origen. Se muestra el expediente activo; las referencias de evidencia se conservan.</p>
    <?php endif; ?>
    <?php $subject = $data['subject']; ?>
    <?php
    $attributePanels = [];
    $activeAttribute = null;
    foreach ($data['groups'] as $attribute => $claims) {
        $attributePanels[$attribute] = 'detail-attribute-' . count($attributePanels);
        if ($activeAttribute === null
            || ($request['afirmacion'] !== null && isset($claims[$request['afirmacion']]))) {
            $activeAttribute = $attribute;
        }
    }
    ?>
    <div class="detail-layout">
    <aside class="panel detail-subject" aria-labelledby="subject-title">
        <span class="eyebrow">Sujeto seleccionado · <?= preverix_html(PREVERIX_SUBJECTS[$request['tipo']]) ?></span>
        <h2 id="subject-title"><?= preverix_html(PREVERIX_SUBJECTS[$request['tipo']]) ?></h2>
        <?php preverix_demo_label($subject['codigo_demo']); ?>
        <dl class="facts">
        <?php if ($request['tipo'] === 'cargo'): ?>
            <div><dt>Título original</dt><dd><?= preverix_html($subject['titulo_original']) ?></dd></div>
            <div><dt>Idioma</dt><dd><?= preverix_html($subject['idioma']) ?></dd></div>
            <div><dt>Traducción</dt><dd><?= preverix_html($subject['traduccion'] ?? 'Desconocido') ?></dd></div>
            <div><dt>Familia / nivel</dt><dd><?= preverix_html((PREVERIX_DIRECTORY_FAMILIES[$subject['familia'] ?? ''] ?? 'No determinado') . ' / ' . (PREVERIX_DIRECTORY_LEVELS[$subject['nivel'] ?? ''] ?? 'No determinado')) ?></dd></div>
        <?php elseif ($request['tipo'] === 'persona'): ?>
            <div><dt>Nombre</dt><dd><?= preverix_html($subject['nombre']) ?></dd></div>
            <div><dt>Identificador</dt><dd><?= preverix_html($subject['identificador']) ?></dd></div>
        <?php else: ?>
            <div><dt>Sujeto</dt><dd><?= preverix_html($subject['etiqueta']) ?></dd></div>
        <?php endif; ?>
        </dl>
        <?php if ($data['groups'] !== []): ?>
            <nav class="detail-attributes" aria-label="Apartados del sujeto" data-detail-attributes>
                <h3>Apartados del sujeto <span class="attribute-count"><?= count($data['groups']) ?></span></h3>
                <p class="attribute-hint">Seleccione un apartado para ordenar sus afirmaciones.</p>
                <ul>
                    <?php foreach ($data['groups'] as $attribute => $claims): ?>
                        <li>
                            <a href="#<?= preverix_html($attributePanels[$attribute]) ?>"
                                data-detail-attribute-link
                                <?= $attribute === $activeAttribute ? 'aria-current="location"' : '' ?>>
                                <span class="mono"><?= preverix_html($attribute) ?></span>
                                <span class="attribute-claim-count"><?= count($claims) ?> <?= count($claims) === 1 ? 'afirmación' : 'afirmaciones' ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </aside>
    <section class="detail-claims" aria-label="Afirmaciones del sujeto">
    <p class="directory-note">El estado de versión y la vigencia (V) son independientes. Una versión histórica sustituida conserva sus evaluaciones y no implica cese. Una versión activa requiere aprobación para presentarse como hecho.</p>
    <?php if ($request['afirmacion'] !== null):
        $focus = $request['evaluacion'] !== null ? 'evaluacion-' . $request['evaluacion']
            : ($request['version'] !== null ? 'version-' . $request['version'] : 'afirmacion-' . $request['afirmacion']); ?>
        <p><a href="#<?= preverix_html($focus) ?>">Ir a la referencia solicitada desde P2</a></p>
    <?php endif; ?>
    <?php if ($data['groups'] === []): ?><p class="message">No hay afirmaciones registradas para este sujeto ni sus vínculos.</p><?php endif; ?>
    <?php foreach ($data['groups'] as $attribute => $claims): ?>
        <section class="detail-attribute" id="<?= preverix_html($attributePanels[$attribute]) ?>"
            data-detail-attribute aria-label="<?= preverix_html($attribute) ?>">
            <h2><?= preverix_html($attribute) ?></h2>
            <?php foreach ($claims as $claimId => $versions): ?>
                <section id="afirmacion-<?= preverix_html($claimId) ?>">
                    <h3>Afirmación #<?= preverix_html($claimId) ?> · <?= preverix_html($versions[0]['naturaleza']) ?>
                        <?= $versions[0]['vinculo_id'] === null ? 'del sujeto' : 'del vínculo #' . preverix_html($versions[0]['vinculo_id']) ?></h3>
                    <?php preverix_demo_label($versions[0]['afirmacion_demo']); ?>
                    <p><a href="<?= preverix_html('afirmacion.php?' . http_build_query(array_replace($editContext,
                        $versions[0]['vinculo_id'] === null ? [] : ['tipo' => 'vinculo', 'id' => $versions[0]['vinculo_id']],
                        ['afirmacion' => (string) $claimId]))) ?>">Corregir afirmación en P4</a></p>
                    <?php
                    $currentVersion = null;
                    foreach ($versions as $version) {
                        if ((bool) $version['es_activa']) {
                            $currentVersion = $version;
                            break;
                        }
                    }
                    $currentVersion ??= $versions[0] ?? null;
                    $historicalVersions = array_values(array_filter($versions,
                        static fn (array $version): bool => $version['id'] !== ($currentVersion['id'] ?? null)));
                    if ($currentVersion !== null) {
                        preverix_detail_version($currentVersion);
                    }
                    ?>
                    <?php if ($historicalVersions !== []): ?>
                        <details class="claim-history">
                            <summary>Historial de versiones de la afirmación <span class="history-count"><?= count($historicalVersions) ?> versiones anteriores</span></summary>
                            <?php foreach ($historicalVersions as $version) { preverix_detail_version($version); } ?>
                        </details>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>
    </section>
    <?php
    $sourceCount = 0;
    foreach ($data['groups'] as $claims) {
        foreach ($claims as $versions) {
            foreach ($versions as $version) {
                $sourceCount += count($version['sources']);
            }
        }
    }
    ?>
    <aside class="panel detail-sources" aria-labelledby="documentary-sources-title" data-detail-sources
        data-total-sources="<?= $sourceCount ?>">
        <header class="source-panel-heading">
            <h2 id="documentary-sources-title">Fuentes documentales</h2>
            <span class="source-count" data-detail-source-count><?= $sourceCount ?></span>
        </header>
        <?php if ($sourceCount === 0): ?><p class="message">No hay fuentes documentales registradas para estas afirmaciones.</p><?php endif; ?>
        <?php if ($sourceCount > 0): ?><p class="message" data-detail-empty-sources hidden>No hay fuentes documentales para este apartado.</p><?php endif; ?>
        <?php foreach ($data['groups'] as $attribute => $claims): ?>
            <?php foreach ($claims as $claimId => $versions): ?>
                <?php foreach ($versions as $version): ?>
                    <?php if ($version['sources'] !== []): ?>
                        <section class="source-version" data-detail-source-attribute="<?= preverix_html($attributePanels[$attribute]) ?>">
                            <h3><?= preverix_html($attribute) ?> · Afirmación #<?= preverix_html($claimId) ?> · v<?= preverix_html($version['numero_version']) ?></h3>
                            <?php foreach ($version['sources'] as $source): ?>
                                <article class="detail-source-card">
                                    <div class="source-card-title">
                                        <span class="source-role"><?= $source['rol'] === 'principal' ? 'Fuente principal' : 'Respaldo adicional' ?> · <?= preverix_html($source['tipo']) ?></span>
                                        <span class="mono"><?= preverix_html($source['codigo_demo'] ?? ('F-' . $source['id'])) ?></span>
                                    </div>
                                    <dl class="facts">
                                        <div class="wide"><dt>Sección / Referencia</dt><dd><?= preverix_html($source['seccion'] ?? 'Desconocido') ?></dd></div>
                                        <div class="wide"><dt>Documento o URL</dt><dd><?php if (preverix_detail_http_url($source['url_o_documento'])): ?><a href="<?= preverix_html($source['url_o_documento']) ?>" target="_blank" rel="noopener noreferrer"><?= preverix_html($source['url_o_documento']) ?></a><?php else: ?><?= preverix_html($source['url_o_documento']) ?><?php endif; ?></dd></div>
                                        <div><dt>Autor de la fuente</dt><dd><?= preverix_html($source['autor'] ?? 'Desconocido') ?></dd></div>
                                        <div><dt>Fecha de consulta</dt><dd class="mono tabular-nums"><?= preverix_html($source['fecha_consulta'] ?? 'Desconocido') ?></dd></div>
                                        <div><dt>Fecha del dato</dt><dd class="mono tabular-nums"><?= preverix_html($source['fecha_dato'] ?? 'Desconocido') ?></dd></div>
                                        <div><dt>Tipo de fecha del dato</dt><dd><?= preverix_html($source['fecha_tipo'] ?? 'Desconocido') ?></dd></div>
                                    </dl>
                                    <span class="source-fragment-label">Fragmento asociado</span>
                                    <blockquote><?= preverix_html($version['fragmento']) ?></blockquote>
                                    <?php preverix_demo_label($source['codigo_demo']); preverix_demo_label($source['respaldo_demo']); ?>
                                    <?php if ($source['revisada_independencia']): ?>
                                        <p>Independencia revisada por <?= preverix_html($source['autor_revision']) ?> · <?= preverix_html($source['fecha_revision'] ?? 'Desconocido') ?></p>
                                    <?php endif; ?>
                                </article>
                            <?php endforeach; ?>
                        </section>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </aside>
    </div>
<?php endif; ?>
<?php
preverix_page_end();

function preverix_detail_version(array $version): void
{
    $latest = $version['evaluations'][0] ?? null;
    $style = $version['naturaleza'] !== 'afirmacion' || ($latest['estado_e'] ?? null) === 'E5'
        ? 'suggested' : (($latest['estado_e'] ?? null) === 'E1' ? 'confirmed' : '');
    ?>
    <article class="panel directory-evidence <?= $style ?>" id="version-<?= preverix_html($version['id']) ?>">
        <h4>v<?= preverix_html($version['numero_version']) ?> · <?= $version['es_activa'] ? 'Versión activa' : ($version['es_historica'] ? 'Versión histórica sustituida' : 'No activa · pendiente de activación') ?></h4>
        <?php preverix_demo_label($version['codigo_demo']); ?>
        <?php if ($style === 'suggested'): ?><p class="badge evidence-label suggested">Sugerido por PREVERIX</p><?php endif; ?>
        <?php if ($latest !== null): ?>
            <div class="badges claim-badges">
                <?php if ($version['es_activa']): ?><span class="badge active">Versión activa</span><?php endif; ?>
                <span class="badge evidence-e<?= preverix_html(substr($latest['estado_e'], 1)) ?>"><?= preverix_html($latest['estado_e'] . ' · ' . PREVERIX_DIRECTORY_E[$latest['estado_e']]) ?></span>
                <span class="badge vigency-<?= preverix_html(strtolower($latest['vigencia_v'])) ?>"><?= preverix_html($latest['vigencia_v'] . ' · ' . PREVERIX_DIRECTORY_V[$latest['vigencia_v']]) ?></span>
            </div>
        <?php endif; ?>
        <dl class="facts">
            <div class="wide"><dt>Valor</dt><dd><?= preverix_html($version['valor']) ?></dd></div>
            <?php if (!empty($version['idioma'])): ?><div><dt>Idioma original</dt><dd><?= preverix_html($version['idioma']) ?></dd></div><?php endif; ?>
            <?php if (!empty($version['traduccion_es'])): ?><div class="wide"><dt>Traducción al español</dt><dd><?= preverix_html($version['traduccion_es']) ?></dd></div><?php endif; ?>
            <div><dt>Fecha efectiva del atributo</dt><dd><?= preverix_html($version['fecha_efectiva_atributo'] ?? 'Desconocido') ?></dd></div>
            <div><dt>Fecha de fin del atributo</dt><dd><?= preverix_html($version['fecha_fin_atributo'] ?? 'Desconocido') ?></dd></div>
            <div><dt>Autor</dt><dd><?= preverix_html($version['autor']) ?></dd></div>
            <div><dt>Fecha de creación</dt><dd><?= preverix_html(preverix_detail_time($version['fecha_creacion'])) ?></dd></div>
            <div class="wide"><dt>Motivo de la versión</dt><dd><?= preverix_html($version['motivo']) ?></dd></div>
        </dl>
        <?php if ($version['version_anterior_id'] !== null): ?>
            <p><a href="#version-<?= preverix_html($version['version_anterior_id']) ?>">Ver versión anterior</a></p>
        <?php endif; ?>
        <h5>Fragmento de respaldo</h5>
        <blockquote><?= preverix_html($version['fragmento']) ?></blockquote>
        <h5>Evaluaciones de esta versión</h5>
        <?php if ($version['evaluations'] === []): ?><p class="message">Sin evaluación E/V registrada; no acredita actualidad.</p><?php endif; ?>
        <?php foreach ($version['evaluations'] as $index => $evaluation):
            $evaluationStyle = $evaluation['estado_e'] === 'E5' ? 'suggested' : ($evaluation['estado_e'] === 'E1' ? 'confirmed' : ''); ?>
            <section class="directory-evidence <?= $evaluationStyle ?>" id="evaluacion-<?= preverix_html($evaluation['id']) ?>">
                <h6>Evaluación #<?= preverix_html($evaluation['id']) ?> · <?= $index === 0 ? 'Más reciente de esta versión' : 'Anterior de esta versión' ?></h6>
                <?php preverix_demo_label($evaluation['codigo_demo']); ?>
                <dl class="facts">
                    <div><dt>E · Estado de evidencia</dt><dd class="badge evidence-label <?= $evaluationStyle ?>"><?= preverix_html($evaluation['estado_e'] . ' · ' . PREVERIX_DIRECTORY_E[$evaluation['estado_e']]) ?></dd></div>
                    <div><dt>V · Vigencia</dt><dd><?= preverix_html($evaluation['vigencia_v'] . ' · ' . PREVERIX_DIRECTORY_V[$evaluation['vigencia_v']]) ?></dd></div>
                    <div><dt>Fecha de evaluación</dt><dd><?= preverix_html($evaluation['fecha_evaluacion']) ?></dd></div>
                    <div><dt>Tipo de evaluación</dt><dd><?= preverix_html($evaluation['evaluacion_tipo']) ?></dd></div>
                    <div class="wide"><dt>Causa de la evaluación E/V</dt><dd><?= preverix_html($evaluation['causa']) ?></dd></div>
                <?php if ($evaluation['conflictos'] !== null):
                    $trace = json_decode($evaluation['conflictos'], true); ?>
                    <?php if (is_array($trace) && ($trace['p4'] ?? null) === 1): ?>
                        <div class="wide"><dt>Conflicto declarado</dt><dd><?= preverix_html($trace['conflicto'] ?: 'Ninguno') ?></dd></div>
                        <div class="wide"><dt>Insumos conservados de la evaluación</dt><dd><?= preverix_html('Actualidad documentada: ' . ($trace['actualidad'] ? 'Sí' : 'No') . '; cese: ' . ($trace['cese'] ? 'Sí' : 'No') . '; respaldo insuficiente: ' . ($trace['insuficiente'] ? 'Sí' : 'No')) ?></dd></div>
                        <div class="wide"><dt>Clasificación de los respaldos</dt><dd><?php foreach ($trace['clases'] as $sourceId => $class): ?>#<?= preverix_html($sourceId) ?>: <?= preverix_html($class) ?>; <?php endforeach; ?></dd></div>
                        <div class="wide"><dt>Independencia revisada</dt><dd><?= preverix_html($trace['independencia_motivo'] ?: 'No declarada') ?></dd></div>
                        <div class="wide"><dt>Razonamiento y versiones de base</dt><dd><?= preverix_html($trace['razonamiento'] ?: 'No aplica') ?><?php foreach ($trace['bases'] as $base): ?><br><?= preverix_html($base) ?><?php endforeach; ?></dd></div>
                    <?php elseif (is_array($trace) && ($trace['d4'] ?? null) === 1): ?>
                        <?php if (!empty($trace['es_vacante'])): ?><div class="wide"><dt>Condición reportada</dt><dd>Vacante según la fuente; <?= $evaluation['estado_e']==='E1'?'respaldo del cliente':'no confirmada por el cliente' ?>.</dd></div><?php endif; ?>
                        <?php if (!empty($trace['razonamiento'])): ?><div class="wide"><dt>Razonamiento revisado</dt><dd><?= preverix_html($trace['razonamiento']) ?><br>Bases: <?= preverix_html($trace['bases']) ?></dd></div><?php endif; ?>
                    <?php else: ?><div class="wide"><dt>Conflictos</dt><dd><?= preverix_html($evaluation['conflictos']) ?></dd></div><?php endif; ?>
                <?php endif; ?>
                </dl>
                <?php if ($evaluation['vigencia_v'] !== 'V1'): ?><p class="vigency-warning">No acredita actualidad ni R00 actual.</p><?php endif; ?>
            </section>
        <?php endforeach; ?>
        <h5>Revisión humana de esta versión</h5>
        <p class="message review-status"><span class="material-symbols-outlined" aria-hidden="true">verified</span> Última decisión: <?= preverix_html($version['reviews'][0]['decision'] ?? 'Sin revisión') ?>.
            <?= ($version['reviews'][0]['decision'] ?? null) !== 'aprobado' ? 'No se presenta como hecho aprobado.' : '' ?></p>
        <?php foreach ($version['reviews'] as $review): ?>
            <p><?= preverix_html($review['decision']) ?> · <?= preverix_html($review['operador']) ?> · <?= preverix_html(preverix_detail_time($review['fecha'])) ?><br><?= preverix_html($review['motivo']) ?>
                <?php preverix_demo_label($review['codigo_demo']); ?></p>
        <?php endforeach; ?>
    </article>
    <?php
}

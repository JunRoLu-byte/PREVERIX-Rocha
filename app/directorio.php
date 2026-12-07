<?php

declare(strict_types=1);

require_once __DIR__ . '/directorio-data.php';

$environment = null;
$operator = null;
$case = null;
$data = null;
$errors = [];
$filters = preverix_directory_filters([]);
$filterError = null;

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
            $errors[] = 'Inicie sesión como operador desde la ficha del expediente para abrir el directorio.';
        } else {
            try {
                $candidate = preverix_directory_filters($_GET);
            } catch (InvalidArgumentException $exception) {
                http_response_code(400);
                $candidate = null;
                $filterError = $exception->getMessage();
            }
            $pdo = preverix_db_connect($environment);
            $pdo->beginTransaction();
            try {
                $case = preverix_directory_context($pdo, $environment, $_GET['expediente'] ?? null);
                if ($case !== null) {
                    $key = $environment . ':' . $case['id'];
                    $filters = $candidate ?? preverix_directory_filters($_SESSION['directorio'][$key] ?? []);
                    $loaded = preverix_directory_load($pdo, (string) $case['id']);
                    $pdo->commit();
                    $data = $loaded;
                    if ($candidate !== null) {
                        $_SESSION['directorio'][$key] = $filters;
                    }
                } else {
                    $pdo->commit();
                }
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
    $data = null;
    $errors[] = 'MySQL no está disponible para consultar el directorio. Verifique el servidor y la configuración del entorno.';
}

$cargos = [];
$people = [];
$visibleFamilies = [];
if ($data !== null && $case !== null) {
    $cargos = array_values(array_filter($data['cargos'],
        static fn (array $record): bool => preverix_directory_matches($record, $filters, 'cargo', $data['cargoMap'])));
    $people = array_values(array_filter($data['people'],
        static fn (array $record): bool => preverix_directory_matches($record, $filters, 'persona', $data['cargoMap'])));
    foreach ($cargos as $record) {
        $visibleFamilies[$record['familia']] = true;
    }
    foreach ($people as $person) {
        foreach ($person['links'] as $link) {
            if (isset($data['cargoMap'][$link['cargo_id']])) {
                $visibleFamilies[$data['cargoMap'][$link['cargo_id']]['familia']] = true;
            }
        }
    }
}
$visibleCount = count($cargos) + count($people);
$caseSummary = $case === null ? null : [
    'cliente' => $case['cliente'],
    'ruta' => PREVERIX_CASE_ROUTE,
    'version' => $case['numero_version'],
    'code' => $case['codigo_demo'],
];
$shellDetailUrl = null;
$shellClaimUrl = null;
if ($case !== null && $data !== null) {
    $firstRecord = $data['cargos'][0] ?? $data['people'][0] ?? null;
    if ($firstRecord !== null) {
        $type = isset($firstRecord['titulo_original']) ? 'cargo' : 'persona';
        $shellDetailUrl = preverix_directory_detail_context($environment, $case, $type, (string) $firstRecord['id'], $filters);
        $shellClaimUrl = 'afirmacion.php?' . http_build_query([
            'entorno' => $environment, 'expediente' => $case['id'], 'tipo' => $type, 'id' => $firstRecord['id'],
        ] + $filters, '', '&', PHP_QUERY_RFC3986);
    }
}
preverix_page_start($environment, $operator, 'directorio', null, $caseSummary, $shellDetailUrl, $shellClaimUrl);
?>
<div class="page-heading directory-heading">
    <div>
        <h1>Directorio</h1>
        <?php if ($case !== null): ?>
            <p class="page-subtitle"><?= preverix_html($case['cliente']) ?> · Ficha activa v<?= preverix_html($case['numero_version']) ?>
                · Cargos y personas agrupados por familia y nivel
                <?php preverix_demo_label($case['codigo_demo']); ?></p>
        <?php endif; ?>
    </div>
    <?php if ($data !== null && $case !== null): ?>
        <div class="directory-counts" role="status" aria-label="Resumen de resultados">
            <span><strong class="tabular-nums"><?= $visibleCount ?></strong> resultados visibles</span>
            <span><strong class="tabular-nums"><?= count($visibleFamilies) ?></strong> familias</span>
            <span><?= count($cargos) ?> cargos · <?= count($people) ?> personas</span>
        </div>
    <?php endif; ?>
</div>
<?php foreach ($errors as $error): ?>
    <p class="message error" role="alert"><?= preverix_html($error) ?></p>
<?php endforeach; ?>
<?php if ($operator === null && $environment !== null): ?>
    <p><a href="<?= preverix_html(preverix_case_url($environment)) ?>">Abrir acceso del operador</a></p>
<?php endif; ?>
<?php if ($filterError !== null): ?>
    <p class="message error" role="alert"><?= preverix_html($filterError) ?></p>
<?php endif; ?>
<?php if ($errors === [] && $operator !== null && $case === null): ?>
    <p class="message" role="status">No hay expediente activo en este entorno. Cree la ficha en P1 para consultar el directorio.</p>
<?php elseif ($data !== null): ?>
    <form class="panel directory-filters" method="get" action="directorio.php" aria-label="Filtros del directorio" data-directory-filters>
        <input type="hidden" name="entorno" value="<?= preverix_html($environment) ?>">
        <input type="hidden" name="expediente" value="<?= preverix_html($case['id']) ?>">
        <div class="directory-filter-heading wide">
            <div>
                <h2>Filtrar resultados</h2>
                <p>Combina los criterios para acotar cargos y personas.</p>
            </div>
            <span class="material-symbols-outlined" aria-hidden="true">filter_alt</span>
        </div>
        <?php foreach (['familia' => ['Familia', PREVERIX_DIRECTORY_FAMILIES], 'nivel' => ['Nivel', PREVERIX_DIRECTORY_LEVELS],
            'situacion' => ['Situación', PREVERIX_DIRECTORY_ASSIGNMENT], 'e' => ['Evidencia (E)', PREVERIX_DIRECTORY_E],
            'v' => ['Vigencia (V)', PREVERIX_DIRECTORY_V]] as $name => [$label, $options]): ?>
            <label for="directory-filter-<?= $name ?>"><?= $label ?>
                <select id="directory-filter-<?= $name ?>" name="<?= $name ?>">
                    <option value="">Todas</option>
                    <?php foreach ($options as $value => $text): ?>
                        <option value="<?= preverix_html($value) ?>" <?= $filters[$name] === $value ? 'selected' : '' ?>><?= preverix_html(in_array($name, ['e', 'v'], true) ? "$value · $text" : $text) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php endforeach; ?>
        <div class="section-links directory-filter-actions wide">
            <span class="directory-filter-feedback" role="status" aria-live="polite" data-directory-filter-feedback></span>
            <a class="button-secondary" href="directorio.php?entorno=<?= preverix_html($environment) ?>&amp;expediente=<?= preverix_html($case['id']) ?>">Limpiar filtros</a>
            <button type="submit"><span class="material-symbols-outlined" aria-hidden="true">search</span> Aplicar filtros</button>
        </div>
    </form>
    <div class="directory-results-summary" role="status" aria-label="Resultados del filtro">
        <p><strong><?= $visibleCount ?> <?= $visibleCount === 1 ? 'resultado' : 'resultados' ?></strong>
            · <?= count($cargos) ?> cargos · <?= count($people) ?> personas</p>
        <ul class="directory-active-filters" aria-label="Filtros aplicados">
            <?php foreach (['familia' => ['Familia', PREVERIX_DIRECTORY_FAMILIES], 'nivel' => ['Nivel', PREVERIX_DIRECTORY_LEVELS],
                'situacion' => ['Situación', PREVERIX_DIRECTORY_ASSIGNMENT], 'e' => ['Evidencia', PREVERIX_DIRECTORY_E],
                'v' => ['Vigencia', PREVERIX_DIRECTORY_V]] as $name => [$label, $options]): ?>
                <?php if ($filters[$name] === '') { continue; } ?>
                <li><?= preverix_html($label) ?>:
                    <?= preverix_html(in_array($name, ['e', 'v'], true) ? $filters[$name] . ' · ' : '') ?><?= preverix_html($options[$filters[$name]]) ?></li>
            <?php endforeach; ?>
            <?php if (count(array_filter($filters, static fn (string $value): bool => $value !== '')) === 0): ?>
                <li>Sin filtros: todos los cargos y personas</li>
            <?php endif; ?>
        </ul>
    </div>
    <details class="directory-guidance" aria-label="Cómo interpretar el directorio">
        <summary>Cómo interpretar el directorio</summary>
        <p>Los filtros se combinan por intersección. E y V deben coincidir en la misma evaluación más reciente de una versión activa del registro o de su vínculo. Familia y nivel de una persona se toman de un mismo cargo vinculado.</p>
        <p>«Cargo sin titular» indica que no hay un vínculo con titular registrado; no confirma una vacante. «Persona sin cargo» requiere un vínculo sin cargo registrado. La jerarquía no acredita pertinencia ni autoridad de compra; los respaldos y el contexto se conservan para P3.</p>
    </details>
    <?php
    $contexto = $data['contexto'] ?? [];
    $activeTab = 'tab-cargos';
    if ($filters['situacion'] === 'persona_sin_cargo' || ($cargos === [] && $people !== [] && $filters['situacion'] !== 'cargo_sin_titular')) {
        $activeTab = 'tab-personas';
    } elseif ($visibleCount === 0 && $contexto !== []) {
        $activeTab = 'tab-org';
    }
    ?>
    <div class="directory-tabs" role="tablist" aria-label="Secciones del directorio" data-directory-tabs>
        <?php if ($filters['situacion'] !== 'persona_sin_cargo'): ?>
            <button type="button" role="tab" class="directory-tab<?= $activeTab === 'tab-cargos' ? ' is-active' : '' ?>"
                aria-selected="<?= $activeTab === 'tab-cargos' ? 'true' : 'false' ?>"
                aria-controls="tab-cargos" data-dir-tab="tab-cargos">
                <?= $filters['situacion'] === 'cargo_sin_titular' ? 'Cargos sin titular' : 'Cargos por familia y nivel' ?>
                <span class="directory-tab-count tabular-nums">(<?= count($cargos) ?>)</span>
            </button>
        <?php endif; ?>
        <?php if ($filters['situacion'] !== 'cargo_sin_titular'): ?>
            <button type="button" role="tab" class="directory-tab<?= $activeTab === 'tab-personas' ? ' is-active' : '' ?>"
                aria-selected="<?= $activeTab === 'tab-personas' ? 'true' : 'false' ?>"
                aria-controls="tab-personas" data-dir-tab="tab-personas">
                <?= $filters['situacion'] === 'persona_sin_cargo' ? 'Personas sin cargo' : 'Personas' ?>
                <span class="directory-tab-count tabular-nums">(<?= count($people) ?>)</span>
            </button>
        <?php endif; ?>
        <?php if ($contexto !== []): ?>
            <button type="button" role="tab" class="directory-tab<?= $activeTab === 'tab-org' ? ' is-active' : '' ?>"
                aria-selected="<?= $activeTab === 'tab-org' ? 'true' : 'false' ?>"
                aria-controls="tab-org" data-dir-tab="tab-org">
                Organización y unidades
                <span class="directory-tab-count tabular-nums">(<?= count($contexto) ?>)</span>
            </button>
        <?php endif; ?>
    </div>
    <?php if ($cargos === [] && $people === [] && $contexto === []): ?>
        <div class="empty-state">
            <span class="material-symbols-outlined" aria-hidden="true">search_off</span>
            <h2>No hay coincidencias</h2>
            <p>No hay resultados con los filtros aplicados. La ausencia de resultados no implica inexistencia.</p>
            <a class="button-secondary" href="directorio.php?entorno=<?= preverix_html($environment) ?>&amp;expediente=<?= preverix_html($case['id']) ?>">Restablecer filtros</a>
        </div>
    <?php endif; ?>
    <?php if ($filters['situacion'] !== 'persona_sin_cargo'): ?>
    <section id="tab-cargos" role="tabpanel" class="dir-panel" aria-labelledby="directory-cargos"<?= $activeTab === 'tab-cargos' ? '' : ' hidden' ?>>
        <h2 id="directory-cargos" class="sr-only"><?= $filters['situacion'] === 'cargo_sin_titular' ? 'Cargos sin titular' : 'Cargos por familia y nivel' ?></h2>
        <?php if ($cargos === []): ?>
            <div class="empty-state">
                <span class="material-symbols-outlined" aria-hidden="true">search_off</span>
                <h2>No hay cargos que coincidan</h2>
                <p>No hay cargos que coincidan con los filtros aplicados.</p>
                <a class="button-secondary" href="directorio.php?entorno=<?= preverix_html($environment) ?>&amp;expediente=<?= preverix_html($case['id']) ?>">Restablecer filtros</a>
            </div>
        <?php endif; ?>
        <?php if ($cargos !== []): ?>
            <div class="directory-table-wrap">
                <table class="directory-table" aria-label="Cargos clasificados por familia y nivel">
                    <thead><tr>
                        <th scope="col">Cargo o persona</th>
                        <th scope="col">Clasificación</th>
                        <th scope="col">Evidencia disponible</th>
                        <th scope="col">Vigencia</th>
                        <th scope="col">Acciones</th>
                    </tr></thead>
                    <tbody>
        <?php
        $groups = [];
        foreach ($cargos as $cargo) {
            $family = $cargo['familia'];
            $level = $cargo['nivel'];
            $key = ($family ?? '') . "\x1f" . ($level ?? '');
            $groups[$key]['familia'] = $family;
            $groups[$key]['nivel'] = $level;
            $groups[$key]['records'][] = $cargo;
        }
        foreach ($groups as $group):
            $familyLabel = $group['familia'] === null
                ? 'No determinado' : PREVERIX_DIRECTORY_FAMILIES[$group['familia']];
            $levelLabel = $group['nivel'] === null
                ? 'No determinado' : PREVERIX_DIRECTORY_LEVELS[$group['nivel']];
            ?>
            <tr class="directory-group-row"><th colspan="5" scope="rowgroup"><?= preverix_html($familyLabel) ?> / <?= preverix_html($levelLabel) ?> <span class="group-count"><?= count($group['records']) ?> registros</span></th></tr>
            <?php foreach ($group['records'] as $record) { preverix_directory_record($record, 'cargo', $data, $environment, $case, $filters); } ?>
        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>
    <?php if ($filters['situacion'] !== 'cargo_sin_titular'): ?>
    <section id="tab-personas" role="tabpanel" class="dir-panel" aria-labelledby="directory-personas"<?= $activeTab === 'tab-personas' ? '' : ' hidden' ?>>
        <h2 id="directory-personas" class="sr-only"><?= $filters['situacion'] === 'persona_sin_cargo' ? 'Personas sin cargo' : 'Personas' ?></h2>
        <?php if ($people === []): ?>
            <div class="empty-state">
                <span class="material-symbols-outlined" aria-hidden="true">search_off</span>
                <h2>No hay personas que coincidan</h2>
                <p>No hay personas que coincidan con los filtros aplicados.</p>
                <a class="button-secondary" href="directorio.php?entorno=<?= preverix_html($environment) ?>&amp;expediente=<?= preverix_html($case['id']) ?>">Restablecer filtros</a>
            </div>
        <?php endif; ?>
        <?php if ($people !== []): ?>
            <div class="directory-table-wrap">
                <table class="directory-table" aria-label="Personas del expediente">
                    <thead><tr>
                        <th scope="col">Cargo o persona</th>
                        <th scope="col">Clasificación</th>
                        <th scope="col">Evidencia disponible</th>
                        <th scope="col">Vigencia</th>
                        <th scope="col">Acciones</th>
                    </tr></thead>
                    <tbody>
                        <?php foreach ($people as $record) { preverix_directory_record($record, 'persona', $data, $environment, $case, $filters); } ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>
<?php endif; ?>
<?php if (!empty($data['contexto'])): ?>
<section id="tab-org" role="tabpanel" class="dir-panel" aria-labelledby="directory-org"<?= ($activeTab ?? '') === 'tab-org' ? '' : ' hidden' ?>>
    <h2 id="directory-org" class="sr-only">Organización y unidades</h2>
    <p class="directory-note">Contexto del expediente, independiente de los filtros de cargos y personas.</p>
    <div class="directory-table-wrap">
        <table class="directory-table directory-org-table" aria-label="Organización y unidades del expediente">
            <thead><tr>
                <th scope="col">Entidad o unidad</th>
                <th scope="col">Atributo</th>
                <th scope="col">Valor observado</th>
                <th scope="col">Evidencia y vigencia</th>
                <th scope="col">Respaldo</th>
            </tr></thead>
            <tbody>
                <?php foreach ($data['contexto'] as $context): ?>
                <tr class="directory-record">
                    <td data-label="Entidad o unidad"><strong><?= preverix_html($context['sujeto']) ?></strong></td>
                    <td data-label="Atributo"><span class="mono"><?= preverix_html($context['atributo']) ?></span></td>
                    <td data-label="Valor observado"><?= preverix_html($context['valor']) ?></td>
                    <td data-label="Evidencia y vigencia"><span class="badge"><?= preverix_html($context['estado_e'].' / '.$context['vigencia_v']) ?></span></td>
                    <td data-label="Respaldo">
                        <details class="directory-related-links">
                            <summary>Ver respaldo</summary>
                            <blockquote><?= preverix_html($context['fragmento']) ?></blockquote>
                            <p><?= preverix_html(($context['fuente_codigo']??'Fuente oficial').' · '.$context['url_o_documento']) ?></p>
                            <p>Fecha del dato: <?= preverix_html($context['fecha_dato']??'Sin fecha') ?></p>
                        </details>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>
<?php
preverix_page_end();

function preverix_directory_p3(string $url, string $label): void
{
    ?><a href="<?= preverix_html($url) ?>"><?= preverix_html($label) ?></a><?php
}

function preverix_directory_record(array $record, string $type, array $data, string $environment, array $case, array $filters): void
{
    $id = (string) $record['id'];
    $context = preverix_directory_detail_context($environment, $case, $type, $id, $filters);
    $evidenceItems = [];
    foreach ($record['evidence'] as $item) {
        $evidenceItems[$item['version_id']] = $item;
    }
    foreach ($record['links'] as $link) {
        foreach ($link['evidence'] as $item) {
            $evidenceItems[$item['version_id']] = $item;
        }
    }
    ?>
    <tr class="directory-record" id="<?= $type ?>-<?= preverix_html($id) ?>">
        <td data-label="Cargo o persona" class="directory-subject">
            <span class="mono"><?= preverix_html($record['codigo_demo'] ?? (($type === 'cargo' ? 'C-' : 'P-') . $id)) ?> · <?= $type === 'cargo' ? 'Cargo' : 'Persona' ?></span>
            <strong><?= preverix_html($type === 'cargo' ? $record['titulo_original'] : $record['nombre']) ?></strong>
            <?php if ($type === 'cargo'): ?>
                <span>Idioma: <?= preverix_html($record['idioma']) ?></span>
                <span>Traducción: <?= preverix_html($record['traduccion'] ?? 'No registrada') ?></span>
            <?php else: ?>
                <span>Identificador: <?= preverix_html($record['identificador']) ?></span>
            <?php endif; ?>
            <?php preverix_demo_label($record['codigo_demo']); ?>
        </td>
        <td data-label="Clasificación" class="directory-classification">
            <?php if ($type === 'cargo'): ?>
                <strong><?= preverix_html($record['familia'] === null ? 'No determinado' : PREVERIX_DIRECTORY_FAMILIES[$record['familia']]) ?></strong>
                <span><?= preverix_html($record['nivel'] === null ? 'No determinado' : PREVERIX_DIRECTORY_LEVELS[$record['nivel']]) ?></span>
            <?php else: ?>
                <?php
                $classified = false;
                foreach ($record['links'] as $link) {
                    if ($link['cargo_id'] !== null && isset($data['cargoMap'][$link['cargo_id']])) {
                        $cargo = $data['cargoMap'][$link['cargo_id']];
                        $classified = true;
                        ?>
                        <p><strong><?= preverix_html($cargo['titulo_original']) ?></strong><br>
                            <?= preverix_html(
                                ($cargo['familia'] === null ? 'No determinado' : PREVERIX_DIRECTORY_FAMILIES[$cargo['familia']])
                                . ' / '
                                . ($cargo['nivel'] === null ? 'No determinado' : PREVERIX_DIRECTORY_LEVELS[$cargo['nivel']])
                            ) ?></p>
                        <?php
                    }
                }
                if (!$classified) {
                    $hasCargoLink = (bool) array_filter($record['links'],
                        static fn (array $link): bool => $link['cargo_id'] !== null);
                    ?><p class="directory-missing-link"><?= $hasCargoLink ? 'Clasificación no disponible' : 'Cargo no registrado' ?></p><?php
                }
                ?>
            <?php endif; ?>
            <?php if ($record['links'] !== []): ?>
                <details class="directory-related-links">
                    <summary><?= count($record['links']) ?> <?= count($record['links']) === 1 ? 'vínculo registrado' : 'vínculos registrados' ?></summary>
                    <ul>
                        <?php foreach ($record['links'] as $link):
                            $related = $type === 'cargo' ? $data['personMap'][$link['persona_id']]
                                : ($data['cargoMap'][$link['cargo_id']] ?? null); ?>
                            <li>
                                <strong><?= preverix_html($link['organizacion']) ?></strong><br>
                                <?= preverix_html($related === null ? 'Cargo no registrado' : ($type === 'cargo' ? $related['nombre'] : $related['titulo_original'])) ?>
                                <?php if ($link['unidad_organizativa'] !== null): ?>
                                    <span>Unidad organizativa: <?= preverix_html($link['unidad_organizativa']) ?></span>
                                <?php endif; ?>
                                <span class="directory-link-dates">Inicio: <?= preverix_html($link['fecha_inicio'] ?? 'No registrado') ?> · Fin: <?= preverix_html($link['fecha_fin'] ?? 'No registrado') ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </details>
            <?php elseif ($type === 'cargo'): ?>
                <p class="directory-missing-link">Titular no registrado</p>
            <?php else: ?>
                <p class="directory-missing-link">Cargo no registrado</p>
            <?php endif; ?>
        </td>
        <td data-label="Evidencia disponible" class="directory-evidence-cell">
            <?php if ($evidenceItems === []): ?><p class="directory-no-evidence">Sin afirmaciones activas para este registro o sus vínculos.</p><?php endif; ?>
            <?php foreach ($evidenceItems as $item): ?>
                <?php preverix_directory_evidence($item); ?>
            <?php endforeach; ?>
        </td>
        <td data-label="Vigencia" class="directory-status-cell">
            <?php if ($evidenceItems === []): ?><span class="badge">Sin vigencia registrada</span><?php endif; ?>
            <?php foreach ($evidenceItems as $item):
                $validity = $item['vigencia_v'];
                $isStale = in_array($validity, ['V2', 'V3'], true);
                ?>
                <div class="directory-status-item">
                    <span class="directory-status-attribute"><?= preverix_html($item['atributo']) ?></span>
                    <div class="badges">
                        <span class="badge<?= $validity === 'V1' ? ' vigency-v1' : ($isStale ? ' vigency-' . strtolower($validity) : '') ?>"<?= $isStale ? ' title="No acredita actualidad ni R00 actual."' : '' ?>>
                            <?= preverix_html($validity === null ? 'Sin vigencia' : $validity . ' · ' . PREVERIX_DIRECTORY_V[$validity]) ?>
                        </span>
                    </div>
                </div>
            <?php endforeach; ?>
        </td>
        <td data-label="Acciones" class="directory-actions">
            <?php preverix_directory_p3($context, 'Abrir ficha con evidencia'); ?>
            <?php foreach ($evidenceItems as $item):
                $claimContext = preverix_directory_detail_context($environment, $case, $type, $id, $filters, [
                    'afirmacion' => $item['id'], 'version' => $item['version_id'], 'evaluacion' => $item['evaluacion_id'],
                ]); ?>
                <?php preverix_directory_p3($claimContext, 'Afirmación #' . $item['id'] . ' (P3)'); ?>
            <?php endforeach; ?>
        </td>
    </tr>
    <?php
}

function preverix_directory_evidence(array $item): void
{
    $style = $item['estado_e'] === 'E5' ? 'suggested' : ($item['estado_e'] === 'E1' ? 'confirmed' : ($item['estado_e'] === 'E6' ? 'pending' : ''));
    ?>
    <section class="directory-evidence directory-evidence-summary <?= $style ?>">
        <h4><?= preverix_html($item['atributo']) ?> · v<?= preverix_html($item['numero_version']) ?> activa
            <?= $item['vinculo_id'] === null ? '' : ' · vínculo #' . preverix_html($item['vinculo_id']) ?></h4>
        <div class="badges">
            <span class="badge evidence-label <?= $style ?><?= $item['estado_e'] === null ? '' : ' evidence-e' . substr($item['estado_e'], 1) ?>">
                <?= preverix_html($item['estado_e'] === null ? 'Sin evaluación' : $item['estado_e'] . ' · ' . PREVERIX_DIRECTORY_E[$item['estado_e']]) ?>
            </span>
            <?php foreach (['codigo_demo', 'version_demo', 'evaluacion_demo'] as $code) { preverix_demo_label($item[$code]); } ?>
        </div>
        <p class="evidence-value"><?= preverix_html($item['valor']) ?></p>
        <details>
            <summary>Respaldos y detalles</summary>
            <?php if ($item['idioma'] !== null): ?>
                <p>Idioma del título: <?= preverix_html($item['idioma']) ?> · Traducción: <?= preverix_html($item['traduccion_es'] ?? 'No registrada') ?></p>
            <?php endif; ?>
            <?php if ($item['evaluacion_id'] !== null): ?>
                <p>Evaluación: <?= preverix_html($item['fecha_evaluacion']) ?> · <?= preverix_html($item['causa']) ?></p>
            <?php endif; ?>
            <blockquote><?= preverix_html($item['fragmento']) ?></blockquote>
            <?php foreach ($item['sources'] as $source): ?>
                <div class="directory-source">
                    <p><strong><?= preverix_html(ucfirst($source['rol'])) ?></strong> · <?= preverix_html($source['tipo']) ?>
                        · Clase: <?= preverix_html($source['clase_evidencia'] ?? 'No clasificada') ?></p>
                    <p><?php if (filter_var($source['url_o_documento'], FILTER_VALIDATE_URL) !== false && in_array(strtolower((string) parse_url($source['url_o_documento'], PHP_URL_SCHEME)), ['http', 'https'], true)): ?>
                        <a href="<?= preverix_html($source['url_o_documento']) ?>" target="_blank" rel="noopener noreferrer"><?= preverix_html($source['url_o_documento']) ?></a>
                    <?php else: ?><?= preverix_html($source['url_o_documento']) ?><?php endif; ?></p>
                    <p><?= preverix_html($source['seccion']) ?></p>
                    <p>Fecha del dato: <?= preverix_html($source['fecha_dato'] ?? 'Desconocida') ?> · Consulta: <?= preverix_html($source['fecha_consulta']) ?></p>
                    <?php preverix_demo_label($source['codigo_demo']); preverix_demo_label($source['respaldo_demo']); ?>
                </div>
            <?php endforeach; ?>
        </details>
    </section>
    <?php
}

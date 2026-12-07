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
<h1>Directorio</h1>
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
    <p class="page-subtitle"><?= preverix_html($case['cliente']) ?> · Ficha activa v<?= preverix_html($case['numero_version']) ?>
        <?php preverix_demo_label($case['codigo_demo']); ?></p>
    <form class="panel directory-filters" method="get" action="directorio.php" aria-label="Filtros del directorio">
        <input type="hidden" name="entorno" value="<?= preverix_html($environment) ?>">
        <input type="hidden" name="expediente" value="<?= preverix_html($case['id']) ?>">
        <?php foreach (['familia' => ['Familia', PREVERIX_DIRECTORY_FAMILIES], 'nivel' => ['Nivel', PREVERIX_DIRECTORY_LEVELS],
            'e' => ['Evidencia (E)', PREVERIX_DIRECTORY_E], 'v' => ['Vigencia (V)', PREVERIX_DIRECTORY_V]] as $name => [$label, $options]): ?>
            <label><?= $label ?>
                <select name="<?= $name ?>">
                    <option value="">Todas</option>
                    <?php foreach ($options as $value => $text): ?>
                        <option value="<?= preverix_html($value) ?>" <?= $filters[$name] === $value ? 'selected' : '' ?>><?= preverix_html(in_array($name, ['e', 'v'], true) ? "$value · $text" : $text) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php endforeach; ?>
        <div class="section-links wide"><button type="submit">Aplicar filtros</button><a href="directorio.php?entorno=<?= preverix_html($environment) ?>&amp;expediente=<?= preverix_html($case['id']) ?>">Limpiar filtros</a></div>
    </form>
    <p class="directory-note">Los filtros se combinan por intersección. E y V deben coincidir en la misma evaluación más reciente de una versión activa del registro o de su vínculo. Familia y nivel de una persona se toman de un mismo cargo vinculado; las personas sin cargo aparecen al dejar ambos filtros en «Todas».</p>
    <p class="directory-note">La ausencia de vínculo no implica vacancia. La jerarquía no acredita pertinencia ni autoridad de compra. Se conservan los respaldos y el contexto para P3.</p>
    <?php
    $cargos = array_values(array_filter($data['cargos'], static fn (array $record): bool => preverix_directory_matches($record, $filters, 'cargo', $data['cargoMap'])));
    $people = array_values(array_filter($data['people'], static fn (array $record): bool => preverix_directory_matches($record, $filters, 'persona', $data['cargoMap'])));
    ?>
    <?php
    $visibleCount = count($cargos) + count($people);
    $visibleFamilies = [];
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
    ?>
    <div class="directory-counts" role="status">
        <span><strong class="tabular-nums"><?= $visibleCount ?></strong> resultados visibles</span>
        <span><strong class="tabular-nums"><?= count($visibleFamilies) ?></strong> familias</span>
        <span><?= count($cargos) ?> cargos · <?= count($people) ?> personas</span>
    </div>
    <?php if ($cargos === [] && $people === []): ?>
        <div class="empty-state">
            <span class="material-symbols-outlined" aria-hidden="true">search_off</span>
            <h2>No hay coincidencias</h2>
            <p>No hay resultados con los filtros aplicados. La ausencia de resultados no implica inexistencia.</p>
            <a class="button-secondary" href="directorio.php?entorno=<?= preverix_html($environment) ?>&amp;expediente=<?= preverix_html($case['id']) ?>">Restablecer filtros</a>
        </div>
    <?php endif; ?>
    <?php if ($visibleCount > 0): ?>
    <section aria-labelledby="directory-cargos">
        <h2 id="directory-cargos">Cargos por familia y nivel</h2>
        <?php if ($cargos === []): ?><p>No hay cargos que coincidan con los filtros aplicados.</p><?php endif; ?>
        <?php foreach (PREVERIX_DIRECTORY_FAMILIES as $family => $familyLabel): ?>
            <?php foreach (PREVERIX_DIRECTORY_LEVELS as $level => $levelLabel): ?>
                <?php $group = array_filter($cargos, static fn (array $cargo): bool => $cargo['familia'] === $family && $cargo['nivel'] === $level); ?>
                <?php if ($group === []) { continue; } ?>
                <h3 class="directory-group"><?= preverix_html($familyLabel) ?> / <?= preverix_html($levelLabel) ?> <span class="group-count"><?= count($group) ?> registros</span></h3>
                <?php foreach ($group as $record) { preverix_directory_record($record, 'cargo', $data, $environment, $case, $filters); } ?>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </section>
    <section aria-labelledby="directory-personas">
        <h2 id="directory-personas">Personas</h2>
        <?php if ($people === []): ?><p>No hay personas que coincidan con los filtros aplicados.</p><?php endif; ?>
        <?php foreach ($people as $record) { preverix_directory_record($record, 'persona', $data, $environment, $case, $filters); } ?>
    </section>
    <?php endif; ?>
<?php endif; ?>
<?php
preverix_page_end();

function preverix_directory_p3(string $url, string $label): void
{
    ?><a href="<?= preverix_html($url) ?>"><?= preverix_html($label) ?></a><?php
}

function preverix_directory_record(array $record, string $type, array $data, string $environment, array $case, array $filters): void
{
    $context = preverix_directory_detail_context($environment, $case, $type, (string) $record['id'], $filters);
    ?>
    <article class="panel directory-record" id="<?= $type ?>-<?= preverix_html($record['id']) ?>">
        <h3><?= preverix_html($type === 'cargo' ? $record['titulo_original'] : $record['nombre']) ?></h3>
        <?php preverix_demo_label($record['codigo_demo']); ?>
        <?php if ($type === 'cargo'): ?>
            <dl class="facts">
                <div><dt>Título original</dt><dd><?= preverix_html($record['titulo_original']) ?></dd></div>
                <div><dt>Idioma</dt><dd><?= preverix_html($record['idioma']) ?></dd></div>
                <div><dt>Traducción</dt><dd><?= preverix_html($record['traduccion'] ?? 'Traducción no registrada') ?></dd></div>
                <div><dt>Familia / nivel</dt><dd><?= preverix_html(PREVERIX_DIRECTORY_FAMILIES[$record['familia']] . ' / ' . PREVERIX_DIRECTORY_LEVELS[$record['nivel']]) ?></dd></div>
            </dl>
            <?php if ($record['links'] === []): ?><p class="message">Titular no registrado</p><?php endif; ?>
        <?php else: ?>
            <p>Identificador: <?= preverix_html($record['identificador']) ?></p>
            <?php if (!array_filter($record['links'], static fn (array $link): bool => $link['cargo_id'] !== null)): ?><p class="message">Cargo no registrado</p><?php endif; ?>
        <?php endif; ?>
        <?php foreach ($record['links'] as $link): ?>
            <div class="directory-link">
                <p><strong>Vínculo registrado</strong> · <?= preverix_html($link['organizacion']) ?>
                    <?php preverix_demo_label($link['codigo_demo']); ?></p>
                <p><?= preverix_html($type === 'cargo' ? $data['personMap'][$link['persona_id']]['nombre'] : ($data['cargoMap'][$link['cargo_id']]['titulo_original'] ?? 'Cargo no registrado')) ?></p>
                <?php if ($type === 'cargo') { preverix_demo_label($data['personMap'][$link['persona_id']]['codigo_demo']); }
                elseif ($link['cargo_id'] !== null) { preverix_demo_label($data['cargoMap'][$link['cargo_id']]['codigo_demo']); } ?>
                <p>Inicio: <?= preverix_html($link['fecha_inicio'] ?? 'No registrado') ?> · Fin: <?= preverix_html($link['fecha_fin'] ?? 'No registrado') ?></p>
                <?php if ($link['evidence'] === []): ?><p>Vínculo sin evaluación E/V registrada; no acredita actualidad.</p><?php endif; ?>
                <?php foreach ($link['evidence'] as $item) { preverix_directory_evidence($item, $environment, $case, $type, (string) $record['id'], $filters); } ?>
            </div>
        <?php endforeach; ?>
        <h3>Evidencia del <?= $type === 'cargo' ? 'cargo' : 'registro de persona' ?></h3>
        <?php if ($record['evidence'] === []): ?><p>Sin evaluación E/V registrada.</p><?php endif; ?>
        <?php foreach ($record['evidence'] as $item) { preverix_directory_evidence($item, $environment, $case, $type, (string) $record['id'], $filters); } ?>
        <?php preverix_directory_p3($context, 'Abrir ficha con evidencia'); ?>
    </article>
    <?php
}

function preverix_directory_evidence(array $item, string $environment, array $case, string $type, string $id, array $filters): void
{
    $style = $item['estado_e'] === 'E5' ? 'suggested' : ($item['estado_e'] === 'E1' ? 'confirmed' : ($item['estado_e'] === 'E6' ? 'pending' : ''));
    ?>
    <section class="directory-evidence <?= $style ?>">
        <h4><?= preverix_html($item['atributo']) ?> · v<?= preverix_html($item['numero_version']) ?> activa</h4>
        <div class="badges">
            <span class="badge evidence-label <?= $style ?><?= $item['estado_e'] === null ? '' : ' evidence-e' . substr($item['estado_e'], 1) ?>">Evidencia: <?= preverix_html($item['estado_e'] === null ? 'Sin evaluación' : $item['estado_e'] . ' · ' . PREVERIX_DIRECTORY_E[$item['estado_e']]) ?></span>
            <span class="badge">Vigencia: <?= preverix_html($item['vigencia_v'] === null ? 'Sin evaluación' : $item['vigencia_v'] . ' · ' . PREVERIX_DIRECTORY_V[$item['vigencia_v']]) ?></span>
        </div>
        <p class="evidence-value"><?= preverix_html($item['valor']) ?></p>
        <?php foreach (['codigo_demo', 'version_demo', 'evaluacion_demo'] as $code) { preverix_demo_label($item[$code]); } ?>
        <?php if ($item['evaluacion_id'] !== null): ?>
            <p>Evaluación: <?= preverix_html($item['fecha_evaluacion']) ?> · <?= preverix_html($item['causa']) ?></p>
        <?php endif; ?>
        <?php if (in_array($item['vigencia_v'], ['V2', 'V3'], true)): ?>
            <p class="vigency-warning">No acredita actualidad ni R00 actual.</p>
        <?php endif; ?>
        <details>
            <summary>Respaldos y fragmento</summary>
            <blockquote><?= preverix_html($item['fragmento']) ?></blockquote>
            <?php foreach ($item['sources'] as $source): ?>
                <div class="directory-source">
                    <p><strong><?= preverix_html(ucfirst($source['rol'])) ?></strong> · <?= preverix_html($source['tipo']) ?></p>
                    <p><?php if (filter_var($source['url_o_documento'], FILTER_VALIDATE_URL) !== false && in_array(strtolower((string) parse_url($source['url_o_documento'], PHP_URL_SCHEME)), ['http', 'https'], true)): ?>
                        <a href="<?= preverix_html($source['url_o_documento']) ?>" target="_blank" rel="noopener noreferrer"><?= preverix_html($source['url_o_documento']) ?></a>
                    <?php else: ?><?= preverix_html($source['url_o_documento']) ?><?php endif; ?></p>
                    <p><?= preverix_html($source['seccion']) ?></p>
                    <p>Fecha del dato: <?= preverix_html($source['fecha_dato'] ?? 'Desconocida') ?> · Consulta: <?= preverix_html($source['fecha_consulta']) ?></p>
                    <?php preverix_demo_label($source['codigo_demo']); preverix_demo_label($source['respaldo_demo']); ?>
                </div>
            <?php endforeach; ?>
        </details>
        <?php preverix_directory_p3(preverix_directory_detail_context($environment, $case, $type, $id, $filters, [
            'afirmacion' => $item['id'], 'version' => $item['version_id'], 'evaluacion' => $item['evaluacion_id'],
        ]), 'Ver afirmación en P3'); ?>
    </section>
    <?php
}

<?php

declare(strict_types=1);

@ini_set('display_errors', '0');

require_once __DIR__ . '/expediente.php';

$environment = null;
$operator = null;
$errors = [];
$identity = null;
$active = null;
$form = null;
$databaseReady = false;
$operatorConfigured = false;
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

try {
    $environment = preverix_environment($_GET['entorno'] ?? 'demo');
} catch (InvalidArgumentException $exception) {
    http_response_code(400);
    $errors[] = $exception->getMessage();
}

if ($environment !== null && !preverix_start_session()) {
    http_response_code(403);
    $errors[] = 'Abra PREVERIX por HTTPS o desde el servidor local para iniciar una sesión de operador.';
} elseif ($environment !== null) {
    try {
        $config = preverix_operator_config();
    } catch (Throwable $exception) {
        $config = [];
    }
    $operatorConfigured = $config !== [];
    $operator = $_SESSION['operador'] ?? null;
    if (!$operatorConfigured || $operator !== $config['user']) {
        $operator = null;
        unset($_SESSION['operador']);
    }

    if (!$operatorConfigured) {
        http_response_code(503);
        $errors[] = 'Configure el usuario y el hash de contraseña del operador en .env para acceder.';
    } elseif ($operator === null) {
        if (!$isPost) {
            preverix_redirect($environment);
        }
        http_response_code(403);
        $errors[] = 'Inicie sesión como operador para guardar cambios.';
    } else {
        if ($isPost) {
            $action = preverix_input($_POST, 'accion');
            if ($action !== 'guardar'
                || !hash_equals(preverix_csrf($environment . ':guardar'), preverix_input($_POST, 'csrf'))) {
                http_response_code(403);
                $errors[] = 'La solicitud no es válida o la sesión expiró. Abra de nuevo la ficha.';
            } else {
                [$form, $errors] = preverix_case_form($_POST);
                if ($errors !== []) {
                    http_response_code(422);
                }
            }
        }

        try {
            $pdo = preverix_db_connect($environment);
            if ($form !== null && $errors === []) {
                try {
                    [$number, $replayed] = preverix_case_save($pdo, $environment, $form);
                    $_SESSION['aviso'][$environment] = $replayed
                        ? "La versión $number ya estaba registrada."
                        : "Versión $number guardada.";
                    preverix_redirect($environment);
                } catch (PreverixCaseConflict $exception) {
                    http_response_code(409);
                    $errors[] = $exception->getMessage();
                }
            }

            $identity = preverix_case_identity($pdo, $environment);
            if ($identity !== null) {
                foreach (preverix_case_versions($pdo, $environment, (string) $identity['id']) as $version) {
                    if ((bool) $version['activa']) {
                        $active = $version;
                        break;
                    }
                }
            }
            $databaseReady = true;
        } catch (RuntimeException $exception) {
            http_response_code(503);
            $errors[] = 'MySQL no está disponible para completar la operación. Verifique el servidor y la configuración del entorno.';
        } catch (Throwable $exception) {
            http_response_code(503);
            error_log('PREVERIX: ' . get_class($exception));
            $errors[] = 'No fue posible completar la operación. Verifique el servidor y la configuración del entorno.';
        }

        if ($form === null && $databaseReady) {
            $form = $active ?? [
                'cliente' => $identity['cliente'] ?? '',
                'idiomas' => 'Español',
                'decision_1_profundidad' => 'estándar',
                'decision_2_desde_cero' => '1',
                'decision_3_reporte_html' => '1',
            ];
            $form['autor'] = $operator;
            $form['motivo'] = '';
            $form['expediente_id'] = $identity['id'] ?? '';
            $form['version_esperada'] = $active['id'] ?? '';
            $form['operacion_id'] = preverix_case_new_operation();
        }
    }
}

$caseSummary = $active === null ? null : [
    'cliente' => $active['cliente'],
    'ruta' => $active['ruta'],
    'version' => $active['numero_version'],
    'code' => $identity['codigo_demo'] ?? null,
];
$creating = $form === null || ($form['version_esperada'] ?? '') === '';
$depthOptions = ['estándar', 'exploratoria', 'exhaustiva'];
$selectedDepth = (string) ($form['decision_1_profundidad'] ?? 'estándar');
if ($selectedDepth !== '' && !in_array($selectedDepth, $depthOptions, true)) {
    $depthOptions[] = $selectedDepth;
}

preverix_page_start($environment, $operator, 'corregir', null, $caseSummary);
?>
<?php if ($environment !== null && $operator !== null): ?>
    <div class="page-heading">
        <div>
            <a class="back-link" href="<?= preverix_html(preverix_case_url($environment)) ?>">
                <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
                <span>Volver a Ficha del expediente</span>
            </a>
            <h1><?= $creating ? 'Crear ficha' : 'Corregir ficha' ?></h1>
            <p class="page-subtitle">
                <?php if ($creating): ?>
                    Complete los datos iniciales para crear la versión v1 del expediente.
                <?php else: ?>
                    Al guardar se creará la versión v<?= (int) $active['numero_version'] + 1 ?> para <?= preverix_html($active['cliente']) ?> y se conservará v<?= (int) $active['numero_version'] ?> en el historial.
                <?php endif; ?>
            </p>
        </div>
        <?php if (!empty($identity['codigo_demo'])): ?>
            <div><?php preverix_demo_label($identity['codigo_demo']); ?></div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($errors !== []): ?>
    <div class="message <?= http_response_code() === 429 ? 'warning' : 'error' ?> <?= array_filter($errors, static fn (string $error): bool => str_contains($error, 'MySQL') || str_contains($error, 'base de datos')) !== [] ? 'database' : '' ?>" role="alert">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= preverix_html($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($operator !== null && $form !== null): ?>
    <section class="panel" id="formulario" aria-labelledby="titulo-formulario">
        <h2 id="titulo-formulario"><?= $creating ? 'Datos iniciales del expediente' : 'Nueva versión de la ficha' ?></h2>
        <?php if (http_response_code() === 409 || isset($errors['referencias'])): ?>
            <p><a href="<?= preverix_html(preverix_case_url($environment)) ?>">Abrir la ficha actual</a></p>
        <?php endif; ?>
        <form method="post" action="<?= preverix_html(preverix_case_edit_url($environment)) ?>">
            <input type="hidden" name="accion" value="guardar">
            <input type="hidden" name="csrf" value="<?= preverix_html(preverix_csrf($environment . ':guardar')) ?>">
            <?php foreach (['expediente_id', 'version_esperada', 'operacion_id'] as $reference): ?>
                <input type="hidden" name="<?= $reference ?>" value="<?= preverix_html($form[$reference] ?? '') ?>">
            <?php endforeach; ?>
            <fieldset>
                <legend>1. Identificación y alcance</legend>
                <div class="form-grid">
                    <?php foreach (['cliente', 'pais', 'oferta', 'objetivo'] as $field): ?>
                        <?php preverix_case_input($field, $form, $errors); ?>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <fieldset>
                <legend>2. Parámetros y decisiones</legend>
                <div class="form-grid">
                    <?php preverix_case_input('idiomas', $form, $errors); ?>
                    <label>1. Profundidad
                        <select name="decision_1_profundidad" required <?= isset($errors['decision_1_profundidad']) ? 'aria-invalid="true"' : '' ?>>
                            <?php foreach ($depthOptions as $option): ?>
                                <option value="<?= preverix_html($option) ?>" <?= $selectedDepth === $option ? 'selected' : '' ?>><?= preverix_html($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <?php foreach (PREVERIX_CASE_BOOLEAN_FIELDS as $field => $label): ?>
                        <label><?= $label ?>
                            <select name="<?= $field ?>" required <?= isset($errors[$field]) ? 'aria-invalid="true"' : '' ?>>
                                <option value="">Seleccione</option>
                                <option value="1" <?= (string) ($form[$field] ?? '') === '1' ? 'selected' : '' ?>>Sí</option>
                                <option value="0" <?= (string) ($form[$field] ?? '') === '0' ? 'selected' : '' ?>>No</option>
                            </select>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <fieldset>
                <legend>3. Registro de auditoría</legend>
                <div class="form-grid">
                    <?php preverix_case_input('autor', $form, $errors); ?>
                    <p class="route">Ruta del expediente <strong><?= preverix_html($active['ruta'] ?? PREVERIX_CASE_ROUTE) ?></strong></p>
                    <?php preverix_case_input('motivo', $form, $errors); ?>
                </div>
            </fieldset>
            <div class="form-actions">
                <a class="button-secondary" href="<?= preverix_html(preverix_case_url($environment)) ?>">Cancelar</a>
                <button type="submit"><?= $creating ? 'Crear expediente' : 'Guardar nueva versión' ?></button>
            </div>
        </form>
    </section>
<?php endif; ?>
<?php
preverix_page_end();

<?php

declare(strict_types=1);

require_once __DIR__ . '/expediente.php';

$environment = null;
$operator = null;
$notice = null;
$errors = [];
$identity = null;
$active = null;
$history = [];
$form = null;
$databaseReady = false;
$operatorConfigured = false;
$action = '';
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
    } catch (RuntimeException $exception) {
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
    } elseif ($isPost) {
        $action = preverix_input($_POST, 'accion');
        if (!in_array($action, ['entrar', 'salir', 'guardar'], true)
            || !hash_equals(preverix_csrf($environment . ':' . $action), preverix_input($_POST, 'csrf'))) {
            http_response_code(403);
            $errors[] = 'La solicitud no es válida o la sesión expiró. Abra de nuevo la ficha.';
        } elseif ($action === 'entrar' && $operator === null) {
            $blockedUntil = $_SESSION['bloqueado_hasta'] ?? 0;
            if ($blockedUntil > time()) {
                http_response_code(429);
                $errors[] = 'Se alcanzó el límite de intentos. Espere un minuto y vuelva a ingresar.';
            } else {
                if ($blockedUntil !== 0) {
                    unset($_SESSION['intentos'], $_SESSION['bloqueado_hasta']);
                }
                $password = preverix_input($_POST, 'contrasena');
                if (strlen($password) <= 1024 && password_verify($password, $config['hash'])
                    && hash_equals($config['user'], preverix_input($_POST, 'usuario'))) {
                    session_regenerate_id(true);
                    $_SESSION = ['operador' => $config['user']];
                    error_log('PREVERIX: inicio de sesión de operador aceptado.');
                    preverix_redirect($environment);
                }
                $_SESSION['intentos'] = ($_SESSION['intentos'] ?? 0) + 1;
                if ($_SESSION['intentos'] >= 5) {
                    $_SESSION['bloqueado_hasta'] = time() + 60;
                }
                error_log('PREVERIX: inicio de sesión de operador rechazado.');
                http_response_code(401);
                $errors[] = 'Credenciales incorrectas. El usuario o la contraseña no coinciden.';
            }
        } elseif ($operator === null) {
            http_response_code(403);
            $errors[] = 'Inicie sesión como operador para guardar cambios.';
        } elseif ($action === 'salir') {
            $_SESSION = [];
            session_regenerate_id(true);
            preverix_redirect($environment);
        }
    }

    if ($operator !== null) {
        if ($isPost && $action === 'guardar' && $errors === []) {
            [$form, $errors] = preverix_case_form($_POST);
            if ($errors !== []) {
                http_response_code(422);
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
                    } else {
                        $history[] = $version;
                    }
                }
            }
            $databaseReady = true;
            $notice = $_SESSION['aviso'][$environment] ?? null;
            unset($_SESSION['aviso'][$environment]);
        } catch (RuntimeException $exception) {
            http_response_code(503);
            $errors[] = 'MySQL no está disponible para completar la operación. Verifique el servidor y la configuración del entorno.';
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

function preverix_case_details(array $version): void
{
    $fields = [
        'cliente' => 'Cliente', 'pais' => 'País', 'oferta' => 'Oferta', 'ruta' => 'Ruta',
        'objetivo' => 'Objetivo', 'idiomas' => 'Idiomas',
    ];
    ?>
    <dl class="facts">
        <?php foreach ($fields as $field => $label): ?>
            <div class="<?= in_array($field, ['oferta', 'objetivo'], true) ? 'wide' : '' ?>">
                <dt><?= $label ?></dt><dd><?= preverix_html($version[$field]) ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>
    <h3>Decisiones del expediente</h3>
    <dl class="facts decisions">
        <div><dt>1. Profundidad</dt><dd><?= preverix_html($version['decision_1_profundidad']) ?></dd></div>
        <?php foreach (PREVERIX_CASE_BOOLEAN_FIELDS as $field => $label): ?>
            <div><dt><?= $label ?></dt><dd><?= $version[$field] ? 'Sí' : 'No' ?></dd></div>
        <?php endforeach; ?>
    </dl>
    <dl class="version-meta">
        <div><dt>Autor</dt><dd><?= preverix_html($version['autor']) ?></dd></div>
        <div><dt>Fecha (UTC)</dt><dd><?= preverix_html($version['fecha_creacion']) ?></dd></div>
        <div><dt>Motivo</dt><dd><?= preverix_html($version['motivo']) ?></dd></div>
    </dl>
    <?php
}

$caseSummary = $active === null ? null : [
    'cliente' => $active['cliente'],
    'ruta' => $active['ruta'],
    'version' => $active['numero_version'],
    'code' => $identity['codigo_demo'] ?? null,
];
preverix_page_start($environment, $operator, 'expediente', null, $caseSummary);
?>
<?php if ($operator !== null): ?>
    <h1>Ficha del expediente</h1>
    <p class="page-subtitle">Control de alcance comercial, decisiones de investigación y trazabilidad de versiones.</p>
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
<?php if ($notice !== null): ?>
    <p class="message success" role="status"><?= preverix_html($notice) ?></p>
<?php endif; ?>

<?php if ($environment !== null && $operatorConfigured && $operator === null): ?>
    <section class="panel login">
        <h2>Acceso del operador</h2>
        <p class="login-description">Acceso de operador para gestión y auditoría de evidencias comerciales.</p>
        <form method="post" action="<?= preverix_html(preverix_case_url($environment)) ?>">
            <input type="hidden" name="accion" value="entrar">
            <input type="hidden" name="csrf" value="<?= preverix_html(preverix_csrf($environment . ':entrar')) ?>">
            <label for="usuario">Usuario <input id="usuario" name="usuario" autocomplete="username" maxlength="150" required></label>
            <label for="contrasena">Contraseña
                <span class="password-field">
                    <input id="contrasena" type="password" name="contrasena" autocomplete="current-password" required>
                    <button class="password-toggle" type="button" data-password-toggle aria-controls="contrasena" aria-label="Mostrar u ocultar contraseña" aria-pressed="false">
                        <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                    </button>
                </span>
            </label>
            <button type="submit">Iniciar sesión</button>
        </form>
        <p class="secure-notice"><span class="material-symbols-outlined" aria-hidden="true">lock</span> Conexión segura: acceso restringido a red local o protocolo HTTPS.</p>
    </section>
<?php elseif ($operator !== null): ?>
    <?php if ($databaseReady && $active === null): ?>
        <p class="message">Este entorno todavía no tiene una ficha activa. Complete el formulario para crear la primera versión.</p>
        <p><a class="button-secondary" href="#formulario">Crear expediente</a></p>
    <?php elseif ($databaseReady): ?>
        <section class="panel" aria-labelledby="ficha-activa">
            <h2 id="ficha-activa"><?= preverix_html($active['cliente']) ?></h2>
            <div class="badges">
                <span class="badge active">Versión activa · v<?= preverix_html($active['numero_version']) ?></span>
                <?php preverix_demo_label($identity['codigo_demo']); ?>
                <?php preverix_demo_label($active['codigo_demo']); ?>
            </div>
            <?php preverix_case_details($active); ?>
            <div class="section-links"><a href="#formulario">Corregir ficha</a><a href="#historial">Ver historial</a></div>
        </section>
        <section class="panel" id="historial" aria-labelledby="titulo-historial">
            <details class="case-history">
                <summary id="titulo-historial"><span class="material-symbols-outlined" aria-hidden="true">history</span> Historial completo de versiones <span class="history-count"><?= count($history) + 1 ?> versiones</span></summary>
                <div class="history-version is-active">
                    <span class="badge active">v<?= preverix_html($active['numero_version']) ?> · Versión activa</span>
                    <span class="mono"><?= preverix_html($active['fecha_creacion']) ?> UTC</span>
                    <p>Motivo: <?= preverix_html($active['motivo']) ?> · Autor: <?= preverix_html($active['autor']) ?> · Profundidad: <?= preverix_html($active['decision_1_profundidad']) ?></p>
                </div>
                <?php if ($history === []): ?>
                    <p>Todavía no hay versiones históricas.</p>
                <?php endif; ?>
                <?php foreach ($history as $version): ?>
                    <details class="history-version is-replaced">
                        <summary><span class="badge historical">v<?= preverix_html($version['numero_version']) ?> · Versión histórica sustituida</span></summary>
                        <?php preverix_demo_label($version['codigo_demo']); ?>
                        <?php preverix_case_details($version); ?>
                    </details>
                <?php endforeach; ?>
            </details>
        </section>
    <?php endif; ?>

    <?php if ($form !== null): ?>
        <?php $creating = $form['version_esperada'] === ''; ?>
        <section class="panel" id="formulario" aria-labelledby="titulo-formulario">
            <h2 id="titulo-formulario"><?= $creating ? 'Crear ficha' : 'Corregir ficha' ?></h2>
            <?php if (http_response_code() === 409 || isset($errors['referencias'])): ?>
                <p><a href="<?= preverix_html(preverix_case_url($environment)) ?>">Abrir la ficha actual</a></p>
            <?php endif; ?>
            <form method="post" action="<?= preverix_html(preverix_case_url($environment)) ?>">
                <input type="hidden" name="accion" value="guardar">
                <input type="hidden" name="csrf" value="<?= preverix_html(preverix_csrf($environment . ':guardar')) ?>">
                <?php foreach (['expediente_id', 'version_esperada', 'operacion_id'] as $reference): ?>
                    <input type="hidden" name="<?= $reference ?>" value="<?= preverix_html($form[$reference]) ?>">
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
                        <?php foreach (['idiomas', 'decision_1_profundidad'] as $field): ?>
                            <?php preverix_case_input($field, $form, $errors); ?>
                        <?php endforeach; ?>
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
                <p><button type="submit"><?= $creating ? 'Crear expediente' : 'Guardar nueva versión' ?></button></p>
            </form>
        </section>
    <?php endif; ?>
<?php endif; ?>
<?php
preverix_page_end();

function preverix_case_input(string $field, array $form, array $errors): void
{
    [$label, $limit] = PREVERIX_CASE_FIELDS[$field];
    $multiline = in_array($field, ['oferta', 'objetivo', 'motivo'], true);
    $value = preverix_html($form[$field] ?? '');
    $invalid = isset($errors[$field]) ? 'aria-invalid="true"' : '';
    ?>
    <label class="<?= $multiline ? 'wide' : '' ?>"><?= $label ?><?= $field === 'idiomas' ? ' (opcional)' : '' ?>
        <?php if ($multiline): ?>
            <textarea name="<?= $field ?>" rows="3" maxlength="<?= $limit ?>" required <?= $invalid ?>><?= $value ?></textarea>
        <?php else: ?>
            <input name="<?= $field ?>" value="<?= $value ?>" maxlength="<?= $limit ?>"
                <?= $field === 'idiomas' ? '' : 'required' ?> <?= $invalid ?>
                <?= $field === 'cliente' && $form['expediente_id'] !== '' ? 'readonly' : '' ?>>
        <?php endif; ?>
    </label>
    <?php
}

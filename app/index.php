<?php

declare(strict_types=1);

@ini_set('display_errors', '0');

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
preverix_page_start($environment, $operator, 'expediente', null, $caseSummary);
?>
<?php if ($operator !== null): ?>
    <div class="page-heading">
        <div>
            <h1>Ficha del expediente</h1>
            <p class="page-subtitle">Control de alcance comercial, decisiones de investigación y trazabilidad de versiones.</p>
        </div>
        <?php if ($databaseReady && $active !== null): ?>
            <a class="action-link" href="<?= preverix_html(preverix_case_edit_url($environment)) ?>">
                <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                <span>Corregir ficha</span>
            </a>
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
        <section class="empty-state">
            <span class="material-symbols-outlined" aria-hidden="true">description</span>
            <h2>Sin expediente activo</h2>
            <p class="directory-note">Este entorno todavía no tiene una ficha activa. Complete el formulario para crear la primera versión.</p>
            <a class="action-link" href="<?= preverix_html(preverix_case_edit_url($environment)) ?>">
                <span class="material-symbols-outlined" aria-hidden="true">add</span>
                <span>Crear expediente</span>
            </a>
        </section>
    <?php elseif ($databaseReady): ?>
        <?php $versionCount = count($history) + 1; ?>
        <article class="panel dossier-card" aria-labelledby="ficha-activa">
            <header class="dossier-header">
                <div>
                    <h2 id="ficha-activa"><?= preverix_html($active['cliente']) ?></h2>
                    <div class="badges">
                        <span class="badge active">Versión activa · v<?= preverix_html($active['numero_version']) ?></span>
                        <?php preverix_demo_label($identity['codigo_demo']); ?>
                        <?php preverix_demo_label($active['codigo_demo']); ?>
                    </div>
                </div>
                <div class="dossier-route">
                    <span class="dossier-route-label">Ruta actual:</span>
                    <span class="mono"><?= preverix_html($active['ruta']) ?></span>
                </div>
            </header>

            <div class="dossier-rows">
                <div class="dossier-grid-3">
                    <div class="dossier-cell">
                        <span class="dossier-label">Cliente</span>
                        <span class="dossier-value"><?= preverix_html($active['cliente']) ?></span>
                    </div>
                    <div class="dossier-cell">
                        <span class="dossier-label">País</span>
                        <span class="dossier-value"><?= preverix_html($active['pais']) ?></span>
                    </div>
                    <div class="dossier-cell">
                        <span class="dossier-label">Idiomas</span>
                        <span class="dossier-value"><?= preverix_html($active['idiomas']) ?></span>
                    </div>
                </div>

                <div class="dossier-row">
                    <span class="dossier-label">Oferta</span>
                    <span class="dossier-value"><?= preverix_html($active['oferta']) ?></span>
                </div>

                <div class="dossier-row">
                    <span class="dossier-label">Objetivo</span>
                    <span class="dossier-value"><?= preverix_html($active['objetivo']) ?></span>
                </div>

                <div class="dossier-grid-3 dossier-highlight">
                    <div class="dossier-cell">
                        <span class="dossier-label">1. Profundidad de investigación</span>
                        <span class="dossier-value is-primary"><?= preverix_html($active['decision_1_profundidad']) ?></span>
                    </div>
                    <div class="dossier-cell">
                        <span class="dossier-label">2. Iniciar desde cero</span>
                        <span class="dossier-value"><?= $active['decision_2_desde_cero'] ? 'Sí' : 'No' ?></span>
                    </div>
                    <div class="dossier-cell">
                        <span class="dossier-label">3. Elaborar reporte HTML</span>
                        <span class="dossier-value"><?= $active['decision_3_reporte_html'] ? 'Sí' : 'No' ?></span>
                    </div>
                </div>

                <div class="dossier-grid-3">
                    <div class="dossier-cell">
                        <span class="dossier-label">Autor</span>
                        <span class="dossier-value is-sm"><?= preverix_html($active['autor']) ?></span>
                    </div>
                    <div class="dossier-cell">
                        <span class="dossier-label">Fecha (UTC)</span>
                        <span class="dossier-value is-sm mono tabular-nums"><?= preverix_html($active['fecha_creacion']) ?></span>
                    </div>
                    <div class="dossier-cell">
                        <span class="dossier-label">Motivo</span>
                        <span class="dossier-value is-sm"><?= preverix_html($active['motivo']) ?></span>
                    </div>
                </div>

                <div class="dossier-history" id="historial">
                    <details class="case-history">
                        <summary id="titulo-historial">
                            <span class="material-symbols-outlined" aria-hidden="true">history</span>
                            <span>Historial completo de versiones</span>
                            <span class="history-count"><?= $versionCount ?> <?= $versionCount === 1 ? 'versión registrada' : 'versiones registradas' ?></span>
                        </summary>
                        <div class="history-list">
                            <div class="history-version is-active">
                                <span class="badge active">v<?= preverix_html($active['numero_version']) ?> · Versión activa</span>
                                <span class="mono"><?= preverix_html($active['fecha_creacion']) ?> UTC</span>
                                <p>Motivo: <?= preverix_html($active['motivo']) ?> · Autor: <?= preverix_html($active['autor']) ?> · Profundidad: <?= preverix_html($active['decision_1_profundidad']) ?></p>
                            </div>
                            <?php if ($history === []): ?>
                                <p class="directory-note">Todavía no hay versiones históricas.</p>
                            <?php endif; ?>
                            <?php foreach ($history as $version): ?>
                                <details class="history-version is-replaced">
                                    <summary>
                                        <span class="badge historical">v<?= preverix_html($version['numero_version']) ?> · Versión histórica sustituida</span>
                                        <span class="mono"><?= preverix_html($version['fecha_creacion']) ?> UTC</span>
                                    </summary>
                                    <?php preverix_demo_label($version['codigo_demo']); ?>
                                    <?php preverix_case_details($version); ?>
                                </details>
                            <?php endforeach; ?>
                        </div>
                    </details>
                </div>
            </div>
        </article>
    <?php endif; ?>
<?php endif; ?>
<?php
preverix_page_end();

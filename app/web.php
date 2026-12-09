<?php

declare(strict_types=1);

require_once __DIR__ . '/database.php';

function preverix_html(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function preverix_environment(mixed $value): string
{
    if (!in_array($value, ['demo', 'real'], true)) {
        throw new InvalidArgumentException('Entorno inválido. Seleccione DEMO o Real.');
    }
    return $value;
}

function preverix_input(array $input, string $name): string
{
    return is_string($input[$name] ?? null) ? $input[$name] : '';
}

function preverix_start_session(): bool
{
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    header("Content-Security-Policy: default-src 'none'; style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; script-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');

    $https = in_array(strtolower((string) ($_SERVER['HTTPS'] ?? '')), ['on', '1'], true)
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    $loopback = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
        && preg_match('/\A(?:localhost|127\.0\.0\.1|\[::1\])(?::[0-9]+)?\z/i', (string) ($_SERVER['HTTP_HOST'] ?? '')) === 1;
    if (!$https && !$loopback) {
        return false;
    }

    session_name('preverix_operador');
    return session_start([
        'use_strict_mode' => 1,
        'use_only_cookies' => 1,
        'cookie_httponly' => 1,
        'cookie_secure' => $https,
        'cookie_samesite' => 'Strict',
    ]);
}

function preverix_csrf(string $scope): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return hash_hmac('sha256', $scope, $_SESSION['csrf']);
}

function preverix_case_url(string $environment): string
{
    return 'index.php?entorno=' . rawurlencode($environment);
}

function preverix_case_edit_url(string $environment): string
{
    return 'corregir.php?entorno=' . rawurlencode($environment);
}

function preverix_redirect(string $environment): never
{
    header('Location: ' . preverix_case_url($environment), true, 303);
    exit;
}

function preverix_operator_config(): array
{
    $path = dirname(__DIR__) . '/.env';
    if (!is_readable($path)) {
        return [];
    }

    $settings = preverix_read_env_file($path);
    $user = $settings['PREVERIX_OPERATOR_USER'] ?? '';
    $hash = $settings['PREVERIX_OPERATOR_PASSWORD_HASH'] ?? '';
    if ($user === '' || strlen($user) > 150 || password_get_info($hash)['algo'] === null) {
        return [];
    }
    return ['user' => $user, 'hash' => $hash];
}

function preverix_page_start(
    ?string $environment,
    ?string $operator,
    string $page = 'expediente',
    ?string $directoryUrl = null,
    ?array $caseSummary = null,
    ?string $detailUrl = null,
    ?string $claimUrl = null
): void
{
    $title = $operator === null && $page === 'expediente' ? 'Inicio de sesión'
        : ([
            'expediente' => 'Ficha del expediente',
            'corregir' => 'Corregir ficha',
            'directorio' => 'Directorio',
            'detalle' => 'Detalle con evidencia',
            'afirmacion' => 'Registrar o corregir afirmación',
            'extraer' => 'Extraer afirmaciones',
            'mapa' => 'Mapa y Auditor de vacíos',
            'agente' => 'Agente Estratega R01',
            'reporte' => 'Reporte R01',
        ][$page] ?? 'PREVERIX');
    $authenticated = $environment !== null && $operator !== null;
    $GLOBALS['preverix_authenticated_shell'] = $authenticated;
    $caseUrl = preverix_case_url($environment ?? 'demo');
    $directoryHref = $directoryUrl ?? ('directorio.php?entorno=' . rawurlencode($environment ?? 'demo'));
    $historyHref = $caseSummary === null ? null : $caseUrl . '#historial';
    $summaryClient = $caseSummary['cliente'] ?? 'Sin expediente activo';
    $summaryRoute = trim((string) ($caseSummary['ruta'] ?? ''));
    $summaryVersion = trim((string) ($caseSummary['version'] ?? ''));
    ?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= preverix_html($title) ?> | PREVERIX</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=JetBrains+Mono:wght@500&amp;display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <script src="app.js" defer></script>
</head>
<body>
<?php if ($authenticated): ?>
<input class="nav-toggle" type="checkbox" id="mobile-nav-toggle" aria-label="Abrir navegación">
<header class="topbar app-header">
    <div class="topbar-inner">
        <div class="header-left">
            <label class="menu-toggle" for="mobile-nav-toggle" aria-label="Abrir menú de navegación">
                <span class="material-symbols-outlined" aria-hidden="true">menu</span>
            </label>
            <a class="brand" href="<?= preverix_html($caseUrl) ?>"><span class="material-symbols-outlined" aria-hidden="true">verified_user</span> PREVERIX</a>
            <nav class="environment-switch" aria-label="Entorno activo">
                <?php foreach (['demo' => 'DEMO', 'real' => 'REAL'] as $key => $label): ?>
                    <?php
                    $environmentHref = match ($page) {
                        'expediente' => preverix_case_url($key),
                        'corregir' => preverix_case_edit_url($key),
                        'extraer' => 'extraer.php?entorno=' . $key,
                        'mapa' => 'mapa.php?entorno=' . $key,
                        'agente' => 'agente.php?entorno=' . $key,
                        'reporte' => 'reporte.php?entorno=' . $key,
                        default => 'directorio.php?entorno=' . $key,
                    };
                    ?>
                    <a href="<?= preverix_html($environmentHref) ?>" data-environment="<?= $key ?>" <?= $environment === $key ? 'aria-current="page"' : '' ?>><?= $label ?></a>
                <?php endforeach; ?>
            </nav>
        </div>
        <div class="header-right">
            <span class="operator-name"><span class="material-symbols-outlined" aria-hidden="true">account_circle</span> <?= preverix_html($operator) ?></span>
            <form method="post" action="<?= preverix_html($caseUrl) ?>">
                <input type="hidden" name="accion" value="salir">
                <input type="hidden" name="csrf" value="<?= preverix_html(preverix_csrf(($environment ?? 'demo') . ':salir')) ?>">
                <button class="logout-button" type="submit">Cerrar sesión</button>
            </form>
        </div>
    </div>
</header>
<?php if ($environment === 'demo'): ?>
    <div class="environment demo-banner" role="note">
        <div><span class="material-symbols-outlined" aria-hidden="true">warning</span> Entorno DEMO — Datos simulados. No corresponden a información real.</div>
        <?php if (!empty($caseSummary['code'])): ?><span class="mono"><?= preverix_html($caseSummary['code']) ?></span><?php endif; ?>
    </div>
<?php endif; ?>
<div class="app-layout">
    <label class="drawer-scrim" for="mobile-nav-toggle" aria-label="Cerrar menú"></label>
    <aside class="app-sidebar" id="app-sidebar">
        <nav aria-label="Navegación principal">
            <a href="<?= preverix_html($caseUrl) ?>" <?= in_array($page, ['expediente', 'corregir'], true) ? 'aria-current="page"' : '' ?>><span class="material-symbols-outlined" aria-hidden="true">description</span> Expediente</a>
            <a href="<?= preverix_html($directoryHref) ?>" <?= $page === 'directorio' ? 'aria-current="page"' : '' ?>><span class="material-symbols-outlined" aria-hidden="true">groups</span> Directorio</a>
            <a href="mapa.php?entorno=<?= preverix_html($environment) ?>" <?= $page === 'mapa' ? 'aria-current="page"' : '' ?>><span class="material-symbols-outlined" aria-hidden="true">grid_view</span> Mapa y Auditor</a>
            <a href="agente.php?entorno=<?= preverix_html($environment) ?>" <?= $page === 'agente' ? 'aria-current="page"' : '' ?>><span class="material-symbols-outlined" aria-hidden="true">psychology</span> Estratega R01</a>
            <a href="reporte.php?entorno=<?= preverix_html($environment) ?>" <?= $page === 'reporte' ? 'aria-current="page"' : '' ?>><span class="material-symbols-outlined" aria-hidden="true">print</span> Reporte R01</a>
            <a href="extraer.php?entorno=<?= preverix_html($environment) ?>" <?= $page === 'extraer' ? 'aria-current="page"' : '' ?>><span class="material-symbols-outlined" aria-hidden="true">auto_awesome</span> Extraer afirmaciones</a>
            <?php if ($detailUrl !== null): ?>
                <a href="<?= preverix_html($detailUrl) ?>" <?= $page === 'detalle' ? 'aria-current="page"' : '' ?>><span class="material-symbols-outlined" aria-hidden="true">fact_check</span> Detalle con evidencia</a>
            <?php else: ?>
                <span class="nav-disabled" aria-disabled="true"><span class="material-symbols-outlined" aria-hidden="true">fact_check</span> Detalle con evidencia</span>
            <?php endif; ?>
            <?php if ($claimUrl !== null): ?>
                <a href="<?= preverix_html($claimUrl) ?>" <?= $page === 'afirmacion' ? 'aria-current="page"' : '' ?>><span class="material-symbols-outlined" aria-hidden="true">edit_note</span> Registrar afirmación</a>
            <?php else: ?>
                <span class="nav-disabled" aria-disabled="true"><span class="material-symbols-outlined" aria-hidden="true">edit_note</span> Registrar afirmación</span>
            <?php endif; ?>
            <?php if ($historyHref !== null): ?>
                <a href="<?= preverix_html($historyHref) ?>"><span class="material-symbols-outlined" aria-hidden="true">history</span> Historial</a>
            <?php else: ?>
                <span class="nav-disabled" aria-disabled="true"><span class="material-symbols-outlined" aria-hidden="true">history</span> Historial</span>
            <?php endif; ?>
        </nav>
        <div class="active-case">
            <span class="eyebrow">Expediente activo</span>
            <strong><?= preverix_html($summaryClient) ?></strong>
            <?php if ($summaryRoute !== '' || $summaryVersion !== ''): ?>
                <span class="mono"><?= preverix_html($summaryRoute) ?><?= $summaryVersion !== '' ? ' · v' . preverix_html($summaryVersion) : '' ?></span>
            <?php endif; ?>
        </div>
    </aside>
    <main class="workspace"><div class="page-content">
<?php else: ?>
<header class="topbar login-topbar">
    <div class="topbar-inner">
        <a class="brand" href="<?= preverix_html($caseUrl) ?>"><span class="material-symbols-outlined" aria-hidden="true">verified_user</span> PREVERIX</a>
        <?php if ($environment !== null): ?><span class="login-environment"><?= $environment === 'demo' ? 'Entorno DEMO' : 'Entorno REAL' ?></span><?php endif; ?>
    </div>
</header>
<main class="auth-main"><div class="auth-content">
<?php endif; ?>
    <?php
}

function preverix_page_end(): void
{
    if (!empty($GLOBALS['preverix_authenticated_shell'])) {
        echo "</div></main></div>\n";
    } else {
        echo "</div></main><footer class=\"site-footer\">PREVERIX · Sistema de Auditoría Comercial · Acceso de operador seguro</footer>\n";
    }
    echo "</body>\n</html>\n";
}

function preverix_demo_label(?string $code): void
{
    if ($code !== null && str_starts_with($code, 'DEMO-')) {
        ?>
        <span class="badge simulated">Simulado · <?= preverix_html($code) ?></span>
        <?php
    }
}

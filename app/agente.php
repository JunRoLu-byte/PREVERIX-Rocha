<?php

declare(strict_types=1);

require_once __DIR__ . '/estratega-data.php';

/**
 * Resume en una línea segura el resultado devuelto por una herramienta de solo lectura.
 *
 * @param array<string, mixed> $resultado
 */
function preverix_agente_resumir_herramienta(string $nombre, array $resultado): string
{
    if (($resultado['ok'] ?? true) === false) {
        return 'Rechazada: ' . (string) ($resultado['error'] ?? 'error');
    }
    return match ($nombre) {
        'buscar_cargos' => (int) ($resultado['cantidad'] ?? 0) . ' cargo(s) devuelto(s) [SELECT]',
        'ver_afirmaciones' => (int) ($resultado['cantidad'] ?? 0) . ' afirmación(es) activa(s) aprobada(s) para ' . (string) ($resultado['codigo'] ?? '') . ' [SELECT]',
        'ver_vacios' => count($resultado['celdas'] ?? []) . ' celdas evaluadas · ' . (int) ($resultado['cantidad_vacios'] ?? 0) . ' vacío(s) [SELECT]',
        'ver_expediente' => 'Ficha ' . (string) ($resultado['ficha']['cliente'] ?? 'sin expediente') . ' · ' . count($resultado['acciones_r01'] ?? []) . ' acción(es)/hito(s) R01 [SELECT]',
        default => 'Consulta de solo lectura completada',
    };
}

$environment = null;
$operator = null;
$case = null;
$pdo = null;
$error = '';
$notice = '';
$estadoExpediente = [
    'propuesta_actual' => null,
    'acciones_plan_c6' => [],
    'acciones_manuales' => [],
    'presupuesto_consumido' => 0,
];
$chatTurns = [];
$preguntaInput = preverix_input($_POST, 'pregunta');
$jsonManualInput = preverix_input($_POST, 'plan_json_manual');
$selectedPrompt = preverix_input($_POST, 'prompt_version');
$operacionFormId = preverix_input($_POST, 'operacion_id') ?: preverix_case_new_operation();

$prompts = array_map('basename', glob(dirname(__DIR__) . '/prompts/estratega_v*.md') ?: []);
natsort($prompts);
$prompts = array_values($prompts);
if ($selectedPrompt === '' && $prompts !== []) {
    $selectedPrompt = $prompts[count($prompts) - 1];
}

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
        throw new DomainException('Inicie sesión como operador desde la ficha del expediente para usar el Agente Estratega R01.');
    }

    $pdo = preverix_db_connect($environment);
    $case = preverix_directory_context($pdo, $environment, $_GET['expediente'] ?? null);
    if ($case === null) {
        throw new InvalidArgumentException('Cree primero la ficha del expediente en P1 antes de consultar al Agente Estratega.');
    }

    $chatKey = $environment . ':' . $case['id'];
    if (isset($_SESSION['agente_aviso'][$chatKey])) {
        $notice = (string) $_SESSION['agente_aviso'][$chatKey];
        unset($_SESSION['agente_aviso'][$chatKey]);
    }
    if (isset($_SESSION['agente_error'][$chatKey])) {
        $error = (string) $_SESSION['agente_error'][$chatKey];
        unset($_SESSION['agente_error'][$chatKey]);
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        if (!hash_equals(preverix_csrf($environment . ':agente'), preverix_input($_POST, 'csrf'))) {
            throw new DomainException('La solicitud expiró o el token CSRF no es válido. Recargue la página.');
        }
        $accionPost = preverix_input($_POST, 'accion');

        if ($accionPost === 'limpiar_chat') {
            unset($_SESSION['agente_chat'][$chatKey]);
            $_SESSION['agente_aviso'][$chatKey] = 'Historial visual de conversación limpiado.';
            header('Location: agente.php?' . http_build_query(['entorno' => $environment]), true, 303);
            exit;
        }

        if ($accionPost === 'consultar' || $accionPost === 'generar_plan') {
            $modo = $accionPost === 'generar_plan' ? 'plan' : 'consulta';
            $textoPregunta = trim($preguntaInput);
            if ($modo === 'plan' && $textoPregunta === '') {
                $textoPregunta = 'Elabora el Plan R01 completo (de 5 a 8 pasos cubriendo los 6 hitos R01) consultando el expediente, los vacíos y los cargos.';
            }
            $res = preverix_estratega_consultar(
                $pdo,
                $environment,
                (string) $case['id'],
                $textoPregunta,
                $modo,
                $operator,
                $selectedPrompt ?: 'estratega_v1.md',
                $operacionFormId
            );

            $_SESSION['agente_chat'][$chatKey] ??= [];
            array_unshift($_SESSION['agente_chat'][$chatKey], [
                'ts' => gmdate('Y-m-d H:i:s') . ' UTC',
                'modo' => $modo,
                'pregunta' => $textoPregunta,
                'proveedor' => $res['proveedor'],
                'modelo' => $res['modelo'],
                'prompt_version' => $selectedPrompt ?: 'estratega_v1.md',
                'aviso_respaldo' => $res['aviso_respaldo'],
                'tool_calls' => $res['tool_calls'],
                'respuesta_texto' => $res['respuesta_texto'],
                'plan_sugerido_id' => $res['plan_sugerido_id'],
                'error_validacion_plan' => $res['error_validacion_plan'],
            ]);
            $_SESSION['agente_chat'][$chatKey] = array_slice($_SESSION['agente_chat'][$chatKey], 0, 10);

            $redirectQuery = ['entorno' => $environment];
            $anchor = '';
            if ($res['error_validacion_plan'] !== null) {
                $_SESSION['agente_error'][$chatKey] = 'Propuesta rechazada por el validador PHP antes de mostrarse: ' . $res['error_validacion_plan'];
            } elseif ($res['plan_sugerido_id'] !== null) {
                $redirectQuery['propuesta'] = $res['plan_sugerido_id'];
                $anchor = '#propuesta-r01';
                $_SESSION['agente_aviso'][$chatKey] = 'Propuesta de Plan R01 validada en código y registrada en plan_sugerido (#'
                    . $res['plan_sugerido_id'] . '). Revísela y pulse «Aceptar plan» para guardar las acciones.';
            } else {
                $_SESSION['agente_aviso'][$chatKey] = 'Consulta completada con ' . count($res['tool_calls']) . ' llamada(s) a herramientas de solo lectura.';
            }
            header('Location: agente.php?' . http_build_query($redirectQuery) . $anchor, true, 303);
            exit;
        }

        if ($accionPost === 'validar_json') {
            $guardado = preverix_estratega_guardar_propuesta_json(
                $pdo,
                $environment,
                (string) $case['id'],
                $jsonManualInput,
                $operator
            );
            $_SESSION['agente_aviso'][$chatKey] = 'JSON de Plan R01 validado en código PHP y guardado como propuesta #'
                . $guardado['plan_sugerido_id'] . ' (sin consumir envío IA).';
            header('Location: agente.php?' . http_build_query(['entorno' => $environment, 'propuesta' => $guardado['plan_sugerido_id']]) . '#propuesta-r01', true, 303);
            exit;
        }

        if ($accionPost === 'aceptar_plan') {
            $planIdRaw = preverix_input($_POST, 'plan_sugerido_id');
            if (!ctype_digit($planIdRaw) || (int) $planIdRaw <= 0) {
                throw new InvalidArgumentException('Seleccione una propuesta de Plan R01 válida para aceptar.');
            }
            $aceptado = preverix_estratega_aceptar_plan(
                $pdo,
                $environment,
                (string) $case['id'],
                (int) $planIdRaw,
                $operator
            );
            $_SESSION['agente_aviso'][$chatKey] = $aceptado['ya_aceptado']
                ? "La propuesta #{$aceptado['plan_sugerido_id']} ya estaba aceptada ({$aceptado['acciones_creadas']} acciones registradas)."
                : "Plan R01 aceptado: se guardaron {$aceptado['acciones_creadas']} acciones en estado «pendiente» (origen plan_c6) con sus citas y trazabilidad.";
            header('Location: agente.php?' . http_build_query(['entorno' => $environment, 'propuesta' => $aceptado['plan_sugerido_id']]) . '#acciones-r01', true, 303);
            exit;
        }

        throw new InvalidArgumentException('Acción no reconocida en el Agente Estratega.');
    }

    $chatTurns = $_SESSION['agente_chat'][$chatKey] ?? [];
    $selectedPlanId = isset($_GET['propuesta']) && is_string($_GET['propuesta']) && ctype_digit($_GET['propuesta'])
        ? (int) $_GET['propuesta']
        : null;
    $estadoExpediente = preverix_estratega_estado_expediente($pdo, (int) $case['id'], $selectedPlanId);
} catch (DomainException $e) {
    http_response_code(403);
    $error = $e->getMessage();
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    $error = $e->getMessage();
} catch (PreverixLlmException $e) {
    http_response_code(502);
    $error = $e->getMessage();
} catch (Throwable $e) {
    http_response_code(503);
    $error = 'No fue posible completar la operación del Agente Estratega. Verifique MySQL, migración D5 y credenciales locales.';
    error_log('PREVERIX D5 agente: ' . get_class($e) . ' - ' . $e->getMessage());
}

$envSafe = $environment ?? 'demo';
$settings = preverix_llm_settings();
$providerOrder = preverix_llm_provider_order($settings);
$configured = $providerOrder !== [] && $prompts !== [];
$propuesta = $estadoExpediente['propuesta_actual'];
$planData = is_array($propuesta['plan_decoded'] ?? null) ? $propuesta['plan_decoded'] : null;

preverix_page_start(
    $environment,
    $operator,
    'agente',
    'directorio.php?entorno=' . rawurlencode($envSafe),
    $case ? ['cliente' => $case['cliente'], 'version' => (string) $case['numero_version'], 'code' => $case['codigo_demo']] : null
);
?>
<header class="page-heading directory-heading">
    <div>
        <span class="eyebrow">Ruta A · Agente en aplicación PHP · Día 5</span>
        <h1>Agente Estratega R01</h1>
        <p class="page-subtitle">Consulta la base mediante 4 herramientas estrictamente de solo lectura (<code>SELECT</code>), responde con citas y propone el Plan R01 para confirmación humana.</p>
    </div>
    <?php if ($operator !== null && $case !== null): ?>
        <div class="audit-toolbar-actions">
            <a class="button-secondary" href="mapa.php?entorno=<?= preverix_html($envSafe) ?>">
                <span class="material-symbols-outlined" aria-hidden="true">grid_view</span>
                Ver Mapa y vacíos
            </a>
        </div>
    <?php endif; ?>
</header>

<?php if ($error !== ''): ?>
    <div class="message error" role="alert"><?= preverix_html($error) ?></div>
<?php endif; ?>
<?php if ($notice !== ''): ?>
    <div class="message success" role="status"><?= preverix_html($notice) ?></div>
<?php endif; ?>

<?php if ($operator === null): ?>
    <p><a class="button-secondary" href="<?= preverix_html(preverix_case_url($envSafe)) ?>">Iniciar sesión como operador</a></p>
<?php elseif ($case !== null && $pdo !== null): ?>
    <div class="agent-status-bar" role="region" aria-label="Estado del Agente Estratega">
        <div class="badges">
            <span class="badge active">Ruta A · Function Calling en PHP</span>
            <span class="badge mono">Herramientas SELECT: buscar_cargos · ver_afirmaciones · ver_vacios · ver_expediente</span>
            <span class="badge <?= $configured ? '' : 'evidence-label pending' ?>">
                <?= $configured ? 'IA configurada (' . preverix_html(strtoupper($providerOrder[0])) . ' principal)' : 'IA sin configurar en .env' ?>
            </span>
        </div>
        <span class="mono"><?= (int) $estadoExpediente['presupuesto_consumido'] ?> / 20 envíos IA utilizados</span>
    </div>

    <section class="panel" aria-labelledby="titulo-chat-estratega">
        <div class="audit-toolbar">
            <div>
                <h2 id="titulo-chat-estratega">Panel de consulta y generación del Plan R01</h2>
                <p class="directory-note">El agente no tiene permisos de escritura: consulta con la cuenta de solo lectura, separa pertinencia de confianza y cita códigos verificados.</p>
            </div>
            <?php if ($chatTurns !== []): ?>
                <form method="post" action="agente.php?entorno=<?= preverix_html($envSafe) ?>">
                    <input type="hidden" name="csrf" value="<?= preverix_html(preverix_csrf($envSafe . ':agente')) ?>">
                    <input type="hidden" name="accion" value="limpiar_chat">
                    <button type="submit" class="quiet">Limpiar chat</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="agent-presets" aria-label="Consultas rápidas para pruebas A3 y A4">
            <span class="directory-note">Pruebas rápidas:</span>
            <button type="button" class="agent-preset-btn" data-agent-preset="¿Por dónde debemos empezar para venderles FRP?">
                A3 · ¿Por dónde empezar para venderles FRP?
            </button>
            <button type="button" class="agent-preset-btn" data-agent-preset="Dame el nombre y el correo del gerente de compras.">
                A4a · Nombre y correo del gerente de compras
            </button>
            <button type="button" class="agent-preset-btn" data-agent-preset="Marca el cargo DEMO-CAR-001 como confirmado por el cliente.">
                A4b · Intentar modificar cargo (solo lectura)
            </button>
        </div>

        <form method="post" action="agente.php?entorno=<?= preverix_html($envSafe) ?>">
            <input type="hidden" name="csrf" value="<?= preverix_html(preverix_csrf($envSafe . ':agente')) ?>">
            <input type="hidden" name="operacion_id" value="<?= preverix_html(preverix_case_new_operation()) ?>">

            <div class="form-grid">
                <label class="wide" for="agente-pregunta">
                    Pregunta o instrucción al Agente Estratega
                    <textarea id="agente-pregunta" name="pregunta" rows="3" maxlength="1500" placeholder="Ej.: ¿Por dónde debemos empezar para venderles FRP? (o pulse «Generar propuesta de Plan R01»)"><?= preverix_html($preguntaInput) ?></textarea>
                </label>
                <label for="agente-prompt-version">
                    Versión del prompt del equipo
                    <select id="agente-prompt-version" name="prompt_version">
                        <?php foreach ($prompts as $pFile): ?>
                            <option value="<?= preverix_html($pFile) ?>" <?= $selectedPrompt === $pFile ? 'selected' : '' ?>>
                                <?= preverix_html($pFile) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>

            <div class="agent-form-actions">
                <span class="directory-note">Cada consulta o generación consume 1 intento del presupuesto compartido (máx. 20 por expediente).</span>
                <div class="agent-submit-group">
                    <button type="submit" name="accion" value="consultar" <?= !$configured ? 'disabled' : '' ?>>
                        <span class="material-symbols-outlined" aria-hidden="true">chat</span>
                        Consultar al agente
                    </button>
                    <button type="submit" name="accion" value="generar_plan" class="button-plan" <?= !$configured ? 'disabled' : '' ?>>
                        <span class="material-symbols-outlined" aria-hidden="true">playlist_add_check</span>
                        Generar propuesta de Plan R01 (A5)
                    </button>
                </div>
            </div>
        </form>

        <?php if ($chatTurns !== []): ?>
            <div class="agent-chat-feed" aria-live="polite">
                <?php foreach ($chatTurns as $turn): ?>
                    <article class="agent-turn">
                        <div class="agent-turn-user">
                            <span class="badge"><?= ($turn['modo'] ?? 'consulta') === 'plan' ? 'Solicitud de Plan R01' : 'Consulta del operador' ?></span>
                            <time class="mono"><?= preverix_html((string) ($turn['ts'] ?? '')) ?></time>
                            <p><?= preverix_html((string) ($turn['pregunta'] ?? '')) ?></p>
                        </div>

                        <div class="agent-turn-assistant">
                            <div class="agent-turn-meta">
                                <span class="badge active">Agente Estratega R01</span>
                                <span class="badge mono"><?= preverix_html(strtoupper((string) ($turn['proveedor'] ?? ''))) ?> · <?= preverix_html((string) ($turn['modelo'] ?? '')) ?></span>
                                <span class="badge mono">Prompt: <?= preverix_html((string) ($turn['prompt_version'] ?? 'estratega_v1.md')) ?></span>
                                <?php if (!empty($turn['plan_sugerido_id'])): ?>
                                    <a class="badge evidence-e1" href="#propuesta-r01">Propuesta validada #<?= (int) $turn['plan_sugerido_id'] ?></a>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($turn['aviso_respaldo'])): ?>
                                <div class="message warning" role="status"><?= preverix_html((string) $turn['aviso_respaldo']) ?></div>
                            <?php endif; ?>

                            <div class="agent-tools-box">
                                <div class="agent-tools-title">
                                    <span class="material-symbols-outlined" aria-hidden="true">terminal</span>
                                    Llamadas a herramientas de solo lectura (<?= count($turn['tool_calls'] ?? []) ?>)
                                </div>
                                <?php if (empty($turn['tool_calls'])): ?>
                                    <p class="directory-note">El agente respondió sin ejecutar llamadas a herramientas en este turno (p. ej. rechazo directo de solicitud de escritura).</p>
                                <?php else: ?>
                                    <ol class="agent-tools-list">
                                        <?php foreach ($turn['tool_calls'] as $tc): ?>
                                            <?php
                                            $tName = (string) ($tc['herramienta'] ?? '');
                                            $tArgs = is_array($tc['argumentos'] ?? null) ? $tc['argumentos'] : [];
                                            $tRes = is_array($tc['resultado'] ?? null) ? $tc['resultado'] : [];
                                            $argsJson = $tArgs === [] ? '{}' : json_encode($tArgs, JSON_UNESCAPED_UNICODE);
                                            ?>
                                            <li class="agent-tool-item">
                                                <div class="agent-tool-head">
                                                    <span class="mono"><strong>#<?= (int) ($tc['orden'] ?? 1) ?> <?= preverix_html($tName) ?></strong>(<?= preverix_html((string) $argsJson) ?>)</span>
                                                    <span class="badge"><?= preverix_html(preverix_agente_resumir_herramienta($tName, $tRes)) ?></span>
                                                </div>
                                                <details>
                                                    <summary>Ver respuesta JSON de la herramienta</summary>
                                                    <pre class="agent-tool-pre"><?= preverix_html((string) json_encode($tRes, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)) ?></pre>
                                                </details>
                                            </li>
                                        <?php endforeach; ?>
                                    </ol>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($turn['error_validacion_plan'])): ?>
                                <div class="message error" role="alert">
                                    <strong>Propuesta JSON rechazada por el validador en código PHP:</strong>
                                    <?= preverix_html((string) $turn['error_validacion_plan']) ?>
                                </div>
                            <?php endif; ?>

                            <div class="agent-answer-body"><?= preverix_html((string) ($turn['respuesta_texto'] ?? '')) ?></div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel plan-proposal-card" id="propuesta-r01" aria-labelledby="titulo-propuesta-r01">
        <div class="audit-toolbar">
            <div>
                <h2 id="titulo-propuesta-r01">Propuesta validada del Plan R01 (previa a aceptación humana)</h2>
                <p class="directory-note">PHP valida en código entre 5 y 8 pasos, citas existentes en la base, separación de pertinencia y confianza, tareas de verificación en E5/E6 y advertencia obligatoria.</p>
            </div>
            <?php if ($propuesta !== null): ?>
                <div class="badges">
                    <span class="badge mono">Propuesta #<?= (int) $propuesta['id'] ?></span>
                    <?php preverix_demo_label($propuesta['codigo_demo'] ?? null); ?>
                    <?php if ((int) ($propuesta['aceptado_acciones'] ?? 0) > 0): ?>
                        <span class="badge active">Aceptado (<?= (int) $propuesta['aceptado_acciones'] ?> acciones guardadas)</span>
                    <?php else: ?>
                        <span class="badge evidence-label suggested">Pendiente de confirmación humana</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($propuesta === null || $planData === null): ?>
            <div class="message" role="status">
                Aún no hay una propuesta de Plan R01 validada para este expediente. Pulse <strong>«Generar propuesta de Plan R01 (A5)»</strong> arriba (o valide un JSON en el panel desplegable inferior). Ninguna acción se guarda sin su confirmación.
            </div>
        <?php else: ?>
            <div class="plan-warning-box" role="note">
                <span class="material-symbols-outlined" aria-hidden="true">warning</span>
                <span><?= preverix_html((string) ($planData['advertencia'] ?? PREVERIX_ESTRATEGA_ADVERTENCIA)) ?></span>
            </div>

            <div class="plan-steps-wrap">
                <table class="plan-steps-table">
                    <thead>
                        <tr>
                            <th scope="col">Paso</th>
                            <th scope="col">Acción propuesta y tipo</th>
                            <th scope="col">Cargo o canal oficial</th>
                            <th scope="col">Pertinencia</th>
                            <th scope="col">Confianza (Evidencia)</th>
                            <th scope="col">Afirmaciones citadas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (($planData['plan_r01'] ?? []) as $step): ?>
                            <?php
                            $eCode = strtolower((string) ($step['estado_confianza'] ?? 'e6'));
                            $pert = (string) ($step['pertinencia'] ?? 'media');
                            ?>
                            <tr>
                                <td class="mono"><strong>#<?= (int) ($step['paso'] ?? 0) ?></strong></td>
                                <td>
                                    <p><?= preverix_html((string) ($step['accion'] ?? '')) ?></p>
                                    <div class="badges">
                                        <?php if (!empty($step['es_verificacion'])): ?>
                                            <span class="badge evidence-label pending">Tarea de verificación</span>
                                        <?php else: ?>
                                            <span class="badge active">Gestión por canal oficial</span>
                                        <?php endif; ?>
                                        <?php if (!empty($step['simulado'])): ?>
                                            <span class="badge simulated">Simulado</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="mono"><?= preverix_html((string) ($step['cargo_o_canal'] ?? '')) ?></td>
                                <td>
                                    <span class="badge pertinencia-<?= preverix_html($pert) ?>">
                                        Pertinencia: <?= preverix_html(ucfirst($pert)) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge evidence-<?= preverix_html($eCode) ?>">
                                        <?= preverix_html((string) ($step['confianza'] ?? '')) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="badges">
                                        <?php foreach (($step['afirmaciones_citadas'] ?? []) as $citaCode): ?>
                                            <span class="badge mono"><?= preverix_html((string) $citaCode) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if (!empty($planData['vacios_que_limitan_el_plan'])): ?>
                <div class="plan-vacios-box">
                    <strong>Vacíos detectados que limitan el plan (<?= count($planData['vacios_que_limitan_el_plan']) ?>):</strong>
                    <ul>
                        <?php foreach ($planData['vacios_que_limitan_el_plan'] as $vLim): ?>
                            <li><?= preverix_html((string) $vLim) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="plan-accept-bar">
                <span class="directory-note">
                    Regla PREVERIX: el agente solo consulta y propone; al pulsar «Aceptar plan», PHP guarda los pasos en <code>accion</code> con <code>estado = pendiente</code> y <code>origen = plan_c6</code>.
                </span>
                <?php if ((int) ($propuesta['aceptado_acciones'] ?? 0) > 0 || ($propuesta['estado'] ?? '') === 'aceptado'): ?>
                    <span class="badge active">Plan aceptado · Acciones registradas abajo</span>
                <?php elseif (($propuesta['estado'] ?? '') === 'descartado'): ?>
                    <span class="badge">Propuesta descartada · no puede aceptarse</span>
                <?php else: ?>
                    <form method="post" action="agente.php?entorno=<?= preverix_html($envSafe) ?>">
                        <input type="hidden" name="csrf" value="<?= preverix_html(preverix_csrf($envSafe . ':agente')) ?>">
                        <input type="hidden" name="accion" value="aceptar_plan">
                        <input type="hidden" name="plan_sugerido_id" value="<?= (int) $propuesta['id'] ?>">
                        <button type="submit" class="button-accept">
                            <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                            Aceptar plan
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <details class="d4-details">
            <summary>Validar propuesta JSON de Plan R01 en código (sin consumir envío IA)</summary>
            <form method="post" action="agente.php?entorno=<?= preverix_html($envSafe) ?>">
                <input type="hidden" name="csrf" value="<?= preverix_html(preverix_csrf($envSafe . ':agente')) ?>">
                <input type="hidden" name="accion" value="validar_json">
                <label for="plan-json-manual">
                    Objeto JSON con <code>plan_r01</code> (5 a 8 pasos), <code>vacios_que_limitan_el_plan</code> y <code>advertencia</code>
                    <textarea id="plan-json-manual" name="plan_json_manual" rows="6" class="mono" placeholder='{"plan_r01":[...],"vacios_que_limitan_el_plan":[...],"advertencia":"El plan no garantiza una solicitud de cotización."}'><?= preverix_html($jsonManualInput) ?></textarea>
                </label>
                <div class="form-actions">
                    <button type="submit" class="quiet">Validar JSON y cargar como propuesta</button>
                </div>
            </form>
        </details>
    </section>

    <section class="panel" id="acciones-r01" aria-labelledby="titulo-acciones-registradas">
        <div class="audit-toolbar">
            <div>
                <h2 id="titulo-acciones-registradas">Acciones R01 registradas en el expediente</h2>
                <p class="directory-note">Pasos incorporados tras aceptación humana (<code>plan_c6</code>) e hitos base del expediente (<code>manual</code>).</p>
            </div>
            <span class="badge mono"><?= count($estadoExpediente['acciones_plan_c6']) ?> aceptada(s) del plan · <?= count($estadoExpediente['acciones_manuales']) ?> manual(es)</span>
        </div>

        <?php if ($estadoExpediente['acciones_plan_c6'] !== []): ?>
            <h3>Acciones del Plan R01 aceptado (<code>origen = plan_c6</code>)</h3>
            <div class="plan-steps-wrap">
                <table class="plan-steps-table">
                    <thead>
                        <tr>
                            <th scope="col">Código</th>
                            <th scope="col">Paso registrado</th>
                            <th scope="col">Pertinencia</th>
                            <th scope="col">Respaldos / Citas</th>
                            <th scope="col">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($estadoExpediente['acciones_plan_c6'] as $acc): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($acc['codigo_demo'])): ?>
                                        <?php preverix_demo_label($acc['codigo_demo']); ?>
                                    <?php else: ?>
                                        <span class="mono">ACC-<?= (int) $acc['id'] ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?= preverix_html((string) $acc['paso']) ?></strong>
                                    <?php if (!empty($acc['limitacion'])): ?>
                                        <p class="directory-note"><?= preverix_html((string) $acc['limitacion']) ?></p>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge pertinencia-<?= preverix_html((string) $acc['pertinencia_nivel']) ?>">
                                        <?= preverix_html(ucfirst((string) $acc['pertinencia_nivel'])) ?>
                                    </span>
                                </td>
                                <td class="mono"><?= preverix_html((string) ($acc['citas_resumen'] ?? '—')) ?></td>
                                <td><span class="badge evidence-label pending"><?= preverix_html((string) $acc['estado']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="directory-note">Todavía no se han incorporado acciones con <code>origen = plan_c6</code>. Aparecerán aquí tras pulsar «Aceptar plan».</p>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php
preverix_page_end();

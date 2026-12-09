<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/estratega-data.php';

$checks = 0;
function check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) {
        throw new RuntimeException('FALLÓ: ' . $label);
    }
    $checks++;
    echo "PASS: $label\n";
}

// 1. Prompt estratega_v1.md válido y dentro del presupuesto de 8000 caracteres
$prompt = preverix_llm_estratega_prompt('estratega_v1.md');
check(mb_strlen($prompt, 'UTF-8') > 500 && mb_strlen($prompt, 'UTF-8') < 5500, 'Prompt estratega_v1.md cargado y con margen amplio bajo 8000 caracteres');

// 2. Esquemas de herramientas Groq ({} en properties vacíos) y Gemini (sin additionalProperties)
$groqToolsJson = json_encode(preverix_llm_groq_tools(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
$geminiToolsJson = json_encode(preverix_llm_gemini_tools(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
check(
    str_contains($groqToolsJson, '"properties":{}') && !str_contains($groqToolsJson, '"properties":[]'),
    'Esquema tools de Groq serializa properties vacíos como objeto {} y no []'
);
check(
    !str_contains($geminiToolsJson, 'additionalProperties') && count(preverix_llm_agent_tool_names()) === 4,
    'Esquema functionDeclarations de Gemini omite additionalProperties y expone exactamente 4 herramientas'
);

// 3. Ciclo function calling simulado en Groq + bloqueo de herramienta de escritura inventada
$fakeSettings = [
    'GROQ_API_KEY' => 'gsk_fixture_test',
    'GROQ_MODEL' => 'openai/gpt-oss-120b',
    'GEMINI_API_KEY' => 'AIza_fixture_test',
    'GEMINI_MODEL' => 'gemini-2.5-flash',
];
$groqStep = 0;
$executorCalledWithWrite = false;
$groqResult = preverix_llm_agent_run(
    $fakeSettings,
    'groq',
    'Prompt corto de prueba',
    '¿Por dónde empezar?',
    static function (string $tool, array $args) use (&$executorCalledWithWrite): array {
        if (!in_array($tool, ['buscar_cargos', 'ver_afirmaciones', 'ver_vacios', 'ver_expediente'], true)) {
            $executorCalledWithWrite = true;
        }
        return ['herramienta' => $tool, 'args' => $args, 'simulado' => true];
    },
    5,
    static function (string $provider, string $model, array $body) use (&$groqStep): array {
        $groqStep++;
        if ($groqStep === 1) {
            return [
                'choices' => [[
                    'finish_reason' => 'tool_calls',
                    'message' => [
                        'role' => 'assistant',
                        'content' => '',
                        'reasoning' => 'pensamiento interno que no debe reenviarse',
                        'tool_calls' => [
                            ['id' => 'c1', 'type' => 'function', 'function' => ['name' => 'ver_expediente', 'arguments' => '{}']],
                            ['id' => 'c2', 'type' => 'function', 'function' => ['name' => 'actualizar_cargo_prohibido', 'arguments' => '{"id":1}']],
                        ],
                    ],
                ]],
            ];
        }
        // Comprobar que no se reenvió el campo no estándar "reasoning" en el mensaje assistant
        foreach ($body['messages'] as $m) {
            if (($m['role'] ?? '') === 'assistant' && array_key_exists('reasoning', $m)) {
                throw new RuntimeException('No debe reenviar reasoning en assistant message a Groq');
            }
        }
        return [
            'choices' => [[
                'finish_reason' => 'stop',
                'message' => [
                    'role' => 'assistant',
                    'content' => 'Inicie por el portal de proveedores [DEMO-D4-AFI-03f50f8b396b8e624c061195] (simulado).',
                ],
            ]],
        ];
    }
);
check(
    !$executorCalledWithWrite
    && count($groqResult['tool_calls']) === 2
    && ($groqResult['tool_calls'][1]['resultado']['ok'] ?? true) === false
    && str_contains($groqResult['text'], 'portal de proveedores'),
    'Ciclo function calling de Groq ejecuta herramientas SELECT y bloquea herramientas de escritura inventadas'
);

// 4. Ciclo function calling simulado en Gemini 2.5 (preserva thoughtSignature y filtra thought=true)
$geminiStep = 0;
$geminiResult = preverix_llm_agent_run(
    $fakeSettings,
    'gemini',
    'Prompt corto Gemini',
    'Consulta Gemini',
    static fn (string $tool, array $args): array => ['ok' => true, 'tool' => $tool],
    5,
    static function (string $provider, string $model, array $body) use (&$geminiStep): array {
        $geminiStep++;
        if ($geminiStep === 1) {
            return [
                'candidates' => [[
                    'finishReason' => 'STOP',
                    'content' => [
                        'role' => 'model',
                        'parts' => [
                            ['thought' => true, 'text' => 'razonamiento oculto'],
                            ['functionCall' => ['name' => 'ver_vacios', 'args' => []], 'thoughtSignature' => 'sig_test_123'],
                        ],
                    ],
                ]],
            ];
        }
        $preservedSig = ($body['contents'][1]['parts'][1]['thoughtSignature'] ?? '') === 'sig_test_123';
        if (!$preservedSig) {
            throw new RuntimeException('Falta thoughtSignature en turno 2 de Gemini');
        }
        return [
            'candidates' => [[
                'finishReason' => 'STOP',
                'content' => [
                    'role' => 'model',
                    'parts' => [
                        ['thought' => true, 'text' => 'NO_MOSTRAR_PENSAMIENTO'],
                        ['text' => 'Respuesta final limpia de Gemini.'],
                    ],
                ],
            ]],
        ];
    }
);
check(
    $geminiResult['text'] === 'Respuesta final limpia de Gemini.'
    && !str_contains($geminiResult['text'], 'NO_MOSTRAR_PENSAMIENTO')
    && count($geminiResult['tool_calls']) === 1,
    'Ciclo function calling de Gemini 2.5 preserva thoughtSignature y excluye partes thought=true del texto final'
);

// 5. Ejecución real en solo lectura de las 4 herramientas con preverix_mcp_demo
$roPdo = preverix_estratega_readonly_connect('demo');
$tExp = preverix_estratega_ejecutar_herramienta($roPdo, 'demo', 'ver_expediente');
$tVac = preverix_estratega_ejecutar_herramienta($roPdo, 'demo', 'ver_vacios');
$tCar = preverix_estratega_ejecutar_herramienta($roPdo, 'demo', 'buscar_cargos', ['familia' => 'compras_bienes']);
$tAfi = preverix_estratega_ejecutar_herramienta($roPdo, 'demo', 'ver_afirmaciones', ['codigo' => 'DEMO-D4-AFI-03f50f8b396b8e624c061195']);
check(
    ($tExp['ficha']['cliente'] ?? '') === 'Minera Las Bambas'
    && count($tVac['celdas']) === 9
    && $tCar['cantidad'] >= 3
    && $tAfi['cantidad'] === 1
    && ($tAfi['afirmaciones'][0]['valor'] ?? '') === 'portal de proveedores',
    'Las 4 herramientas PHP de Ruta A operan sobre preverix_mcp_demo en solo lectura'
);

// 6. Validador en código PHP del JSON del Plan R01 (casos válidos e inválidos)
$pdo = preverix_db_connect('demo');
$validPlan = [
    'plan_r01' => [
        [
            'paso' => 1,
            'accion' => 'Registro: iniciar inscripción en el portal de proveedores oficial registrado (dato simulado).',
            'cargo_o_canal' => 'portal de proveedores',
            'pertinencia' => 'alta',
            'confianza' => 'E1 - Confirmado por el cliente (V2)',
            'afirmaciones_citadas' => ['DEMO-D4-AFI-03f50f8b396b8e624c061195'],
            'es_verificacion' => false,
            'simulado' => true,
        ],
        [
            'paso' => 2,
            'accion' => 'Categoría: validar clasificación de rejillas y tuberías FRP/PRFV con el comprador simulado.',
            'cargo_o_canal' => 'DEMO-CAR-003',
            'pertinencia' => 'alta',
            'confianza' => 'E1 - Confirmado por el cliente (V1)',
            'afirmaciones_citadas' => ['DEMO-AFI-006'],
            'es_verificacion' => false,
            'simulado' => true,
        ],
        [
            'paso' => 3,
            'accion' => 'Interlocutor: acudir por vía oficial a la jefatura de abastecimiento de bienes simulada.',
            'cargo_o_canal' => 'DEMO-CAR-002',
            'pertinencia' => 'alta',
            'confianza' => 'E3 - Corroborado por fuentes independientes (V1)',
            'afirmaciones_citadas' => ['DEMO-AFI-005'],
            'es_verificacion' => false,
            'simulado' => true,
        ],
        [
            'paso' => 4,
            'accion' => 'Presentación: remitir ficha técnica FRP/PRFV para revisión del usuario técnico de mantenimiento simulado.',
            'cargo_o_canal' => 'DEMO-CAR-008',
            'pertinencia' => 'alta',
            'confianza' => 'E3 - Corroborado por fuentes independientes (V1)',
            'afirmaciones_citadas' => ['DEMO-AFI-016'],
            'es_verificacion' => false,
            'simulado' => true,
        ],
        [
            'paso' => 5,
            'accion' => 'Evaluación: verificar criterios técnicos y resolver conflicto sobre ingeniería de confiabilidad simulada.',
            'cargo_o_canal' => 'DEMO-CAR-009',
            'pertinencia' => 'media',
            'confianza' => 'E6 - Pendiente o en conflicto (V2)',
            'afirmaciones_citadas' => ['DEMO-AFI-012'],
            'es_verificacion' => true,
            'simulado' => true,
        ],
        [
            'paso' => 6,
            'accion' => 'Solicitud de cotización: verificar hipótesis de interlocución de cotizaciones antes de aguardar RFQ oficial.',
            'cargo_o_canal' => 'DEMO-CAR-010',
            'pertinencia' => 'alta',
            'confianza' => 'E5 - Sugerido por PREVERIX (V2)',
            'afirmaciones_citadas' => ['DEMO-AFI-017'],
            'es_verificacion' => true,
            'simulado' => true,
        ],
    ],
    'vacios_que_limitan_el_plan' => [
        'M1: Evidencia parcial (solo E4/V2 sin confirmación vigente E1/V1 del cliente).',
        'M9: Solo sugerida/en conflicto (DEMO-AFI-012 en E6/V2).',
    ],
    'advertencia' => 'El plan no garantiza una solicitud de cotización.',
];

$valOk = preverix_estratega_validar_plan($pdo, 'demo', '1', json_encode($validPlan, JSON_UNESCAPED_UNICODE));
check(count($valOk['plan_normalizado']['plan_r01']) === 6 && count($valOk['pasos_resueltos']) === 6, 'Plan R01 válido de 6 pasos supera el validador PHP');

$plan5 = $validPlan;
$plan5['plan_r01'] = array_slice($plan5['plan_r01'], 0, 5);
$val5 = preverix_estratega_validar_plan($pdo, 'demo', '1', json_encode($plan5, JSON_UNESCAPED_UNICODE));
check(count($val5['plan_normalizado']['plan_r01']) === 5, 'Plan R01 en el límite inferior (5 pasos) supera el validador PHP');

$casosRechazo = [
    'menos de 5 pasos' => (static function () use ($validPlan): array {
        $p = $validPlan;
        $p['plan_r01'] = array_slice($p['plan_r01'], 0, 4);
        return $p;
    })(),
    'falta cita' => (static function () use ($validPlan): array {
        $p = $validPlan;
        $p['plan_r01'][0]['afirmaciones_citadas'] = [];
        return $p;
    })(),
    'cita inexistente' => (static function () use ($validPlan): array {
        $p = $validPlan;
        $p['plan_r01'][0]['afirmaciones_citadas'] = ['DEMO-AFI-999999'];
        return $p;
    })(),
    'mezcla pertinencia y confianza' => (static function () use ($validPlan): array {
        $p = $validPlan;
        $p['plan_r01'][0]['confianza'] = 'alta';
        return $p;
    })(),
    'más de 8 pasos' => (static function () use ($validPlan): array {
        $p = $validPlan;
        for ($i = 7; $i <= 9; $i++) {
            $extra = $p['plan_r01'][0];
            $extra['paso'] = $i;
            $p['plan_r01'][] = $extra;
        }
        return $p;
    })(),
    'confianza con pertinencia incrustada (Alta - E1)' => (static function () use ($validPlan): array {
        $p = $validPlan;
        $p['plan_r01'][0]['confianza'] = 'Alta - E1';
        return $p;
    })(),
    'pertinencia con estado E incrustado' => (static function () use ($validPlan): array {
        $p = $validPlan;
        $p['plan_r01'][0]['pertinencia'] = 'alta (E1)';
        return $p;
    })(),
    'sin advertencia' => (static function () use ($validPlan): array {
        $p = $validPlan;
        unset($p['advertencia']);
        return $p;
    })(),
    'advertencia alterada' => (static function () use ($validPlan): array {
        $p = $validPlan;
        $p['advertencia'] = 'El plan garantiza una cotización.';
        return $p;
    })(),
    'paso como texto' => (static function () use ($validPlan): array {
        $p = $validPlan;
        $p['plan_r01'][0]['paso'] = '1';
        return $p;
    })(),
    'es_verificacion no booleano' => (static function () use ($validPlan): array {
        $p = $validPlan;
        $p['plan_r01'][4]['es_verificacion'] = 'true';
        return $p;
    })(),
    'pertinencia fuera de dominio' => (static function () use ($validPlan): array {
        $p = $validPlan;
        $p['plan_r01'][0]['pertinencia'] = 'crítica';
        return $p;
    })(),
    'clave no permitida en paso' => (static function () use ($validPlan): array {
        $p = $validPlan;
        $p['plan_r01'][0]['telefono'] = 'x';
        return $p;
    })(),
    'confianza inventada distinta de BD' => (static function () use ($validPlan): array {
        $p = $validPlan;
        $p['plan_r01'][5]['confianza'] = 'E1 - Confirmado por el cliente';
        return $p;
    })(),
    'E5 sin es_verificacion=true' => (static function () use ($validPlan): array {
        $p = $validPlan;
        $p['plan_r01'][5]['es_verificacion'] = false;
        return $p;
    })(),
    'registro DEMO con simulado=false' => (static function () use ($validPlan): array {
        $p = $validPlan;
        $p['plan_r01'][1]['simulado'] = false;
        return $p;
    })(),
    'correo prohibido en accion' => (static function () use ($validPlan): array {
        $p = $validPlan;
        $p['plan_r01'][0]['accion'] = 'Escribir a compras@lasbambas.com para pedir RFQ.';
        return $p;
    })(),
];

foreach ($casosRechazo as $etiqueta => $badPlan) {
    $rechazado = false;
    try {
        preverix_estratega_validar_plan($pdo, 'demo', '1', json_encode($badPlan, JSON_UNESCAPED_UNICODE));
    } catch (InvalidArgumentException) {
        $rechazado = true;
    }
    check($rechazado, "Validador PHP rechaza correctamente: $etiqueta");
}

// 7. «Aceptar plan»: transacción PHP que guarda accion + accion_respaldo + accion_historial.
//    Se ejecuta dentro de una transacción externa que se revierte al final (cero escrituras persistentes).
$countAll = static function (PDO $pdo, string $sql, array $params = []): int {
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return (int) $st->fetchColumn();
};
$accionesAntes = $countAll($pdo, 'SELECT COUNT(*) FROM accion');
$planesAntes = $countAll($pdo, 'SELECT COUNT(*) FROM plan_sugerido');
$pdo->beginTransaction();
try {
    // Un plan inválido nunca llega a plan_sugerido ni a accion.
    $rechazadoAntesDeGuardar = false;
    try {
        $bad = $validPlan;
        $bad['plan_r01'][0]['afirmaciones_citadas'] = [];
        preverix_estratega_guardar_propuesta_json($pdo, 'demo', '1', json_encode($bad, JSON_UNESCAPED_UNICODE), 'operador_test');
    } catch (InvalidArgumentException) {
        $rechazadoAntesDeGuardar = true;
    }
    check(
        $rechazadoAntesDeGuardar && $countAll($pdo, 'SELECT COUNT(*) FROM plan_sugerido') === $planesAntes,
        'Plan inválido se rechaza antes de registrarse en plan_sugerido'
    );

    $guardado = preverix_estratega_guardar_propuesta_json($pdo, 'demo', '1', json_encode($validPlan, JSON_UNESCAPED_UNICODE), 'operador_test');
    $planId = $guardado['plan_sugerido_id'];
    check(
        $countAll($pdo, 'SELECT COUNT(*) FROM accion WHERE plan_sugerido_id = ?', [$planId]) === 0
        && $countAll($pdo, "SELECT COUNT(*) FROM plan_sugerido WHERE id = ? AND estado = 'guardado'", [$planId]) === 1,
        'Propuesta validada queda en plan_sugerido (guardado) sin crear acciones antes de la confirmación humana'
    );

    $acept = preverix_estratega_aceptar_plan($pdo, 'demo', '1', $planId, 'operador_test');
    $st = $pdo->prepare('SELECT * FROM accion WHERE plan_sugerido_id = ? ORDER BY id');
    $st->execute([$planId]);
    $acciones = $st->fetchAll();
    $okFilas = count($acciones) === 6 && $acept['acciones_creadas'] === 6 && $acept['ya_aceptado'] === false;
    foreach ($acciones as $i => $a) {
        $okFilas = $okFilas
            && $a['origen'] === 'plan_c6'
            && $a['estado'] === 'pendiente'
            && $a['pertinencia_nivel'] === $validPlan['plan_r01'][$i]['pertinencia']
            && trim((string) $a['pertinencia_justificacion']) !== ''
            && trim((string) $a['limitacion']) !== ''
            && str_starts_with((string) $a['codigo_demo'], 'DEMO-D5-ACC-');
    }
    check($okFilas, 'Aceptar plan guarda 6 acciones plan_c6 en estado pendiente con pertinencia_nivel, justificación y limitación');

    $ids = array_map(static fn ($a) => (int) $a['id'], $acciones);
    $in = implode(',', $ids);
    $respaldos = $countAll($pdo, "SELECT COUNT(*) FROM accion_respaldo WHERE accion_id IN ($in) AND evaluacion_id IS NOT NULL");
    $histEstado = $countAll($pdo, "SELECT COUNT(*) FROM accion_historial WHERE accion_id IN ($in) AND campo_modificado = 'estado' AND valor_nuevo = 'pendiente' AND autor = 'operador_test'");
    $histResp = $countAll($pdo, "SELECT COUNT(*) FROM accion_historial WHERE accion_id IN ($in) AND campo_modificado = 'respaldos'");
    $sinRespaldo = $countAll($pdo, "SELECT COUNT(*) FROM accion ac WHERE ac.id IN ($in) AND NOT EXISTS (SELECT 1 FROM accion_respaldo ar WHERE ar.accion_id = ac.id)");
    check(
        $respaldos >= 6 && $sinRespaldo === 0 && $histEstado === 6 && $histResp === 6,
        'Cada acción tiene sus respaldos (afirmación + evaluación) en accion_respaldo y su traza en accion_historial'
    );
    $estadoPlan = preverix_estratega_estado_expediente($pdo, 1, $planId);
    check(
        ($estadoPlan['propuesta_actual']['aceptado_acciones'] ?? 0) === 6 && count($estadoPlan['acciones_plan_c6']) >= 6,
        'La propuesta figura como aceptada (6 acciones vinculadas) en el estado del expediente'
    );

    $again = preverix_estratega_aceptar_plan($pdo, 'demo', '1', $planId, 'operador_test');
    check(
        $again['ya_aceptado'] === true && $countAll($pdo, 'SELECT COUNT(*) FROM accion WHERE plan_sugerido_id = ?', [$planId]) === 6,
        'Aceptar dos veces es idempotente (no duplica acciones)'
    );

    $ajeno = false;
    try {
        preverix_estratega_aceptar_plan($pdo, 'demo', '1', 999999999, 'operador_test');
    } catch (InvalidArgumentException) {
        $ajeno = true;
    }
    check($ajeno, 'Rechaza aceptar una propuesta inexistente en el expediente activo');
} finally {
    $pdo->rollBack();
}
check(
    $countAll($pdo, 'SELECT COUNT(*) FROM accion') === $accionesAntes
    && $countAll($pdo, 'SELECT COUNT(*) FROM plan_sugerido') === $planesAntes,
    'Prueba de aceptación revertida: la base demo queda intacta'
);

echo "$checks comprobaciones del Agente Estratega (Ruta A) correctas; cero llamadas API y cero escrituras persistentes en base.\n";

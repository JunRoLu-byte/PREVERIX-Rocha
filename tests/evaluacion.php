<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/afirmacion-data.php';
$checks = 0;
function evcheck(bool $ok, string $label): void {
    global $checks;
    if (!$ok) { throw new RuntimeException('FALLÓ: ' . $label); }
    $checks++; echo "Pasó: $label\n";
}
$source = ['tipo' => 'prueba_demo', 'url_o_documento' => 'https://cliente.example/original',
    'fecha_dato' => '2026-03-01', 'fecha_consulta' => '2026-12-05'];
$base = ['naturaleza' => 'afirmacion', 'conflicto' => '', 'insuficiente' => false,
    'clases' => [4 => 'oficial'], 'independencia' => false, 'cese' => false, 'actualidad' => true,
    'fuente_principal_id' => '4', 'fecha_efectiva_atributo' => null, 'fecha_fin_atributo' => null];
$cases = [
    [['fecha_efectiva_atributo' => '2025-12-05'], [], 'V1', 'actualidad respaldada'],
    [['fecha_efectiva_atributo' => '2024-12-05', 'actualidad' => false], [], 'V2', 'entre 12 y 24'],
    [['fecha_efectiva_atributo' => '2023-06-01'], [], 'V3', 'mayor a 24'],
    [['fecha_efectiva_atributo' => '2026-07-05', 'conflicto' => 'Dos titulares incompatibles'], [], 'V2', 'conflicto abierto'],
    [['fecha_fin_atributo' => '2026-01-31', 'cese' => true], [], 'V3', 'cese documentado'],
    [[], [], 'V1', 'actualidad respaldada'],
    [['actualidad' => false], [], 'V2', 'actualidad no respaldada'],
    [['fecha_efectiva_atributo' => '2023-06-01', 'conflicto' => 'Contradicción'], [], 'V3', 'mayor a 24'],
    [['fecha_efectiva_atributo' => '2023-06-01'], ['fecha_dato' => '2026-11-01'], 'V3', 'mayor a 24'],
];
foreach ($cases as $i => [$change, $sourceChange, $v, $cause]) {
    $r = preverix_claim_evaluate(array_replace($base, $change), [4 => array_replace($source, $sourceChange)], '2026-12-05');
    evcheck($r['v'] === $v && str_contains($r['causa'], $cause), 'POL-VIG-01 C' . ($i + 1));
}
$other = array_replace($source, ['url_o_documento' => 'https://externa.example/original']);
foreach ([
    [['naturaleza' => 'hipotesis', 'conflicto' => 'Limitación'], [4 => $source], 'E5'],
    [['insuficiente' => true], [4 => $source], 'E6'],
    [['conflicto' => 'Contradicción'], [4 => $source], 'E6'],
    [['clases' => [4 => 'oficial', 5 => 'externa'], 'independencia' => true], [4 => $source, 5 => $other], 'E1'],
    [['clases' => [4 => 'externa', 5 => 'externa'], 'independencia' => true], [4 => $source, 5 => $other], 'E3'],
    [['clases' => [4 => 'externa', 5 => 'externa']], [4 => $source, 5 => $other], 'E4'],
    [['clases' => [4 => 'externa', 5 => 'externa'], 'independencia' => true], [4 => $source, 5 => $source], 'E4'],
    [['clases' => [4 => 'propia']], [4 => $source], 'E2'],
    [['clases' => [4 => 'externa', 5 => 'testimonio']], [4 => $source, 5 => $other], 'E4'],
    [['clases' => [4 => 'testimonio']], [4 => $source], 'E7'],
] as $i => [$change, $sources, $expected]) {
    evcheck(preverix_claim_evaluate(array_replace($base, $change), $sources, '2026-12-05')['e'] === $expected, 'Precedencia E caso ' . ($i + 1));
}
$r = preverix_claim_evaluate($base, [4 => array_replace($source, ['fecha_consulta' => '2020-01-01'])], '2026-12-05');
evcheck($r === preverix_claim_evaluate($base, [4 => $source], '2026-12-05'), 'Consulta no es fecha base');
evcheck(preverix_claim_evaluate($base, [4 => array_replace($source, ['fecha_dato' => null])], '2026-12-05')['v'] === 'V2', 'Sin fechas: V2');
evcheck(str_contains(preverix_claim_evaluate(array_replace($base, ['fecha_efectiva_atributo' => '2026-11-01', 'actualidad' => false]), [4 => $source], '2026-12-05')['causa'], 'actualidad no respaldada'), 'Fecha efectiva reciente sin actualidad: V2 (tensión R-06-CA02/03)');
evcheck(preverix_claim_evaluate(array_replace($base, ['insuficiente' => true]), [4 => $source], '2026-12-05')['v'] === 'V1', 'E6 insuficiente no fabrica conflicto temporal');
foreach ([['fecha_efectiva_atributo' => '2026-12-06'], ['fecha_fin_atributo' => '2026-12-06']] as $change) {
    try { preverix_claim_evaluate(array_replace($base, $change), [4 => $source], '2026-12-05'); $rejected = false; }
    catch (InvalidArgumentException) { $rejected = true; }
    evcheck($rejected, 'Fecha de atributo futura rechazada');
}
foreach (['fecha_dato', 'fecha_consulta'] as $key) {
    try { preverix_claim_evaluate($base, [4 => array_replace($source, [$key => '2026-12-06'])], '2026-12-05'); $rejected = false; }
    catch (InvalidArgumentException) { $rejected = true; }
    evcheck($rejected, 'Fuente futura rechazada: ' . $key);
}
try { preverix_claim_evaluate($base, [4 => $source], '9999-01-01'); $rejected = false; }
catch (InvalidArgumentException) { $rejected = true; }
evcheck($rejected, 'Evaluación posterior a hoy rechazada');
echo "$checks comprobaciones E/V correctas, sin base de datos.\n";

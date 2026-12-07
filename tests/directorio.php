<?php

declare(strict_types=1);

// Read-only integration checks against the D3 DEMO seed and an empty real database.
require_once dirname(__DIR__) . '/app/directorio-data.php';

$checks = 0;
function check(bool $condition, string $message): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException('FALLÓ: ' . $message);
    }
    $checks++;
    echo "Pasó: $message\n";
}

function rejected(callable $operation): bool
{
    try {
        $operation();
    } catch (InvalidArgumentException $exception) {
        return true;
    }
    return false;
}

$pdo = preverix_db_connect('demo');
$case = preverix_directory_context($pdo, 'demo', null);
check($case !== null, 'expediente DEMO activo');
$data = preverix_directory_load($pdo, (string) $case['id']);
$select = static function (string $type, array $input) use ($data): array {
    $filters = preverix_directory_filters($input);
    return array_values(array_filter($data[$type === 'cargo' ? 'cargos' : 'people'],
        static fn (array $record): bool => preverix_directory_matches($record, $filters, $type, $data['cargoMap'])));
};
check(count($select('cargo', [])) === 10 && count($select('persona', [])) === 8, 'sin filtros: diez cargos y ocho personas');
check($data['cargos'][0]['id'] !== null, 'consulta preparada del directorio completada');
$v2Cargos = $select('cargo', ['v' => 'V2']);
$v2People = $select('persona', ['v' => 'V2']);
$cargo4 = array_values(array_filter($v2Cargos, static fn (array $r): bool => $r['codigo_demo'] === 'DEMO-CAR-004'));
$person7 = array_values(array_filter($v2People, static fn (array $r): bool => $r['codigo_demo'] === 'DEMO-PER-007'));
check(count($cargo4) === 1 && $cargo4[0]['links'] === [], 'V3: DEMO-CAR-004 sin titular, visible con V2');
check(count($person7) === 1 && $person7[0]['links'][0]['cargo_id'] === null, 'V3: DEMO-PER-007 sin cargo, visible con V2');
$unassignedCargo = $select('cargo', ['situacion' => 'cargo_sin_titular']);
$unassignedPeople = $select('persona', ['situacion' => 'persona_sin_cargo']);
check(in_array('DEMO-CAR-004', array_column($unassignedCargo, 'codigo_demo'), true)
    && count(array_filter($unassignedCargo, static fn (array $r): bool => $r['links'] !== [])) === 0,
    'situación: cargos sin titular registrado');
check(in_array('DEMO-PER-007', array_column($unassignedPeople, 'codigo_demo'), true)
    && count(array_filter($unassignedPeople, static fn (array $r): bool => $r['links'] === []
        || count(array_filter($r['links'], static fn (array $link): bool => $link['cargo_id'] !== null)) > 0)) === 0,
    'situación: personas con vínculo pero sin cargo registrado');
$v5 = $select('cargo', ['familia' => 'compras_bienes', 'nivel' => 'profesional', 'e' => 'E1', 'v' => 'V1']);
check(count($v5) === 1 && $v5[0]['codigo_demo'] === 'DEMO-CAR-003', 'cuatro filtros combinados');
$states = array_column($v5[0]['evidence'], 'estado_e', 'codigo_demo');
check(($states['DEMO-AFI-006'] ?? null) === 'E1' && ($states['DEMO-AFI-014'] ?? null) === 'E5', 'V5: E1 y E5 conservadas juntas como contexto');
check($v5[0]['traduccion'] === 'Comprador de bienes' && $v5[0]['idioma'] === 'en', 'título original, idioma y traducción separados');
check($select('cargo', ['e' => 'E1', 'v' => 'V2']) === [], 'E1/V2 no mezcla evaluaciones de afirmaciones distintas');
check($select('cargo', ['e' => 'E6', 'v' => 'V3']) === [], 'E6/V3 no mezcla evaluaciones de un mismo cargo');
check(!in_array('DEMO-CAR-003', array_column($select('cargo', ['e' => 'E4', 'v' => 'V2']), 'codigo_demo'), true), 'la versión histórica E4/V2 de DEMO-AFI-006 no filtra el cargo');
check(count($select('persona', ['familia' => 'usuario_tecnico', 'nivel' => 'jefatura', 'e' => 'E4', 'v' => 'V1'])) === 1, 'clasificación de persona por el mismo cargo vinculado');
$contracts = preverix_directory_filters(['familia' => 'contratos']);
check($contracts['familia'] === 'contratos', 'el filtro acepta la familia contratos');
$unclassified = ['familia' => null, 'nivel' => null, 'links' => [], 'evidence' => []];
check(preverix_directory_matches($unclassified, preverix_directory_filters([]), 'cargo', [])
    && !preverix_directory_matches($unclassified, $contracts, 'cargo', []),
    'las clasificaciones desconocidas no coinciden con filtros de catálogo');
foreach (['familia' => 'otra', 'nivel' => ['gerencia'], 'situacion' => 'sin_cargo',
    'e' => "E1' OR 1=1 --", 'v' => 'V9'] as $field => $value) {
    check(rejected(static fn () => preverix_directory_filters([$field => $value])), "rechazo PHP del filtro $field inválido");
}
check(rejected(static fn () => preverix_directory_context($pdo, 'demo', '999999')), 'rechazo de expediente ajeno o inexistente');
check(rejected(static fn () => preverix_directory_context($pdo, 'demo', ['1'])), 'rechazo del expediente con tipo inválido');
check(rejected(static fn () => preverix_environment('otro')), 'rechazo de entorno inválido');
$real = preverix_db_connect('real');
check(preverix_directory_context($real, 'real', null) === null, 'real sin expediente, sin reutilizar DEMO');
check(rejected(static fn () => preverix_directory_context($real, 'real', (string) $case['id'])), 'ID DEMO rechazado en real');
foreach ([$pdo, $real] as $connection) {
    $other = $connection === $pdo ? 'preverix_real' : 'preverix_demo';
    $denied = false;
    try {
        $connection->query("SELECT id FROM $other.expediente LIMIT 1");
    } catch (PDOException $exception) {
        $denied = true;
    }
    check($denied, 'cuenta sin acceso a ' . $other);
}
echo "$checks comprobaciones correctas; sin escrituras.\n";

<?php

declare(strict_types=1);

require_once __DIR__ . '/database.php';

function preverix_check_database(string $environment): void
{
    $expectedDatabase = $environment === 'demo' ? 'preverix_demo' : 'preverix_real';
    $pdo = preverix_db_connect($environment);
    $server = $pdo->query(
        'SELECT VERSION() AS version, @@version_comment AS version_comment, '
        . 'DATABASE() AS database_name, @@SESSION.foreign_key_checks AS foreign_key_checks, '
        . '@@SESSION.time_zone AS session_time_zone'
    )->fetch();

    if (stripos($server['version_comment'], 'mysql') === false
        || stripos($server['version_comment'], 'mariadb') !== false
        || stripos($server['version'], 'mariadb') !== false) {
        throw new RuntimeException('El servidor conectado no se identifica como MySQL.');
    }
    if (!preg_match('/^(\d+\.\d+\.\d+)/', $server['version'], $versionParts)
        || version_compare($versionParts[1], '8.0.16', '<')) {
        throw new RuntimeException('La versión MySQL debe ser 8.0.16 o posterior.');
    }
    if ($server['database_name'] !== $expectedDatabase) {
        throw new RuntimeException('La conexión no seleccionó la base prevista para ' . $environment . '.');
    }
    if ((int) $server['foreign_key_checks'] !== 1) {
        throw new RuntimeException('Las claves foráneas no están activas en la sesión.');
    }
    if ($server['session_time_zone'] !== '+00:00'
        || (int) $pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES) !== 0) {
        throw new RuntimeException('La sesión no cumple la configuración PDO/UTC requerida.');
    }

    printf(
        "%s: MySQL %s (%s); base %s; foreign_key_checks=%s; zona=%s\n",
        strtoupper($environment),
        $server['version'],
        $server['version_comment'],
        $server['database_name'],
        $server['foreign_key_checks'],
        $server['session_time_zone']
    );

    preverix_check_cross_database_isolation($pdo, $environment);
    echo "  Aislamiento: acceso a la otra base denegado.\n";

    if ($environment === 'demo') {
        preverix_check_demo_case($pdo);
    } else {
        preverix_check_real_is_empty($pdo);
    }
}

function preverix_check_cross_database_isolation(PDO $pdo, string $environment): void
{
    $otherDatabase = $environment === 'demo' ? 'preverix_real' : 'preverix_demo';

    try {
        $pdo->exec('USE `' . $otherDatabase . '`');
    } catch (PDOException $exception) {
        $mysqlError = $exception->errorInfo[1] ?? null;
        if ((int) $mysqlError === 1044) {
            return;
        }
        throw new RuntimeException('No se pudo verificar el aislamiento entre las bases.');
    }

    throw new RuntimeException('La cuenta de ' . $environment . ' puede acceder a la otra base.');
}

function preverix_check_demo_case(PDO $pdo): void
{
    $query = $pdo->prepare(
        'SELECT e.id, e.cliente, ev.pais '
        . 'FROM expediente AS e '
        . 'INNER JOIN expediente_version AS ev '
        . 'ON ev.expediente_id = e.id AND ev.id = e.version_activa_id '
        . 'WHERE e.entorno = :environment AND e.cliente = :client AND ev.pais = :country'
    );
    $query->execute([
        'environment' => 'demo',
        'client' => 'Minera Las Bambas',
        'country' => 'Perú',
    ]);
    $case = $query->fetch();

    if ($case === false) {
        throw new RuntimeException(
            'No se encontró el expediente DEMO activo de Minera Las Bambas, Perú.'
        );
    }

    printf(
        "  Expediente activo: %s; país: %s; id: %s.\n",
        $case['cliente'],
        $case['pais'],
        $case['id']
    );
}

function preverix_check_real_is_empty(PDO $pdo): void
{
    $tables = $pdo->query(
        "SELECT table_name FROM information_schema.tables "
        . "WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'"
    )->fetchAll(PDO::FETCH_COLUMN);

    if ($tables === []) {
        throw new RuntimeException('La base real no contiene las tablas del esquema.');
    }

    $rowCount = 0;
    foreach ($tables as $table) {
        $quotedTable = '`' . str_replace('`', '``', $table) . '`';
        $rowCount += (int) $pdo->query('SELECT COUNT(*) FROM ' . $quotedTable)->fetchColumn();
    }

    if ($rowCount !== 0) {
        throw new RuntimeException('La base real no está vacía: contiene ' . $rowCount . ' filas.');
    }

    printf("  Base real limpia: %d tablas sin filas.\n", count($tables));
}

function preverix_check_cli(array $arguments): int
{
    if (count($arguments) === 2 && !in_array($arguments[1], ['demo', 'real'], true)) {
        fwrite(STDERR, "Error: entorno inválido. Use únicamente \"demo\" o \"real\".\n");
        return 2;
    }
    if (count($arguments) !== 2) {
        fwrite(STDERR, "Uso: php app/check-db.php demo|real\n");
        return 2;
    }

    try {
        preverix_check_database($arguments[1]);
        echo "Comprobación de solo lectura completada.\n";
        return 0;
    } catch (InvalidArgumentException | RuntimeException $exception) {
        fwrite(STDERR, 'Error: ' . $exception->getMessage() . "\n");
        return 1;
    } catch (PDOException $exception) {
        fwrite(
            STDERR,
            'Error: falló una consulta de diagnóstico para el entorno ' . $arguments[1] . ".\n"
        );
        return 1;
    }
}

if (PHP_SAPI === 'cli' && isset($_SERVER['SCRIPT_FILENAME'])
    && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    exit(preverix_check_cli($argv));
}

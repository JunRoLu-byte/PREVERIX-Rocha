<?php

declare(strict_types=1);

/**
 * Load one environment's database settings without consulting the other
 * environment's credentials.
 *
 * @return array{database: string, host: string, port: int, username: string, password: string}
 */
function preverix_database_config(string $environment): array
{
    $databases = require __DIR__ . '/config.example.php';
    if (!isset($databases[$environment])) {
        throw new InvalidArgumentException('Entorno inválido. Use únicamente "demo" o "real".');
    }

    $envPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
    if (!is_file($envPath) || !is_readable($envPath)) {
        throw new RuntimeException('No se encuentra el archivo local .env o no se puede leer.');
    }

    $values = preverix_read_env_file($envPath);
    $settings = $databases[$environment];
    $environmentValues = [];

    foreach (['host', 'port', 'username', 'password'] as $name) {
        $key = $settings[$name . '_env'];
        if (!array_key_exists($key, $values) || $values[$key] === '') {
            throw new RuntimeException(
                'Falta el valor requerido ' . $key . ' para el entorno ' . $environment . ' en .env.'
            );
        }
        $environmentValues[$name] = $values[$key];
    }

    $otherEnvironment = $environment === 'demo' ? 'real' : 'demo';
    $otherUsernameKey = $databases[$otherEnvironment]['username_env'];
    if (isset($values[$otherUsernameKey])
        && $values[$otherUsernameKey] !== ''
        && $values[$otherUsernameKey] === $environmentValues['username']) {
        throw new RuntimeException('DEMO y real deben usar cuentas MySQL distintas.');
    }

    if (filter_var($environmentValues['host'], FILTER_VALIDATE_IP) === false
        && !preg_match('/\A[A-Za-z0-9](?:[A-Za-z0-9.-]*[A-Za-z0-9])?\z/', $environmentValues['host'])) {
        throw new RuntimeException('El host MySQL configurado para ' . $environment . ' no es válido.');
    }

    if (filter_var($environmentValues['port'], FILTER_VALIDATE_INT) === false
        || (int) $environmentValues['port'] < 1
        || (int) $environmentValues['port'] > 65535) {
        throw new RuntimeException('El puerto MySQL configurado para ' . $environment . ' no es válido.');
    }

    return [
        'database' => $settings['database'],
        'host' => $environmentValues['host'],
        'port' => (int) $environmentValues['port'],
        'username' => $environmentValues['username'],
        'password' => $environmentValues['password'],
    ];
}

/**
 * Create a PDO connection to exactly one fixed database.
 */
function preverix_db_connect(string $environment): PDO
{
    $config = preverix_database_config($environment);
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $config['host'],
        $config['port'],
        $config['database']
    );

    try {
        return new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET SESSION time_zone = '+00:00'",
        ]);
    } catch (PDOException $exception) {
        throw new RuntimeException(
            'No fue posible conectar al entorno ' . $environment
            . '. Verifique su servidor y sus credenciales locales.',
            0
        );
    }
}

/**
 * Read the simple KEY=value format used by the local .env file.
 *
 * @return array<string, string>
 */
function preverix_read_env_file(string $path): array
{
    $lines = file($path, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        throw new RuntimeException('No se pudo leer el archivo local .env.');
    }

    $values = [];
    foreach ($lines as $lineNumber => $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') {
            continue;
        }

        if (!preg_match('/^([A-Z][A-Z0-9_]*)\s*=\s*(.*)$/', $line, $matches)) {
            throw new RuntimeException(
                'Formato inválido en .env, línea ' . ($lineNumber + 1) . '. Use CLAVE=valor.'
            );
        }

        $key = $matches[1];
        $value = trim($matches[2]);
        if (strlen($value) >= 2
            && (($value[0] === '"' && substr($value, -1) === '"')
                || ($value[0] === "'" && substr($value, -1) === "'"))) {
            $value = substr($value, 1, -1);
        }
        $values[$key] = $value;
    }

    return $values;
}

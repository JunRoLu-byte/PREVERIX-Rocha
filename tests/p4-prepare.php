<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/database.php';
// Provision ONLY a separate, empty MySQL instance. No DROP or constraint bypass.
$port = getenv('PREVERIX_P4_TEST_PORT');
if (!$port || !ctype_digit($port) || in_array((int) $port, [preverix_database_config('demo')['port'], preverix_database_config('real')['port']], true)) {
    exit("Defina PREVERIX_P4_TEST_PORT con el puerto de una instancia MySQL desechable distinta de ambas bases configuradas.\n");
}
$admin = new PDO("mysql:host=127.0.0.1;port=$port;charset=utf8mb4", getenv('PREVERIX_P4_TEST_USER') ?: 'root', getenv('PREVERIX_P4_TEST_PASSWORD') ?: '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
if (str_contains(strtolower((string) $admin->query('SELECT VERSION()')->fetchColumn()), 'mariadb')
    || (int) $admin->query("SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name IN ('preverix_demo','preverix_real')")->fetchColumn() !== 0) {
    throw new RuntimeException('Se requiere MySQL con ambas bases ausentes. Nunca se borran bases existentes.');
}
function p4import(PDO $pdo, string $path): void {
    $buffer = ''; $delimiter = ';';
    foreach (file($path) as $line) {
        if (preg_match('/^DELIMITER\s+(\S+)/i', trim($line), $match)) { $delimiter = $match[1]; continue; }
        $buffer .= $line;
        if (str_ends_with(rtrim($buffer), $delimiter)) {
            $pdo->exec(substr(rtrim($buffer), 0, -strlen($delimiter)));
            $buffer = '';
        }
    }
}
$repo = dirname(__DIR__);
p4import($admin, "$repo/database/schema.sql");
p4import($admin, "$repo/database/seed.sql");
$databasePassword = bin2hex(random_bytes(20));
$operatorPassword = bin2hex(random_bytes(16));
$settings = ['PREVERIX_OPERATOR_USER' => 'admin', 'PREVERIX_OPERATOR_PASSWORD_HASH' => password_hash($operatorPassword, PASSWORD_DEFAULT)];
foreach (['demo', 'real'] as $environment) {
    $user = 'preverix_php_' . $environment;
    $account = "'$user'@'127.0.0.1'";
    $admin->exec("CREATE USER $account IDENTIFIED BY " . $admin->quote($databasePassword));
    $admin->exec("GRANT SELECT ON preverix_$environment.* TO $account");
    foreach (['expediente', 'expediente_version', 'celda_matriz'] as $table) { $admin->exec("GRANT INSERT ON preverix_$environment.$table TO $account"); }
    $admin->exec("GRANT UPDATE (version_activa_id) ON preverix_$environment.expediente TO $account");
    $prefix = 'PREVERIX_DB_' . strtoupper($environment) . '_';
    foreach (['HOST' => '127.0.0.1', 'PORT' => $port, 'USER' => $user, 'PASSWORD' => $databasePassword] as $key => $value) { $settings[$prefix . $key] = $value; }
}
p4import($admin, "$repo/database/p4-permisos.sql");
$target = "$repo/.local/p4-app";
@mkdir("$target/app", 0777, true);
foreach (glob("$repo/app/*") as $file) { if (is_file($file) && basename($file) !== 'config.php') { copy($file, "$target/app/" . basename($file)); } }
file_put_contents("$target/.env", implode("\n", array_map(static fn($key, $value) => "$key=$value", array_keys($settings), $settings)) . "\n");
file_put_contents("$repo/.local/p4-password.txt", $operatorPassword);
echo "Copia MySQL preparada en puerto $port; esquema, semilla y permisos exactos importados. Configuración y credenciales temporales solo en .local/.\n";

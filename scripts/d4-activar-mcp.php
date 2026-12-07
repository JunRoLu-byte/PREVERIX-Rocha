<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') {http_response_code(404);exit;}
require dirname(__DIR__).'/app/database.php';
// Instalación local: emplea el perfil administrativo existente, nunca su contraseña.
// No migra D3 ni concede acceso a tablas; solo actualiza vistas y prepara la cuenta MCP.
$root=dirname(__DIR__);
function adminSql(string $sql): void {
    $command=['C:/Program Files/MySQL/MySQL Server 8.4/bin/mysql.exe','--no-defaults','--login-path=preverix_backup_d4','--database=preverix_demo','--default-character-set=utf8mb4'];
    $process=proc_open($command,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
    if (!is_resource($process)) {throw new RuntimeException('No se pudo abrir el cliente MySQL.');}
    fwrite($pipes[0],$sql);fclose($pipes[0]);
    $output=stream_get_contents($pipes[1]);fclose($pipes[1]);
    $error=stream_get_contents($pipes[2]);fclose($pipes[2]);
    if (proc_close($process)!==0) {throw new RuntimeException('MySQL no pudo completar la activación MCP; revise el perfil administrativo y el esquema D4.');}
}
try {
    $path=$root.'/.env';
    if (!is_readable($path)) {throw new RuntimeException('Falta el .env local existente.');}
    $settings=preverix_read_env_file($path);
    adminSql(file_get_contents($root.'/database/migrations/dia4_002_mcp.sql'));
    if (empty($settings['PREVERIX_MCP_DEMO_USER']) && empty($settings['PREVERIX_MCP_DEMO_PASSWORD'])) {
        $user='preverix_mcp_pmv';$secret=bin2hex(random_bytes(24));
        adminSql("CREATE USER '$user'@'127.0.0.1' IDENTIFIED BY '$secret';\n"
            ."GRANT SELECT ON preverix_demo.v_preverix_mcp_cargos TO '$user'@'127.0.0.1';\n"
            ."GRANT SELECT ON preverix_demo.v_preverix_mcp_unidades TO '$user'@'127.0.0.1';\n"
            ."GRANT SELECT ON preverix_demo.v_preverix_mcp_afirmaciones TO '$user'@'127.0.0.1';\n");
        $values=['PREVERIX_MCP_DEMO_HOST'=>$settings['PREVERIX_DB_DEMO_HOST']??'127.0.0.1',
            'PREVERIX_MCP_DEMO_PORT'=>$settings['PREVERIX_DB_DEMO_PORT']??'3306',
            'PREVERIX_MCP_DEMO_USER'=>$user,'PREVERIX_MCP_DEMO_PASSWORD'=>$secret];
        $original=file_get_contents($path);
        foreach ($values as $key=>$value) {
            // Completa solo las claves MCP; preserva los demás valores y comentarios.
            if (preg_match('/^'.preg_quote($key,'/').'\s*=/m',$original)) {
                $original=preg_replace('/^'.preg_quote($key,'/').'\s*=.*$/m',$key.'='.$value,$original);
            } else {$original.="\n$key=$value";}
        }
        if (file_put_contents($path,rtrim($original)."\n",LOCK_EX)===false) {throw new RuntimeException('No se pudo guardar la configuración MCP local.');}
        echo "Cuenta MCP creada con SELECT sobre tres vistas; configuración guardada sin imprimir secretos.\n";
    } elseif (empty($settings['PREVERIX_MCP_DEMO_USER']) || empty($settings['PREVERIX_MCP_DEMO_PASSWORD'])) {
        throw new RuntimeException('Configuración MCP parcial; complete la cuenta existente sin rotar su contraseña automáticamente.');
    } else {echo "Vistas actualizadas; configuración MCP existente conservada.\n";}
} catch(Throwable $e) {fwrite(STDERR,$e->getMessage()."\n");exit(1);}

<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/api/auth.php';

$checks = 0;
function api_check(bool $condition, string $label): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException('FALLÓ: ' . $label);
    }
    $checks++;
    echo "PASS: $label\n";
}

$token = 'test-token-0123456789';
$_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . $token;
api_check(preverix_api_authorization_header() === 'Bearer ' . $token, 'Lee Authorization de HTTP_AUTHORIZATION');
unset($_SERVER['HTTP_AUTHORIZATION']);
$_SERVER['REDIRECT_HTTP_AUTHORIZATION'] = 'Bearer ' . $token;
api_check(preverix_api_authorization_header() === 'Bearer ' . $token, 'Lee Authorization reenviado por CGI');
unset($_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
api_check(preverix_api_authorization_is_valid('Bearer ' . $token, $token), 'Acepta Bearer con token exacto');
api_check(preverix_api_authorization_is_valid('bearer ' . $token, $token), 'El esquema Bearer no distingue mayúsculas');
api_check(!preverix_api_authorization_is_valid(null, $token), 'Rechaza Authorization ausente');
api_check(!preverix_api_authorization_is_valid('Basic ' . $token, $token), 'Rechaza otro esquema de autenticación');
api_check(!preverix_api_authorization_is_valid('Bearer token-incorrecto', $token), 'Rechaza un token distinto');
api_check(!preverix_api_authorization_is_valid('Bearer ' . $token . ' extra', $token), 'Rechaza tokens con contenido adicional');
api_check(!preverix_api_authorization_is_valid('Bearer ' . $token, ''), 'Falla cerrado si no hay token configurado');

echo "$checks comprobaciones de autenticación correctas.\n";

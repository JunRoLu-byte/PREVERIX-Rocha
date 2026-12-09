<?php

declare(strict_types=1);

function preverix_api_authorization_header(): ?string
{
    foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION'] as $serverKey) {
        $header = $_SERVER[$serverKey] ?? null;
        if (is_string($header) && $header !== '') {
            return $header;
        }
    }

    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        if (is_array($headers)) {
            foreach ($headers as $name => $value) {
                if (is_string($name) && strcasecmp($name, 'Authorization') === 0 && is_string($value)) {
                    return $value;
                }
            }
        }
    }

    return null;
}

function preverix_api_authorization_is_valid(mixed $authorization, string $configuredToken): bool
{
    if ($configuredToken === '' || !is_string($authorization)) {
        return false;
    }

    if (preg_match('/\ABearer[ \t]+([^\s,]+)\z/i', trim($authorization), $matches) !== 1) {
        return false;
    }

    return hash_equals($configuredToken, $matches[1]);
}

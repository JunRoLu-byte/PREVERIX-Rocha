<?php

declare(strict_types=1);

return [
    'demo' => [
        'database' => 'preverix_demo',
        'host_env' => 'PREVERIX_DB_DEMO_HOST',
        'port_env' => 'PREVERIX_DB_DEMO_PORT',
        'username_env' => 'PREVERIX_DB_DEMO_USER',
        'password_env' => 'PREVERIX_DB_DEMO_PASSWORD',
    ],
    'real' => [
        'database' => 'preverix_real',
        'host_env' => 'PREVERIX_DB_REAL_HOST',
        'port_env' => 'PREVERIX_DB_REAL_PORT',
        'username_env' => 'PREVERIX_DB_REAL_USER',
        'password_env' => 'PREVERIX_DB_REAL_PASSWORD',
    ],
];
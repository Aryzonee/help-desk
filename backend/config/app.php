<?php

declare(strict_types=1);

/**
 * Configurações da aplicação.
 * Em produção, sobrescreva via variáveis de ambiente (getenv).
 */

$root = dirname(__DIR__);

date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'America/Sao_Paulo');

return [
    'app' => [
        'name' => 'Help Desk API',
        'env'  => getenv('APP_ENV') ?: 'dev',
        'debug' => (getenv('APP_DEBUG') ?: 'true') === 'true',
    ],

    'database' => [
        'host'     => getenv('DB_HOST') ?: '127.0.0.1',
        'port'     => (int) (getenv('DB_PORT') ?: 3306),
        'name'     => getenv('DB_NAME') ?: 'help_desk',
        'username' => getenv('DB_USER') ?: 'root',
        'password' => getenv('DB_PASS') ?: '',
        'charset'  => 'utf8mb4',
    ],

    'jwt' => [
        'secret'      => getenv('JWT_SECRET') ?: 'change-me-in-production-please-use-a-long-random-string',
        'issuer'      => getenv('JWT_ISSUER') ?: 'help-desk-api',
        'audience'    => getenv('JWT_AUDIENCE') ?: 'help-desk-portal',
        'access_ttl'  => (int) (getenv('JWT_ACCESS_TTL') ?: 3600),      // 1 hora
        'refresh_ttl' => (int) (getenv('JWT_REFRESH_TTL') ?: 604800),   // 7 dias
    ],

    'storage' => [
        'upload_dir' => getenv('UPLOAD_DIR') ?: $root . '/storage/uploads',
        'max_size'   => (int) (getenv('UPLOAD_MAX_SIZE') ?: 10485760), // 10 MB
    ],

    'cors' => [
        'allowed_origins' => [
            getenv('CORS_ORIGIN') ?: 'http://localhost:4200',
        ],
    ],
];

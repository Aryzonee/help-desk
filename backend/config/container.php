<?php

declare(strict_types=1);

use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Auth\JwtService;
use App\ApplicationBase\Database\Database;
use App\ApplicationBase\Database\DatabaseInterface;
use App\ApplicationBase\Security\PasswordHasher;
use App\Modules\Attachment\Infra\LocalFileStorage;
use Psr\Container\ContainerInterface;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use Psr\Log\LoggerInterface;

return [
    'settings' => fn (): array => require __DIR__ . '/app.php',

    DatabaseInterface::class => fn (): DatabaseInterface => Database::connection(),

    LoggerInterface::class => function (ContainerInterface $c): LoggerInterface {
        $settings = $c->get('settings');
        $logger = new Logger('help-desk');
        $level = $settings['app']['debug'] ? Level::Debug : Level::Info;
        $logger->pushHandler(new StreamHandler(dirname(__DIR__) . '/var/logs/app.log', $level));
        return $logger;
    },

    AuditLogger::class => fn (ContainerInterface $c): AuditLogger => new AuditLogger($c->get(DatabaseInterface::class)),

    JwtService::class => function (ContainerInterface $c): JwtService {
        $jwt = $c->get('settings')['jwt'];
        return new JwtService(
            $jwt['secret'],
            $jwt['issuer'],
            $jwt['audience'],
            $jwt['access_ttl'],
            $jwt['refresh_ttl'],
        );
    },

    PasswordHasher::class => fn (): PasswordHasher => new PasswordHasher(),

    LocalFileStorage::class => fn (ContainerInterface $c): LocalFileStorage => new LocalFileStorage($c->get('settings')['storage']['upload_dir']),
];

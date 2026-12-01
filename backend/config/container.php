<?php

declare(strict_types=1);

use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Auth\JwtService;
use App\ApplicationBase\Database\PdoDatabase;
use App\ApplicationBase\Database\DatabaseInterface;
use App\ApplicationBase\Security\PasswordHasher;
use App\Modules\Attachment\Domain\AttachmentRepository;
use App\Modules\Attachment\Infra\LocalFileStorage;
use App\Modules\Attachment\Infra\PdoAttachmentRepository;
use App\Modules\Category\Domain\CategoryRepository;
use App\Modules\Category\Infra\PdoCategoryRepository;
use App\Modules\Customer\Domain\CustomerRepository;
use App\Modules\Customer\Infra\PdoCustomerRepository;
use App\Modules\Dashboard\Domain\DashboardRepository;
use App\Modules\Dashboard\Infra\PdoDashboardRepository;
use App\Modules\Report\Domain\ReportRepository;
use App\Modules\Report\Infra\PdoReportRepository;
use App\Modules\Ticket\Domain\TicketHistoryRepository;
use App\Modules\Ticket\Domain\TicketRepository;
use App\Modules\Ticket\Infra\PdoTicketHistoryRepository;
use App\Modules\Ticket\Infra\PdoTicketRepository;
use App\Modules\User\Domain\UserRepository;
use App\Modules\User\Infra\PdoUserRepository;
use Psr\Container\ContainerInterface;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use Psr\Log\LoggerInterface;

return [
    'settings' => fn (): array => require __DIR__ . '/app.php',

    // ------------------------------------------------------------------ Infra
    DatabaseInterface::class => function (ContainerInterface $c): DatabaseInterface {
        $config = $c->get('settings')['database'];
        return new PdoDatabase($config);
    },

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

    // ------------------------------------------------------- Repository maps
    UserRepository::class              => fn (ContainerInterface $c): UserRepository => new PdoUserRepository($c->get(DatabaseInterface::class)),
    CustomerRepository::class          => fn (ContainerInterface $c): CustomerRepository => new PdoCustomerRepository($c->get(DatabaseInterface::class)),
    CategoryRepository::class          => fn (ContainerInterface $c): CategoryRepository => new PdoCategoryRepository($c->get(DatabaseInterface::class)),
    TicketRepository::class            => fn (ContainerInterface $c): TicketRepository => new PdoTicketRepository($c->get(DatabaseInterface::class)),
    TicketHistoryRepository::class     => fn (ContainerInterface $c): TicketHistoryRepository => new PdoTicketHistoryRepository($c->get(DatabaseInterface::class)),
    DashboardRepository::class         => fn (ContainerInterface $c): DashboardRepository => new PdoDashboardRepository($c->get(DatabaseInterface::class)),
    ReportRepository::class            => fn (ContainerInterface $c): ReportRepository => new PdoReportRepository($c->get(DatabaseInterface::class)),
    AttachmentRepository::class        => fn (ContainerInterface $c): AttachmentRepository => new PdoAttachmentRepository($c->get(DatabaseInterface::class)),
];

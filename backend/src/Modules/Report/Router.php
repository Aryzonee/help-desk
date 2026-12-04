<?php

declare(strict_types=1);

namespace App\Modules\Report;

use App\ApplicationBase\Middleware\AuthMiddleware;
use App\ApplicationBase\Middleware\DTOBuilder;
use App\ApplicationBase\Middleware\PermissionMiddleware;
use App\Modules\Report\Application\ExportCsv\ExportCsvController;
use App\Modules\Report\Application\Generate\GenerateController;
use App\Modules\Report\Application\Generate\ReportDTO;
use Psr\Container\ContainerInterface;
use Slim\Routing\RouteCollectorProxy;

final class Router
{
    public static function register(RouteCollectorProxy $group, ContainerInterface $container): void
    {
        $group->group('/reports', function (RouteCollectorProxy $app): void {
            $app->get('', [GenerateController::class, 'run'])
                ->add(new DTOBuilder(ReportDTO::class));

            $app->get('/export.csv', [ExportCsvController::class, 'run'])
                ->add(new DTOBuilder(ReportDTO::class));
        })
            ->add(new PermissionMiddleware('admin', 'analyst'))
            ->add($container->get(AuthMiddleware::class));
    }
}

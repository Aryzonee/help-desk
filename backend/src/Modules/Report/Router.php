<?php

declare(strict_types=1);

namespace App\Modules\Report;

use App\ApplicationBase\Middleware\AuthMiddleware;
use App\ApplicationBase\Middleware\PermissionMiddleware;
use App\Modules\Report\Application\ExportCsv\ExportCsvController;
use App\Modules\Report\Application\Generate\GenerateReportController;
use Psr\Container\ContainerInterface;
use Slim\Routing\RouteCollectorProxy;

/**
 * Rotas exclusivas do módulo Report (admin/analista).
 */
final class Router
{
    public static function register(RouteCollectorProxy $group, ContainerInterface $container): void
    {
        $group->group('/reports', function (RouteCollectorProxy $g): void {
            $g->get('', [GenerateReportController::class, '__invoke']);
            $g->get('/export.csv', [ExportCsvController::class, '__invoke']);
        })
            ->add(new PermissionMiddleware('admin', 'analyst'))
            ->add($container->get(AuthMiddleware::class));
    }
}
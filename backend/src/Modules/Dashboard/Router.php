<?php

declare(strict_types=1);

namespace App\Modules\Dashboard;

use App\ApplicationBase\Middleware\AuthMiddleware;
use App\ApplicationBase\Middleware\PermissionMiddleware;
use App\Modules\Dashboard\Application\Indicators\IndicatorsController;
use Psr\Container\ContainerInterface;
use Slim\Routing\RouteCollectorProxy;

/**
 * Rotas exclusivas do módulo Dashboard.
 */
final class Router
{
    public static function register(RouteCollectorProxy $group, ContainerInterface $container): void
    {
        $group->group('/dashboard', function (RouteCollectorProxy $g): void {
            $g->get('/indicators', [IndicatorsController::class, '__invoke']);
        })
            ->add(new PermissionMiddleware('admin', 'analyst'))
            ->add($container->get(AuthMiddleware::class));
    }
}
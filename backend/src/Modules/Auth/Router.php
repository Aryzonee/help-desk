<?php

declare(strict_types=1);

namespace App\Modules\Auth;

use App\ApplicationBase\Middleware\AuthMiddleware;
use App\ApplicationBase\Middleware\DTOBuilder;
use App\Modules\Auth\Application\Login\LoginController;
use App\Modules\Auth\Application\Login\LoginDTO;
use App\Modules\Auth\Application\Me\MeController;
use App\Modules\Auth\Application\Refresh\RefreshController;
use App\Modules\Auth\Application\Refresh\RefreshDTO;
use Psr\Container\ContainerInterface;
use Slim\Routing\RouteCollectorProxy;

final class Router
{
    public static function register(RouteCollectorProxy $group, ContainerInterface $container): void
    {
        $group->group('/auth', function (RouteCollectorProxy $app) use ($container): void {
            $app->post('/login', [LoginController::class, 'run'])
                ->add(new DTOBuilder(LoginDTO::class));

            $app->post('/refresh', [RefreshController::class, 'run'])
                ->add(new DTOBuilder(RefreshDTO::class));

            $app->get('/me', [MeController::class, 'run'])
                ->add($container->get(AuthMiddleware::class));
        });
    }
}

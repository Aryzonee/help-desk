<?php

declare(strict_types=1);

namespace App\Modules\Auth;

use App\ApplicationBase\Middleware\AuthMiddleware;
use App\Modules\Auth\Application\Login\LoginController;
use App\Modules\Auth\Application\Me\GetMeController;
use App\Modules\Auth\Application\Refresh\RefreshController;
use Psr\Container\ContainerInterface;
use Slim\Routing\RouteCollectorProxy;

/**
 * Rotas exclusivas do módulo Auth.
 */
final class Router
{
    public static function register(RouteCollectorProxy $group, ContainerInterface $container): void
    {
        $auth = $group->group('/auth', function (RouteCollectorProxy $g) use ($container): void {
            // Públicas
            $g->post('/login', [LoginController::class, '__invoke']);
            $g->post('/refresh', [RefreshController::class, '__invoke']);

            // Autenticada
            $g->get('/me', [GetMeController::class, '__invoke'])
                ->add($container->get(AuthMiddleware::class));
        });
    }
}
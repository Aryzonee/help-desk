<?php

declare(strict_types=1);

namespace App\Modules\User;

use App\ApplicationBase\Middleware\AuthMiddleware;
use App\ApplicationBase\Middleware\PermissionMiddleware;
use App\Modules\User\Application\Activate\ActivateUserController;
use App\Modules\User\Application\Create\CreateUserController;
use App\Modules\User\Application\Delete\DeleteUserController;
use App\Modules\User\Application\GetById\GetUserByIdController;
use App\Modules\User\Application\Search\SearchUsersController;
use App\Modules\User\Application\Update\UpdateUserController;
use Psr\Container\ContainerInterface;
use Slim\Routing\RouteCollectorProxy;

/**
 * Rotas exclusivas do módulo User (somente admin).
 */
final class Router
{
    public static function register(RouteCollectorProxy $group, ContainerInterface $container): void
    {
        $group->group('/users', function (RouteCollectorProxy $g) use ($container): void {
            $admin = new PermissionMiddleware('admin');

            // analista lista só analistas ativos (id/nome) para atribuir chamados — ver SearchUsersUseCase
            $g->get('', [SearchUsersController::class, '__invoke'])->add(new PermissionMiddleware('admin', 'analyst'));
            $g->post('', [CreateUserController::class, '__invoke'])->add($admin);
            $g->get('/{id:[0-9]+}', [GetUserByIdController::class, '__invoke'])->add($admin);
            $g->put('/{id:[0-9]+}', [UpdateUserController::class, '__invoke'])->add($admin);
            $g->delete('/{id:[0-9]+}', [DeleteUserController::class, '__invoke'])->add($admin);
            $g->post('/{id:[0-9]+}/activate', [ActivateUserController::class, '__invoke'])->add($admin);
        })
            ->add($container->get(AuthMiddleware::class));
    }
}
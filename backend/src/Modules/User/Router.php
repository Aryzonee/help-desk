<?php

declare(strict_types=1);

namespace App\Modules\User;

use App\ApplicationBase\DTO\IdDTO;
use App\ApplicationBase\Middleware\AuthMiddleware;
use App\ApplicationBase\Middleware\DTOBuilder;
use App\ApplicationBase\Middleware\PermissionMiddleware;
use App\Modules\User\Application\Activate\ActivateController;
use App\Modules\User\Application\Create\CreateController;
use App\Modules\User\Application\Create\CreateDTO;
use App\Modules\User\Application\Delete\DeleteController;
use App\Modules\User\Application\GetById\GetByIdController;
use App\Modules\User\Application\Search\SearchController;
use App\Modules\User\Application\Search\SearchDTO;
use App\Modules\User\Application\Update\UpdateController;
use App\Modules\User\Application\Update\UpdateDTO;
use Psr\Container\ContainerInterface;
use Slim\Routing\RouteCollectorProxy;

final class Router
{
    public static function register(RouteCollectorProxy $group, ContainerInterface $container): void
    {
        $group->group('/users', function (RouteCollectorProxy $app): void {
            $admin = new PermissionMiddleware('admin');

            $app->get('', [SearchController::class, 'run'])
                ->add(new DTOBuilder(SearchDTO::class))
                ->add(new PermissionMiddleware('admin', 'analyst'));

            $app->post('', [CreateController::class, 'run'])
                ->add(new DTOBuilder(CreateDTO::class))
                ->add($admin);

            $app->get('/{id:[0-9]+}', [GetByIdController::class, 'run'])
                ->add(new DTOBuilder(IdDTO::class))
                ->add($admin);

            $app->put('/{id:[0-9]+}', [UpdateController::class, 'run'])
                ->add(new DTOBuilder(UpdateDTO::class))
                ->add($admin);

            $app->delete('/{id:[0-9]+}', [DeleteController::class, 'run'])
                ->add(new DTOBuilder(IdDTO::class))
                ->add($admin);

            $app->post('/{id:[0-9]+}/activate', [ActivateController::class, 'run'])
                ->add(new DTOBuilder(IdDTO::class))
                ->add($admin);
        })
            ->add($container->get(AuthMiddleware::class));
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Category;

use App\ApplicationBase\DTO\IdDTO;
use App\ApplicationBase\Middleware\AuthMiddleware;
use App\ApplicationBase\Middleware\DTOBuilder;
use App\ApplicationBase\Middleware\PermissionMiddleware;
use App\Modules\Category\Application\Activate\ActivateController;
use App\Modules\Category\Application\Create\CreateController;
use App\Modules\Category\Application\Create\CreateDTO;
use App\Modules\Category\Application\Delete\DeleteController;
use App\Modules\Category\Application\GetById\GetByIdController;
use App\Modules\Category\Application\Search\SearchController;
use App\Modules\Category\Application\Search\SearchDTO;
use App\Modules\Category\Application\Update\UpdateController;
use App\Modules\Category\Application\Update\UpdateDTO;
use Psr\Container\ContainerInterface;
use Slim\Routing\RouteCollectorProxy;

final class Router
{
    public static function register(RouteCollectorProxy $group, ContainerInterface $container): void
    {
        $read  = new PermissionMiddleware('admin', 'analyst', 'customer');
        $write = new PermissionMiddleware('admin');

        $group->group('/categories', function (RouteCollectorProxy $app) use ($read, $write): void {
            $app->get('', [SearchController::class, 'run'])
                ->add(new DTOBuilder(SearchDTO::class))
                ->add($read);

            $app->post('', [CreateController::class, 'run'])
                ->add(new DTOBuilder(CreateDTO::class))
                ->add($write);

            $app->get('/{id:[0-9]+}', [GetByIdController::class, 'run'])
                ->add(new DTOBuilder(IdDTO::class))
                ->add($read);

            $app->put('/{id:[0-9]+}', [UpdateController::class, 'run'])
                ->add(new DTOBuilder(UpdateDTO::class))
                ->add($write);

            $app->delete('/{id:[0-9]+}', [DeleteController::class, 'run'])
                ->add(new DTOBuilder(IdDTO::class))
                ->add($write);

            $app->post('/{id:[0-9]+}/activate', [ActivateController::class, 'run'])
                ->add(new DTOBuilder(IdDTO::class))
                ->add($write);
        })->add($container->get(AuthMiddleware::class));
    }
}

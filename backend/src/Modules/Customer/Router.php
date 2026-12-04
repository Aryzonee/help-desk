<?php

declare(strict_types=1);

namespace App\Modules\Customer;

use App\ApplicationBase\DTO\IdDTO;
use App\ApplicationBase\Middleware\AuthMiddleware;
use App\ApplicationBase\Middleware\DTOBuilder;
use App\ApplicationBase\Middleware\PermissionMiddleware;
use App\Modules\Customer\Application\Activate\ActivateController;
use App\Modules\Customer\Application\Create\CreateController;
use App\Modules\Customer\Application\Create\CreateDTO;
use App\Modules\Customer\Application\Delete\DeleteController;
use App\Modules\Customer\Application\GetById\GetByIdController;
use App\Modules\Customer\Application\Search\SearchController;
use App\Modules\Customer\Application\Search\SearchDTO;
use App\Modules\Customer\Application\Update\UpdateController;
use App\Modules\Customer\Application\Update\UpdateDTO;
use Psr\Container\ContainerInterface;
use Slim\Routing\RouteCollectorProxy;

final class Router
{
    public static function register(RouteCollectorProxy $group, ContainerInterface $container): void
    {
        $group->group('/customers', function (RouteCollectorProxy $app): void {
            $app->get('', [SearchController::class, 'run'])
                ->add(new DTOBuilder(SearchDTO::class));

            $app->post('', [CreateController::class, 'run'])
                ->add(new DTOBuilder(CreateDTO::class));

            $app->get('/{id:[0-9]+}', [GetByIdController::class, 'run'])
                ->add(new DTOBuilder(IdDTO::class));

            $app->put('/{id:[0-9]+}', [UpdateController::class, 'run'])
                ->add(new DTOBuilder(UpdateDTO::class));

            $app->delete('/{id:[0-9]+}', [DeleteController::class, 'run'])
                ->add(new DTOBuilder(IdDTO::class));

            $app->post('/{id:[0-9]+}/activate', [ActivateController::class, 'run'])
                ->add(new DTOBuilder(IdDTO::class));
        })
            ->add(new PermissionMiddleware('admin', 'analyst'))
            ->add($container->get(AuthMiddleware::class));
    }
}

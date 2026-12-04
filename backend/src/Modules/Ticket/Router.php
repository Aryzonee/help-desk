<?php

declare(strict_types=1);

namespace App\Modules\Ticket;

use App\ApplicationBase\DTO\IdDTO;
use App\ApplicationBase\Middleware\AuthMiddleware;
use App\ApplicationBase\Middleware\DTOBuilder;
use App\ApplicationBase\Middleware\PermissionMiddleware;
use App\Modules\Ticket\Application\Assign\AssignController;
use App\Modules\Ticket\Application\Assign\AssignDTO;
use App\Modules\Ticket\Application\Close\CloseController;
use App\Modules\Ticket\Application\Comment\CommentController;
use App\Modules\Ticket\Application\Comment\CommentDTO;
use App\Modules\Ticket\Application\Create\CreateController;
use App\Modules\Ticket\Application\Create\CreateDTO;
use App\Modules\Ticket\Application\GetById\GetByIdController;
use App\Modules\Ticket\Application\Search\SearchController;
use App\Modules\Ticket\Application\Search\SearchDTO;
use App\Modules\Ticket\Application\Update\UpdateController;
use App\Modules\Ticket\Application\Update\UpdateDTO;
use Psr\Container\ContainerInterface;
use Slim\Routing\RouteCollectorProxy;

final class Router
{
    public static function register(RouteCollectorProxy $group, ContainerInterface $container): void
    {
        $group->group('/tickets', function (RouteCollectorProxy $app): void {
            $app->get('', [SearchController::class, 'run'])
                ->add(new DTOBuilder(SearchDTO::class));

            $app->post('', [CreateController::class, 'run'])
                ->add(new DTOBuilder(CreateDTO::class));

            $app->get('/{id:[0-9]+}', [GetByIdController::class, 'run'])
                ->add(new DTOBuilder(IdDTO::class));

            $app->put('/{id:[0-9]+}', [UpdateController::class, 'run'])
                ->add(new DTOBuilder(UpdateDTO::class));

            $app->post('/{id:[0-9]+}/close', [CloseController::class, 'run'])
                ->add(new DTOBuilder(IdDTO::class));

            $app->post('/{id:[0-9]+}/assign', [AssignController::class, 'run'])
                ->add(new DTOBuilder(AssignDTO::class))
                ->add(new PermissionMiddleware('admin', 'analyst'));

            $app->post('/{id:[0-9]+}/comments', [CommentController::class, 'run'])
                ->add(new DTOBuilder(CommentDTO::class));
        })->add($container->get(AuthMiddleware::class));
    }
}

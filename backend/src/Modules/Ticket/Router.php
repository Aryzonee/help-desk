<?php

declare(strict_types=1);

namespace App\Modules\Ticket;

use App\ApplicationBase\Middleware\AuthMiddleware;
use App\ApplicationBase\Middleware\PermissionMiddleware;
use App\Modules\Ticket\Application\Assign\AssignTicketController;
use App\Modules\Ticket\Application\Close\CloseTicketController;
use App\Modules\Ticket\Application\Comment\CommentTicketController;
use App\Modules\Ticket\Application\Create\CreateTicketController;
use App\Modules\Ticket\Application\GetById\GetTicketController;
use App\Modules\Ticket\Application\Search\SearchTicketsController;
use App\Modules\Ticket\Application\Update\UpdateTicketController;
use Psr\Container\ContainerInterface;
use Slim\Routing\RouteCollectorProxy;

/**
 * Rotas exclusivas do módulo Ticket.
 */
final class Router
{
    public static function register(RouteCollectorProxy $group, ContainerInterface $container): void
    {
        $group->group('/tickets', function (RouteCollectorProxy $g) use ($container): void {
            $g->get('', [SearchTicketsController::class, '__invoke']);
            $g->post('', [CreateTicketController::class, '__invoke']);
            $g->get('/{id:[0-9]+}', [GetTicketController::class, '__invoke']);
            $g->put('/{id:[0-9]+}', [UpdateTicketController::class, '__invoke']);
            $g->post('/{id:[0-9]+}/close', [CloseTicketController::class, '__invoke']);
            $g->post('/{id:[0-9]+}/assign', [AssignTicketController::class, '__invoke'])
                ->add(new PermissionMiddleware('admin', 'analyst'));
            $g->post('/{id:[0-9]+}/comments', [CommentTicketController::class, '__invoke']);
        })->add($container->get(AuthMiddleware::class));
    }
}
<?php

declare(strict_types=1);

namespace App\Config;

use App\Modules\Attachment\Router as AttachmentRouter;
use App\Modules\Auth\Router as AuthRouter;
use App\Modules\Category\Router as CategoryRouter;
use App\Modules\Customer\Router as CustomerRouter;
use App\Modules\Dashboard\Router as DashboardRouter;
use App\Modules\Report\Router as ReportRouter;
use App\Modules\Ticket\Router as TicketRouter;
use App\Modules\User\Router as UserRouter;
use Psr\Container\ContainerInterface;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

/**
 * Registra o health check e agrega as rotas de cada módulo sob /api.
 */
final class Routes
{
    public static function register(App $app, ContainerInterface $container): void
    {
        $app->get('/health', function (\Psr\Http\Message\ServerRequestInterface $request, \Psr\Http\Message\ResponseInterface $response) {
            $response->getBody()->write((string) json_encode(['status' => 'ok', 'service' => 'help-desk-api'], JSON_UNESCAPED_UNICODE));

            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(200);
        });

        $app->group('/api', function (RouteCollectorProxy $group) use ($container): void {
            AuthRouter::register($group, $container);
            UserRouter::register($group, $container);
            CustomerRouter::register($group, $container);
            CategoryRouter::register($group, $container);
            TicketRouter::register($group, $container);
            DashboardRouter::register($group, $container);
            ReportRouter::register($group, $container);
            AttachmentRouter::register($group, $container);
        });
    }
}

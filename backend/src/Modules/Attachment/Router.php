<?php

declare(strict_types=1);

namespace App\Modules\Attachment;

use App\ApplicationBase\DTO\IdDTO;
use App\ApplicationBase\Middleware\AuthMiddleware;
use App\ApplicationBase\Middleware\DTOBuilder;
use App\Modules\Attachment\Application\Download\DownloadController;
use App\Modules\Attachment\Application\ListByTicket\ListByTicketController;
use App\Modules\Attachment\Application\ListByTicket\ListByTicketDTO;
use App\Modules\Attachment\Application\Upload\UploadController;
use App\Modules\Attachment\Application\Upload\UploadDTO;
use Psr\Container\ContainerInterface;
use Slim\Routing\RouteCollectorProxy;

final class Router
{
    public static function register(RouteCollectorProxy $group, ContainerInterface $container): void
    {
        $group->group('', function (RouteCollectorProxy $app): void {
            $app->post('/attachments', [UploadController::class, 'run'])
                ->add(new DTOBuilder(UploadDTO::class));

            $app->get('/attachments/{id:[0-9]+}/download', [DownloadController::class, 'run'])
                ->add(new DTOBuilder(IdDTO::class));

            $app->get('/tickets/{ticketId:[0-9]+}/attachments', [ListByTicketController::class, 'run'])
                ->add(new DTOBuilder(ListByTicketDTO::class));
        })->add($container->get(AuthMiddleware::class));
    }
}

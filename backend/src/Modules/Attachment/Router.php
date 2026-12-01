<?php

declare(strict_types=1);

namespace App\Modules\Attachment;

use App\ApplicationBase\Middleware\AuthMiddleware;
use App\Modules\Attachment\Application\Download\DownloadAttachmentController;
use App\Modules\Attachment\Application\ListByTicket\ListAttachmentsController;
use App\Modules\Attachment\Application\Upload\UploadAttachmentController;
use Psr\Container\ContainerInterface;
use Slim\Routing\RouteCollectorProxy;

/**
 * Rotas exclusivas do módulo Attachment.
 */
final class Router
{
    public static function register(RouteCollectorProxy $group, ContainerInterface $container): void
    {
        $group->group('', function (RouteCollectorProxy $g): void {
            $g->post('/attachments', [UploadAttachmentController::class, '__invoke']);
            $g->get('/attachments/{id:[0-9]+}/download', [DownloadAttachmentController::class, '__invoke']);
            // Listagem dos anexos de um chamado (rota exposta também pelo módulo Ticket)
            $g->get('/tickets/{ticketId:[0-9]+}/attachments', [ListAttachmentsController::class, '__invoke']);
        })->add($container->get(AuthMiddleware::class));
    }
}
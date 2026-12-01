<?php

declare(strict_types=1);

namespace App\Modules\Category;

use App\ApplicationBase\Middleware\AuthMiddleware;
use App\ApplicationBase\Middleware\PermissionMiddleware;
use App\Modules\Category\Application\Activate\ActivateCategoryController;
use App\Modules\Category\Application\Create\CreateCategoryController;
use App\Modules\Category\Application\Delete\DeleteCategoryController;
use App\Modules\Category\Application\GetById\GetCategoryByIdController;
use App\Modules\Category\Application\Search\SearchCategoriesController;
use App\Modules\Category\Application\Update\UpdateCategoryController;
use Psr\Container\ContainerInterface;
use Slim\Routing\RouteCollectorProxy;

/**
 * Rotas exclusivas do módulo Category.
 * Leitura: admin/analista/customer. Escrita: admin.
 */
final class Router
{
    public static function register(RouteCollectorProxy $group, ContainerInterface $container): void
    {
        $read  = new PermissionMiddleware('admin', 'analyst', 'customer');
        $write = new PermissionMiddleware('admin');

        $group->group('/categories', function (RouteCollectorProxy $g) use ($container, $read, $write): void {
            $g->get('', [SearchCategoriesController::class, '__invoke'])->add($read);
            $g->post('', [CreateCategoryController::class, '__invoke'])->add($write);
            $g->get('/{id:[0-9]+}', [GetCategoryByIdController::class, '__invoke'])->add($read);
            $g->put('/{id:[0-9]+}', [UpdateCategoryController::class, '__invoke'])->add($write);
            $g->delete('/{id:[0-9]+}', [DeleteCategoryController::class, '__invoke'])->add($write);
            $g->post('/{id:[0-9]+}/activate', [ActivateCategoryController::class, '__invoke'])->add($write);
        })->add($container->get(AuthMiddleware::class));
    }
}
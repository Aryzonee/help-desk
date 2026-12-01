<?php

declare(strict_types=1);

namespace App\Modules\Customer;

use App\ApplicationBase\Middleware\AuthMiddleware;
use App\ApplicationBase\Middleware\PermissionMiddleware;
use App\Modules\Customer\Application\Activate\ActivateCustomerController;
use App\Modules\Customer\Application\Create\CreateCustomerController;
use App\Modules\Customer\Application\Delete\DeleteCustomerController;
use App\Modules\Customer\Application\GetById\GetCustomerByIdController;
use App\Modules\Customer\Application\Search\SearchCustomersController;
use App\Modules\Customer\Application\Update\UpdateCustomerController;
use Psr\Container\ContainerInterface;
use Slim\Routing\RouteCollectorProxy;

/**
 * Rotas exclusivas do módulo Customer (somente admin/analista).
 */
final class Router
{
    public static function register(RouteCollectorProxy $group, ContainerInterface $container): void
    {
        $group->group('/customers', function (RouteCollectorProxy $g) use ($container): void {
            $g->get('', [SearchCustomersController::class, '__invoke']);
            $g->post('', [CreateCustomerController::class, '__invoke']);
            $g->get('/{id:[0-9]+}', [GetCustomerByIdController::class, '__invoke']);
            $g->put('/{id:[0-9]+}', [UpdateCustomerController::class, '__invoke']);
            $g->delete('/{id:[0-9]+}', [DeleteCustomerController::class, '__invoke']);
            $g->post('/{id:[0-9]+}/activate', [ActivateCustomerController::class, '__invoke']);
        })
            ->add(new PermissionMiddleware('admin', 'analyst'))
            ->add($container->get(AuthMiddleware::class));
    }
}
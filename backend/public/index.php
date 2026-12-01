<?php

declare(strict_types=1);

use App\ApplicationBase\Middleware\CorsMiddleware;
use App\ApplicationBase\Middleware\ErrorHandlerMiddleware;
use App\Config\Routes;
use DI\Bridge\Slim\Bridge;
use DI\ContainerBuilder;
use Psr\Log\LoggerInterface;

require __DIR__ . '/../vendor/autoload.php';

$containerBuilder = new ContainerBuilder();
$containerBuilder->addDefinitions(__DIR__ . '/../config/container.php');

if (($_ENV['APP_DEBUG'] ?? 'true') === 'false') {
    $containerBuilder->enableCompilation(__DIR__ . '/../var/cache');
}

$container = $containerBuilder->build();

$app = Bridge::create($container);

/*
 * Ordem dos middleware no Slim é LIFO (o ÚLTIMO adicionado é o mais externo).
 * Execução: ErrorHandler -> Cors -> BodyParsing -> Routing
 */
$app->addRoutingMiddleware();
$app->addBodyParsingMiddleware();
$app->add(new CorsMiddleware($container->get('settings')['cors']['allowed_origins']));
$app->add(new ErrorHandlerMiddleware($container->get(LoggerInterface::class), $container->get('settings')['app']['debug']));

Routes::register($app, $container);

$app->run();

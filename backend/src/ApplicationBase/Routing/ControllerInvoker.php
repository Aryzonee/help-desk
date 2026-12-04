<?php

declare(strict_types=1);

namespace App\ApplicationBase\Routing;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\Middleware\DTOBuilder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Interfaces\InvocationStrategyInterface;

final class ControllerInvoker implements InvocationStrategyInterface
{
    public function __invoke(
        callable $callable,
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $routeArguments,
    ): ResponseInterface {
        if (is_array($callable) && $callable[0] instanceof ControllerAbstract) {
            $callable[0]->setHttpContext($request, $response);
            $dto = $request->getAttribute(DTOBuilder::DTO_ATTRIBUTE);

            return $dto === null ? $callable() : $callable($dto);
        }

        return $callable($request, $response, $routeArguments);
    }
}

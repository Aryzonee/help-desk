<?php

declare(strict_types=1);

namespace App\ApplicationBase\Middleware;

use App\ApplicationBase\Exceptions\ApiException;
use App\ApplicationBase\Response\ApiResponse;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Psr\Log\LoggerInterface;

/**
 * Tratamento global de exceções (middleware mais externo).
 *
 * - ApiException e derivadas  -> JSON com status/mensagem adequados
 * - Qualquer outra exceção    -> JSON 500 e log do erro
 */
final class ErrorHandlerMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly bool $debug = false,
    ) {
    }

    public function process(Request $request, Handler $handler): Response
    {
        try {
            return $handler->handle($request);
        } catch (ApiException $exception) {
            return ApiResponse::error(
                $this->newResponse(),
                $exception->getMessage(),
                $exception->getStatusCode(),
                $exception->getErrors(),
            );
        } catch (\Slim\Exception\HttpException $exception) {
            return ApiResponse::error($this->newResponse(), $exception->getMessage(), $exception->getCode());
        } catch (\Throwable $exception) {
            $this->logger->error($exception->getMessage(), [
                'exception' => $exception,
                'uri'       => (string) $request->getUri(),
                'method'    => $request->getMethod(),
            ]);

            $message = $this->debug ? $exception->getMessage() : 'Erro interno do servidor.';

            return ApiResponse::error($this->newResponse(), $message, 500);
        }
    }

    /** Slim PSR-7 injeta a Response base através do handler; aqui criamos uma nova. */
    private function newResponse(): Response
    {
        return new \Slim\Psr7\Response();
    }
}
<?php

declare(strict_types=1);

namespace App\ApplicationBase\Response;

use Psr\Http\Message\ResponseInterface as Response;

/**
 * Formata as respostas da API em um envelope JSON consistente:
 *
 * Sucesso:  { "success": true,  "data": ..., "meta": ... }
 * Erro:     { "success": false, "message": "...", "errors": {...} }
 */
final class ApiResponse
{
    public static function ok(Response $response, mixed $data = null, array $meta = []): Response
    {
        return self::json($response, ['success' => true, 'data' => $data] + ($meta === [] ? [] : ['meta' => $meta]));
    }

    public static function created(Response $response, mixed $data = null): Response
    {
        return self::json($response, ['success' => true, 'data' => $data], 201);
    }

    public static function noContent(Response $response): Response
    {
        return $response->withStatus(204);
    }

    public static function paginated(Response $response, Page $page): Response
    {
        return self::json($response, ['success' => true, 'data' => $page->items], [
            'page'       => $page->page,
            'per_page'   => $page->perPage,
            'total'      => $page->total,
            'total_pages'=> $page->totalPages,
        ]);
    }

    /**
     * @param array<int|string, string> $errors
     */
    public static function error(Response $response, string $message, int $status = 400, array $errors = []): Response
    {
        $payload = ['success' => false, 'message' => $message];
        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        return self::json($response, $payload, $status);
    }

    private static function json(Response $response, array $payload, int $status = 200): Response
    {
        $response->getBody()->write((string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
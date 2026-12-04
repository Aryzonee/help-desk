<?php

declare(strict_types=1);

namespace App\ApplicationBase\Middleware;

use App\ApplicationBase\Abstracts\DTOAbstract;
use App\ApplicationBase\Attributes\OptionalAttribute;
use App\ApplicationBase\Exceptions\ValidationException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Slim\Routing\RouteContext;

final class DTOBuilder implements MiddlewareInterface
{
    public const DTO_ATTRIBUTE = 'dto';

    public function __construct(private readonly string $className)
    {
    }

    public function process(Request $request, Handler $handler): Response
    {
        $source = in_array($request->getMethod(), ['GET', 'DELETE'], true)
            ? $request->getQueryParams()
            : (array) ($request->getParsedBody() ?? []);

        $route = RouteContext::fromRequest($request)->getRoute();
        $data  = ($route?->getArguments() ?? []) + $source;

        $this->className::validate($data);

        return $handler->handle($request->withAttribute(self::DTO_ATTRIBUTE, $this->build($data)));
    }

    private function build(array $data): DTOAbstract
    {
        $reflection = new \ReflectionClass($this->className);
        $dto = $reflection->newInstanceWithoutConstructor();

        foreach ($reflection->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
            $name  = $property->getName();
            $key   = self::snake($name);
            $value = $data[$name] ?? $data[$key] ?? null;

            if ($value === null || $value === '') {
                if ($property->hasDefaultValue()) {
                    continue;
                }
                if ($property->getAttributes(OptionalAttribute::class) !== [] || $property->getType()?->allowsNull()) {
                    $property->setValue($dto, null);
                    continue;
                }
                throw new ValidationException([$key => "O campo {$key} é obrigatório."]);
            }

            $property->setValue($dto, self::cast($value, $property, $key));
        }

        return $dto;
    }

    private static function cast(mixed $value, \ReflectionProperty $property, string $key): mixed
    {
        $type = $property->getType();
        $typeName = $type instanceof \ReflectionNamedType ? $type->getName() : 'mixed';

        if ($typeName !== 'array' && $typeName !== 'mixed' && !is_scalar($value)) {
            throw new ValidationException([$key => "O campo {$key} possui um valor inválido."]);
        }

        return match (true) {
            $typeName === 'int'    => (int) $value,
            $typeName === 'float'  => (float) $value,
            $typeName === 'bool'   => filter_var($value, FILTER_VALIDATE_BOOL),
            $typeName === 'string' => (string) $value,
            $typeName === \DateTimeImmutable::class => new \DateTimeImmutable((string) $value),
            is_subclass_of($typeName, \BackedEnum::class) => $typeName::tryFrom((string) $value)
                ?? throw new ValidationException([$key => "O campo {$key} possui um valor inválido."]),
            default => $value,
        };
    }

    private static function snake(string $camel): string
    {
        return strtolower((string) preg_replace('/[A-Z]/', '_$0', $camel));
    }
}

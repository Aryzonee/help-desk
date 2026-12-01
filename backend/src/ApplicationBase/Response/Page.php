<?php

declare(strict_types=1);

namespace App\ApplicationBase\Response;

/**
 * Resultado paginado genérico. `items` carrega entidades de domínio,
 * que serão serializadas pelo controller.
 */
final class Page
{
    public readonly int $totalPages;

    /**
     * @param list<mixed> $items
     */
    public function __construct(
        public readonly array $items,
        public readonly int $total,
        public readonly int $page,
        public readonly int $perPage,
    ) {
        $this->totalPages = (int) ceil($total / max(1, $perPage));
    }
}
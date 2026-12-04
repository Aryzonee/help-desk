<?php

declare(strict_types=1);

namespace App\ApplicationBase\Response;

final class Page
{
    public readonly int $totalPages;

    public function __construct(
        public readonly array $items,
        public readonly int $total,
        public readonly int $page,
        public readonly int $perPage,
    ) {
        $this->totalPages = (int) ceil($total / max(1, $perPage));
    }

    public function map(callable $callback): self
    {
        return new self(array_map($callback, $this->items), $this->total, $this->page, $this->perPage);
    }
}
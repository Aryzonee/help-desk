<?php

declare(strict_types=1);

namespace App\Modules\Category\Domain;

use App\ApplicationBase\Response\Page;

interface CategoryRepository
{
    public function save(Category $category): int;

    public function update(Category $category): void;

    /** Desativa a categoria e as subcategorias dela. */
    public function deactivate(int $id): void;

    public function activate(int $id): void;

    public function findById(int $id): ?Category;

    public function findByName(string $name): ?Category;

    /** Lista simples (para formulários/combos). */
    public function findActives(): array;

    public function search(CategorySearchCriteria $criteria): Page;
}
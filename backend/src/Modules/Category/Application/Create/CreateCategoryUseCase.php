<?php

declare(strict_types=1);

namespace App\Modules\Category\Application\Create;

use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Category\Domain\Category;
use App\Modules\Category\Domain\CategoryRepository;

/**
 * Caso de uso: criar categoria.
 */
final class CreateCategoryUseCase
{
    public function __construct(
        private readonly CategoryRepository $categories,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(CreateCategoryRequestDto $dto, AuthenticatedUser $actor): Category
    {
        if ($this->categories->findByName($dto->name) !== null) {
            throw new ConflictException('Já existe uma categoria com este nome.');
        }

        if ($dto->parentId !== null && $this->categories->findById($dto->parentId) === null) {
            throw new NotFoundException('Categoria pai não encontrada.');
        }

        $category = Category::create($dto->name, $dto->description, $dto->parentId);
        $id = $this->categories->save($category);

        $this->audit->log($actor->id, 'category.create', 'category', (string) $id);

        return $this->categories->findById($id) ?? $category;
    }
}
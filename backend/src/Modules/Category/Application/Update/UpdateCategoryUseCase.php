<?php

declare(strict_types=1);

namespace App\Modules\Category\Application\Update;

use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Category\Domain\Category;
use App\Modules\Category\Domain\CategoryRepository;

final class UpdateCategoryUseCase
{
    public function __construct(
        private readonly CategoryRepository $categories,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(UpdateCategoryRequestDto $dto, AuthenticatedUser $actor): Category
    {
        $category = $this->categories->findById($dto->id);

        if ($category === null) {
            throw new NotFoundException('Categoria não encontrada.');
        }

        if (strcasecmp($category->getName(), $dto->name) !== 0 && $this->categories->findByName($dto->name) !== null) {
            throw new ConflictException('Já existe uma categoria com este nome.');
        }

        $category->rename($dto->name);
        $category->changeDescription($dto->description);

        $this->categories->update($category);

        $this->audit->log($actor->id, 'category.update', 'category', (string) $category->getId());

        return $category;
    }
}
<?php

declare(strict_types=1);

namespace App\Modules\Category\Application\Activate;

use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Category\Domain\CategoryRepository;

/**
 * Caso de uso: reativar categoria. Subcategoria só volta se o pai estiver ativo;
 * reativar o pai não traz as subcategorias de volta automaticamente.
 */
final class ActivateCategoryUseCase
{
    public function __construct(
        private readonly CategoryRepository $categories,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(int $id, AuthenticatedUser $actor): void
    {
        $category = $this->categories->findById($id);

        if ($category === null) {
            throw new NotFoundException('Categoria não encontrada.');
        }

        if ($category->getParentId() !== null && !$this->categories->findById($category->getParentId())?->isActive()) {
            throw new ConflictException('Reative primeiro a categoria pai.');
        }

        $this->categories->activate($id);

        $this->audit->log($actor->id, 'category.activate', 'category', (string) $id);
    }
}

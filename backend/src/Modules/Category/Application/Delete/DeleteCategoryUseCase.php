<?php

declare(strict_types=1);

namespace App\Modules\Category\Application\Delete;

use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Category\Domain\CategoryRepository;

final class DeleteCategoryUseCase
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

        if ($this->categories->countTickets($id) > 0) {
            throw new ConflictException('Categoria possui chamados vinculados; ela foi desativada.');
        }

        $this->categories->deactivate($id);

        $this->audit->log($actor->id, 'category.deactivate', 'category', (string) $id);
    }
}
<?php

declare(strict_types=1);

namespace App\Modules\Category\Application\GetById;

use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Category\Domain\Category;
use App\Modules\Category\Domain\CategoryRepository;

final class GetCategoryByIdUseCase
{
    public function __construct(private readonly CategoryRepository $categories)
    {
    }

    public function execute(int $id): Category
    {
        $category = $this->categories->findById($id);

        if ($category === null) {
            throw new NotFoundException('Categoria não encontrada.');
        }

        return $category;
    }
}
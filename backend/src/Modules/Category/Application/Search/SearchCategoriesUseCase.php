<?php

declare(strict_types=1);

namespace App\Modules\Category\Application\Search;

use App\ApplicationBase\Response\Page;
use App\Modules\Category\Domain\Category;
use App\Modules\Category\Domain\CategoryRepository;
use App\Modules\Category\Domain\CategorySearchCriteria;
use Psr\Http\Message\ServerRequestInterface as Request;

final class SearchCategoriesUseCase
{
    public function __construct(private readonly CategoryRepository $categories)
    {
    }

    public function execute(Request $request): Page
    {
        $page = $this->categories->search(CategorySearchCriteria::fromQuery($request->getQueryParams()));

        return new Page(
            array_map(static fn (Category $category): array => $category->toArray(), $page->items),
            $page->total,
            $page->page,
            $page->perPage,
        );
    }
}
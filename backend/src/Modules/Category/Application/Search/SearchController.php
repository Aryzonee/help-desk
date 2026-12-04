<?php

declare(strict_types=1);

namespace App\Modules\Category\Application\Search;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\Modules\Category\Domain\Category;
use Psr\Http\Message\ResponseInterface;

class SearchController extends ControllerAbstract
{
    public function run(SearchDTO $dto): ResponseInterface
    {
        $page = Category::search(...$this->getQueryFiltersFromDTO($dto));

        return $this->replyRequest($page->map(static fn (Category $category): array => $category->toArray()));
    }
}

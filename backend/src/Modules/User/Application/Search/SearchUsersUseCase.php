<?php

declare(strict_types=1);

namespace App\Modules\User\Application\Search;

use App\ApplicationBase\Response\Page;
use App\Modules\User\Domain\User;
use App\Modules\User\Domain\UserRepository;
use App\Modules\User\Domain\UserSearchCriteria;
use Psr\Http\Message\ServerRequestInterface as Request;

final class SearchUsersUseCase
{
    public function __construct(
        private readonly UserRepository $users,
    ) {
    }

    public function execute(Request $request): Page
    {
        $criteria = UserSearchCriteria::fromQuery($request->getQueryParams());

        $page = $this->users->search($criteria);

        return new Page(
            array_map(static fn (User $user): array => $user->toArray(), $page->items),
            $page->total,
            $page->page,
            $page->perPage,
        );
    }
}
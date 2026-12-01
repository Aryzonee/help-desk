<?php

declare(strict_types=1);

namespace App\Modules\User\Application\Search;

use App\ApplicationBase\Middleware\AuthMiddleware;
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
        $query = $request->getQueryParams();
        $isAdmin = $request->getAttribute(AuthMiddleware::AUTH_USER_ATTRIBUTE)?->role === 'admin';

        if (!$isAdmin) {
            // não-admin só enxerga analistas ativos, sem e-mail/perfil
            $query = ['role' => 'analyst', 'is_active' => '1', 'page' => $query['page'] ?? 1, 'per_page' => $query['per_page'] ?? 100];
        }

        $page = $this->users->search(UserSearchCriteria::fromQuery($query));

        return new Page(
            array_map(
                static fn (User $user): array => $isAdmin ? $user->toArray() : ['id' => $user->getId(), 'name' => $user->getName()],
                $page->items,
            ),
            $page->total,
            $page->page,
            $page->perPage,
        );
    }
}
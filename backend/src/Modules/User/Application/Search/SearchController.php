<?php

declare(strict_types=1);

namespace App\Modules\User\Application\Search;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\Modules\User\Domain\User;
use App\Modules\User\Domain\UserRole;
use Psr\Http\Message\ResponseInterface;

class SearchController extends ControllerAbstract
{
    public function run(SearchDTO $dto): ResponseInterface
    {
        if ($this->getAuthUser()->role === 'admin') {
            $filters = ['role' => UserRole::tryFrom($dto->role ?? ''), 'perPage' => $dto->perPage ?? 15] + $this->getQueryFiltersFromDTO($dto);

            return $this->replyRequest(User::search(...$filters)->map(static fn (User $user): array => $user->toArray()));
        }

        $page = User::search(role: UserRole::ANALYST, isActive: true, page: $dto->page, perPage: $dto->perPage ?? 100);

        return $this->replyRequest($page->map(static fn (User $user): array => ['id' => $user->getId(), 'name' => $user->getName()]));
    }
}

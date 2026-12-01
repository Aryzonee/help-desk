<?php

declare(strict_types=1);

namespace App\Modules\User\Application\GetById;

use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\User\Domain\User;
use App\Modules\User\Domain\UserRepository;

final class GetUserByIdUseCase
{
    public function __construct(private readonly UserRepository $users)
    {
    }

    public function execute(int $id): User
    {
        $user = $this->users->findById($id);

        if ($user === null) {
            throw new NotFoundException('Usuário não encontrado.');
        }

        return $user;
    }
}
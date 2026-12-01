<?php

declare(strict_types=1);

namespace App\Modules\User\Application\Activate;

use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\User\Domain\UserRepository;

/**
 * Caso de uso: reativar usuário desativado. A senha anterior volta a valer.
 */
final class ActivateUserUseCase
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(int $id, AuthenticatedUser $actor): void
    {
        $user = $this->users->findById($id);

        if ($user === null) {
            throw new NotFoundException('Usuário não encontrado.');
        }

        $this->users->activate($id);

        $this->audit->log($actor->id, 'user.activate', 'user', (string) $id, ['email' => $user->getEmail()]);
    }
}

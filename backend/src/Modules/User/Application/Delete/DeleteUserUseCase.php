<?php

declare(strict_types=1);

namespace App\Modules\User\Application\Delete;

use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\User\Domain\UserRepository;

/**
 * Caso de uso: desativar usuário (soft delete).
 * Chamados históricos continuam apontando para o registro.
 */
final class DeleteUserUseCase
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(int $id, AuthenticatedUser $actor): void
    {
        if ($actor->id === $id) {
            throw new ConflictException('Você não pode desativar o próprio usuário.');
        }

        $user = $this->users->findById($id);
        if ($user === null) {
            throw new NotFoundException('Usuário não encontrado.');
        }

        $this->users->deactivate($id);

        $this->audit->log($actor->id, 'user.deactivate', 'user', (string) $id, ['email' => $user->getEmail()]);
    }
}
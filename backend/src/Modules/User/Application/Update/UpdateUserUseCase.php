<?php

declare(strict_types=1);

namespace App\Modules\User\Application\Update;

use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\ApplicationBase\Security\PasswordHasher;
use App\Modules\User\Domain\User;
use App\Modules\User\Domain\UserRepository;

/**
 * Caso de uso: atualizar usuário.
 */
final class UpdateUserUseCase
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly PasswordHasher $passwordHasher,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(UpdateUserRequestDto $dto, AuthenticatedUser $actor): User
    {
        $user = $this->users->findById($dto->id);

        if ($user === null) {
            throw new NotFoundException('Usuário não encontrado.');
        }

        if (strcasecmp($user->getEmail(), $dto->email) !== 0 && $this->users->findByEmail($dto->email) !== null) {
            throw new ConflictException('Já existe um usuário com este e-mail.');
        }

        // sem isso o único admin poderia se rebaixar e o sistema ficaria sem administrador
        if ($actor->id === $user->getId() && $dto->role !== $user->getRole()) {
            throw new ConflictException('Você não pode alterar o próprio perfil.');
        }

        $user->rename($dto->name);
        $user->changeEmail($dto->email);
        $user->changeRole($dto->role);

        if ($dto->password !== null) {
            $user->changePasswordHash($this->passwordHasher->hash($dto->password));
        }

        $this->users->update($user);

        $this->audit->log($actor->id, 'user.update', 'user', (string) $user->getId(), ['email' => $user->getEmail()]);

        return $user;
    }
}
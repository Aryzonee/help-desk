<?php

declare(strict_types=1);

namespace App\Modules\User\Application\Create;

use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Security\PasswordHasher;
use App\Modules\User\Domain\User;
use App\Modules\User\Domain\UserRepository;

/**
 * Caso de uso: criar usuário (admin/analista/cliente).
 */
final class CreateUserUseCase
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly PasswordHasher $passwordHasher,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(CreateUserRequestDto $dto, AuthenticatedUser $actor): User
    {
        if ($this->users->findByEmail($dto->email) !== null) {
            throw new ConflictException('Já existe um usuário com este e-mail.');
        }

        $user = User::create(
            name: $dto->name,
            email: $dto->email,
            passwordHash: $this->passwordHasher->hash($dto->password),
            role: $dto->role,
        );

        $id = $this->users->save($user);

        $this->audit->log($actor->id, 'user.create', 'user', (string) $id, ['email' => $dto->email]);

        return $this->users->findById($id) ?? $user;
    }
}
<?php

declare(strict_types=1);

namespace App\Modules\User\Application\Update;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\ApplicationBase\Security\PasswordHasher;
use App\Modules\User\Domain\User;
use Psr\Http\Message\ResponseInterface;

class UpdateController extends ControllerAbstract
{
    public function __construct(
        private readonly PasswordHasher $passwordHasher,
        private readonly AuditLogger $audit,
    ) {
    }

    public function run(UpdateDTO $dto): ResponseInterface
    {
        $actor = $this->getAuthUser();
        $user  = User::getById($dto->id) ?? throw new NotFoundException('Usuário não encontrado.');

        if (strcasecmp($user->getEmail(), $dto->email) !== 0 && User::getByEmail($dto->email) !== null) {
            throw new ConflictException('Já existe um usuário com este e-mail.');
        }

        if ($actor->id === $user->getId() && $dto->role !== $user->getRole()) {
            throw new ConflictException('Você não pode alterar o próprio perfil.');
        }

        $user->rename($dto->name);
        $user->changeEmail($dto->email);
        $user->changeRole($dto->role);
        if ($dto->password !== null) {
            $user->changePasswordHash($this->passwordHasher->hash($dto->password));
        }
        $user->update();

        $this->audit->log($actor->id, 'user.update', 'user', (string) $user->getId(), ['email' => $user->getEmail()]);

        return $this->replyRequest($user->toArray());
    }
}

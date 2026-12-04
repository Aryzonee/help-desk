<?php

declare(strict_types=1);

namespace App\Modules\User\Application\Create;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Security\PasswordHasher;
use App\Modules\User\Domain\User;
use Psr\Http\Message\ResponseInterface;

class CreateController extends ControllerAbstract
{
    public function __construct(
        private readonly PasswordHasher $passwordHasher,
        private readonly AuditLogger $audit,
    ) {
    }

    public function run(CreateDTO $dto): ResponseInterface
    {
        if (User::getByEmail($dto->email) !== null) {
            throw new ConflictException('Já existe um usuário com este e-mail.');
        }

        $user = User::create(
            name: $dto->name,
            email: $dto->email,
            passwordHash: $this->passwordHasher->hash($dto->password),
            role: $dto->role,
        );
        $id = $user->save();

        $this->audit->log($this->getAuthUser()->id, 'user.create', 'user', (string) $id, ['email' => $dto->email]);

        return $this->replyRequest((User::getById($id) ?? $user)->toArray(), 201);
    }
}

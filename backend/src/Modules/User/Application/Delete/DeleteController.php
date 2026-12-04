<?php

declare(strict_types=1);

namespace App\Modules\User\Application\Delete;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\DTO\IdDTO;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\User\Domain\User;
use Psr\Http\Message\ResponseInterface;

class DeleteController extends ControllerAbstract
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function run(IdDTO $dto): ResponseInterface
    {
        $actor = $this->getAuthUser();

        if ($actor->id === $dto->id) {
            throw new ConflictException('Você não pode desativar o próprio usuário.');
        }

        $user = User::getById($dto->id) ?? throw new NotFoundException('Usuário não encontrado.');

        User::deactivate($dto->id);

        $this->audit->log($actor->id, 'user.deactivate', 'user', (string) $dto->id, ['email' => $user->getEmail()]);

        return $this->replyRequest(status: 204);
    }
}

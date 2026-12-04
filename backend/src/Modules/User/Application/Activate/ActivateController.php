<?php

declare(strict_types=1);

namespace App\Modules\User\Application\Activate;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\DTO\IdDTO;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\User\Domain\User;
use Psr\Http\Message\ResponseInterface;

class ActivateController extends ControllerAbstract
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function run(IdDTO $dto): ResponseInterface
    {
        $user = User::getById($dto->id) ?? throw new NotFoundException('Usuário não encontrado.');

        User::activate($dto->id);

        $this->audit->log($this->getAuthUser()->id, 'user.activate', 'user', (string) $dto->id, ['email' => $user->getEmail()]);

        return $this->replyRequest(status: 204);
    }
}

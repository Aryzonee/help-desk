<?php

declare(strict_types=1);

namespace App\Modules\User\Application\GetById;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\DTO\IdDTO;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\User\Domain\User;
use Psr\Http\Message\ResponseInterface;

class GetByIdController extends ControllerAbstract
{
    public function run(IdDTO $dto): ResponseInterface
    {
        $user = User::getById($dto->id) ?? throw new NotFoundException('Usuário não encontrado.');

        return $this->replyRequest($user->toArray());
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Customer\Application\GetById;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\DTO\IdDTO;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Customer\Domain\Customer;
use Psr\Http\Message\ResponseInterface;

class GetByIdController extends ControllerAbstract
{
    public function run(IdDTO $dto): ResponseInterface
    {
        $customer = Customer::getById($dto->id) ?? throw new NotFoundException('Cliente não encontrado.');

        return $this->replyRequest($customer->toArray());
    }
}

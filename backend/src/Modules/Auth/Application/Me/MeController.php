<?php

declare(strict_types=1);

namespace App\Modules\Auth\Application\Me;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Customer\Domain\Customer;
use App\Modules\User\Domain\User;
use Psr\Http\Message\ResponseInterface;

class MeController extends ControllerAbstract
{
    public function run(): ResponseInterface
    {
        $user = User::getById($this->getAuthUser()->id) ?? throw new NotFoundException('Usuário não encontrado.');

        $customer = $user->getRole()->isCustomer() ? Customer::getByUserId($user->getId()) : null;

        return $this->replyRequest([
            'user'        => $user->toArray(),
            'customer_id' => $customer?->getId(),
        ]);
    }
}

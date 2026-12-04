<?php

declare(strict_types=1);

namespace App\Modules\Customer\Application\Update;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Database\Database;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Customer\Domain\Customer;
use App\Modules\User\Domain\User;
use Psr\Http\Message\ResponseInterface;

class UpdateController extends ControllerAbstract
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function run(UpdateDTO $dto): ResponseInterface
    {
        $customer = Customer::getById($dto->id) ?? throw new NotFoundException('Cliente não encontrado.');

        if (strcasecmp($customer->getEmail(), $dto->email) !== 0 && Customer::getByEmail($dto->email) !== null) {
            throw new ConflictException('Já existe um cliente com este e-mail.');
        }

        $user = $customer->getUserId() !== null ? User::getById($customer->getUserId()) : null;
        if ($user !== null) {
            $other = User::getByEmail($dto->email);
            if ($other !== null && $other->getId() !== $user->getId()) {
                throw new ConflictException('Este e-mail já é usado por outro usuário do sistema.');
            }
        }

        $customer->rename($dto->name);
        $customer->changeEmail($dto->email);
        $customer->changePhone($dto->phone);

        Database::transaction(static function () use ($customer, $user, $dto): void {
            $customer->update();
            if ($user !== null) {
                $user->rename($dto->name);
                $user->changeEmail($dto->email);
                $user->update();
            }
        });

        $this->audit->log($this->getAuthUser()->id, 'customer.update', 'customer', (string) $customer->getId());

        return $this->replyRequest($customer->toArray());
    }
}

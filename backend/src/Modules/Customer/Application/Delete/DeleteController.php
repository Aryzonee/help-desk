<?php

declare(strict_types=1);

namespace App\Modules\Customer\Application\Delete;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Database\Database;
use App\ApplicationBase\DTO\IdDTO;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Customer\Domain\Customer;
use App\Modules\User\Domain\User;
use Psr\Http\Message\ResponseInterface;

class DeleteController extends ControllerAbstract
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function run(IdDTO $dto): ResponseInterface
    {
        $customer = Customer::getById($dto->id) ?? throw new NotFoundException('Cliente não encontrado.');

        Database::transaction(static function () use ($customer): void {
            Customer::deactivate($customer->getId());
            if ($customer->getUserId() !== null) {
                User::deactivate($customer->getUserId());
            }
        });

        $this->audit->log($this->getAuthUser()->id, 'customer.deactivate', 'customer', (string) $dto->id);

        return $this->replyRequest(status: 204);
    }
}

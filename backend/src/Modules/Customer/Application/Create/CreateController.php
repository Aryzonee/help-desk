<?php

declare(strict_types=1);

namespace App\Modules\Customer\Application\Create;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Security\PasswordHasher;
use App\Modules\Customer\Domain\Customer;
use App\Modules\User\Domain\User;
use App\Modules\User\Domain\UserRole;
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
        $document = preg_replace('/\D/', '', $dto->document) ?? '';

        if (Customer::getByEmail($dto->email) !== null) {
            throw new ConflictException('Já existe um cliente com este e-mail.');
        }

        if (Customer::getByDocument($document) !== null) {
            throw new ConflictException('Já existe um cliente com este documento.');
        }

        $userId = null;
        if ($dto->password !== null) {
            if (User::getByEmail($dto->email) !== null) {
                throw new ConflictException('Já existe um usuário com este e-mail.');
            }

            $user = User::create(
                name: $dto->name,
                email: $dto->email,
                passwordHash: $this->passwordHasher->hash($dto->password),
                role: UserRole::CUSTOMER,
            );
            $userId = $user->save();
        }

        $customer = Customer::create($userId, $dto->name, $dto->email, $document, $dto->phone);
        $id = $customer->save();

        $this->audit->log($this->getAuthUser()->id, 'customer.create', 'customer', (string) $id, ['email' => $dto->email]);

        return $this->replyRequest((Customer::getById($id) ?? $customer)->toArray(), 201);
    }
}

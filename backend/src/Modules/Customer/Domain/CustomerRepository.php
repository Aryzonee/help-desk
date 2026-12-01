<?php

declare(strict_types=1);

namespace App\Modules\Customer\Domain;

use App\ApplicationBase\Response\Page;

interface CustomerRepository
{
    public function save(Customer $customer): int;

    public function update(Customer $customer): void;

    public function deactivate(int $id): void;

    public function activate(int $id): void;

    public function findById(int $id): ?Customer;

    public function findByEmail(string $email): ?Customer;

    public function findByDocument(string $document): ?Customer;

    public function findByUserId(int $userId): ?Customer;

    public function search(CustomerSearchCriteria $criteria): Page;
}
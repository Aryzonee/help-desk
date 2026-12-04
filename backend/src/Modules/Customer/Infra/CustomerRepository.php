<?php

declare(strict_types=1);

namespace App\Modules\Customer\Infra;

use App\ApplicationBase\Abstracts\RepositoryAbstract;
use App\ApplicationBase\Response\Page;
use App\Modules\Customer\Domain\Customer;

final class CustomerRepository extends RepositoryAbstract
{
    public static function save(Customer $customer): int
    {
        return self::insert('customers', [
            'user_id'   => $customer->getUserId(),
            'name'      => $customer->getName(),
            'email'     => $customer->getEmail(),
            'document'  => $customer->getDocument(),
            'phone'     => $customer->getPhone(),
            'is_active' => (int) $customer->isActive(),
        ]);
    }

    public static function update(Customer $customer): void
    {
        $sql = 'UPDATE customers SET name = :name, email = :email, phone = :phone WHERE id = :id';

        self::prepareAndExecute($sql, [
            'name'  => $customer->getName(),
            'email' => $customer->getEmail(),
            'phone' => $customer->getPhone(),
            'id'    => $customer->getId(),
        ], ['id']);
    }

    public static function setActive(int $id, bool $active): void
    {
        $sql = 'UPDATE customers SET is_active = :active WHERE id = :id';

        self::prepareAndExecute($sql, ['active' => (int) $active, 'id' => $id], ['active', 'id']);
    }

    public static function getById(int $id): ?Customer
    {
        return self::fetchObject('SELECT * FROM customers WHERE id = :id', ['id' => $id], Customer::class, ['id']);
    }

    public static function getByEmail(string $email): ?Customer
    {
        return self::fetchObject('SELECT * FROM customers WHERE email = :email', ['email' => $email], Customer::class);
    }

    public static function getByDocument(string $document): ?Customer
    {
        return self::fetchObject('SELECT * FROM customers WHERE document = :document', ['document' => $document], Customer::class);
    }

    public static function getByUserId(int $userId): ?Customer
    {
        return self::fetchObject('SELECT * FROM customers WHERE user_id = :user_id', ['user_id' => $userId], Customer::class, ['user_id']);
    }

    public static function search(?string $q, ?bool $isActive, int $page, int $perPage): Page
    {
        $where  = [];
        $params = [];

        if ($q !== null) {
            $where[] = '(c.name LIKE :q OR c.email LIKE :q OR c.document LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }

        if ($isActive !== null) {
            $where[] = 'c.is_active = :is_active';
            $params['is_active'] = (int) $isActive;
        }

        return self::fetchPage('*', 'FROM customers c', $where, $params, 'c.created_at DESC, c.id DESC', $page, $perPage, Customer::class);
    }
}

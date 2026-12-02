<?php

declare(strict_types=1);

namespace App\Modules\Customer\Infra;

use App\ApplicationBase\Database\DatabaseInterface;
use App\ApplicationBase\Response\Page;
use App\Modules\Customer\Domain\Customer;
use App\Modules\Customer\Domain\CustomerRepository;
use App\Modules\Customer\Domain\CustomerSearchCriteria;

final class PdoCustomerRepository implements CustomerRepository
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function save(Customer $customer): int
    {
        return $this->db->insert('customers', [
            'user_id'   => $customer->getUserId(),
            'name'      => $customer->getName(),
            'email'     => $customer->getEmail(),
            'document'  => $customer->getDocument(),
            'phone'     => $customer->getPhone(),
            'is_active' => (int) $customer->isActive(),
        ]);
    }

    public function update(Customer $customer): void
    {
        $this->db->execute(
            'UPDATE customers SET name = :name, email = :email, phone = :phone WHERE id = :id',
            [
                'name'  => $customer->getName(),
                'email' => $customer->getEmail(),
                'phone' => $customer->getPhone(),
                'id'    => $customer->getId(),
            ],
            ['id'],
        );
    }

    public function deactivate(int $id): void
    {
        $this->db->execute('UPDATE customers SET is_active = 0 WHERE id = :id', ['id' => $id], ['id']);
    }

    public function activate(int $id): void
    {
        $this->db->execute('UPDATE customers SET is_active = 1 WHERE id = :id', ['id' => $id], ['id']);
    }

    public function findById(int $id): ?Customer
    {
        $row = $this->db->fetchOne('SELECT * FROM customers WHERE id = :id', ['id' => $id], ['id']);
        return $row === null ? null : Customer::fromState($row);
    }

    public function findByEmail(string $email): ?Customer
    {
        $row = $this->db->fetchOne('SELECT * FROM customers WHERE email = :email', ['email' => $email]);
        return $row === null ? null : Customer::fromState($row);
    }

    public function findByDocument(string $document): ?Customer
    {
        $row = $this->db->fetchOne('SELECT * FROM customers WHERE document = :document', ['document' => $document]);
        return $row === null ? null : Customer::fromState($row);
    }

    public function findByUserId(int $userId): ?Customer
    {
        $row = $this->db->fetchOne('SELECT * FROM customers WHERE user_id = :user_id', ['user_id' => $userId], ['user_id']);
        return $row === null ? null : Customer::fromState($row);
    }

    public function search(CustomerSearchCriteria $criteria): Page
    {
        $where  = [];
        $params = [];

        if ($criteria->q !== null) {
            $where[] = '(c.name LIKE :q OR c.email LIKE :q OR c.document LIKE :q)';
            $params['q'] = '%' . $criteria->q . '%';
        }

        if ($criteria->isActive !== null) {
            $where[] = 'c.is_active = :is_active';
            $params['is_active'] = (int) $criteria->isActive;
        }

        $whereSql = $where === [] ? '' : 'WHERE ' . implode(' AND ', $where);

        $total = (int) $this->db->fetchValue("SELECT COUNT(*) FROM customers c {$whereSql}", $params);

        $rows = $this->db->fetchAll(
            "SELECT * FROM customers c {$whereSql} ORDER BY c.created_at DESC, c.id DESC LIMIT :limit OFFSET :offset",
            $params + ['limit' => $criteria->perPage, 'offset' => $criteria->offset()],
            ['limit', 'offset'],
        );

        return new Page(
            array_map(static fn (array $row): Customer => Customer::fromState($row), $rows),
            $total,
            $criteria->page,
            $criteria->perPage,
        );
    }
}
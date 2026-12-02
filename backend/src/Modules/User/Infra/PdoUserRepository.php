<?php

declare(strict_types=1);

namespace App\Modules\User\Infra;

use App\ApplicationBase\Database\DatabaseInterface;
use App\ApplicationBase\Response\Page;
use App\Modules\User\Domain\User;
use App\Modules\User\Domain\UserRepository;
use App\Modules\User\Domain\UserSearchCriteria;

/**
 * Implementação do repositório de usuários sobre PDO/MySQL.
 */
final class PdoUserRepository implements UserRepository
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function save(User $user): int
    {
        return $this->db->insert('users', [
            'name'          => $user->getName(),
            'email'         => $user->getEmail(),
            'password_hash' => $user->getPasswordHash(),
            'role'          => $user->getRole()->value,
            'is_active'     => (int) $user->isActive(),
        ]);
    }

    public function update(User $user): void
    {
        $this->db->execute(
            'UPDATE users SET name = :name, email = :email, role = :role, password_hash = :password_hash WHERE id = :id',
            [
                'name'          => $user->getName(),
                'email'         => $user->getEmail(),
                'role'          => $user->getRole()->value,
                'password_hash' => $user->getPasswordHash(),
                'id'            => $user->getId(),
            ],
            ['id'],
        );
    }

    public function deactivate(int $id): void
    {
        $this->db->execute('UPDATE users SET is_active = 0 WHERE id = :id', ['id' => $id], ['id']);
    }

    public function activate(int $id): void
    {
        $this->db->execute('UPDATE users SET is_active = 1 WHERE id = :id', ['id' => $id], ['id']);
    }

    public function findById(int $id): ?User
    {
        $row = $this->db->fetchOne('SELECT * FROM users WHERE id = :id', ['id' => $id], ['id']);
        return $row === null ? null : User::fromState($row);
    }

    public function findByEmail(string $email): ?User
    {
        $row = $this->db->fetchOne('SELECT * FROM users WHERE email = :email', ['email' => $email]);
        return $row === null ? null : User::fromState($row);
    }

    public function search(UserSearchCriteria $criteria): Page
    {
        $where  = [];
        $params = [];

        if ($criteria->q !== null) {
            $where[] = '(u.name LIKE :q OR u.email LIKE :q)';
            $params['q'] = '%' . $criteria->q . '%';
        }

        if ($criteria->role !== null) {
            $where[] = 'u.role = :role';
            $params['role'] = $criteria->role->value;
        }

        if ($criteria->isActive !== null) {
            $where[] = 'u.is_active = :is_active';
            $params['is_active'] = (int) $criteria->isActive;
        }

        $whereSql = $where === [] ? '' : 'WHERE ' . implode(' AND ', $where);

        $total = (int) $this->db->fetchValue("SELECT COUNT(*) FROM users u {$whereSql}", $params);

        $rows = $this->db->fetchAll(
            "SELECT * FROM users u {$whereSql} ORDER BY u.created_at DESC, u.id DESC LIMIT :limit OFFSET :offset",
            $params + ['limit' => $criteria->perPage, 'offset' => $criteria->offset()],
            ['limit', 'offset'],
        );

        return new Page(
            array_map(static fn (array $row): User => User::fromState($row), $rows),
            $total,
            $criteria->page,
            $criteria->perPage,
        );
    }
}
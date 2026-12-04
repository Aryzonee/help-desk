<?php

declare(strict_types=1);

namespace App\Modules\User\Infra;

use App\ApplicationBase\Abstracts\RepositoryAbstract;
use App\ApplicationBase\Response\Page;
use App\Modules\User\Domain\User;
use App\Modules\User\Domain\UserRole;

final class UserRepository extends RepositoryAbstract
{
    public static function save(User $user): int
    {
        return self::insert('users', [
            'name'          => $user->getName(),
            'email'         => $user->getEmail(),
            'password_hash' => $user->getPasswordHash(),
            'role'          => $user->getRole()->value,
            'is_active'     => (int) $user->isActive(),
        ]);
    }

    public static function update(User $user): void
    {
        $sql = 'UPDATE users SET name = :name, email = :email, role = :role, password_hash = :password_hash WHERE id = :id';

        self::prepareAndExecute($sql, [
            'name'          => $user->getName(),
            'email'         => $user->getEmail(),
            'role'          => $user->getRole()->value,
            'password_hash' => $user->getPasswordHash(),
            'id'            => $user->getId(),
        ], ['id']);
    }

    public static function setActive(int $id, bool $active): void
    {
        $sql = 'UPDATE users SET is_active = :active WHERE id = :id';

        self::prepareAndExecute($sql, ['active' => (int) $active, 'id' => $id], ['active', 'id']);
    }

    public static function getById(int $id): ?User
    {
        return self::fetchObject('SELECT * FROM users WHERE id = :id', ['id' => $id], User::class, ['id']);
    }

    public static function getByEmail(string $email): ?User
    {
        return self::fetchObject('SELECT * FROM users WHERE email = :email', ['email' => $email], User::class);
    }

    public static function search(?string $q, ?UserRole $role, ?bool $isActive, int $page, int $perPage): Page
    {
        $where  = [];
        $params = [];

        if ($q !== null) {
            $where[] = '(u.name LIKE :q OR u.email LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }

        if ($role !== null) {
            $where[] = 'u.role = :role';
            $params['role'] = $role->value;
        }

        if ($isActive !== null) {
            $where[] = 'u.is_active = :is_active';
            $params['is_active'] = (int) $isActive;
        }

        return self::fetchPage('*', 'FROM users u', $where, $params, 'u.created_at DESC, u.id DESC', $page, $perPage, User::class);
    }
}

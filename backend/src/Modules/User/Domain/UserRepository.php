<?php

declare(strict_types=1);

namespace App\Modules\User\Domain;

use App\ApplicationBase\Response\Page;

/**
 * Porta de persistência de usuários.
 */
interface UserRepository
{
    public function save(User $user): int;

    public function update(User $user): void;

    /** Desativa o usuário (soft delete). */
    public function deactivate(int $id): void;

    public function activate(int $id): void;

    public function findById(int $id): ?User;

    public function findByEmail(string $email): ?User;

    public function search(UserSearchCriteria $criteria): Page;
}
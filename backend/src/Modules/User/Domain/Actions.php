<?php

declare(strict_types=1);

namespace App\Modules\User\Domain;

use App\ApplicationBase\Response\Page;
use App\Modules\User\Infra\UserRepository;

trait Actions
{
    public static function getById(int $id): ?self
    {
        return UserRepository::getById($id);
    }

    public static function getByEmail(string $email): ?self
    {
        return UserRepository::getByEmail($email);
    }

    public static function search(
        ?string $q = null,
        ?UserRole $role = null,
        ?bool $isActive = null,
        int $page = 1,
        int $perPage = 15,
    ): Page {
        return UserRepository::search($q, $role, $isActive, $page, $perPage);
    }

    public static function activate(int $id): void
    {
        UserRepository::setActive($id, true);
    }

    public static function deactivate(int $id): void
    {
        UserRepository::setActive($id, false);
    }

    public function save(): int
    {
        return UserRepository::save($this);
    }

    public function update(): void
    {
        UserRepository::update($this);
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Customer\Domain;

use App\ApplicationBase\Response\Page;
use App\Modules\Customer\Infra\CustomerRepository;

trait Actions
{
    public static function getById(int $id): ?self
    {
        return CustomerRepository::getById($id);
    }

    public static function getByEmail(string $email): ?self
    {
        return CustomerRepository::getByEmail($email);
    }

    public static function getByDocument(string $document): ?self
    {
        return CustomerRepository::getByDocument($document);
    }

    public static function getByUserId(int $userId): ?self
    {
        return CustomerRepository::getByUserId($userId);
    }

    public static function search(?string $q = null, ?bool $isActive = null, int $page = 1, int $perPage = 15): Page
    {
        return CustomerRepository::search($q, $isActive, $page, $perPage);
    }

    public static function activate(int $id): void
    {
        CustomerRepository::setActive($id, true);
    }

    public static function deactivate(int $id): void
    {
        CustomerRepository::setActive($id, false);
    }

    public function save(): int
    {
        return CustomerRepository::save($this);
    }

    public function update(): void
    {
        CustomerRepository::update($this);
    }
}

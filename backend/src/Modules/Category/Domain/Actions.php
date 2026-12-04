<?php

declare(strict_types=1);

namespace App\Modules\Category\Domain;

use App\ApplicationBase\Response\Page;
use App\Modules\Category\Infra\CategoryRepository;

trait Actions
{
    public static function getById(int $id): ?self
    {
        return CategoryRepository::getById($id);
    }

    public static function getByName(string $name): ?self
    {
        return CategoryRepository::getByName($name);
    }

    public static function search(?string $q = null, ?bool $isActive = null, int $page = 1, int $perPage = 15): Page
    {
        return CategoryRepository::search($q, $isActive, $page, $perPage);
    }

    public static function activate(int $id): void
    {
        CategoryRepository::activate($id);
    }

    public static function deactivate(int $id): void
    {
        CategoryRepository::deactivate($id);
    }

    public function save(): int
    {
        return CategoryRepository::save($this);
    }

    public function update(): void
    {
        CategoryRepository::update($this);
    }
}

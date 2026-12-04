<?php

declare(strict_types=1);

namespace App\Modules\Category\Infra;

use App\ApplicationBase\Abstracts\RepositoryAbstract;
use App\ApplicationBase\Response\Page;
use App\Modules\Category\Domain\Category;

final class CategoryRepository extends RepositoryAbstract
{
    public static function save(Category $category): int
    {
        return self::insert('categories', [
            'name'        => $category->getName(),
            'description' => $category->getDescription(),
            'parent_id'   => $category->getParentId(),
            'is_active'   => (int) $category->isActive(),
        ]);
    }

    public static function update(Category $category): void
    {
        $sql = 'UPDATE categories SET name = :name, description = :description WHERE id = :id';

        self::prepareAndExecute($sql, [
            'name'        => $category->getName(),
            'description' => $category->getDescription(),
            'id'          => $category->getId(),
        ], ['id']);
    }

    public static function deactivate(int $id): void
    {
        self::prepareAndExecute('UPDATE categories SET is_active = 0 WHERE id = :id OR parent_id = :id', ['id' => $id], ['id']);
    }

    public static function activate(int $id): void
    {
        self::prepareAndExecute('UPDATE categories SET is_active = 1 WHERE id = :id', ['id' => $id], ['id']);
    }

    public static function getById(int $id): ?Category
    {
        return self::fetchObject('SELECT * FROM categories WHERE id = :id', ['id' => $id], Category::class, ['id']);
    }

    public static function getByName(string $name): ?Category
    {
        return self::fetchObject('SELECT * FROM categories WHERE name = :name', ['name' => $name], Category::class);
    }

    public static function search(?string $q, ?bool $isActive, int $page, int $perPage): Page
    {
        $where  = [];
        $params = [];

        if ($q !== null) {
            $where[] = '(c.name LIKE :q OR c.description LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }

        if ($isActive !== null) {
            $where[] = 'c.is_active = :is_active';
            $params['is_active'] = (int) $isActive;
        }

        return self::fetchPage('*', 'FROM categories c', $where, $params, 'c.name ASC', $page, $perPage, Category::class);
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Category\Infra;

use App\ApplicationBase\Database\DatabaseInterface;
use App\ApplicationBase\Response\Page;
use App\Modules\Category\Domain\Category;
use App\Modules\Category\Domain\CategoryRepository;
use App\Modules\Category\Domain\CategorySearchCriteria;

final class PdoCategoryRepository implements CategoryRepository
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function save(Category $category): int
    {
        return $this->db->insert('categories', [
            'name'        => $category->getName(),
            'description' => $category->getDescription(),
            'parent_id'   => $category->getParentId(),
            'is_active'   => (int) $category->isActive(),
        ]);
    }

    public function update(Category $category): void
    {
        $this->db->execute(
            'UPDATE categories SET name = :name, description = :description WHERE id = :id',
            ['name' => $category->getName(), 'description' => $category->getDescription(), 'id' => $category->getId()],
            ['id'],
        );
    }

    public function deactivate(int $id): void
    {
        $this->db->execute('UPDATE categories SET is_active = 0 WHERE id = :id', ['id' => $id], ['id']);
    }

    public function findById(int $id): ?Category
    {
        $row = $this->db->fetchOne('SELECT * FROM categories WHERE id = :id', ['id' => $id], ['id']);
        return $row === null ? null : Category::fromState($row);
    }

    public function findByName(string $name): ?Category
    {
        $row = $this->db->fetchOne('SELECT * FROM categories WHERE name = :name', ['name' => $name]);
        return $row === null ? null : Category::fromState($row);
    }

    public function findActives(): array
    {
        $rows = $this->db->fetchAll(
            'SELECT * FROM categories WHERE is_active = 1 ORDER BY name ASC',
        );

        return array_map(static fn (array $row): Category => Category::fromState($row), $rows);
    }

    public function search(CategorySearchCriteria $criteria): Page
    {
        $where  = [];
        $params = [];

        if ($criteria->q !== null) {
            $where[] = '(c.name LIKE :q OR c.description LIKE :q)';
            $params['q'] = '%' . $criteria->q . '%';
        }

        if ($criteria->isActive !== null) {
            $where[] = 'c.is_active = :is_active';
            $params['is_active'] = (int) $criteria->isActive;
        }

        $whereSql = $where === [] ? '' : 'WHERE ' . implode(' AND ', $where);

        $total = (int) $this->db->fetchValue("SELECT COUNT(*) FROM categories c {$whereSql}", $params);

        $rows = $this->db->fetchAll(
            "SELECT * FROM categories c {$whereSql} ORDER BY c.name ASC LIMIT :limit OFFSET :offset",
            $params + ['limit' => $criteria->perPage, 'offset' => $criteria->offset()],
            ['limit', 'offset'],
        );

        return new Page(
            array_map(static fn (array $row): Category => Category::fromState($row), $rows),
            $total,
            $criteria->page,
            $criteria->perPage,
        );
    }

    public function countTickets(int $categoryId): int
    {
        return (int) $this->db->fetchValue(
            'SELECT COUNT(*) FROM tickets WHERE category_id = :category_id',
            ['category_id' => $categoryId],
            ['category_id'],
        );
    }
}
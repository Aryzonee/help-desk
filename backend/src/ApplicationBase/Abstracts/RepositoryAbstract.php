<?php

declare(strict_types=1);

namespace App\ApplicationBase\Abstracts;

use App\ApplicationBase\Database\Database;
use App\ApplicationBase\Database\DatabaseInterface;
use App\ApplicationBase\Response\Page;

abstract class RepositoryAbstract
{
    protected static function db(): DatabaseInterface
    {
        return Database::connection();
    }

    protected static function fetchObject(string $sql, array $params, string $className, array $intParams = []): ?object
    {
        $row = self::db()->fetchOne($sql, $params, $intParams);

        return $row === null ? null : $className::fromState($row);
    }

    protected static function fetchMultiObject(string $sql, array $params, string $className, array $intParams = []): array
    {
        return array_map(
            static fn (array $row): object => $className::fromState($row),
            self::db()->fetchAll($sql, $params, $intParams),
        );
    }

    protected static function prepareAndExecute(string $sql, array $params = [], array $intParams = []): void
    {
        self::db()->execute($sql, $params, $intParams);
    }

    protected static function insert(string $table, array $data): int
    {
        return self::db()->insert($table, $data);
    }

    protected static function fetchPage(
        string $columns,
        string $from,
        array $where,
        array $params,
        string $orderBy,
        int $page,
        int $perPage,
        string|callable $map,
    ): Page {
        $page     = max(1, $page);
        $perPage  = min(100, max(1, $perPage));
        $whereSql = $where === [] ? '' : 'WHERE ' . implode(' AND ', $where);

        $total = (int) self::db()->fetchValue("SELECT COUNT(*) {$from} {$whereSql}", $params);

        $rows = self::db()->fetchAll(
            "SELECT {$columns} {$from} {$whereSql} ORDER BY {$orderBy} LIMIT :limit OFFSET :offset",
            $params + ['limit' => $perPage, 'offset' => ($page - 1) * $perPage],
            ['limit', 'offset'],
        );

        $mapper = is_string($map) ? static fn (array $row): object => $map::fromState($row) : $map;

        return new Page(array_map($mapper, $rows), $total, $page, $perPage);
    }
}

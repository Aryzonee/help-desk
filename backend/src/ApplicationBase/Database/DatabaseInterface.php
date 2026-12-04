<?php

declare(strict_types=1);

namespace App\ApplicationBase\Database;

interface DatabaseInterface
{
    public function execute(string $sql, array $params = [], array $intParams = []): void;

    public function fetchAll(string $sql, array $params = [], array $intParams = []): array;

    public function fetchOne(string $sql, array $params = [], array $intParams = []): ?array;

    public function fetchValue(string $sql, array $params = [], array $intParams = []): mixed;

    public function insert(string $table, array $data): int;

    public function beginTransaction(): void;
    public function commit(): void;
    public function rollBack(): void;
}
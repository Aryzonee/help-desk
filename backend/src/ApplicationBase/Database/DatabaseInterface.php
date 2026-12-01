<?php

declare(strict_types=1);

namespace App\ApplicationBase\Database;

/**
 * Porta de acesso ao banco de dados.
 * As implementações concretas ficam fora das referências dos módulos,
 * garantindo desacoplamento entre Domain/Application e a persistência.
 */
interface DatabaseInterface
{
    /** Executa um statement sem retorno (INSERT/UPDATE/DELETE via SQL livre). */
    public function execute(string $sql, array $params = [], array $intParams = []): void;

    /** Retorna todas as linhas como arrays associativos. */
    public function fetchAll(string $sql, array $params = [], array $intParams = []): array;

    /** Retorna uma linha ou null. */
    public function fetchOne(string $sql, array $params = [], array $intParams = []): ?array;

    /** Retorna um único valor escalar. */
    public function fetchValue(string $sql, array $params = [], array $intParams = []): mixed;

    /** Insere um registro e retorna o id gerado. */
    public function insert(string $table, array $data): int;

    /** Transações. */
    public function beginTransaction(): void;
    public function commit(): void;
    public function rollBack(): void;
}
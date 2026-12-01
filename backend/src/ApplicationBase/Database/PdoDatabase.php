<?php

declare(strict_types=1);

namespace App\ApplicationBase\Database;

use PDO;
use RuntimeException;

/**
 * Implementação concreta de DatabaseInterface sobre PDO/MySQL.
 */
final class PdoDatabase implements DatabaseInterface
{
    private PDO $pdo;

    /** @param array<string, mixed> $config */
    public function __construct(array $config)
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['name'],
            $config['charset'] ?? 'utf8mb4',
        );

        $this->pdo = new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // emulação permite repetir o mesmo placeholder (ex.: :q em vários LIKE) — nativo dá HY093.
            // Seguro contra injeção porque o charset vai no DSN; no PHP 8.1+ os tipos continuam nativos.
            PDO::ATTR_EMULATE_PREPARES   => true,
        ]);

        // mesmo fuso do PHP: CURRENT_TIMESTAMP do MySQL e new DateTimeImmutable() ficam consistentes
        $this->pdo->exec(sprintf("SET time_zone = '%s'", date('P')));
    }

    public function execute(string $sql, array $params = [], array $intParams = []): void
    {
        $statement = $this->prepare($sql, $params, $intParams);
        $statement->execute();
    }

    public function fetchAll(string $sql, array $params = [], array $intParams = []): array
    {
        $statement = $this->prepare($sql, $params, $intParams);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function fetchOne(string $sql, array $params = [], array $intParams = []): ?array
    {
        $statement = $this->prepare($sql, $params, $intParams);
        $statement->execute();

        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    public function fetchValue(string $sql, array $params = [], array $intParams = []): mixed
    {
        $statement = $this->prepare($sql, $params, $intParams);
        $statement->execute();

        $value = $statement->fetchColumn();
        return $value === false ? null : $value;
    }

    public function insert(string $table, array $data): int
    {
        if ($data === []) {
            throw new RuntimeException('insert() requer ao menos um campo.');
        }

        $columns = implode(', ', array_keys($data));
        $marks   = implode(', ', array_map(static fn (string $key): string => ':' . $key, array_keys($data)));

        $statement = $this->pdo->prepare(sprintf('INSERT INTO %s (%s) VALUES (%s)', $table, $columns, $marks));
        foreach ($data as $key => $value) {
            $statement->bindValue(':' . $key, $value);
        }
        $statement->execute();

        return (int) $this->pdo->lastInsertId();
    }

    public function beginTransaction(): void
    {
        $this->pdo->beginTransaction();
    }

    public function commit(): void
    {
        $this->pdo->commit();
    }

    public function rollBack(): void
    {
        $this->pdo->rollBack();
    }

    /**
     * @param array<string|int, mixed> $params
     * @param list<string> $intParams nomes dos parâmetros que devem ser ligados como INT
     */
    private function prepare(string $sql, array $params, array $intParams): \PDOStatement
    {
        $statement = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $name     = is_int($key) ? $key + 1 : ':' . $key;
            $dataType = in_array($key, $intParams, true) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $statement->bindValue($name, $value, $dataType);
        }

        return $statement;
    }
}
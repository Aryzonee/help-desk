<?php

declare(strict_types=1);

namespace App\ApplicationBase\Database;

final class Database
{
    private static ?DatabaseInterface $connection = null;

    private static array $config = [];

    public static function configure(array $config): void
    {
        self::$config = $config;
        self::$connection = null;
    }

    public static function connection(): DatabaseInterface
    {
        return self::$connection ??= new PdoDatabase(self::$config);
    }

    public static function transaction(callable $callback): mixed
    {
        $db = self::connection();
        $db->beginTransaction();
        try {
            $result = $callback();
            $db->commit();
            return $result;
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }
}

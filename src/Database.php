<?php

declare(strict_types=1);

namespace EasyTravel;

use PDO;

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        return self::$connection ??= self::open(Env::get('DB_NAME', 'easy_travel'));
    }

    /** Pass null to connect to the server before the database exists. */
    public static function open(?string $name): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;charset=utf8mb4%s',
            Env::get('DB_HOST', '127.0.0.1'),
            Env::get('DB_PORT', '3306'),
            $name === null ? '' : ';dbname=' . $name
        );

        return new PDO($dsn, Env::get('DB_USER', 'root'), Env::get('DB_PASS'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    /** Creates the database and any missing table. Existing data is kept. */
    public static function install(string $name): PDO
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
            throw new \InvalidArgumentException('Invalid database name.');
        }
        self::open(null)->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4");
        $db = self::open($name);
        $sql = preg_replace('/^--.*$/m', '', file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
            $db->exec($statement);
        }

        return $db;
    }
}

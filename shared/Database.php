<?php

declare(strict_types=1);

class Database
{
    private static ?PDO $instance = null;

    public static function connect(): PDO
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $host = getenv('DB_HOST') ?: 'postgres-db';
        $port = getenv('DB_PORT') ?: '5432';
        $db   = getenv('DB_NAME') ?: 'papas_cookeria';
        $user = getenv('DB_USER');
        $pass = getenv('DB_PASS');

        if (!$user || $pass === false || $pass === '') {
            throw new RuntimeException(
                'Database credentials are not configured.'
            );
        }

        $dsn = str_starts_with($host, '/')
            ? "pgsql:host={$host};dbname={$db}"
            : "pgsql:host={$host};port={$port};dbname={$db}";

        self::$instance = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);

        return self::$instance;
    }
}

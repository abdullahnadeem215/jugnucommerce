<?php
declare(strict_types=1);

namespace App;

use PDO;
use RuntimeException;

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }
        $databaseUrl = Config::get('DATABASE_URL');
        if ($databaseUrl === null) {
            throw new RuntimeException('DATABASE_URL is required.');
        }
        $username = Config::get('DATABASE_USER', '');
        $password = Config::get('DATABASE_PASSWORD', '');
        if (str_starts_with($databaseUrl, 'postgresql://') || str_starts_with($databaseUrl, 'postgres://')) {
            $parts = parse_url($databaseUrl);
            if (!is_array($parts) || !isset($parts['host'], $parts['path'])) {
                throw new RuntimeException('DATABASE_URL is not a valid PostgreSQL connection URL.');
            }
            $username = isset($parts['user']) ? rawurldecode($parts['user']) : $username;
            $password = isset($parts['pass']) ? rawurldecode($parts['pass']) : $password;
            $database = rawurldecode(ltrim($parts['path'], '/'));
            if ($database === '') {
                throw new RuntimeException('DATABASE_URL must include a database name.');
            }
            $dsn = 'pgsql:host=' . $parts['host'] . ';port=' . ($parts['port'] ?? 5432) . ';dbname=' . $database;
            parse_str($parts['query'] ?? '', $query);
            foreach (['sslmode', 'connect_timeout', 'application_name'] as $option) {
                if (isset($query[$option]) && is_scalar($query[$option])) {
                    $dsn .= ';' . $option . '=' . preg_replace('/[^a-zA-Z0-9_.-]/', '', (string) $query[$option]);
                }
            }
        } elseif (str_starts_with($databaseUrl, 'pgsql:')) {
            $dsn = $databaseUrl;
        } else {
            throw new RuntimeException('DATABASE_URL must be a PostgreSQL connection URL or PDO DSN.');
        }
        self::$connection = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        return self::$connection;
    }

    public static function setConnectionForTests(?PDO $connection): void
    {
        self::$connection = $connection;
    }
}

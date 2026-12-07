<?php
declare(strict_types=1);

namespace Tests;

use App\Database;
use PHPUnit\Framework\TestCase;

final class DatabaseUrlTest extends TestCase
{
    private array $originalEnv = [];

    protected function setUp(): void
    {
        foreach (['DATABASE_URL', 'DATABASE_USER', 'DATABASE_PASSWORD'] as $key) {
            $this->originalEnv[$key] = $_ENV[$key] ?? null;
        }
        $_ENV['DATABASE_URL'] = getenv('TEST_DATABASE_URL') ?: 'pgsql:host=localhost;port=5432;dbname=test';
        $_ENV['DATABASE_USER'] = getenv('TEST_DATABASE_USER') ?: '';
        $_ENV['DATABASE_PASSWORD'] = getenv('TEST_DATABASE_PASSWORD') ?: '';
        Database::setConnectionForTests(null);
    }

    protected function tearDown(): void
    {
        Database::setConnectionForTests(null);
        foreach ($this->originalEnv as $key => $value) {
            if ($value === null) unset($_ENV[$key]);
            else $_ENV[$key] = $value;
        }
    }

    public function testConnectionStringUrlSupportsNeonStyleSslParameters(): void
    {
        $dsn = getenv('TEST_DATABASE_URL');
        if (!is_string($dsn) || !str_starts_with($dsn, 'pgsql:')) {
            self::markTestSkipped('Set TEST_DATABASE_URL to a PDO PostgreSQL DSN.');
        }
        $parts = explode(';', $dsn);
        $host = '127.0.0.1';
        $port = null;
        $database = 'postgres';
        foreach ($parts as $part) {
            if (str_starts_with($part, 'host=')) $host = substr($part, 5);
            if (str_starts_with($part, 'port=')) $port = substr($part, 5);
            if (str_starts_with($part, 'dbname=')) $database = substr($part, 7);
        }
        $port ??= '5432';
        $_ENV['DATABASE_URL'] = 'postgresql://postgres@' . $host . ':' . $port . '/' . $database . '?sslmode=disable';

        self::assertSame($database, Database::connection()->query('SELECT current_database()')->fetchColumn());
    }
}

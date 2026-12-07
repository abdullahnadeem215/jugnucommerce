<?php
declare(strict_types=1);

namespace Tests;

use App\Services\Jugnu\ContextBuilder;
use App\Services\Jugnu\MemoryService;
use App\Services\Jugnu\ToolExecutor;
use PDO;
use PHPUnit\Framework\TestCase;

final class ContextBuilderIsolationTest extends TestCase
{
    private ?PDO $db = null;

    protected function setUp(): void
    {
        $dsn = getenv('TEST_DATABASE_URL');
        if (!is_string($dsn) || $dsn === '') {
            self::markTestSkipped('Set TEST_DATABASE_URL to run PostgreSQL integration tests.');
        }
        $this->db = new PDO($dsn, getenv('TEST_DATABASE_USER') ?: '', getenv('TEST_DATABASE_PASSWORD') ?: '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $this->db->exec('CREATE TEMP TABLE users (id BIGINT, name TEXT)');
        $this->db->exec('CREATE TEMP TABLE categories (id BIGINT PRIMARY KEY, name TEXT, slug TEXT)');
        $this->db->exec('CREATE TEMP TABLE products (id BIGINT PRIMARY KEY, category_id BIGINT, name TEXT, brand TEXT, price NUMERIC, stock INTEGER, description TEXT, specs JSONB, image_url TEXT, active BOOLEAN, search_vector TSVECTOR)');
        $this->db->exec('CREATE TEMP TABLE reviews (product_id BIGINT, rating INTEGER)');
        $this->db->exec('CREATE TEMP TABLE orders (id BIGINT, user_id BIGINT, status TEXT, total NUMERIC, payment_method TEXT, items JSONB, created_at TIMESTAMPTZ)');
        $this->db->exec('CREATE TEMP TABLE cart_items (user_id BIGINT, product_id BIGINT, quantity INTEGER)');
        $this->db->exec('INSERT INTO users VALUES (1, \'Ayesha\'), (2, \'Hamza\')');
        $this->db->exec('INSERT INTO categories VALUES (1, \'Phones\', \'phones\'), (2, \'Accessories\', \'accessories\')');
        $this->db->exec("INSERT INTO products VALUES (10, 1, 'Nova Phone', 'Nova', 20000, 4, 'Phone for daily use', '{}'::jsonb, 'https://example.test/phone.jpg', TRUE, to_tsvector('english', 'Nova Phone'))");
        $this->db->exec("INSERT INTO products VALUES (11, 2, 'Phone Case', 'Case Co', 500, 8, 'Protective phone case', '{}'::jsonb, 'https://example.test/case.jpg', TRUE, to_tsvector('english', 'Phone Case Protective'))");
        $this->db->exec("INSERT INTO reviews VALUES (10, 5)");
        $this->db->exec("INSERT INTO orders VALUES (101, 1, 'shipped', 20000, 'cod', '[]'::jsonb, NOW()), (202, 2, 'delivered', 20000, 'cod', '[]'::jsonb, NOW())");
        $this->db->exec('INSERT INTO cart_items VALUES (1, 10, 1), (2, 10, 4)');
    }

    public function testContextContainsOnlyCurrentUsersOrdersAndCart(): void
    {
        $context = (new ContextBuilder($this->db))->build('Nova phone', 1);
        self::assertSame('Ayesha', $context['user']['name']);
        self::assertSame([101], array_map('intval', array_column($context['orders'], 'id')));
        self::assertSame([1], array_map('intval', array_column($context['cart'], 'quantity')));
        self::assertNotContains(202, array_map('intval', array_column($context['orders'], 'id')));
        self::assertNotContains(4, array_map('intval', array_column($context['cart'], 'quantity')));
    }

    public function testMemorySummaryIsCreatedAfterTokenBudgetIsExceeded(): void
    {
        $this->db->exec('CREATE TEMP TABLE chat_sessions (id UUID PRIMARY KEY, summary TEXT NOT NULL DEFAULT \'\', last_activity TIMESTAMPTZ NOT NULL DEFAULT NOW())');
        $this->db->exec('CREATE TEMP TABLE chat_messages (id BIGSERIAL PRIMARY KEY, session_id UUID, role TEXT, content TEXT, tokens INTEGER, provider TEXT, created_at TIMESTAMPTZ DEFAULT NOW())');
        $session = '00000000-0000-4000-8000-000000000001';
        $stmt = $this->db->prepare('INSERT INTO chat_sessions (id) VALUES (:id)');
        $stmt->execute(['id' => $session]);
        $memory = new MemoryService($this->db);
        for ($index = 0; $index < 30; $index++) {
            $memory->save($session, $index % 2 ? 'assistant' : 'user', str_repeat('shopping history ', 300), null);
        }
        $stmt = $this->db->prepare('SELECT summary FROM chat_sessions WHERE id = :id');
        $stmt->execute(['id' => $session]);
        self::assertNotSame('', $stmt->fetchColumn());
    }

    public function testCategoryIntentRanksPhonesAheadOfPhoneAccessories(): void
    {
        $context = (new ContextBuilder($this->db))->build('Best phones under 30000', null);

        self::assertSame('Phones', $context['products'][0]['category']);
        self::assertSame('Nova Phone', $context['products'][0]['name']);
    }

    public function testStructuredProductSearchEnforcesBudgetAndCategoryIntent(): void
    {
        $result = (new ToolExecutor($this->db))->execute([
            'action' => 'search_products',
            'args' => ['query' => 'Best phones under 30000', 'max_price' => 30000],
        ], null);

        self::assertSame(10, (int) $result['products'][0]['id']);
        self::assertLessThanOrEqual(30000, (float) $result['products'][0]['price']);
    }
}

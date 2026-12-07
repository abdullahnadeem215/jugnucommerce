<?php
declare(strict_types=1);

namespace Tests;

use App\Services\CheckoutException;
use App\Services\CheckoutService;
use PDO;
use PHPUnit\Framework\TestCase;

final class CheckoutServiceTest extends TestCase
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
        $this->db->exec('CREATE TEMP TABLE products (id BIGINT PRIMARY KEY, name TEXT, price NUMERIC, stock INTEGER, image_url TEXT, active BOOLEAN)');
        $this->db->exec('CREATE TEMP TABLE cart_items (user_id BIGINT, product_id BIGINT, quantity INTEGER)');
        $this->db->exec('CREATE TEMP TABLE orders (id BIGSERIAL PRIMARY KEY, user_id BIGINT, status TEXT, total NUMERIC, payment_method TEXT, payment_status TEXT, shipping_address JSONB, items JSONB, created_at TIMESTAMPTZ DEFAULT NOW())');
        $this->db->exec("INSERT INTO products VALUES (1, 'Test phone', 1000, 1, 'https://example.test/p.jpg', TRUE)");
    }

    public function testInsufficientStockRollsBackWithoutGoingNegative(): void
    {
        $this->db->exec('INSERT INTO cart_items VALUES (1, 1, 2)');
        try {
            (new CheckoutService($this->db))->placeOrder(1, ['name' => 'Test'], 'cod');
            self::fail('Checkout should reject a quantity above stock.');
        } catch (CheckoutException $error) {
            self::assertSame('insufficient_stock', $error->errorCode);
        }
        self::assertSame('1', (string) $this->db->query('SELECT stock FROM products WHERE id = 1')->fetchColumn());
        self::assertSame('0', (string) $this->db->query('SELECT COUNT(*) FROM orders')->fetchColumn());
    }

    public function testCheckoutDecrementsStockAndClearsCartAtomically(): void
    {
        $this->db->exec('INSERT INTO cart_items VALUES (1, 1, 1)');
        $result = (new CheckoutService($this->db))->placeOrder(1, ['name' => 'Test'], 'card');

        self::assertSame('placed', $result['order']['status']);
        self::assertSame('mock_authorized', $result['order']['payment_status']);
        self::assertSame('0', (string) $this->db->query('SELECT stock FROM products WHERE id = 1')->fetchColumn());
        self::assertSame('0', (string) $this->db->query('SELECT COUNT(*) FROM cart_items')->fetchColumn());
    }
}

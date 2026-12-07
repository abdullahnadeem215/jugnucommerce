<?php
declare(strict_types=1);

namespace App\Services\Jugnu;

use PDO;

final class ToolExecutor
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function execute(array $action, ?int $userId): array
    {
        $name = $action['action'] ?? '';
        $args = is_array($action['args'] ?? null) ? $action['args'] : [];
        return match ($name) {
            'search_products' => $this->search((string) ($args['query'] ?? ''), $args['max_price'] ?? null),
            'get_product' => $this->product((int) ($args['product_id'] ?? 0)),
            'compare_products' => $this->compare($args['product_ids'] ?? []),
            'get_my_orders' => $this->orders($userId),
            'get_order_status' => $this->order((int) ($args['order_id'] ?? 0), $userId),
            'add_to_cart' => $this->addToCart((int) ($args['product_id'] ?? 0), (int) ($args['quantity'] ?? 1), $userId),
            default => ['error' => 'That shopping action is not available.'],
        };
    }

    private function search(string $query, mixed $maxPrice): array
    {
        $search = trim(preg_replace('/\b(best|good|show|find|recommend|under|below|less|than|within|budget|for|me|please|with|in|my)\b|[\d,]+/iu', ' ', mb_substr($query, 0, 100)) ?? $query);
        $like = '%' . $search . '%';
        $filter = $search === '' ? 'TRUE' : "(p.search_vector @@ plainto_tsquery('english', :q)
                    OR p.name ILIKE :name_like OR p.brand ILIKE :brand_like OR c.name ILIKE :category_like)";
        $sql = "SELECT p.id, p.name, p.brand, p.price, p.stock, p.image_url
                FROM products p JOIN categories c ON c.id = p.category_id
                WHERE p.active AND {$filter}";
        $params = $search === '' ? [] : ['q' => $search, 'name_like' => $like, 'brand_like' => $like, 'category_like' => $like];
        if (is_numeric($maxPrice)) {
            $sql .= ' AND p.price <= :max_price';
            $params['max_price'] = (float) $maxPrice;
        }
        $categoryPriority = preg_match('/^\p{L}+$/u', $search) === 1 ? $like : '%__no_category_match__%';
        $sql .= ' ORDER BY CASE WHEN c.name ILIKE :category_order THEN 0 ELSE 1 END, p.price LIMIT 8';
        $params['category_order'] = $categoryPriority;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return ['products' => $stmt->fetchAll()];
    }

    private function product(int $id): array
    {
        $stmt = $this->db->prepare('SELECT id, name, brand, price, stock, description, specs, image_url FROM products WHERE id = :id AND active');
        $stmt->execute(['id' => $id]);
        return ['product' => $stmt->fetch() ?: null];
    }

    private function compare(mixed $ids): array
    {
        if (!is_array($ids)) {
            return ['error' => 'Choose up to four product IDs to compare.'];
        }
        $ids = array_slice(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0), 0, 4);
        if ($ids === []) {
            return ['products' => []];
        }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("SELECT id, name, brand, price, stock, specs FROM products WHERE active AND id IN ({$marks})");
        $stmt->execute($ids);
        return ['products' => $stmt->fetchAll()];
    }

    private function orders(?int $userId): array
    {
        if ($userId === null) {
            return ['message' => 'Sign in to see your orders.'];
        }
        $stmt = $this->db->prepare('SELECT id, status, total, created_at FROM orders WHERE user_id = :user ORDER BY created_at DESC LIMIT 10');
        $stmt->execute(['user' => $userId]);
        return ['orders' => $stmt->fetchAll()];
    }

    private function order(int $id, ?int $userId): array
    {
        if ($userId === null) {
            return ['message' => 'Sign in to check an order status.'];
        }
        $stmt = $this->db->prepare('SELECT id, status, total, created_at FROM orders WHERE id = :id AND user_id = :user');
        $stmt->execute(['id' => $id, 'user' => $userId]);
        return ['order' => $stmt->fetch() ?: null];
    }

    private function addToCart(int $productId, int $quantity, ?int $userId): array
    {
        if ($userId === null) {
            return ['message' => 'Sign in to let me add something to your saved cart.'];
        }
        if ($productId < 1 || $quantity < 1 || $quantity > 10) {
            return ['error' => 'Please choose a valid product and quantity.'];
        }
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT stock FROM products WHERE id = :id AND active FOR UPDATE');
            $stmt->execute(['id' => $productId]);
            $stock = $stmt->fetchColumn();
            if ($stock === false) {
                $this->db->rollBack();
                return ['error' => 'That product is no longer available.'];
            }
            $stmt = $this->db->prepare('SELECT quantity FROM cart_items WHERE user_id = :user AND product_id = :product');
            $stmt->execute(['user' => $userId, 'product' => $productId]);
            $currentQuantity = (int) ($stmt->fetchColumn() ?: 0);
            if ($currentQuantity + $quantity > (int) $stock) {
                $this->db->rollBack();
                return ['error' => 'That quantity is not currently in stock.'];
            }
            $stmt = $this->db->prepare(
                'INSERT INTO cart_items (user_id, product_id, quantity) VALUES (:user, :product, :quantity)
                 ON CONFLICT (user_id, product_id) DO UPDATE SET quantity = LEAST(cart_items.quantity + EXCLUDED.quantity, 99)'
            );
            $stmt->execute(['user' => $userId, 'product' => $productId, 'quantity' => $quantity]);
            $this->db->commit();
            return ['message' => 'Added to your cart.'];
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }
}

<?php
declare(strict_types=1);

namespace App\Services\Jugnu;

use PDO;

final class ContextBuilder
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function build(string $query, ?int $userId): array
    {
        $priceLimit = null;
        if (preg_match('/\b(?:under|below|less than|within|maximum|max)\s*(?:rs\.?\s*)?([\d,]+)/iu', $query, $priceMatch) === 1) {
            $priceLimit = (float) str_replace(',', '', $priceMatch[1]);
        }
        $search = preg_replace('/\b(best|good|show|find|recommend|recommendations?|under|below|less|than|within|maximum|max|budget|for|me|please|with|in|my|price|prices|under)\b|[\d,]+/iu', ' ', $query) ?? $query;
        $search = trim(preg_replace('/[^\p{L}\p{N}\s-]/u', ' ', $search) ?? '');
        $search = trim(preg_replace('/\s+/', ' ', $search) ?? $search);
        $products = [];
        if ($search !== '') {
            $priceFilter = $priceLimit === null ? '' : ' AND p.price <= :price_limit';
            $stmt = $this->db->prepare(
                "SELECT p.id, p.name, p.brand, p.price, p.stock, p.description, p.specs, p.image_url, c.name AS category,
                        COALESCE(AVG(r.rating), 0)::numeric(3,2) AS rating
                 FROM products p JOIN categories c ON c.id = p.category_id LEFT JOIN reviews r ON r.product_id = p.id
                 WHERE p.active AND (p.search_vector @@ plainto_tsquery('english', :query)
                    OR p.name ILIKE :name_like OR p.brand ILIKE :brand_like OR p.description ILIKE :description_like
                    OR c.name ILIKE :category_like)" . $priceFilter . "
                 GROUP BY p.id, c.name ORDER BY CASE WHEN c.name ILIKE :category_order THEN 0 ELSE 1 END,
                    ts_rank(p.search_vector, plainto_tsquery('english', :rank_query)) DESC, p.id
                 LIMIT 8"
            );
            $like = '%' . $search . '%';
            $categoryPriority = preg_match('/^\p{L}+$/u', $search) === 1 ? $like : '%__no_category_match__%';
            $params = ['query' => $search, 'name_like' => $like, 'brand_like' => $like, 'description_like' => $like, 'category_like' => $like, 'category_order' => $categoryPriority, 'rank_query' => $search];
            if ($priceLimit !== null) {
                $params['price_limit'] = $priceLimit;
            }
            $stmt->execute($params);
            $products = $stmt->fetchAll();
            foreach ($products as &$product) {
                $product['specs'] = is_string($product['specs']) ? json_decode($product['specs'], true) : $product['specs'];
            }
            unset($product);
        }

        $categories = $this->db->query('SELECT name, slug FROM categories ORDER BY name')->fetchAll();
        $user = null;
        $orders = [];
        $cart = [];
        if ($userId !== null) {
            $stmt = $this->db->prepare('SELECT id, name FROM users WHERE id = :id');
            $stmt->execute(['id' => $userId]);
            $user = $stmt->fetch() ?: null;
            $stmt = $this->db->prepare('SELECT id, status, total, payment_method, items, created_at FROM orders WHERE user_id = :id ORDER BY created_at DESC LIMIT 10');
            $stmt->execute(['id' => $userId]);
            $orders = $stmt->fetchAll();
            foreach ($orders as &$order) {
                $order['items'] = is_string($order['items']) ? json_decode($order['items'], true) : $order['items'];
            }
            unset($order);
            $stmt = $this->db->prepare(
                'SELECT p.id, p.name, p.price, p.stock, c.quantity FROM cart_items c JOIN products p ON p.id = c.product_id WHERE c.user_id = :id AND p.active'
            );
            $stmt->execute(['id' => $userId]);
            $cart = $stmt->fetchAll();
        }

        return [
            'products' => $products,
            'categories' => $categories,
            'user' => $user,
            'orders' => $orders,
            'cart' => $cart,
            'policies' => [
                'shipping' => 'Standard delivery is available nationwide. Delivery timing and any charges are shown during checkout.',
                'returns' => 'Contact store support within 7 days of delivery for return eligibility; items should be unused and in original packaging.',
                'payments' => 'Cash on Delivery and a clearly marked mock card authorization are available. Card flow does not charge a real card.',
            ],
        ];
    }
}

<?php
declare(strict_types=1);

namespace App\Services;

use PDO;
use Throwable;

final class CheckoutService
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function placeOrder(int $userId, array $address, string $method): array
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT p.id, p.name, p.price, p.stock, p.image_url, c.quantity
                 FROM cart_items c JOIN products p ON p.id = c.product_id
                 WHERE c.user_id = :user AND p.active ORDER BY p.id FOR UPDATE OF p'
            );
            $stmt->execute(['user' => $userId]);
            $cart = $stmt->fetchAll();
            if ($cart === []) {
                throw new CheckoutException('empty_cart', 'Add an item to your cart before checking out.');
            }
            $items = [];
            $total = 0.0;
            foreach ($cart as $item) {
                if ((int) $item['stock'] < (int) $item['quantity']) {
                    throw new CheckoutException('insufficient_stock', $item['name'] . ' no longer has enough stock.');
                }
                $price = (float) $item['price'];
                $total += $price * (int) $item['quantity'];
                $items[] = [
                    'product_id' => (int) $item['id'],
                    'name' => $item['name'],
                    'price' => $price,
                    'quantity' => (int) $item['quantity'],
                    'image_url' => $item['image_url'],
                ];
            }
            $paymentStatus = $method === 'card' ? 'mock_authorized' : 'pending';
            $stmt = $this->db->prepare(
                'INSERT INTO orders (user_id, status, total, payment_method, payment_status, shipping_address, items)
                 VALUES (:user, \'placed\', :total, :method, :payment_status, CAST(:address AS jsonb), CAST(:items AS jsonb))
                 RETURNING id, status, total, payment_method, payment_status, created_at'
            );
            $stmt->execute([
                'user' => $userId,
                'total' => number_format($total, 2, '.', ''),
                'method' => $method,
                'payment_status' => $paymentStatus,
                'address' => json_encode($address, JSON_THROW_ON_ERROR),
                'items' => json_encode($items, JSON_THROW_ON_ERROR),
            ]);
            $order = $stmt->fetch();
            $decrement = $this->db->prepare('UPDATE products SET stock = stock - :quantity WHERE id = :id AND stock >= :minimum_stock');
            foreach ($cart as $item) {
                $decrement->execute(['quantity' => $item['quantity'], 'minimum_stock' => $item['quantity'], 'id' => $item['id']]);
                if ($decrement->rowCount() !== 1) {
                    throw new CheckoutException('insufficient_stock', 'Stock changed during checkout.');
                }
            }
            $clear = $this->db->prepare('DELETE FROM cart_items WHERE user_id = :user');
            $clear->execute(['user' => $userId]);
            $this->db->commit();
            return ['order' => $order, 'items' => $items];
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }
}

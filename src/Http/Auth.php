<?php
declare(strict_types=1);

namespace App\Http;

use App\Database;
use PDO;

final class Auth
{
    public static function user(): ?array
    {
        $id = $_SESSION['user_id'] ?? null;
        if (!is_int($id) && !ctype_digit((string) $id)) {
            return null;
        }
        $statement = Database::connection()->prepare('SELECT id, name, email, role FROM users WHERE id = :id');
        $statement->execute(['id' => (int) $id]);
        return $statement->fetch() ?: null;
    }

    public static function requireUser(): array
    {
        $user = self::user();
        if ($user === null) {
            Response::error('unauthorized', 'Please sign in to continue.', 401);
        }
        return $user;
    }

    public static function requireAdmin(): array
    {
        $user = self::requireUser();
        if ($user['role'] !== 'admin') {
            Response::error('forbidden', 'Administrator access is required.', 403);
        }
        return $user;
    }

    public static function mergeGuestCart(PDO $db, int $userId): void
    {
        $guest = $_SESSION['cart'] ?? [];
        foreach ($guest as $productId => $quantity) {
            $stmt = $db->prepare(
                'INSERT INTO cart_items (user_id, product_id, quantity) VALUES (:user, :product, :quantity)
                 ON CONFLICT (user_id, product_id) DO UPDATE SET quantity = LEAST(cart_items.quantity + EXCLUDED.quantity, 99)'
            );
            $stmt->execute(['user' => $userId, 'product' => (int) $productId, 'quantity' => (int) $quantity]);
        }
        unset($_SESSION['cart']);
    }
}

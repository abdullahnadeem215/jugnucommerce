<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\Http\Auth;
use App\Http\Request;
use App\Http\Response;
use Throwable;

final class CartController
{
    public static function show(): never
    {
        $user = Auth::user();
        if ($user !== null) {
            $stmt = Database::connection()->prepare(
                'SELECT p.id, p.name, p.brand, p.price, p.stock, p.image_url, c.quantity
                 FROM cart_items c JOIN products p ON p.id = c.product_id WHERE c.user_id = :user AND p.active ORDER BY p.name'
            );
            $stmt->execute(['user' => $user['id']]);
            Response::json(['data' => $stmt->fetchAll()]);
        }
        $items = [];
        $cart = $_SESSION['cart'] ?? [];
        if ($cart !== []) {
            $ids = array_filter(array_map('intval', array_keys($cart)));
            if ($ids !== []) {
                $marks = implode(',', array_fill(0, count($ids), '?'));
                $stmt = Database::connection()->prepare("SELECT id, name, brand, price, stock, image_url FROM products WHERE active AND id IN ({$marks})");
                $stmt->execute($ids);
                foreach ($stmt->fetchAll() as $row) {
                    $row['quantity'] = (int) $cart[$row['id']];
                    $items[] = $row;
                }
            }
        }
        Response::json(['data' => $items]);
    }

    public static function add(): never
    {
        $data = Request::json();
        $id = filter_var($data['product_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($data['quantity'] ?? 1, FILTER_VALIDATE_INT);
        if (!$id || !$quantity || $quantity < 1 || $quantity > 99) {
            Response::error('validation_error', 'Choose a valid product and quantity.', 422);
        }
        $db = Database::connection();
        $stmt = $db->prepare('SELECT stock FROM products WHERE id = :id AND active');
        $stmt->execute(['id' => $id]);
        $stock = $stmt->fetchColumn();
        if ($stock === false) {
            Response::error('product_not_found', 'We could not find that product.', 404);
        }
        $user = Auth::user();
        if ($user !== null) {
            $db->beginTransaction();
            try {
                $stmt = $db->prepare('SELECT stock FROM products WHERE id = :id AND active FOR UPDATE');
                $stmt->execute(['id' => $id]);
                $lockedStock = $stmt->fetchColumn();
                if ($lockedStock === false) {
                    $db->rollBack();
                    Response::error('product_not_found', 'We could not find that product.', 404);
                }
                $stmt = $db->prepare('SELECT quantity FROM cart_items WHERE user_id = :user AND product_id = :product');
                $stmt->execute(['user' => $user['id'], 'product' => $id]);
                $currentQuantity = (int) ($stmt->fetchColumn() ?: 0);
                if ($currentQuantity + $quantity > (int) $lockedStock) {
                    $db->rollBack();
                    Response::error('insufficient_stock', 'The requested quantity is not available.', 409);
                }
                $stmt = $db->prepare(
                    'INSERT INTO cart_items (user_id, product_id, quantity) VALUES (:user, :product, :quantity)
                     ON CONFLICT (user_id, product_id) DO UPDATE SET quantity = LEAST(cart_items.quantity + EXCLUDED.quantity, 99), updated_at = NOW()'
                );
                $stmt->execute(['user' => $user['id'], 'product' => $id, 'quantity' => $quantity]);
                $db->commit();
            } catch (Throwable $error) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $error;
            }
        } else {
            $cart = $_SESSION['cart'] ?? [];
            $next = (int) ($cart[$id] ?? 0) + $quantity;
            if ($next > (int) $stock) {
                Response::error('insufficient_stock', 'The requested quantity is not available.', 409);
            }
            $cart[$id] = $next;
            $_SESSION['cart'] = $cart;
        }
        Response::json(['ok' => true]);
    }

    public static function update(): never
    {
        $data = Request::json();
        $id = filter_var($data['product_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($data['quantity'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $quantity === false || $quantity < 0 || $quantity > 99) {
            Response::error('validation_error', 'Choose a valid quantity.', 422);
        }
        $user = Auth::user();
        if ($user !== null) {
            $db = Database::connection();
            if ($quantity === 0) {
                $stmt = $db->prepare('DELETE FROM cart_items WHERE user_id = :user AND product_id = :product');
                $stmt->execute(['user' => $user['id'], 'product' => $id]);
            } else {
                $stmt = $db->prepare(
                    'UPDATE cart_items c SET quantity = :quantity FROM products p
                     WHERE c.user_id = :user AND c.product_id = :product AND p.id = c.product_id AND p.active AND p.stock >= :stock_quantity'
                );
                $stmt->execute(['quantity' => $quantity, 'stock_quantity' => $quantity, 'user' => $user['id'], 'product' => $id]);
                if ($stmt->rowCount() === 0) {
                    Response::error('insufficient_stock', 'The requested quantity is not available.', 409);
                }
            }
        } else {
            if ($quantity === 0) {
                unset($_SESSION['cart'][$id]);
            } else {
                $stmt = Database::connection()->prepare('SELECT stock FROM products WHERE id = :id AND active');
                $stmt->execute(['id' => $id]);
                if ((int) $stmt->fetchColumn() < $quantity) {
                    Response::error('insufficient_stock', 'The requested quantity is not available.', 409);
                }
                $_SESSION['cart'][$id] = $quantity;
            }
        }
        Response::json(['ok' => true]);
    }

    public static function clear(): never
    {
        $user = Auth::user();
        if ($user !== null) {
            $stmt = Database::connection()->prepare('DELETE FROM cart_items WHERE user_id = :user');
            $stmt->execute(['user' => $user['id']]);
        } else {
            unset($_SESSION['cart']);
        }
        Response::json(['ok' => true]);
    }
}

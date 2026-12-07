<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\Http\Auth;
use App\Http\Request;
use App\Http\Response;
use App\Services\CheckoutException;
use App\Services\CheckoutService;

final class OrderController
{
    public static function checkout(): never
    {
        $user = Auth::requireUser();
        $data = Request::json();
        $address = $data['address'] ?? null;
        $method = $data['payment_method'] ?? null;
        if (!is_array($address) || !in_array($method, ['cod', 'card'], true)) {
            Response::error('validation_error', 'Provide a delivery address and a supported payment method.', 422);
        }
        $required = ['name', 'line1', 'city', 'postal_code', 'phone'];
        foreach ($required as $field) {
            if (!isset($address[$field]) || !is_string($address[$field]) || trim($address[$field]) === '' || mb_strlen($address[$field]) > 180) {
                Response::error('validation_error', 'Complete all delivery address fields.', 422);
            }
        }
        try {
            $result = (new CheckoutService(Database::connection()))->placeOrder((int) $user['id'], $address, $method);
            Response::json($result, 201);
        } catch (CheckoutException $error) {
            Response::error($error->errorCode, $error->getMessage(), $error->httpStatus);
        }
    }

    public static function index(): never
    {
        $user = Auth::requireUser();
        $stmt = Database::connection()->prepare('SELECT id, status, total, payment_method, created_at FROM orders WHERE user_id = :user ORDER BY created_at DESC');
        $stmt->execute(['user' => $user['id']]);
        Response::json(['data' => $stmt->fetchAll()]);
    }

    public static function show(array $params): never
    {
        $user = Auth::requireUser();
        $stmt = Database::connection()->prepare('SELECT id, status, total, payment_method, payment_status, shipping_address, items, created_at FROM orders WHERE id = :id AND user_id = :user');
        $stmt->execute(['id' => (int) $params['id'], 'user' => $user['id']]);
        $order = $stmt->fetch();
        if ($order === false) {
            Response::error('order_not_found', 'We could not find that order.', 404);
        }
        Response::json(['data' => $order]);
    }

    public static function adminIndex(): never
    {
        Auth::requireAdmin();
        $rows = Database::connection()->query(
            'SELECT o.id, o.status, o.total, o.payment_method, o.created_at, u.name AS customer_name, u.email
             FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.created_at DESC LIMIT 200'
        )->fetchAll();
        Response::json(['data' => $rows]);
    }

    public static function adminStatus(array $params): never
    {
        Auth::requireAdmin();
        $data = Request::json();
        $status = $data['status'] ?? '';
        if (!in_array($status, ['placed', 'packed', 'shipped', 'delivered', 'cancelled'], true)) {
            Response::error('validation_error', 'Choose a valid order status.', 422);
        }
        $stmt = Database::connection()->prepare('UPDATE orders SET status = :status, updated_at = NOW() WHERE id = :id RETURNING id, status');
        $stmt->execute(['status' => $status, 'id' => (int) $params['id']]);
        $order = $stmt->fetch();
        if ($order === false) {
            Response::error('order_not_found', 'We could not find that order.', 404);
        }
        Response::json(['data' => $order]);
    }

    public static function adminProducts(): never
    {
        Auth::requireAdmin();
        $products = Database::connection()->query('SELECT id, name, brand, category_id, price, stock, active, description, image_url, specs FROM products ORDER BY id DESC')->fetchAll();
        Response::json(['data' => $products]);
    }

    public static function saveProduct(?array $params = null): never
    {
        Auth::requireAdmin();
        $data = Request::json();
        $id = isset($params['id']) ? (int) $params['id'] : null;
        $name = Request::string($data, 'name', 180);
        $brand = Request::string($data, 'brand', 100);
        $description = Request::string($data, 'description', 5000);
        $image = filter_var(Request::string($data, 'image_url', 1000), FILTER_VALIDATE_URL);
        $category = filter_var($data['category_id'] ?? null, FILTER_VALIDATE_INT);
        $price = filter_var($data['price'] ?? null, FILTER_VALIDATE_FLOAT);
        $stock = filter_var($data['stock'] ?? null, FILTER_VALIDATE_INT);
        $specs = $data['specs'] ?? [];
        if ($name === null || $brand === null || $description === null || $image === false
            || parse_url((string) $image, PHP_URL_SCHEME) !== 'https'
            || !$category || $price === false || $price < 0 || $stock === false || $stock < 0 || !is_array($specs)) {
            Response::error('validation_error', 'Complete the product fields with valid values.', 422);
        }
        $db = Database::connection();
        if ($id === null) {
            $stmt = $db->prepare(
                'INSERT INTO products (name, brand, category_id, description, image_url, price, stock, specs)
                 VALUES (:name, :brand, :category, :description, :image, :price, :stock, CAST(:specs AS jsonb))
                 RETURNING id, name, brand, category_id, description, image_url, price, stock, specs'
            );
        } else {
            $stmt = $db->prepare(
                'UPDATE products SET name=:name, brand=:brand, category_id=:category, description=:description, image_url=:image,
                 price=:price, stock=:stock, specs=CAST(:specs AS jsonb) WHERE id=:id
                 RETURNING id, name, brand, category_id, description, image_url, price, stock, specs'
            );
        }
        $values = ['name' => $name, 'brand' => $brand, 'category' => $category, 'description' => $description, 'image' => $image, 'price' => $price, 'stock' => $stock, 'specs' => json_encode($specs, JSON_THROW_ON_ERROR)];
        if ($id !== null) {
            $values['id'] = $id;
        }
        $stmt->execute($values);
        $product = $stmt->fetch();
        if ($product === false) {
            Response::error('product_not_found', 'We could not find that product.', 404);
        }
        Response::json(['data' => $product], $id === null ? 201 : 200);
    }

    public static function deleteProduct(array $params): never
    {
        Auth::requireAdmin();
        $stmt = Database::connection()->prepare('UPDATE products SET active = FALSE WHERE id = :id AND active');
        $stmt->execute(['id' => (int) $params['id']]);
        if ($stmt->rowCount() === 0) {
            Response::error('product_not_found', 'We could not find that product.', 404);
        }
        Response::json(['ok' => true]);
    }
}

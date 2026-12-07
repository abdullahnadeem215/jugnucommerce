<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\Http\Request;
use App\Http\Response;

final class ProductController
{
    public static function categories(): never
    {
        $rows = Database::connection()->query('SELECT id, name, slug, description FROM categories ORDER BY name')->fetchAll();
        Response::json(['data' => $rows]);
    }

    public static function index(): never
    {
        $db = Database::connection();
        $where = ['p.active = TRUE'];
        $params = [];
        $search = trim((string) ($_GET['q'] ?? ''));
        if ($search !== '') {
            $where[] = "(p.search_vector @@ plainto_tsquery('english', :query) OR p.name ILIKE :name_like OR p.brand ILIKE :brand_like)";
            $params['query'] = mb_substr($search, 0, 100);
            $params['name_like'] = '%' . mb_substr($search, 0, 100) . '%';
            $params['brand_like'] = '%' . mb_substr($search, 0, 100) . '%';
        }
        if (isset($_GET['category']) && ctype_digit((string) $_GET['category'])) {
            $where[] = 'p.category_id = :category';
            $params['category'] = (int) $_GET['category'];
        }
        foreach (['min_price' => '>=', 'max_price' => '<='] as $key => $op) {
            if (isset($_GET[$key]) && is_numeric($_GET[$key])) {
                $where[] = 'p.price ' . $op . ' :' . $key;
                $params[$key] = (float) $_GET[$key];
            }
        }
        $sorts = ['newest' => 'p.created_at DESC, p.id DESC', 'price_asc' => 'p.price ASC, p.id ASC', 'price_desc' => 'p.price DESC, p.id DESC', 'name' => 'p.name ASC, p.id ASC'];
        $sort = (string) ($_GET['sort'] ?? 'newest');
        $orderBy = $sorts[$sort] ?? $sorts['newest'];
        $page = max(1, min(10000, (int) ($_GET['page'] ?? 1)));
        $limit = max(1, min(48, (int) ($_GET['limit'] ?? 12)));
        $whereSql = implode(' AND ', $where);
        $count = $db->prepare('SELECT COUNT(*) FROM products p WHERE ' . $whereSql);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $stmt = $db->prepare(
            'SELECT p.id, p.name, p.brand, p.price, p.stock, p.description, p.specs, p.image_url, c.name AS category
             FROM products p JOIN categories c ON c.id = p.category_id WHERE ' . $whereSql . '
             ORDER BY ' . $orderBy . ' LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $limit, \PDO::PARAM_INT);
        $stmt->execute();
        $products = $stmt->fetchAll();
        foreach ($products as &$product) {
            $product['specs'] = is_string($product['specs']) ? json_decode($product['specs'], true) : $product['specs'];
        }
        unset($product);
        Response::json(['data' => $products, 'pagination' => ['page' => $page, 'limit' => $limit, 'total' => $total, 'pages' => (int) ceil($total / $limit)]]);
    }

    public static function show(array $params): never
    {
        $stmt = Database::connection()->prepare(
            'SELECT p.id, p.name, p.brand, p.price, p.stock, p.description, p.specs, p.image_url, c.name AS category
             FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = :id AND p.active'
        );
        $stmt->execute(['id' => (int) $params['id']]);
        $product = $stmt->fetch();
        if ($product === false) {
            Response::error('product_not_found', 'We could not find that product.', 404);
        }
        $product['specs'] = is_string($product['specs']) ? json_decode($product['specs'], true) : $product['specs'];
        $reviews = Database::connection()->prepare(
            'SELECT r.rating, r.body, r.created_at, u.name FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.product_id = :id ORDER BY r.created_at DESC LIMIT 20'
        );
        $reviews->execute(['id' => (int) $params['id']]);
        $product['reviews'] = $reviews->fetchAll();
        Response::json(['data' => $product]);
    }
}

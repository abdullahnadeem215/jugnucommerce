<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\Http\Auth;
use App\Http\Request;
use App\Http\Response;
use App\Http\Security;
use PDOException;

final class AuthController
{
    public static function csrf(): never
    {
        Response::json(['csrfToken' => Security::csrf()]);
    }

    public static function me(): never
    {
        Response::json(['user' => Auth::user()]);
    }

    public static function register(): never
    {
        $data = Request::json();
        $name = Request::string($data, 'name', 120);
        $email = filter_var(Request::string($data, 'email', 254), FILTER_VALIDATE_EMAIL);
        $password = $data['password'] ?? null;
        if ($name === null || mb_strlen($name) < 2 || $email === false || !is_string($password) || strlen($password) < 8 || strlen($password) > 200) {
            Response::error('validation_error', 'Enter a name, valid email, and password with at least 8 characters.', 422);
        }
        $db = Database::connection();
        try {
            $stmt = $db->prepare('INSERT INTO users (name, email, password_hash) VALUES (:name, :email, :password) RETURNING id, name, email, role');
            $stmt->execute(['name' => $name, 'email' => mb_strtolower($email), 'password' => password_hash($password, PASSWORD_DEFAULT)]);
            $user = $stmt->fetch();
        } catch (PDOException $error) {
            if ($error->getCode() === '23505') {
                Response::error('email_exists', 'An account with that email already exists.', 409);
            }
            throw $error;
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        Auth::mergeGuestCart($db, (int) $user['id']);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        Response::json(['user' => $user, 'csrfToken' => Security::csrf()], 201);
    }

    public static function login(): never
    {
        $data = Request::json();
        $email = filter_var(Request::string($data, 'email', 254), FILTER_VALIDATE_EMAIL);
        $password = $data['password'] ?? null;
        if ($email === false || !is_string($password)) {
            Response::error('invalid_credentials', 'Email or password is incorrect.', 401);
        }
        $db = Database::connection();
        $stmt = $db->prepare('SELECT id, name, email, role, password_hash FROM users WHERE email = :email');
        $stmt->execute(['email' => mb_strtolower($email)]);
        $row = $stmt->fetch();
        if ($row === false || !password_verify($password, $row['password_hash'])) {
            Response::error('invalid_credentials', 'Email or password is incorrect.', 401);
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $row['id'];
        Auth::mergeGuestCart($db, (int) $row['id']);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        unset($row['password_hash']);
        Response::json(['user' => $row, 'csrfToken' => Security::csrf()]);
    }

    public static function logout(): never
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], '', $params['secure'], $params['httponly']);
        }
        session_destroy();
        Response::json(['ok' => true]);
    }

    public static function profile(): never
    {
        $user = Auth::requireUser();
        $data = Request::json();
        $name = Request::string($data, 'name', 120);
        if ($name === null || mb_strlen($name) < 2) {
            Response::error('validation_error', 'Enter a name with at least 2 characters.', 422);
        }
        $stmt = Database::connection()->prepare('UPDATE users SET name = :name WHERE id = :id RETURNING id, name, email, role');
        $stmt->execute(['name' => $name, 'id' => $user['id']]);
        Response::json(['user' => $stmt->fetch()]);
    }
}

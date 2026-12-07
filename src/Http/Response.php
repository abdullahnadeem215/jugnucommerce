<?php
declare(strict_types=1);

namespace App\Http;

final class Response
{
    public static function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    public static function error(string $code, string $message, int $status): never
    {
        self::json(['error' => ['code' => $code, 'message' => $message]], $status);
    }
}

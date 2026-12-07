<?php
declare(strict_types=1);

namespace App\Http;

final class Request
{
    public static function json(): array
    {
        $body = file_get_contents('php://input');
        if ($body === false || trim($body) === '') {
            return [];
        }
        $data = json_decode($body, true);
        if (!is_array($data)) {
            Response::error('invalid_json', 'The request body must be valid JSON.', 400);
        }
        return $data;
    }

    public static function string(array $data, string $key, int $maxLength = 5000): ?string
    {
        $value = $data[$key] ?? null;
        if (!is_string($value)) {
            return null;
        }
        $value = trim($value);
        return mb_strlen($value) <= $maxLength ? $value : null;
    }
}

<?php
declare(strict_types=1);

$baseUrl = rtrim($argv[1] ?? getenv('APP_URL') ?: 'http://localhost:8080', '/');
$cookieJar = tempnam(sys_get_temp_dir(), 'smart-commerce-cookie-');
if ($cookieJar === false) {
    fwrite(STDERR, "Could not create a temporary cookie jar.\n");
    exit(1);
}

function api(string $path, string $method = 'GET', ?array $body = null): array
{
    global $baseUrl, $cookieJar, $csrf;
    $headers = ['Accept: application/json'];
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
    }
    if (!in_array($method, ['GET', 'HEAD', 'OPTIONS'], true) && isset($csrf)) {
        $headers[] = 'X-CSRF-Token: ' . $csrf;
    }
    $handle = curl_init($baseUrl . $path);
    curl_setopt_array($handle, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_COOKIEFILE => $cookieJar,
        CURLOPT_COOKIEJAR => $cookieJar,
        CURLOPT_POSTFIELDS => $body === null ? null : json_encode($body, JSON_THROW_ON_ERROR),
        CURLOPT_TIMEOUT => 15,
    ]);
    $raw = curl_exec($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
    $error = curl_error($handle);
    curl_close($handle);
    if (!is_string($raw)) {
        throw new RuntimeException('Request failed: ' . $error);
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        throw new RuntimeException('Expected JSON for ' . $path . ', received HTTP ' . $status);
    }
    if ($status < 200 || $status >= 300) {
        throw new RuntimeException($path . ' returned HTTP ' . $status . ': ' . ($data['error']['message'] ?? 'Unknown error'));
    }
    if (isset($data['csrfToken'])) {
        $csrf = $data['csrfToken'];
    }
    return $data;
}

function check(bool $passed, string $label): void
{
    if (!$passed) {
        throw new RuntimeException('Smoke check failed: ' . $label);
    }
    fwrite(STDOUT, "PASS  {$label}\n");
}

try {
    api('/api/auth/csrf');
    $health = api('/api/health');
    check(($health['status'] ?? '') === 'ok', 'health endpoint');

    $guestProducts = api('/api/products?limit=1');
    check(count($guestProducts['data'] ?? []) === 1, 'browse products');
    $productId = (int) $guestProducts['data'][0]['id'];
    api('/api/cart/items', 'POST', ['product_id' => $productId, 'quantity' => 1]);
    $guestCart = api('/api/cart');
    check(count($guestCart['data'] ?? []) === 1, 'guest cart add');

    $guestReply = api('/api/jugnu/message', 'POST', ['message' => 'Best phones under 30000']);
    check(isset($guestReply['reply']) && is_array($guestReply['products'] ?? null), 'guest Jugnu message');

    $email = 'smoke-' . bin2hex(random_bytes(5)) . '@example.test';
    $registered = api('/api/auth/register', 'POST', ['name' => 'Smoke Test', 'email' => $email, 'password' => 'SmokeTest123!']);
    check(($registered['user']['email'] ?? '') === $email, 'register account');

    $cart = api('/api/cart');
    check(count($cart['data'] ?? []) === 1, 'merge guest cart on registration');
    $order = api('/api/checkout', 'POST', [
        'address' => ['name' => 'Smoke Test', 'line1' => '1 Test Street', 'city' => 'Lahore', 'postal_code' => '54000', 'phone' => '03001234567'],
        'payment_method' => 'cod',
    ]);
    check(($order['order']['status'] ?? '') === 'placed', 'checkout order');
    check(count(api('/api/orders')['data'] ?? []) >= 1, 'authenticated order history');
    $crossUserDenied = false;
    try {
        api('/api/orders/1');
    } catch (RuntimeException $error) {
        $crossUserDenied = str_contains($error->getMessage(), 'HTTP 404');
    }
    check($crossUserDenied, 'cross-user order access denied');
    check(isset(api('/api/orders/' . (int) $order['order']['id'])['data']), 'order detail isolation');

    $memberReply = api('/api/jugnu/message', 'POST', ['message' => 'Track my last order']);
    check(isset($memberReply['reply']), 'signed-in Jugnu order question');
    api('/api/auth/logout', 'POST', []);
    $csrfData = api('/api/auth/csrf');
    $csrf = $csrfData['csrfToken'];
    $login = api('/api/auth/login', 'POST', ['email' => $email, 'password' => 'SmokeTest123!']);
    check(($login['user']['email'] ?? '') === $email, 'login');
    fwrite(STDOUT, "All API smoke checks passed.\n");
} catch (Throwable $error) {
    fwrite(STDERR, "FAIL  " . $error->getMessage() . "\n");
    exit(1);
} finally {
    if (is_file($cookieJar)) {
        unlink($cookieJar);
    }
}

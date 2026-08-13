<?php

require_once __DIR__ . '/config.php';

function base64url_encode(string $data): string {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64url_decode(string $data): string {
    return base64_decode(strtr($data, '-_', '+/'));
}

function signJWT(array $payload): string {
    $header = base64url_encode(json_encode(['alg' => JWT_ALG, 'typ' => 'JWT']));
    $payload['iat'] = $payload['iat'] ?? time();
    $payload['exp'] = $payload['exp'] ?? time() + SESSION_MAX_AGE;
    $encoded = base64url_encode(json_encode($payload));
    $signature = base64url_encode(hash_hmac('sha256', "$header.$encoded", APP_SECRET, true));
    return "$header.$encoded.$signature";
}

function getCookieOptions(): array {
    $isLocal = str_starts_with($_SERVER['HTTP_HOST'] ?? '', 'localhost:');
    $isSecure = !$isLocal && isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
    return [
        'expires' => time() + SESSION_MAX_AGE,
        'path' => '/',
        'domain' => '',
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => $isLocal ? 'Lax' : ($isSecure ? 'None' : 'Lax'),
    ];
}

function verifyJWT(string $token): ?array {
    $parts = explode('.', $token);
    if (count($parts) !== 3) return null;
    [$header, $payload, $signature] = $parts;
    $expected = base64url_encode(hash_hmac('sha256', "$header.$payload", APP_SECRET, true));
    if (!hash_equals($expected, $signature)) return null;
    $data = json_decode(base64url_decode($payload), true);
    if (!$data || !isset($data['unionId'], $data['clientId'])) return null;
    if (isset($data['exp']) && $data['exp'] < time()) return null;
    return $data;
}

function getAuthUser(): ?array {
    $cookie = $_COOKIE[SESSION_COOKIE] ?? '';
    if (!$cookie) return null;
    $claims = verifyJWT($cookie);
    if (!$claims) return null;
    $stmt = getDb()->prepare("SELECT * FROM users WHERE unionId = ? LIMIT 1");
    $stmt->execute([$claims['unionId']]);
    $user = $stmt->fetch();
    if (!$user) return null;
    // Check if blocked
    if (!empty($user['isBlocked'])) return null;
    return $user;
}

function requireAuth(): array {
    $user = getAuthUser();
    if (!$user) {
        http_response_code(401);
        echo json_encode(['error' => 'Authentication required']);
        exit;
    }
    return $user;
}

function requireAdmin(): array {
    $user = requireAuth();
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Insufficient permissions']);
        exit;
    }
    return $user;
}

function jsonResponse(mixed $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function jsonError(string $message, int $status = 400): void {
    jsonResponse(['error' => $message], $status);
}

function getJsonInput(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function getQueryParams(): array {
    return $_GET;
}

function getRouteParam(string $name, string $pattern = '[^/]+'): ?string {
    global $routeParams;
    return $routeParams[$name] ?? null;
}

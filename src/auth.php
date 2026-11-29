<?php
declare(strict_types=1);

// Starting the session with safer cookie settings
function start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'httponly' => true,   // JavaScript cannot read the session cookie
            'samesite' => 'Lax',  // the cookie is not sent on cross-site POSTs
        ]);
        session_start();
    }
}

// Send a JSON response with a status code, then stop
function json_out(int $code, array $body): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body);
    exit;
}

// Reading the JSON body of a request
function read_json(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }
    try {
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        json_out(400, ['error' => 'Invalid JSON.']);
    }
    return is_array($data) ? $data : [];
}

// Stoping with 401 unless someone is logged in; return their user id
function require_login(): int
{
    start_session();
    if (empty($_SESSION['uid'])) {
        json_out(401, ['error' => 'Please log in.']);
    }
    return (int)$_SESSION['uid'];
}

// The CSRF token for this session (created on first use)
function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

// Stop with 403 unless the request carries the right CSRF token
function require_csrf(): void
{
    start_session();
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        json_out(403, ['error' => 'Invalid or missing CSRF token.']);
    }
}
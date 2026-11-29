<?php
declare(strict_types=1);
require __DIR__ . '/../src/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_out(405, ['error' => 'Method not allowed.']);
}

start_session();
json_out(200, [
    'loggedIn' => !empty($_SESSION['uid']),
    'username' => $_SESSION['username'] ?? null,
    'csrf'     => csrf_token(),
]);
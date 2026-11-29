<?php
declare(strict_types=1);
require __DIR__ . '/../src/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(405, ['error' => 'Method not allowed.']);
}
require_csrf();

unset($_SESSION['uid'], $_SESSION['username']);
session_regenerate_id(true);
$_SESSION['csrf'] = bin2hex(random_bytes(32));

json_out(200, ['loggedIn' => false, 'csrf' => $_SESSION['csrf']]);
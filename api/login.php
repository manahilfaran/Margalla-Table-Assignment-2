<?php
declare(strict_types=1);
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(405, ['error' => 'Method not allowed.']);
}
require_csrf();

$in       = read_json();
$username = trim((string)($in['username'] ?? ''));
$password = (string)($in['password'] ?? '');

if ($username === '' || $password === '') {
    json_out(422, ['error' => 'Enter a username and a password.']);
}

$st = db()->prepare('SELECT id, username, password_hash FROM users WHERE username = :u');
$st->execute([':u' => $username]);
$user = $st->fetch();

// Same message for "no such user" and "wrong password"
if (!$user || !password_verify($password, $user['password_hash'])) {
    json_out(401, ['error' => 'Wrong username or password.']);
}

session_regenerate_id(true);                       // new session id after login
$_SESSION['uid']      = (int)$user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['csrf']     = bin2hex(random_bytes(32)); // new CSRF token too

json_out(200, [
    'loggedIn' => true,
    'username' => $user['username'],
    'csrf'     => $_SESSION['csrf'],
]);
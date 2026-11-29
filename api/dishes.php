<?php
declare(strict_types=1);
require __DIR__ . '/../src/db.php';

header('Content-Type: application/json; charset=utf-8');

function out(int $code, array $body): never
{
    http_response_code($code);
    echo json_encode($body);
    exit;
}

// temporary hard-coded user until login is built
$uid = 1;

// Turninggg a database row into the same shape that JavaScript uses
function row_to_dish(array $r): array
{
    return [
        'id'          => (int)$r['id'],
        'name'        => $r['name'],
        'price'       => (int)$r['price'],
        'cat'         => $r['cat'],
        'allergens'   => json_decode($r['allergens'], true) ?? [],
        'traces'      => json_decode($r['traces'], true) ?? [],
        'ingredients' => json_decode($r['ingredients'], true) ?? [],
        'note'        => $r['note'],
        'updated'     => $r['updated'],
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $st = db()->prepare('SELECT * FROM dishes WHERE user_id = :uid ORDER BY name');
    $st->execute([':uid' => $uid]);
    out(200, ['dishes' => array_map('row_to_dish', $st->fetchAll())]);
}

out(405, ['error' => 'Method not allowed.']);